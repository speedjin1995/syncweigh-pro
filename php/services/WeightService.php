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
        'TransporterCode', 'SOPONo', 'DeliveryNo', 'ExDel', 'SupplierWeight', 'GrossWeight', 'GrossDate', 'TareWeight', 'TareDate', 'Remarks'];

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

    /* ---------------- Public ---------------- */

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
        $rows = $this->mapExportRows($stmt, $company);
        if ($rows === false) {
            return false;
        }

        return ['rows' => $rows, 'skipped' => count($ids) - count($rows)];
    }

    /**
     * Complete, non-cancelled records matching the weighing screen filter bar
     * (same conditions as php/filterWeight.php), as transfer file rows.
     * $plants: null = all plants, otherwise only these plant codes.
     */
    public function exportRowsByFilter(array $filters, $company, $plants, $hideLocal)
    {
        $where = "status='0' AND is_cancel='N' AND is_complete='Y'";
        $types = '';
        $params = [];

        $fromDate = $this->filterValue($filters, 'fromDate');
        if ($fromDate !== '') {
            $dateTime = DateTime::createFromFormat('d-m-Y', $fromDate);
            if ($dateTime) {
                $where .= " AND transaction_date >= ?";
                $types .= 's';
                $params[] = $dateTime->format('Y-m-d 00:00:00');
            }
        }

        $toDate = $this->filterValue($filters, 'toDate');
        if ($toDate !== '') {
            $dateTime = DateTime::createFromFormat('d-m-Y', $toDate);
            if ($dateTime) {
                $where .= " AND transaction_date <= ?";
                $types .= 's';
                $params[] = $dateTime->format('Y-m-d 23:59:59');
            }
        }

        // filter key => column (exact match)
        $exactFilters = [
            'status' => 'transaction_status',
            'customer' => 'customer_code',
            'invoice' => 'weight_type',
            'batch' => 'is_complete',
            'product' => 'product_code',
            'rawMaterial' => 'raw_mat_code',
            'plant' => 'plant_code',
            'soNo' => 'purchase_order',
            'poNo' => 'purchase_order',
            'batchDrum' => 'batch_drum',
        ];
        foreach ($exactFilters as $key => $column) {
            $value = $this->filterValue($filters, $key);
            if ($value !== '') {
                $where .= " AND $column = ?";
                $types .= 's';
                $params[] = $value;
            }
        }

        $vehicle = $this->filterValue($filters, 'vehicle');
        if ($vehicle !== '') {
            $where .= " AND lorry_plate_no1 LIKE ?";
            $types .= 's';
            $params[] = '%' . $vehicle . '%';
        }

        if ($hideLocal) {
            $where .= " AND transaction_status != 'Local'";
        }

        if ($plants !== null) {
            if (count($plants) == 0) {
                return ['rows' => [], 'skipped' => 0];
            }
            $where .= " AND plant_code IN (" . implode(',', array_fill(0, count($plants), '?')) . ")";
            foreach ($plants as $plant) {
                $types .= 's';
                $params[] = $plant;
            }
        }

        $stmt = $this->db->prepare("SELECT * FROM Weight WHERE $where ORDER BY transaction_date ASC");
        if (!$stmt) {
            return false;
        }
        if (count($params) > 0) {
            $stmt->bind_param($types, ...$params);
        }
        $rows = $this->mapExportRows($stmt, $company);
        if ($rows === false) {
            return false;
        }

        return ['rows' => $rows, 'skipped' => 0];
    }

    // Filter bar sends '' or '-' for "not set"
    private function filterValue(array $filters, $key)
    {
        if (!isset($filters[$key]) || !is_string($filters[$key])) {
            return '';
        }
        $value = trim($filters[$key]);
        if ($value === '-') {
            return '';
        }
        return $value;
    }

    /**
     * Runs a prepared Weight query and maps each row to a transfer file row.
     * Closes the statement; returns false when execute fails.
     */
    private function mapExportRows($stmt, $company)
    {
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

            // Sales takes order weight from the SO on import, so only Purchase exports a supplier weight
            $supplierWeight = '';
            if ($row['transaction_status'] == 'Purchase') {
                $supplierWeight = $row['supplier_weight'];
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
                'SupplierWeight' => $supplierWeight,
                'GrossWeight' => $row['gross_weight1'],
                'GrossDate' => $row['gross_weight1_date'],
                'TareWeight' => $row['tare_weight1'],
                'TareDate' => $row['tare_weight1_date'],
                'Remarks' => $row['remarks'],
            ];
        }
        $stmt->close();

        return $rows;
    }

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
            $supplierWeightIn = $this->cellValue($row, 'SupplierWeight');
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
                $errors[] = $this->rowError($rowNo, $sourceTicketNo, $rowField, $rowError);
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
                $customerRow = $this->findOne("SELECT name FROM Customer WHERE customer_code=? AND status='0' LIMIT 1", $customerCode);
                $productRow = $this->findOne("SELECT id, name FROM Product WHERE product_code=? AND status='0' LIMIT 1", $productCode);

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
                $supplierRow = $this->findOne("SELECT name FROM Supplier WHERE supplier_code=? AND status='0' LIMIT 1", $supplierCode);
                $rawMatRow = $this->findOne("SELECT id, name FROM Raw_Mat WHERE raw_mat_code=? AND status='0' LIMIT 1", $rawMatCode);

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
            
            if ($rowError === null && $transporterCode !== '') {
                $transporterRow = $this->findOne("SELECT name FROM Transporter WHERE transporter_code=? AND status='0' LIMIT 1", $transporterCode);
                if (!$transporterRow) {
                    $rowField = 'TransporterCode';
                    $rowError = 'Transporter code "' . $transporterCode . '" not found';
                }
                else {
                    $transporterName = $transporterRow['name'];
                }
            }

            if ($rowError !== null) {
                $errors[] = $this->rowError($rowNo, $sourceTicketNo, $rowField, $rowError);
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
                    $orderWeight = $orderRow['order_quantity'];
                    $thisWeight = $nettWeight;
                    $supplierWeight = null;
                    $prodRawCode = $productCode;
                    $prodRawName = $productName;
                    $prodRawId = $productId;
                    $supCustCode = $customerCode;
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
                    $prodRawId = $rawMatId;
                    $supCustCode = $supplierCode;
                }

                $usedWeight = $this->usedWeight($transactionStatus, $purchaseOrder, $prodRawCode, $prodRawName, $supCustCode);
                $currentBalance = $orderQuantity - ($usedWeight + $thisWeight);
                if ($currentBalance < 0) {
                    throw new Exception('SOPONo|Over the SO/PO quantity: balance before this ticket is ' . ($orderQuantity - $usedWeight) . ', ticket is ' . $thisWeight);
                }

                // Ticket number from this plant's own series (row locked so parallel saves do not share a number)
                $prefix = '';
                $prefixRow = $this->findOne("SELECT prefix FROM status WHERE status=? LIMIT 1", $transactionStatus);
                if ($prefixRow) {
                    $prefix = $prefixRow['prefix'];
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
                $uomRate = $this->kgRate($transactionStatus, $prodRawId);
                $supplierWeightUom = null;
                $orderWeightUom = null;
                if ($transactionStatus === 'Sales') {
                    $orderWeightUom = (float) $orderWeight * $uomRate;
                }
                else {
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

                $this->saveOrderBalance($transactionStatus, $purchaseOrder, $prodRawCode, $supCustCode, $currentBalance, $uomRate);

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
                    $errors[] = $this->rowError($rowNo, $sourceTicketNo, $parts[0], $parts[1]);
                }
                else {
                    $errors[] = $this->rowError($rowNo, $sourceTicketNo, 'Row', $e->getMessage());
                }
            }
        }

        return ['saved' => $saved, 'errors' => $errors];
    }

    /**
     * Status and completion of a weighing, so the controller can pick the cancel permission. Null when not found.
     */
    public function cancelInfo($id)
    {
        return $this->findOne("SELECT transaction_status, is_complete FROM Weight WHERE id=?", $id);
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

            $stmt = $db->prepare("UPDATE Weight SET is_complete='Y', is_cancel='Y', cancel_id=?, cancelled_reason=? WHERE id=?");
            if (!$stmt) {
                throw new Exception($db->error);
            }
            $stmt->bind_param('sss', $cancelId, $cancelReason, $id);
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
     * Open sales order lines tickets can move to; any plant, like the weighing screen.
     */
    public function salesLines()
    {
        $sql = "SELECT id, order_no, plant_code, plant_name, batch_drum, customer_code, customer_name, product_code, product_name, balance, status FROM Sales_Order WHERE deleted='0' AND status='Open' ORDER BY order_no";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->execute();
        $lines = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $lines;
    }

    /**
     * Moves complete Sales tickets to one SO line, oldest first. Tickets that fail a check are skipped;
     * a database error undoes the whole batch. $dryRun runs the same checks and rolls back (stock untouched).
     * $allowedPlants = null means every plant.
     */
    public function moveToSalesOrder(array $ids, $lineId, $dryRun, $allowedPlants, $username, $userId)
    {
        $db = $this->db;
        $inventory = new InventoryService($db, $userId);
        $db->begin_transaction();

        try {
            $lineStmt = $db->prepare("SELECT * FROM Sales_Order WHERE id=? AND deleted='0' FOR UPDATE");
            if (!$lineStmt) {
                throw new Exception($db->error);
            }
            $lineStmt->bind_param('i', $lineId);
            $lineStmt->execute();
            $line = $lineStmt->get_result()->fetch_assoc();
            $lineStmt->close();
            if (!$line) {
                throw new Exception('Sales order not found');
            }

            $customer = $this->findOne("SELECT name FROM Customer WHERE customer_code=? AND status='0' LIMIT 1", $line['customer_code']);
            $product = $this->findOne("SELECT id, name, description FROM Product WHERE product_code=? AND status='0' LIMIT 1", $line['product_code']);
            if (!$customer || !$product) {
                throw new Exception('The customer or product of this sales order is not active');
            }

            $orderNo = $line['order_no'];
            $orderQuantity = (float) $line['order_quantity'];
            $rate = $this->kgRate('Sales', $product['id']);
            $isClosed = ($line['status'] == 'Close' || $line['status'] == 'Closed');
            $balanceBefore = $orderQuantity - $this->usedWeight('Sales', $orderNo, $line['product_code'], $product['name'], $line['customer_code']);
            $balance = $balanceBefore;

            // Lock and read every ticket first so they can be processed oldest first
            $tickets = [];
            foreach (array_unique($ids) as $id) {
                $ticket = $inventory->lockWeight($id);
                if ($ticket) {
                    $tickets[] = $ticket;
                }
            }
            usort($tickets, function ($a, $b) {
                return [$a['transaction_date'], (int) $a['id']] <=> [$b['transaction_date'], (int) $b['id']];
            });

            $results = [];
            $moved = 0;
            foreach ($tickets as $old) {
                $weight = (float) $old['nett_weight1'];
                $sameUsage = $old['purchase_order'] === $orderNo && $old['product_code'] === $line['product_code'] && $old['product_name'] === $product['name'] && $old['customer_code'] === $line['customer_code'];
                if ($sameUsage) {
                    $extra = 0;
                }
                else {
                    $extra = $weight;
                }

                $reason = '';
                if ($old['transaction_status'] !== 'Sales' || $old['status'] != '0' || $old['is_complete'] !== 'Y' || $old['is_cancel'] === 'Y') {
                    $reason = 'Not a completed sales ticket';
                }
                else if ($allowedPlants !== null && !in_array($old['plant_code'], $allowedPlants)) {
                    $reason = 'No access to this plant';
                }
                else if ($old['synced'] === 'Y') {
                    $reason = 'Already posted';
                }
                else if ($sameUsage) {
                    $reason = 'Already on this sales order';
                }
                else if ($isClosed) {
                    $reason = 'Sales order is closed';
                }
                else if ($this->isSalesOrderClosed($old['purchase_order'], $old['product_code'], $old['customer_code'])) {
                    $reason = 'Current sales order is closed';
                }
                else if ($balance - $extra < 0) {
                    $reason = 'Over order quantity (balance left ' . round($balance / 1000, 2) . ' MT)';
                }

                $changes = [];
                if ($old['customer_code'] !== $line['customer_code']) {
                    $changes[] = 'Customer: ' . $old['customer_name'] . ' -> ' . $customer['name'];
                }
                if ($old['product_code'] !== $line['product_code']) {
                    $changes[] = 'Product: ' . $old['product_name'] . ' -> ' . $product['name'];
                }
                // Ticket follows the SO's batch/drum so stock moves to the right bucket; SO without one keeps the ticket's
                $batchDrum = $old['batch_drum'];
                if (!empty($line['batch_drum'])) {
                    $batchDrum = $line['batch_drum'];
                }
                if ($batchDrum !== $old['batch_drum']) {
                    $changes[] = 'Batch/Drum: ' . $old['batch_drum'] . ' -> ' . $batchDrum;
                }

                $result = ['id' => $old['id'], 'ticket' => $old['transaction_id'], 'weight' => $weight, 'result' => 'fail', 'reason' => $reason, 'changes' => $changes];
                if ($reason !== '') {
                    $results[] = $result;
                    continue;
                }

                $balance -= $extra;
                if (!$dryRun) {
                    $inventory->applyWeighing($old, -1);
                }

                $description = $old['product_description'];
                if ($old['product_code'] !== $line['product_code']) {
                    $description = $product['description'];
                }
                $orderWeightUom = $orderQuantity * $rate;
                $update = $db->prepare("UPDATE Weight SET purchase_order=?, customer_code=?, customer_name=?, product_code=?, product_name=?, product_description=?, order_weight=?, order_weight_uom=?, balance=?, batch_drum=?, is_edit='Y', edit_reason='Mass update SO', modified_by=? WHERE id=?");
                if (!$update) {
                    throw new Exception($db->error);
                }
                $update->bind_param('sssssssssssi', $orderNo, $line['customer_code'], $customer['name'], $line['product_code'], $product['name'], $description,
                    $line['order_quantity'], $orderWeightUom, $balance, $batchDrum, $username, $old['id']);
                if (!$update->execute()) {
                    throw new Exception($update->error);
                }
                $update->close();

                if (!$dryRun) {
                    $inventory->applyWeighing($inventory->lockWeight($old['id']), 1);
                }
                $this->saveOrderBalance('Sales', $orderNo, $line['product_code'], $line['customer_code'], $balance, $rate);
                // Gives the old order its weight back; does nothing for "Pending SO verification"
                $this->recalcOrderBalance($old);

                if (count($changes) > 0) {
                    $result['result'] = 'change';
                }
                else {
                    $result['result'] = 'ok';
                }
                $results[] = $result;
                $moved++;
            }

            if ($dryRun) {
                $db->rollback();
            }
            else if (!$db->commit()) {
                throw new Exception($db->error);
            }
        }
        catch (Throwable $e) {
            $db->rollback();
            return ['status' => 'failed', 'message' => $e->getMessage()];
        }

        return ['status' => 'success', 'orderNo' => $orderNo, 'results' => $results, 'moved' => $moved, 'failed' => count($results) - $moved,
            'balanceBefore' => $balanceBefore, 'balanceAfter' => $balance];
    }

    /**
     * Open purchase order lines tickets can move to; any plant, like the weighing screen.
     */
    public function purchaseLines()
    {
        $sql = "SELECT id, po_no AS order_no, plant_code, plant_name, batch_drum, supplier_code, supplier_name, raw_mat_code, raw_mat_name, balance, status FROM Purchase_Order WHERE deleted='0' AND status='Open' ORDER BY po_no";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->execute();
        $lines = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $lines;
    }

    /**
     * Purchase twin of moveToSalesOrder: moves complete Purchase tickets to one PO line.
     * PO balance counts supplier_weight, like weight.php.
     */
    public function moveToPurchaseOrder(array $ids, $lineId, $dryRun, $allowedPlants, $username, $userId)
    {
        $db = $this->db;
        $inventory = new InventoryService($db, $userId);
        $db->begin_transaction();

        try {
            $lineStmt = $db->prepare("SELECT * FROM Purchase_Order WHERE id=? AND deleted='0' FOR UPDATE");
            if (!$lineStmt) {
                throw new Exception($db->error);
            }
            $lineStmt->bind_param('i', $lineId);
            $lineStmt->execute();
            $line = $lineStmt->get_result()->fetch_assoc();
            $lineStmt->close();
            if (!$line) {
                throw new Exception('Purchase order not found');
            }

            $supplier = $this->findOne("SELECT name FROM Supplier WHERE supplier_code=? AND status='0' LIMIT 1", $line['supplier_code']);
            $rawMat = $this->findOne("SELECT id, name FROM Raw_Mat WHERE raw_mat_code=? AND status='0' LIMIT 1", $line['raw_mat_code']);
            if (!$supplier || !$rawMat) {
                throw new Exception('The supplier or raw material of this purchase order is not active');
            }

            $orderNo = $line['po_no'];
            $orderQuantity = (float) $line['order_quantity'];
            $rate = $this->kgRate('Purchase', $rawMat['id']);
            $isClosed = ($line['status'] == 'Close' || $line['status'] == 'Closed');
            $balanceBefore = $orderQuantity - $this->usedWeight('Purchase', $orderNo, $line['raw_mat_code'], $rawMat['name'], $line['supplier_code']);
            $balance = $balanceBefore;

            // Lock and read every ticket first so they can be processed oldest first
            $tickets = [];
            foreach (array_unique($ids) as $id) {
                $ticket = $inventory->lockWeight($id);
                if ($ticket) {
                    $tickets[] = $ticket;
                }
            }
            usort($tickets, function ($a, $b) {
                return [$a['transaction_date'], (int) $a['id']] <=> [$b['transaction_date'], (int) $b['id']];
            });

            $results = [];
            $moved = 0;
            foreach ($tickets as $old) {
                $weight = (float) $old['supplier_weight'];
                $sameUsage = $old['purchase_order'] === $orderNo && $old['raw_mat_code'] === $line['raw_mat_code'] && $old['raw_mat_name'] === $rawMat['name'] && $old['supplier_code'] === $line['supplier_code'];
                if ($sameUsage) {
                    $extra = 0;
                }
                else {
                    $extra = $weight;
                }

                $reason = '';
                if ($old['transaction_status'] !== 'Purchase' || $old['status'] != '0' || $old['is_complete'] !== 'Y' || $old['is_cancel'] === 'Y') {
                    $reason = 'Not a completed purchase ticket';
                }
                else if ($allowedPlants !== null && !in_array($old['plant_code'], $allowedPlants)) {
                    $reason = 'No access to this plant';
                }
                else if ($old['synced'] === 'Y') {
                    $reason = 'Already posted';
                }
                else if ($sameUsage) {
                    $reason = 'Already on this purchase order';
                }
                else if ($isClosed) {
                    $reason = 'Purchase order is closed';
                }
                else if ($this->isPurchaseOrderClosed($old['purchase_order'], $old['raw_mat_code'], $old['supplier_code'])) {
                    $reason = 'Current purchase order is closed';
                }
                else if ($balance - $extra < 0) {
                    $reason = 'Over order quantity (balance left ' . round($balance / 1000, 2) . ' MT)';
                }

                $changes = [];
                if ($old['supplier_code'] !== $line['supplier_code']) {
                    $changes[] = 'Supplier: ' . $old['supplier_name'] . ' -> ' . $supplier['name'];
                }
                if ($old['raw_mat_code'] !== $line['raw_mat_code']) {
                    $changes[] = 'Raw Material: ' . $old['raw_mat_name'] . ' -> ' . $rawMat['name'];
                }
                // Ticket follows the PO's batch/drum so stock moves to the right bucket; PO without one keeps the ticket's
                $batchDrum = $old['batch_drum'];
                if (!empty($line['batch_drum'])) {
                    $batchDrum = $line['batch_drum'];
                }
                if ($batchDrum !== $old['batch_drum']) {
                    $changes[] = 'Batch/Drum: ' . $old['batch_drum'] . ' -> ' . $batchDrum;
                }

                $result = ['id' => $old['id'], 'ticket' => $old['transaction_id'], 'weight' => $weight, 'result' => 'fail', 'reason' => $reason, 'changes' => $changes];
                if ($reason !== '') {
                    $results[] = $result;
                    continue;
                }

                $balance -= $extra;
                if (!$dryRun) {
                    $inventory->applyWeighing($old, -1);
                }

                // Supplier weight in the raw material's unit changes only with the raw material
                $supplierWeightUom = $old['supplier_weight_uom'];
                if ($old['raw_mat_code'] !== $line['raw_mat_code']) {
                    $supplierWeightUom = $weight * $rate;
                }
                $update = $db->prepare("UPDATE Weight SET purchase_order=?, supplier_code=?, supplier_name=?, raw_mat_code=?, raw_mat_name=?, supplier_weight_uom=?, po_supply_weight=?, balance=?, batch_drum=?, is_edit='Y', edit_reason='Mass update PO', modified_by=? WHERE id=?");
                if (!$update) {
                    throw new Exception($db->error);
                }
                $update->bind_param('ssssssssssi', $orderNo, $line['supplier_code'], $supplier['name'], $line['raw_mat_code'], $rawMat['name'],
                    $supplierWeightUom, $line['order_quantity'], $balance, $batchDrum, $username, $old['id']);
                if (!$update->execute()) {
                    throw new Exception($update->error);
                }
                $update->close();

                if (!$dryRun) {
                    $inventory->applyWeighing($inventory->lockWeight($old['id']), 1);
                }
                $this->saveOrderBalance('Purchase', $orderNo, $line['raw_mat_code'], $line['supplier_code'], $balance, $rate);
                // Gives the old order its weight back; does nothing for "Pending PO verification"
                $this->recalcOrderBalance($old);

                if (count($changes) > 0) {
                    $result['result'] = 'change';
                }
                else {
                    $result['result'] = 'ok';
                }
                $results[] = $result;
                $moved++;
            }

            if ($dryRun) {
                $db->rollback();
            }
            else if (!$db->commit()) {
                throw new Exception($db->error);
            }
        }
        catch (Throwable $e) {
            $db->rollback();
            return ['status' => 'failed', 'message' => $e->getMessage()];
        }

        return ['status' => 'success', 'orderNo' => $orderNo, 'results' => $results, 'moved' => $moved, 'failed' => count($results) - $moved,
            'balanceBefore' => $balanceBefore, 'balanceAfter' => $balance];
    }

    /* ---------------- Private ---------------- */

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

    // Update SO never touches a closed SO, so a ticket on one cannot move out either
    private function isSalesOrderClosed($orderNo, $productCode, $customerCode)
    {
        $stmt = $this->db->prepare("SELECT status FROM Sales_Order WHERE order_no=? AND product_code=? AND customer_code=? AND deleted='0' LIMIT 1");
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->bind_param('sss', $orderNo, $productCode, $customerCode);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception($error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            return false;
        }
        return $row['status'] == 'Close' || $row['status'] == 'Closed';
    }

    // Update PO never touches a closed PO, so a ticket on one cannot move out either
    private function isPurchaseOrderClosed($poNo, $rawMatCode, $supplierCode)
    {
        $stmt = $this->db->prepare("SELECT status FROM Purchase_Order WHERE po_no=? AND raw_mat_code=? AND supplier_code=? AND deleted='0' LIMIT 1");
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->bind_param('sss', $poNo, $rawMatCode, $supplierCode);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception($error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            return false;
        }
        return $row['status'] == 'Close' || $row['status'] == 'Closed';
    }

    // Returns the first row of a one-param lookup, or null
    private function findOne($sql, $value)
    {
        $found = null;
        if ($stmt = $this->db->prepare($sql)) {
            $stmt->bind_param('s', $value);
            $stmt->execute();
            $found = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        return $found ? $found : null;
    }

    private function rowError($rowNo, $ticket, $field, $reason)
    {
        return array("row" => $rowNo, "ticket" => $ticket, "field" => $field, "reason" => $reason);
    }

    // KG rate of a raw material (Purchase) or product (Sales); see getKgConversion in lookup.php
    private function kgRate($transactionStatus, $prodRawId)
    {
        if ($transactionStatus === 'Purchase') {
            $type = 'PO';
        }
        else {
            $type = 'SO';
        }
        return (float) getKgConversion($prodRawId, $type, $this->db)['rate'];
    }

    // Weight already counted against an order: active complete rows, Purchase counts supplier_weight, others nett_weight1
    private function usedWeight($transactionStatus, $purchaseOrder, $prodRawCode, $prodRawName, $supCustCode)
    {
        if ($transactionStatus === 'Purchase') {
            $sql = "SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND raw_mat_code=? AND raw_mat_name=? AND supplier_code=? AND status='0' AND is_complete='Y' AND is_cancel='N'";
        }
        else {
            $sql = "SELECT transaction_status, supplier_weight, nett_weight1 FROM Weight WHERE purchase_order=? AND product_code=? AND product_name=? AND customer_code=? AND status='0' AND is_complete='Y' AND is_cancel='N'";
        }

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->bind_param('ssss', $purchaseOrder, $prodRawCode, $prodRawName, $supCustCode);
        $stmt->execute();
        $result = $stmt->get_result();
        $usedWeight = 0;
        while ($row = $result->fetch_assoc()) {
            if ($row['transaction_status'] == 'Purchase') {
                $usedWeight += (float) $row['supplier_weight'];
            }
            else {
                $usedWeight += (float) $row['nett_weight1'];
            }
        }
        $stmt->close();
        return $usedWeight;
    }

    // Writes an order's balance, converted balance and Open/Close status, same rules as weight.php
    private function saveOrderBalance($transactionStatus, $purchaseOrder, $prodRawCode, $supCustCode, $balance, $rate)
    {
        if ($transactionStatus === 'Purchase') {
            $closeLimit = 10000;
            $sql = "UPDATE Purchase_Order SET converted_balance=?, balance=?, status=?, closed_date=IF(status='Close', NOW(), NULL) WHERE po_no=? AND raw_mat_code=? AND supplier_code=?";
        }
        else {
            $closeLimit = 26;
            $sql = "UPDATE Sales_Order SET converted_balance=?, balance=?, status=?, closed_date=IF(status='Close', NOW(), NULL) WHERE order_no=? AND product_code=? AND customer_code=?";
        }

        if ($balance <= $closeLimit) {
            $poSoStatus = 'Close';
        }
        else {
            $poSoStatus = 'Open';
        }
        $convertedBalance = $balance * $rate;

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }
        $stmt->bind_param('ssssss', $convertedBalance, $balance, $poSoStatus, $purchaseOrder, $prodRawCode, $supCustCode);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception($error);
        }
        $stmt->close();
    }

    /**
     * Puts an order's balance, converted balance and status back after one of its weighings is cancelled.
     */
    private function recalcOrderBalance(array $weight)
    {
        $purchaseOrder = $weight['purchase_order'];
        $transactionStatus = $weight['transaction_status'];
        if ($purchaseOrder === null || $purchaseOrder === '') {
            return;
        }

        if ($transactionStatus == 'Purchase') {
            $prodRawCode = $weight['raw_mat_code'];
            $prodRawName = $weight['raw_mat_name'];
            $supCustCode = $weight['supplier_code'];
            $orderSql = "SELECT order_quantity FROM Purchase_Order WHERE po_no=? AND raw_mat_code=? AND supplier_code=? AND deleted='0' LIMIT 1 FOR UPDATE";
            $itemSql = "SELECT id FROM Raw_Mat WHERE raw_mat_code=? LIMIT 1";
        }
        else if ($transactionStatus == 'Sales') {
            $prodRawCode = $weight['product_code'];
            $prodRawName = $weight['product_name'];
            $supCustCode = $weight['customer_code'];
            $orderSql = "SELECT order_quantity FROM Sales_Order WHERE order_no=? AND product_code=? AND customer_code=? AND deleted='0' LIMIT 1 FOR UPDATE";
            $itemSql = "SELECT id FROM Product WHERE product_code=? LIMIT 1";
        }
        else {
            return;
        }

        $orderStmt = $this->db->prepare($orderSql);
        if (!$orderStmt) {
            throw new Exception($this->db->error);
        }
        $orderStmt->bind_param('sss', $purchaseOrder, $prodRawCode, $supCustCode);
        $orderStmt->execute();
        $orderRow = $orderStmt->get_result()->fetch_assoc();
        $orderStmt->close();
        if (!$orderRow) {
            return;
        }

        $balance = (float) $orderRow['order_quantity'] - $this->usedWeight($transactionStatus, $purchaseOrder, $prodRawCode, $prodRawName, $supCustCode);

        $rate = 1;
        $itemRow = $this->findOne($itemSql, $prodRawCode);
        if ($itemRow) {
            $rate = $this->kgRate($transactionStatus, $itemRow['id']);
        }

        $this->saveOrderBalance($transactionStatus, $purchaseOrder, $prodRawCode, $supCustCode, $balance, $rate);
    }
}
