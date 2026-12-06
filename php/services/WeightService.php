<?php
require_once __DIR__ . '/../requires/lookup.php';
require_once __DIR__ . '/InventoryService.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/**
 * WeightService
 *
 * Cross-plant weighing transfer: export rows, template workbook, master lists and the
 * per-row import. Permission and session rules are decided by WeightController.
 * Import rules mirror the insert path of weight.php (ticket series, SO/PO balance, stock); keep both in step.
 */
class WeightService
{
    // Transfer file columns; the browser gets this list too, so the file, preview and import stay in step
    const COLUMNS = ['SourcePlant', 'SourceTicketNo', 'TransactionStatus', 'TransactionDate', 'VehicleNo', 'CustomerCode', 'SupplierCode', 'ProductCode', 'RawMatCode',
        'TransporterCode', 'SOPONo', 'DeliveryNo', 'ExDel', 'SupplierOrderWeight', 'GrossWeight', 'GrossDate', 'TareWeight', 'TareDate', 'Remarks'];

    // File column => [table, code field, Lists sheet column]. Fixed map: table names never come from input.
    const MASTER_LISTS = [
        'CustomerCode' => ['Customer', 'customer_code', 'A'],
        'SupplierCode' => ['Supplier', 'supplier_code', 'B'],
        'ProductCode' => ['Product', 'product_code', 'C'],
        'RawMatCode' => ['Raw_Mat', 'raw_mat_code', 'D'],
        'TransporterCode' => ['Transporter', 'transporter_code', 'E'],
    ];

    const TEMPLATE_ROWS = 1000;

    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /* ---------------- Master lists ---------------- */

    /**
     * Active code/name pairs per master column: ['CustomerCode' => [['code' => .., 'name' => ..], ..], ..]
     */
    public function masterLists()
    {
        $lists = [];
        foreach (self::MASTER_LISTS as $column => $info) {
            $lists[$column] = [];
            $stmt = $this->db->prepare("SELECT " . $info[1] . " AS code, name FROM " . $info[0] . " WHERE status = '0' ORDER BY name ASC");
            if ($stmt && $stmt->execute()) {
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $lists[$column][] = ['code' => $row['code'], 'name' => $row['name']];
                }
                $stmt->close();
            }
        }
        return $lists;
    }

    /* ---------------- Export ---------------- */

    /**
     * Complete, non-cancelled records for the given ids, as transfer file rows.
     * Returns ['rows' => array, 'skipped' => int]; false when the query fails.
     */
    public function exportRows(array $ids, $company)
    {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM Weight WHERE id IN ($placeholders) AND status='0' AND is_cancel='N' AND is_complete='Y' ORDER BY transaction_date ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }

        $rows = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // File uses the template's words (Ex/Del); DB stores EX/DEL
            $exDel = $row['ex_del'];
            if ($exDel == 'EX') {
                $exDel = 'Ex-Quarry';
            }
            else if ($exDel == 'DEL') {
                $exDel = 'Delivered';
            }

            if ($row['transaction_status'] == 'Purchase') {
                $supplierOrderWeight = $row['supplier_weight'];
            }
            else {
                $supplierOrderWeight = $row['order_weight'];
            }

            $rows[] = [
                'SourcePlant' => $company . '-' . $row['plant_code'],
                'SourceTicketNo' => $row['transaction_id'],
                'TransactionStatus' => $row['transaction_status'],
                'TransactionDate' => $row['transaction_date'],
                'VehicleNo' => $row['lorry_plate_no1'],
                'CustomerCode' => $this->codeName($row['customer_code'], $row['customer_name']),
                'SupplierCode' => $this->codeName($row['supplier_code'], $row['supplier_name']),
                'ProductCode' => $this->codeName($row['product_code'], $row['product_name']),
                'RawMatCode' => $this->codeName($row['raw_mat_code'], $row['raw_mat_name']),
                'TransporterCode' => $this->codeName($row['transporter_code'], $row['transporter']),
                'SOPONo' => $row['purchase_order'],
                'DeliveryNo' => $row['delivery_no'],
                'ExDel' => $exDel,
                'SupplierOrderWeight' => $supplierOrderWeight,
                'GrossWeight' => $row['gross_weight1'],
                'GrossDate' => $row['gross_weight1_date'],
                'TareWeight' => $row['tare_weight1'],
                'TareDate' => $row['tare_weight1_date'],
                'Remarks' => $row['remarks'],
            ];
        }
        $stmt->close();

        return ['rows' => $rows, 'skipped' => count($ids) - count($rows)];
    }

    // "CODE - Name"; the import keeps only the code part
    private function codeName($code, $name)
    {
        if ($code === null || $code === '') {
            return '';
        }
        if ($name === null || $name === '') {
            return $code;
        }
        return $code . ' - ' . $name;
    }

    /* ---------------- Template ---------------- */

    /**
     * Blank transfer workbook with dropdowns from this plant's master data.
     */
    public function buildTemplate()
    {
        $fixedLists = [
            'TransactionStatus' => '"Sales,Purchase"',
            'ExDel' => '"Ex-Quarry,Delivered"',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Weighing');
        $sheet->fromArray(self::COLUMNS, null, 'A1');
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);

        // One Lists column per master list, each choice is "CODE - Name"
        $listSheet = $spreadsheet->createSheet();
        $listSheet->setTitle('Lists');
        $endRows = [];
        foreach ($this->masterLists() as $column => $items) {
            $listColumn = self::MASTER_LISTS[$column][2];
            $listSheet->setCellValue($listColumn . '1', $column);
            $listRow = 2;
            foreach ($items as $item) {
                $listSheet->setCellValueExplicit($listColumn . $listRow, $this->codeName($item['code'], $item['name']), DataType::TYPE_STRING);
                $listRow++;
            }
            // Empty master table: keep row 2 so the range is still valid
            $endRows[$column] = max(2, $listRow - 1);
            $listSheet->getColumnDimension($listColumn)->setAutoSize(true);
        }

        foreach (self::COLUMNS as $index => $name) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->getColumnDimension($column)->setAutoSize(true);

            if (isset($fixedLists[$name])) {
                $this->addListValidation($sheet, $column, $fixedLists[$name]);
            }
            else if (isset(self::MASTER_LISTS[$name])) {
                $listColumn = self::MASTER_LISTS[$name][2];
                $this->addListValidation($sheet, $column, 'Lists!$' . $listColumn . '$2:$' . $listColumn . '$' . $endRows[$name]);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    private function addListValidation($sheet, $column, $formula)
    {
        $validation = new DataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowErrorMessage(true);
        $validation->setErrorTitle('Invalid value');
        $validation->setError('Please pick a value from the list.');
        $validation->setFormula1($formula);
        $sheet->setDataValidation($column . '2:' . $column . self::TEMPLATE_ROWS, $validation);
    }

    /* ---------------- Import ---------------- */

    private function cellValue($row, $key)
    {
        if (!isset($row[$key]) || $row[$key] === null) {
            return '';
        }
        return trim((string) $row[$key]);
    }

    // Dropdowns give "CODE - Name"; keep only the code. A plain code passes through.
    private function codeValue($row, $key)
    {
        $value = $this->cellValue($row, $key);
        $dashPos = strpos($value, ' - ');
        if ($dashPos !== false) {
            $value = trim(substr($value, 0, $dashPos));
        }
        return $value;
    }

    // Accepts the export format (Y-m-d H:i:s) and the formats users commonly type in Excel
    private function parseImportDate($value)
    {
        if ($value === '') {
            return null;
        }
        $value = trim(str_replace(['AM', 'PM'], '', $value));
        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd-m-Y H:i:s', 'd-m-Y H:i', 'Y-m-d', 'd/m/Y', 'd-m-Y'];
        foreach ($formats as $format) {
            $date = DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    // Returns the first row of a one-param lookup, or null
    private function findOne($db, $sql, $value)
    {
        $found = null;
        if ($stmt = $db->prepare($sql)) {
            $stmt->bind_param('s', $value);
            $stmt->execute();
            $found = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        return $found ? $found : null;
    }

    /**
     * Saves each row in its own transaction. Bad rows go to "errors", good rows still save.
     * Returns ['saved' => array, 'errors' => array].
     */
    public function importRows($plantCode, $plantName, $batchDrum, array $rows, $username, $userId, $canBypassClosedOrder)
    {
        $db = $this->db;

        // Save in SO/PO order, then by date, so the balance check sees earlier rows of the same order
        usort($rows, function ($a, $b) {
            $orderCompare = strcmp($this->cellValue($a, 'SOPONo'), $this->cellValue($b, 'SOPONo'));
            if ($orderCompare !== 0) {
                return $orderCompare;
            }
            return strcmp($this->cellValue($a, 'TransactionDate'), $this->cellValue($b, 'TransactionDate'));
        });

        $saved = array();
        $errors = array();
        $inventory = new InventoryService($db, $userId);

        foreach ($rows as $row) {
            $rowNo = isset($row['row']) ? intval($row['row']) : 0;
            $sourcePlant = $this->cellValue($row, 'SourcePlant');
            $sourceTicketNo = $this->cellValue($row, 'SourceTicketNo');
            $transactionStatus = $this->cellValue($row, 'TransactionStatus');
            $vehicleNo = $this->cellValue($row, 'VehicleNo');
            $purchaseOrder = $this->cellValue($row, 'SOPONo');
            $deliveryNo = $this->cellValue($row, 'DeliveryNo');
            $transporterCode = $this->codeValue($row, 'TransporterCode');
            $remarks = $this->cellValue($row, 'Remarks');
            $grossWeight = $this->cellValue($row, 'GrossWeight');
            $tareWeight = $this->cellValue($row, 'TareWeight');
            $grossDate = $this->parseImportDate($this->cellValue($row, 'GrossDate'));
            $tareDate = $this->parseImportDate($this->cellValue($row, 'TareDate'));
            $transactionDate = $this->parseImportDate($this->cellValue($row, 'TransactionDate'));
            // Template uses Ex-Quarry/Delivered; DB stores EX/DEL like weight.php
            $exDel = strtoupper($this->cellValue($row, 'ExDel'));
            if ($exDel === 'EX-QUARRY') {
                $exDel = 'EX';
            }
            else if ($exDel === 'DELIVERED') {
                $exDel = 'DEL';
            }
            $loadDrum = 'LOAD';
            // Only used for Purchase; Sales takes the order weight from the SO
            $supplierWeightIn = $this->cellValue($row, 'SupplierOrderWeight');
            $rowError = null;
            $rowField = '';

            // 1. Basic checks
            if ($sourcePlant === '' || $sourceTicketNo === '') {
                $rowField = 'SourceTicketNo';
                $rowError = 'Source plant and source ticket no. are required';
            }
            else if ($transactionStatus !== 'Sales' && $transactionStatus !== 'Purchase') {
                $rowField = 'TransactionStatus';
                $rowError = 'Transaction status must be Sales or Purchase';
            }
            else if (!is_numeric($grossWeight) || !is_numeric($tareWeight) || $grossDate === null || $tareDate === null) {
                $rowField = 'GrossWeight';
                $rowError = 'Only complete tickets can be imported (gross, tare and both dates are required)';
            }
            else if ($purchaseOrder === '' || $purchaseOrder === '-') {
                $rowField = 'SOPONo';
                $rowError = 'SO/PO no. is required';
            }
            else if ($vehicleNo === '') {
                $rowField = 'VehicleNo';
                $rowError = 'Vehicle no. is required';
            }
            else if ($exDel !== '' && $exDel !== 'EX' && $exDel !== 'DEL') {
                $rowField = 'ExDel';
                $rowError = 'ExDel must be Ex-Quarry or Delivered';
            }
            if ($rowError !== null) {
                $errors[] = array("row" => $rowNo, "ticket" => $sourceTicketNo, "field" => $rowField, "reason" => $rowError);
                continue;
            }

            // 2. Nett is worked out here, never taken from the file (In/Out swap is done in the preview before saving)
            $nettWeight = abs((float) $grossWeight - (float) $tareWeight);

            if ($transactionDate === null) {
                $transactionDate = $grossDate;
            }

            // 3. Codes must exist in this plant's DB
            $customerCode = null;
            $customerName = null;
            $supplierCode = null;
            $supplierName = null;
            $productCode = null;
            $productName = null;
            $productId = null;
            $rawMatCode = null;
            $rawMatName = null;
            $rawMatId = null;
            $transporterName = null;

            if ($transactionStatus === 'Sales') {
                $customerCode = $this->codeValue($row, 'CustomerCode');
                $productCode = $this->codeValue($row, 'ProductCode');
                $customerRow = $this->findOne($db, "SELECT name FROM Customer WHERE customer_code=? AND status='0' LIMIT 1", $customerCode);
                $productRow = $this->findOne($db, "SELECT id, name FROM Product WHERE product_code=? AND status='0' LIMIT 1", $productCode);

                if (!$customerRow) {
                    $rowField = 'CustomerCode';
                    $rowError = 'Customer code "' . $customerCode . '" not found';
                }
                else if (!$productRow) {
                    $rowField = 'ProductCode';
                    $rowError = 'Product code "' . $productCode . '" not found';
                }
                else {
                    $customerName = $customerRow['name'];
                    $productName = $productRow['name'];
                    $productId = $productRow['id'];
                }
            }
            else {
                $supplierCode = $this->codeValue($row, 'SupplierCode');
                $rawMatCode = $this->codeValue($row, 'RawMatCode');
                $supplierRow = $this->findOne($db, "SELECT name FROM Supplier WHERE supplier_code=? AND status='0' LIMIT 1", $supplierCode);
                $rawMatRow = $this->findOne($db, "SELECT id, name FROM Raw_Mat WHERE raw_mat_code=? AND status='0' LIMIT 1", $rawMatCode);

                if (!$supplierRow) {
                    $rowField = 'SupplierCode';
                    $rowError = 'Supplier code "' . $supplierCode . '" not found';
                }
                else if (!$rawMatRow) {
                    $rowField = 'RawMatCode';
                    $rowError = 'Raw material code "' . $rawMatCode . '" not found';
                }
                else {
                    $supplierName = $supplierRow['name'];
                    $rawMatName = $rawMatRow['name'];
                    $rawMatId = $rawMatRow['id'];
                }
            }

            // Unknown vehicle is kept as a manual vehicle: plate saved as typed, same as the Weighing screen's manualVehicle option

            if ($rowError === null && $transporterCode !== '') {
                $transporterRow = $this->findOne($db, "SELECT name FROM Transporter WHERE transporter_code=? AND status='0' LIMIT 1", $transporterCode);
                if (!$transporterRow) {
                    $rowField = 'TransporterCode';
                    $rowError = 'Transporter code "' . $transporterCode . '" not found';
                }
                else {
                    $transporterName = $transporterRow['name'];
                }
            }

            if ($rowError !== null) {
                $errors[] = array("row" => $rowNo, "ticket" => $sourceTicketNo, "field" => $rowField, "reason" => $rowError);
                continue;
            }

            if ($transporterCode === '') {
                $transporterCode = null;
            }

            // 4. Save the row in its own transaction
            $db->begin_transaction();
            try {
                // Duplicate check: cancelled or deleted tickets may be imported again (uq_weight_source is the final guard)
                if ($dupStmt = $db->prepare("SELECT transaction_id FROM Weight WHERE source_plant=? AND source_ticket_no=? AND status='0' AND is_cancel='N' LIMIT 1")) {
                    $dupStmt->bind_param('ss', $sourcePlant, $sourceTicketNo);
                    $dupStmt->execute();
                    $dupRow = $dupStmt->get_result()->fetch_assoc();
                    $dupStmt->close();
                    if ($dupRow) {
                        throw new Exception('SourceTicketNo|Already imported as ' . $dupRow['transaction_id']);
                    }
                }

                // SO/PO: lock the order row, check it is open, read the order quantity from this DB
                if ($transactionStatus === 'Sales') {
                    $orderStmt = $db->prepare("SELECT status, order_quantity FROM Sales_Order WHERE order_no=? AND plant_code=? AND customer_code=? AND product_code=? AND deleted='0' LIMIT 1 FOR UPDATE");
                    $orderStmt->bind_param('ssss', $purchaseOrder, $plantCode, $customerCode, $productCode);
                }
                else {
                    $orderStmt = $db->prepare("SELECT status, order_quantity FROM Purchase_Order WHERE po_no=? AND supplier_code=? AND raw_mat_code=? AND deleted='0' LIMIT 1 FOR UPDATE");
                    $orderStmt->bind_param('sss', $purchaseOrder, $supplierCode, $rawMatCode);
                }
                if (!$orderStmt || !$orderStmt->execute()) {
                    throw new Exception('SOPONo|Something went wrong when reading the SO/PO');
                }
                $orderRow = $orderStmt->get_result()->fetch_assoc();
                $orderStmt->close();

                if (!$orderRow) {
                    throw new Exception('SOPONo|SO/PO "' . $purchaseOrder . '" not found for this plant, customer/supplier and product/raw material');
                }

                if (!$canBypassClosedOrder && ($orderRow['status'] == 'Close' || $orderRow['status'] == 'Closed')) {
                    throw new Exception('SOPONo|The SO/PO "' . $purchaseOrder . '" is closed, please contact Admin');
                }

                $orderQuantity = (float) $orderRow['order_quantity'];
                $orderWeight = null;
                $poSupplyWeight = null;

                if ($transactionStatus === 'Sales') {
                    // Order weight comes from the file (SupplierOrderWeight); fall back to the SO quantity when blank
                    if (is_numeric($supplierWeightIn)) {
                        $orderWeight = $supplierWeightIn;
                    }
                    else {
                        $orderWeight = $orderRow['order_quantity'];
                    }
                    $thisWeight = $nettWeight;
                    $supplierWeight = null;
                    $prodRawCode = $productCode;
                    $prodRawName = $productName;
                    $sumStmt = $db->prepare("SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND product_code=? AND product_name=? AND status='0' AND is_complete='Y' AND is_cancel='N'");
                }
                else {
                    $poSupplyWeight = $orderRow['order_quantity'];
                    // Purchase balance uses the supplier's weight, as in weight.php; fall back to nett when the file has none
                    if (is_numeric($supplierWeightIn)) {
                        $supplierWeight = $supplierWeightIn;
                    }
                    else {
                        $supplierWeight = $nettWeight;
                    }
                    $thisWeight = (float) $supplierWeight;
                    $prodRawCode = $rawMatCode;
                    $prodRawName = $rawMatName;
                    $sumStmt = $db->prepare("SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND raw_mat_code=? AND raw_mat_name=? AND status='0' AND is_complete='Y' AND is_cancel='N'");
                }

                $sumStmt->bind_param('sss', $purchaseOrder, $prodRawCode, $prodRawName);
                $sumStmt->execute();
                $sumResult = $sumStmt->get_result();
                $usedWeight = 0;
                while ($sumRow = $sumResult->fetch_assoc()) {
                    if ($sumRow['transaction_status'] == 'Purchase') {
                        $usedWeight += (float) $sumRow['supplier_weight'];
                    }
                    else {
                        $usedWeight += (float) $sumRow['nett_weight1'];
                    }
                }
                $sumStmt->close();

                $currentBalance = $orderQuantity - ($usedWeight + $thisWeight);
                if ($currentBalance < 0) {
                    throw new Exception('SOPONo|Over the SO/PO quantity: balance before this ticket is ' . ($orderQuantity - $usedWeight) . ', ticket is ' . $thisWeight);
                }

                // Ticket number from this plant's own series (row locked so parallel saves do not share a number)
                $prefix = '';
                if ($prefixStmt = $db->prepare("SELECT prefix FROM status WHERE status=? LIMIT 1")) {
                    $prefixStmt->bind_param('s', $transactionStatus);
                    $prefixStmt->execute();
                    $prefixRow = $prefixStmt->get_result()->fetch_assoc();
                    $prefixStmt->close();
                    if ($prefixRow) {
                        $prefix = $prefixRow['prefix'];
                    }
                }

                if ($transactionStatus === 'Purchase') {
                    $counterColumn = 'purchase';
                }
                else {
                    $counterColumn = 'sales';
                }

                $counterStmt = $db->prepare("SELECT $counterColumn AS curcount FROM Plant WHERE plant_code=? FOR UPDATE");
                $counterStmt->bind_param('s', $plantCode);
                $counterStmt->execute();
                $counterRow = $counterStmt->get_result()->fetch_assoc();
                $counterStmt->close();

                if (!$counterRow) {
                    throw new Exception('Plant|Plant counter not found');
                }

                $misValue = $counterRow['curcount'];
                $transactionId = $plantCode . '/' . $prefix . str_pad($misValue, 5, '0', STR_PAD_LEFT);

                // Insert, same core columns as weight.php plus the source columns
                $weightType = 'Normal';
                $customerType = 'Normal';
                $isComplete = 'Y';
                $isCancel = 'N';
                $isApproved = 'Y';
                $manualWeight = 'false';
                $weighbridge = 'Weigh1';
                $indicatorId = 'ind12345';
                $reduceWeight = '0';
                $finalWeight = $nettWeight;
                if ($exDel === '') {
                    $exDel = null;
                }
                if ($deliveryNo === '') {
                    $deliveryNo = null;
                }
                if ($remarks === '') {
                    $remarks = null;
                }

                // The weighing screen shows the weight from its UOM column (basic value = weight x KG rate), so fill it as weight.php does
                $supplierWeightUom = null;
                $orderWeightUom = null;
                if ($transactionStatus === 'Sales') {
                    $uomRate = (float) getKgConversion($productId, 'SO', $db)['rate'];
                    $orderWeightUom = (float) $orderWeight * $uomRate;
                }
                else {
                    $uomRate = (float) getKgConversion($rawMatId, 'PO', $db)['rate'];
                    $supplierWeightUom = (float) $supplierWeight * $uomRate;
                }

                $insertStmt = $db->prepare("INSERT INTO Weight (transaction_id, transaction_status, weight_type, customer_type, transaction_date, lorry_plate_no1, supplier_weight, po_supply_weight, order_weight, supplier_weight_uom, order_weight_uom,
                    customer_code, customer_name, supplier_code, supplier_name, product_code, product_name, ex_del, raw_mat_code, raw_mat_name, purchase_order, delivery_no, transporter_code, transporter,
                    remarks, gross_weight1, gross_weight1_date, tare_weight1, tare_weight1_date, nett_weight1, reduce_weight, final_weight, is_complete, is_cancel, manual_weight, indicator_id, weighbridge_id,
                    created_by, modified_by, is_approved, plant_code, plant_name, load_drum, batch_drum, source_ticket_no, source_plant)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if (!$insertStmt) {
                    throw new Exception('Row|' . $db->error);
                }
                $insertStmt->bind_param('ssssssssssssssssssssssssssssssssssssssssssssss', $transactionId, $transactionStatus, $weightType, $customerType, $transactionDate, $vehicleNo,
                    $supplierWeight, $poSupplyWeight, $orderWeight, $supplierWeightUom, $orderWeightUom, $customerCode, $customerName, $supplierCode, $supplierName, $productCode, $productName, $exDel, $rawMatCode, $rawMatName,
                    $purchaseOrder, $deliveryNo, $transporterCode, $transporterName, $remarks, $grossWeight, $grossDate, $tareWeight, $tareDate, $nettWeight, $reduceWeight, $finalWeight,
                    $isComplete, $isCancel, $manualWeight, $indicatorId, $weighbridge, $username, $username, $isApproved, $plantCode, $plantName, $loadDrum, $batchDrum, $sourceTicketNo, $sourcePlant);

                if (!$insertStmt->execute()) {
                    $insertError = $insertStmt->error;
                    $insertStmt->close();
                    if (stripos($insertError, 'uq_weight_source') !== false) {
                        throw new Exception('SourceTicketNo|Already imported');
                    }
                    throw new Exception('Row|' . $insertError);
                }
                $newId = $insertStmt->insert_id;
                $insertStmt->close();

                $misValue++;
                $counterUpdate = $db->prepare("UPDATE Plant SET $counterColumn=? WHERE plant_code=?");
                $counterUpdate->bind_param('ss', $misValue, $plantCode);
                if (!$counterUpdate->execute()) {
                    throw new Exception('Row|' . $counterUpdate->error);
                }
                $counterUpdate->close();

                // SO/PO balance, same rules as weight.php
                if ($transactionStatus === 'Purchase') {
                    if ($currentBalance <= 10000) {
                        $poSoStatus = 'Close';
                    }
                    else {
                        $poSoStatus = 'Open';
                    }
                    $prodRawId = $rawMatId;
                    $updateOrderStmt = $db->prepare("UPDATE Purchase_Order SET converted_balance=?, balance=?, status=? WHERE po_no=? AND raw_mat_code=? AND supplier_code=?");
                    $supCustCode = $supplierCode;
                    $conversionType = 'PO';
                }
                else {
                    if ($currentBalance <= 26) {
                        $poSoStatus = 'Close';
                    }
                    else {
                        $poSoStatus = 'Open';
                    }
                    $prodRawId = $productId;
                    $updateOrderStmt = $db->prepare("UPDATE Sales_Order SET converted_balance=?, balance=?, status=? WHERE order_no=? AND product_code=? AND customer_code=?");
                    $supCustCode = $customerCode;
                    $conversionType = 'SO';
                }

                $kgConversion = getKgConversion($prodRawId, $conversionType, $db);
                $convertedBalance = $currentBalance * (float) $kgConversion['rate'];
                $updateOrderStmt->bind_param('ssssss', $convertedBalance, $currentBalance, $poSoStatus, $purchaseOrder, $prodRawCode, $supCustCode);
                if (!$updateOrderStmt->execute()) {
                    throw new Exception('SOPONo|' . $updateOrderStmt->error);
                }
                $updateOrderStmt->close();

                $balanceStmt = $db->prepare("UPDATE Weight SET balance=? WHERE id=?");
                $balanceStmt->bind_param('si', $currentBalance, $newId);
                $balanceStmt->execute();
                $balanceStmt->close();

                // Stock, same as a normal insert
                $newWeight = $inventory->lockWeight($newId);
                if ($newWeight) {
                    $inventory->applyWeighing($newWeight, 1);
                }

                $db->commit();
                $saved[] = array("row" => $rowNo, "ticket" => $sourceTicketNo, "transaction_id" => $transactionId);
            }
            catch (Throwable $e) {
                $db->rollback();
                $parts = explode('|', $e->getMessage(), 2);
                if (count($parts) == 2) {
                    $errors[] = array("row" => $rowNo, "ticket" => $sourceTicketNo, "field" => $parts[0], "reason" => $parts[1]);
                }
                else {
                    $errors[] = array("row" => $rowNo, "ticket" => $sourceTicketNo, "field" => 'Row', "reason" => $e->getMessage());
                }
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    /* ---------------- Cancel ---------------- */

    /**
     * Status and completion of a weighing, so the controller can pick the cancel permission. Null when not found.
     */
    public function cancelInfo($id)
    {
        $info = null;
        if ($stmt = $this->db->prepare("SELECT transaction_status, is_complete FROM Weight WHERE id=?")) {
            $stmt->bind_param('s', $id);
            $stmt->execute();
            $info = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        return $info;
    }

    /**
     * Cancels a weighing: takes its stock back and recalculates the SO/PO balance, all in one transaction.
     * Returns ['status' => 'success'|'failed', 'message' => ...].
     */
    public function cancelWeight($id, $cancelId, $cancelReason, $userId)
    {
        $db = $this->db;
        $inventory = new InventoryService($db, $userId);
        $db->begin_transaction();

        try {
            $oldWeight = $inventory->lockWeight($id);
            if (!$oldWeight) {
                throw new Exception('Record not found');
            }
            $inventory->applyWeighing($oldWeight, -1);

            $cancelFlag = 'Y';
            $stmt = $db->prepare("UPDATE Weight SET is_complete=?, is_cancel=?, cancel_id=?, cancelled_reason=? WHERE id=?");
            if (!$stmt) {
                throw new Exception($db->error);
            }
            $stmt->bind_param('sssss', $cancelFlag, $cancelFlag, $cancelId, $cancelReason, $id);
            if (!$stmt->execute()) {
                $error = $stmt->error;
                $stmt->close();
                throw new Exception($error);
            }
            $stmt->close();

            // Only a record that had counted against its order changes the balance
            if ($oldWeight['is_complete'] == 'Y' && $oldWeight['is_cancel'] == 'N') {
                $this->recalcOrderBalance($oldWeight);
            }

            $db->commit();
        }
        catch (Throwable $e) {
            $db->rollback();
            return ['status' => 'failed', 'message' => $e->getMessage()];
        }

        return ['status' => 'success', 'message' => 'Deleted'];
    }

    /**
     * Puts an order's balance, converted balance and status back after one of its weighings is cancelled.
     * Same rules as weight.php: Purchase counts supplier_weight, Sales counts nett_weight1.
     */
    private function recalcOrderBalance(array $weight)
    {
        $db = $this->db;
        $purchaseOrder = $weight['purchase_order'];
        if ($weight['transaction_status'] == 'Purchase') {
            $orderStmt = $db->prepare("SELECT order_quantity FROM Purchase_Order WHERE po_no=? AND raw_mat_code=? AND supplier_code=? AND deleted='0' LIMIT 1 FOR UPDATE");
            $orderStmt->bind_param('sss', $purchaseOrder, $weight['raw_mat_code'], $weight['supplier_code']);
            $usedStmt = $db->prepare("SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND raw_mat_code=? AND raw_mat_name=? AND status='0' AND is_complete='Y' AND is_cancel='N'");
            $usedStmt->bind_param('sss', $purchaseOrder, $weight['raw_mat_code'], $weight['raw_mat_name']);
            $itemRow = $this->findOne($db, "SELECT id FROM Raw_Mat WHERE raw_mat_code=? LIMIT 1", $weight['raw_mat_code']);
            $closeLimit = 10000;
            $conversionType = 'PO';
        }
        else if ($weight['transaction_status'] == 'Sales') {
            $orderStmt = $db->prepare("SELECT order_quantity FROM Sales_Order WHERE order_no=? AND product_code=? AND customer_code=? AND deleted='0' LIMIT 1 FOR UPDATE");
            $orderStmt->bind_param('sss', $purchaseOrder, $weight['product_code'], $weight['customer_code']);
            $usedStmt = $db->prepare("SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND product_code=? AND product_name=? AND status='0' AND is_complete='Y' AND is_cancel='N'");
            $usedStmt->bind_param('sss', $purchaseOrder, $weight['product_code'], $weight['product_name']);
            $itemRow = $this->findOne($db, "SELECT id FROM Product WHERE product_code=? LIMIT 1", $weight['product_code']);
            $closeLimit = 26;
            $conversionType = 'SO';
        }
        else {
            return;
        }

        if ($purchaseOrder === null || $purchaseOrder === '') {
            return;
        }

        $orderStmt->execute();
        $orderRow = $orderStmt->get_result()->fetch_assoc();
        $orderStmt->close();
        if (!$orderRow) {
            $usedStmt->close();
            return;
        }

        $usedStmt->execute();
        $usedResult = $usedStmt->get_result();
        $usedWeight = 0;
        while ($usedRow = $usedResult->fetch_assoc()) {
            if ($usedRow['transaction_status'] == 'Purchase') {
                $usedWeight += (float) $usedRow['supplier_weight'];
            }
            else {
                $usedWeight += (float) $usedRow['nett_weight1'];
            }
        }
        $usedStmt->close();

        $balance = (float) $orderRow['order_quantity'] - $usedWeight;
        if ($balance <= $closeLimit) {
            $poSoStatus = 'Close';
        }
        else {
            $poSoStatus = 'Open';
        }

        $rate = 1;
        if ($itemRow) {
            $kgConversion = getKgConversion($itemRow['id'], $conversionType, $db);
            $rate = (float) $kgConversion['rate'];
        }
        $convertedBalance = $balance * $rate;

        if ($weight['transaction_status'] == 'Purchase') {
            $updateStmt = $db->prepare("UPDATE Purchase_Order SET converted_balance=?, balance=?, status=?, closed_date=IF(status='Close', NOW(), NULL) WHERE po_no=? AND raw_mat_code=? AND supplier_code=?");
            $updateStmt->bind_param('ssssss', $convertedBalance, $balance, $poSoStatus, $purchaseOrder, $weight['raw_mat_code'], $weight['supplier_code']);
        }
        else {
            $updateStmt = $db->prepare("UPDATE Sales_Order SET converted_balance=?, balance=?, status=?, closed_date=IF(status='Close', NOW(), NULL) WHERE order_no=? AND product_code=? AND customer_code=?");
            $updateStmt->bind_param('ssssss', $convertedBalance, $balance, $poSoStatus, $purchaseOrder, $weight['product_code'], $weight['customer_code']);
        }
        if (!$updateStmt->execute()) {
            $error = $updateStmt->error;
            $updateStmt->close();
            throw new Exception($error);
        }
        $updateStmt->close();
    }
}
