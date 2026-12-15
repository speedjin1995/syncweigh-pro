<?php
require_once __DIR__ . '/../requires/permissions.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../services/WeightService.php';

use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * WeightController
 *
 * Handles every cross-plant weighing transfer request coming through php/modules/Weight/index.php.
 * The request's "action" (query string or POST field) picks the handler:
 *
 *   export     POST ids[] or filters[]   Complete records as transfer file rows (Export Weighing)
 *   template   GET          Blank transfer workbook with master data dropdowns (xlsx download)
 *   lists      POST         Code/name lists for the import preview dropdowns
 *   import     POST JSON    {plantCode, batchDrum, rows}; saves each row in its own transaction
 *   cancel     POST         id, cancelId, cancelReason; cancels a weighing, takes stock back, recalculates SO/PO balance
 *   orderLines POST ids[]   Open SO lines (or PO lines with type=PO) the ticked tickets can move to
 *   moveOrder  POST         ids[], lineId, mode=preview|apply, type=PO for GR; mass update SO/PO
 */
class WeightController
{
    const MODULE = 'Weighing';

    private $db;
    private $transfer;

    public function __construct($db)
    {
        $this->db = $db;
        $this->transfer = new WeightService($db);
    }

    public function handleRequest()
    {
        if (!isset($_SESSION['id'])) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Session expired, please login again']);
        }

        $action = $_GET['action'] ?? ($_POST['action'] ?? '');

        try {
            switch ($action) {
                case 'export':
                    $this->export();
                    break;
                case 'template':
                    $this->template();
                    break;
                case 'lists':
                    $this->lists();
                    break;
                case 'import':
                    $this->import();
                    break;
                case 'cancel':
                    $this->cancel();
                    break;
                case 'orderLines':
                    $this->orderLines();
                    break;
                case 'moveOrder':
                    $this->moveOrder();
                    break;
                default:
                    $this->jsonResponse(['status' => 'failed', 'message' => 'Invalid action']);
            }
        } catch (Throwable $e) {
            $this->jsonResponse(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /* ---------------- Actions ---------------- */

    private function export()
    {
        $this->requirePermission('export_weighing', 'You do not have permission to export weighing records');

        $ids = [];
        if (isset($_POST['ids']) && is_array($_POST['ids'])) {
            foreach ($_POST['ids'] as $rawId) {
                $intId = intval($rawId);
                if ($intId > 0) {
                    $ids[] = $intId;
                }
            }
        }

        $company = $_SESSION['company'] ?? '';

        if (count($ids) > 0) {
            $result = $this->transfer->exportRows($ids, $company);
        }
        else if (isset($_POST['filters']) && is_array($_POST['filters'])) {
            // Same scope rules as php/filterWeight.php
            $plants = null;
            if (!hasPermission(self::MODULE, ['view_all_plants'])) {
                $plants = [];
                if (isset($_SESSION['plant']) && is_array($_SESSION['plant'])) {
                    $plants = $_SESSION['plant'];
                }
            }
            $roles = $_SESSION['roles'] ?? '';
            $hideLocal = !in_array($roles, ['ADMIN', 'SADMIN', 'MANAGER'], true);
            $result = $this->transfer->exportRowsByFilter($_POST['filters'], $company, $plants, $hideLocal);
        }
        else {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please tick at least one record']);
        }
        if ($result === false) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Something went wrong when reading records']);
        }

        $this->jsonResponse(['status' => 'success', 'message' => $result['rows'], 'skipped' => $result['skipped']]);
    }

    private function template()
    {
        $this->requirePermission('import_weighing', 'You do not have permission to import weighing records');

        $spreadsheet = $this->transfer->buildTemplate();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Weighing_Transfer_Template.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    private function lists()
    {
        $this->requirePermission('import_weighing', 'You do not have permission to import weighing records');

        $this->jsonResponse(['status' => 'success', 'message' => $this->transfer->masterLists()]);
    }

    private function import()
    {
        $this->requirePermission('import_weighing', 'You do not have permission to import weighing records');

        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input) || empty($input['plantCode']) || empty($input['rows']) || !is_array($input['rows'])) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please choose a plant and preview the file first']);
        }

        // Plant this import goes into (must be one the user can see)
        $plantCode = trim($input['plantCode']);
        if (!hasPermission(self::MODULE, ['view_all_plants'])) {
            $userPlants = [];
            if (isset($_SESSION['plant']) && is_array($_SESSION['plant'])) {
                $userPlants = $_SESSION['plant'];
            }
            if (!in_array($plantCode, $userPlants, true)) {
                $this->jsonResponse(['status' => 'failed', 'message' => 'You cannot import into this plant']);
            }
        }

        $plantName = $this->plantName($plantCode);
        if ($plantName === null) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Plant not found']);
        }

        // Batch/Drum is picked once in the import modal and applies to every row
        $batchDrum = '';
        if (isset($input['batchDrum'])) {
            $batchDrum = trim($input['batchDrum']);
        }
        if ($batchDrum !== 'Batch' && $batchDrum !== 'Drum') {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please choose Batch or Drum']);
        }

        $result = $this->transfer->importRows(
            $plantCode,
            $plantName,
            $batchDrum,
            $input['rows'],
            $_SESSION['username'],
            $_SESSION['id'],
            hasPermission(self::MODULE, ['bypass_closed_order'])
        );

        $this->jsonResponse([
            'status' => 'success',
            'message' => count($result['saved']) . ' saved, ' . count($result['errors']) . ' failed',
            'saved' => $result['saved'],
            'errors' => $result['errors'],
        ]);
    }

    private function cancel()
    {
        if (!isset($_POST['id'], $_POST['cancelId'], $_POST['cancelReason'])) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please fill in all the fields']);
        }

        $id = trim($_POST['id']);
        $info = $this->transfer->cancelInfo($id);
        if (!$info) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Record not found']);
        }

        // Cancelling before and after weighing is complete are separate permissions
        $transactionKey = $info['transaction_status'];
        if ($transactionKey == 'Local') {
            $transactionKey = 'Public';
        }
        if ($info['is_complete'] == 'Y') {
            $cancelPerm = 'cancel_after_complete';
        }
        else {
            $cancelPerm = 'cancel_before_complete';
        }
        if (!hasModulePermission(self::MODULE, $transactionKey, [$cancelPerm])) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'You do not have permission to cancel this record']);
        }

        $result = $this->transfer->cancelWeight($id, trim($_POST['cancelId']), trim($_POST['cancelReason']), $_SESSION['id']);
        $this->jsonResponse($result);
    }

    private function orderLines()
    {
        $this->massUpdateIds();
        if ($this->isPurchaseMove()) {
            $lines = $this->transfer->purchaseLines();
        }
        else {
            $lines = $this->transfer->salesLines();
        }
        $this->jsonResponse(['status' => 'success', 'message' => $lines]);
    }

    private function moveOrder()
    {
        $ids = $this->massUpdateIds();
        $lineId = intval($_POST['lineId'] ?? 0);
        $mode = $_POST['mode'] ?? '';
        if ($lineId <= 0 || ($mode !== 'preview' && $mode !== 'apply')) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please choose an order']);
        }

        $allowedPlants = null;
        if (!hasModulePermission('Accounting', $this->massUpdateScreen(), ['view_all_plants'])) {
            $allowedPlants = (array) ($_SESSION['plant'] ?? []);
        }

        if ($this->isPurchaseMove()) {
            $result = $this->transfer->moveToPurchaseOrder($ids, $lineId, $mode === 'preview', $allowedPlants, $_SESSION['username'], $_SESSION['id']);
        }
        else {
            $result = $this->transfer->moveToSalesOrder($ids, $lineId, $mode === 'preview', $allowedPlants, $_SESSION['username'], $_SESSION['id']);
        }
        $this->jsonResponse($result);
    }

    /* ---------------- Helpers ---------------- */

    // type=PO comes from the GR screen (Update PO); anything else is the DO screen (Update SO)
    private function isPurchaseMove()
    {
        return ($_POST['type'] ?? '') === 'PO';
    }

    private function massUpdateScreen()
    {
        if ($this->isPurchaseMove()) {
            return 'Goods Received (GR)';
        }
        return 'Delivery Order (DO)';
    }

    // Permission check plus the ticked ids, shared by the two mass update actions
    private function massUpdateIds()
    {
        if ($this->isPurchaseMove()) {
            $permission = 'mass_update_po';
        }
        else {
            $permission = 'mass_update_so';
        }
        if (!hasModulePermission('Accounting', $this->massUpdateScreen(), [$permission])) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'You do not have permission to mass update orders']);
        }

        $ids = [];
        if (isset($_POST['ids']) && is_array($_POST['ids'])) {
            foreach ($_POST['ids'] as $rawId) {
                if (intval($rawId) > 0) {
                    $ids[] = intval($rawId);
                }
            }
        }
        if (count($ids) == 0) {
            $this->jsonResponse(['status' => 'failed', 'message' => 'Please tick at least one record']);
        }
        return $ids;
    }

    private function plantName($plantCode)
    {
        $plantName = null;
        if ($stmt = $this->db->prepare("SELECT name FROM Plant WHERE plant_code=? AND status='0' LIMIT 1")) {
            $stmt->bind_param('s', $plantCode);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $plantName = $row['name'];
            }
        }
        return $plantName;
    }

    private function requirePermission($permission, $message)
    {
        if (!hasPermission(self::MODULE, [$permission])) {
            $this->jsonResponse(['status' => 'failed', 'message' => $message]);
        }
    }

    private function jsonResponse($data)
    {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
