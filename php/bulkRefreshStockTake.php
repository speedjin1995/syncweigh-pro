<?php
/**
 * Bulk Refresh for Stock Take: one request recalculates and saves every stock
 * take in the range (max 1 month), oldest first so each record's previous
 * reading comes from the one already refreshed. Same maths as the Refresh
 * button in bitumen.php (StockTakeService, also behind calculateBitumen.php /
 * calculateLiquid.php / getPreviousStockTake.php). Incoming and the other sections stay as saved.
 * Stops at the first record that fails; records before it stay saved.
 */
session_start();
require_once "db_connect.php";
require_once "services/StockTakeService.php";
require_once "requires/permissions.php";

if (!isset($_SESSION['id'])) {
    echo json_encode(array("status" => "failed", "message" => "Unauthorized"));
    exit;
}

if (!hasModulePermission('Stock Management', 'Stock Take', ['bulk_refresh'])) {
    echo json_encode(array("status" => "failed", "message" => "You do not have permission to do this"));
    exit;
}

if (empty($_POST['fromDate']) || empty($_POST['toDate'])) {
    echo json_encode(array("status" => "failed", "message" => "Please select from and to date"));
    exit;
}

$fromDt = DateTime::createFromFormat('d-m-Y H:i', $_POST['fromDate']);
$toDt = DateTime::createFromFormat('d-m-Y H:i', $_POST['toDate']);
if ($fromDt === false || $toDt === false) {
    echo json_encode(array("status" => "failed", "message" => "Invalid from / to date"));
    exit;
}
if ($toDt < $fromDt) {
    echo json_encode(array("status" => "failed", "message" => "To date must be after from date"));
    exit;
}
$maxToDt = clone $fromDt;
$maxToDt->modify('+1 month');
if ($toDt > $maxToDt) {
    echo json_encode(array("status" => "failed", "message" => "Bulk refresh range cannot be more than 1 month"));
    exit;
}

$plant = trim($_POST['plant'] ?? '');
$batchDrum = trim($_POST['batchDrum'] ?? '');
$username = $_SESSION['username'] ?? '';

## Records in range: same plant rule as filterBitumen.php
$sql = "SELECT Bitumen.*, Plant.name AS plant_name FROM Bitumen LEFT JOIN Plant ON Bitumen.plant_id = Plant.id WHERE Bitumen.status = '0' AND Bitumen.declaration_datetime >= ? AND Bitumen.declaration_datetime <= ?";
$types = 'ss';
$params = array($fromDt->format('Y-m-d H:i:00'), $toDt->format('Y-m-d H:i:59'));

$allowedPlants = null;
if (!hasModulePermission('Stock Management', 'Stock Take', ['view_all_plants'])) {
    $allowedPlants = array_map('strval', (array) ($_SESSION['plant_id'] ?? []));
}

if ($plant !== '' && $plant !== '-') {
    if ($allowedPlants !== null && !in_array($plant, $allowedPlants, true)) {
        echo json_encode(array("status" => "failed", "message" => "You do not have permission to refresh this plant"));
        exit;
    }
    $sql .= " AND Bitumen.plant_id = ?";
    $types .= 's';
    $params[] = $plant;
}
else if ($allowedPlants !== null) {
    if (count($allowedPlants) === 0) {
        echo json_encode(array("status" => "success", "refreshed" => 0));
        exit;
    }
    $sql .= " AND Bitumen.plant_id IN (" . implode(',', array_fill(0, count($allowedPlants), '?')) . ")";
    foreach ($allowedPlants as $allowedPlant) {
        $types .= 's';
        $params[] = $allowedPlant;
    }
}

if ($batchDrum !== '' && $batchDrum !== '-') {
    $sql .= " AND Bitumen.batch_drum = ?";
    $types .= 's';
    $params[] = $batchDrum;
}
$sql .= " ORDER BY Bitumen.declaration_datetime ASC, Bitumen.id ASC";

if (!($stmt = $db->prepare($sql))) {
    echo json_encode(array("status" => "failed", "message" => "Something went wrong"));
    exit;
}
$stmt->bind_param($types, ...$params);
if (!$stmt->execute()) {
    $stmt->close();
    echo json_encode(array("status" => "failed", "message" => "Something went wrong"));
    exit;
}
$records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// shortcut: one request for up to a month of records; if Hostinger still times out, use a shorter range
@set_time_limit(0);

## Same raw material codes bitumen.php uses for the LFO / diesel rows
$lfoRawMatCode = bulkFindRawMatCode($db, 'LFFO001', '3003/002');
$dieselRawMatCode = bulkFindRawMatCode($db, 'DIE001', '3003/001');

$service = new StockTakeService($db);
$refreshed = 0;
foreach ($records as $record) {
    try {
        bulkRefreshRecord($db, $service, $record, $lfoRawMatCode, $dieselRawMatCode, $username);
    } catch (Throwable $e) {
        echo json_encode(array(
            "status" => "failed",
            "message" => "Stopped at " . $record['stock_take_no'] . " - " . ($record['plant_name'] ?? $record['plant_id']) . " / " . $record['batch_drum'] . " / " . date('d-m-Y H:i', strtotime($record['declaration_datetime'])) . " (" . $refreshed . " / " . count($records) . " refreshed): " . $e->getMessage()
        ));
        exit;
    }
    $refreshed++;
}

echo json_encode(array("status" => "success", "refreshed" => $refreshed));


/* =========================== Helpers =========================== */

function bulkRefreshRecord($db, $service, $record, $lfoRawMatCode, $dieselRawMatCode, $username)
{
    $plantId = $record['plant_id'];
    $batchDrum = $record['batch_drum'];

    // 60/70
    $sixtySeventy = bulkDecode($record['60/70']);
    $total = 0;
    foreach (bulkRowKeys($sixtySeventy) as $key) {
        $row = $sixtySeventy[$key];
        $asset = bulkGetAsset($db, $row['assetId'] ?? 0);
        $actualLevel = bulkActualLevel($row['bitumenStatus'] ?? '', $row['level'] ?? '', floatval($asset['height'] ?? 0) * 1000);
        $weight = 0;
        if ($actualLevel != 0 && (string) ($row['temperature'] ?? '') !== '') {
            $weight = $service->calculateBitumen($plantId, $batchDrum, $actualLevel, $row['temperature'], $row['assetId'] ?? 0)['observedMT'];
        }
        $sixtySeventy[$key]['actualLevel'] = bulkFixed($actualLevel, 2);
        $sixtySeventy[$key]['sixtyseventy'] = bulkFixed($weight, 2);
        $total += floatval($sixtySeventy[$key]['sixtyseventy']);
    }
    $sixtySeventy['totalSixtySeventy'] = bulkNullIfEmpty(bulkFixed($total, 2));

    // PG 76
    $pg76 = bulkDecode($record['pg76']);
    $total = 0;
    foreach (bulkRowKeys($pg76) as $key) {
        $row = $pg76[$key];
        $asset = bulkGetAsset($db, $row['pg76AssetId'] ?? 0);
        $actualLevel = bulkActualLevel($row['pg76Status'] ?? '', $row['pg76Level'] ?? '', floatval($asset['height'] ?? 0) * 1000);
        $weight = 0;
        if ($actualLevel != 0 && (string) ($row['pg76Temp'] ?? '') !== '') {
            $weight = $service->calculateBitumen($plantId, $batchDrum, $actualLevel, $row['pg76Temp'], $row['pg76AssetId'] ?? 0)['observedMT'];
        }
        $pg76[$key]['pg76ActualLevel'] = bulkFixed($actualLevel, 2);
        $pg76[$key]['pgSeventySix'] = bulkFixed($weight, 2);
        $total += floatval($pg76[$key]['pgSeventySix']);
    }
    $pg76['totalPg76'] = bulkNullIfEmpty(bulkFixed($total, 2));

    // Minute precision, like the d-m-Y H:i value the page sends
    $previous = $service->getPreviousStockTake($plantId, $batchDrum, date('Y-m-d H:i:00', strtotime($record['declaration_datetime'])));

    // LFO: incoming stays as typed by the user
    $lfo = bulkDecode($record['lfo']);
    $totalVolume = 0;
    $totalWeight = 0;
    foreach (bulkRowKeys($lfo) as $key) {
        $row = $lfo[$key];
        $asset = bulkGetAsset($db, $row['lfoAssetId'] ?? 0);
        $actualLevel = bulkActualLevel($row['lfoStatus'] ?? '', $row['lfoLevel'] ?? '', floatval($asset['height'] ?? 0));
        $lfo[$key]['lfoActualLevel'] = bulkFixed($actualLevel, 2);
        if ($actualLevel != 0) {
            $result = $service->calculateLiquid($lfoRawMatCode,floatval($asset['diameter'] ?? 0), floatval($asset['length'] ?? 0), $actualLevel, $plantId, $batchDrum);
            $lfo[$key]['lfoVolume'] = bulkFixed($result['volumeLitres'], 0);
            $lfo[$key]['lfoWeight'] = bulkFixed($result['volumeMt'], 2);
        }
        else {
            $lfo[$key]['lfoVolume'] = '0';
            $lfo[$key]['lfoWeight'] = '0.00';
        }
        $totalVolume += floatval($lfo[$key]['lfoVolume']);
        $totalWeight += floatval($lfo[$key]['lfoWeight']);
    }
    $previousLfo = bulkPreviousReading($previous['previous_lfo'] ?? null);
    $lfoUsage = floatval($previousLfo) + floatval($lfo['lfoIncoming'] ?? 0) - $totalVolume;
    $lfo['previousLfoReading'] = bulkNullIfEmpty($previousLfo);
    $lfo['totalLfoLitre'] = bulkNullIfEmpty(bulkFixed($totalVolume, 0));
    $lfo['totalLfo'] = bulkNullIfEmpty(bulkFixed($totalWeight, 2));
    $lfo['totalLfoUsage'] = bulkNullIfEmpty(bulkFixed($lfoUsage, 0));

    // Diesel: no level keeps the volume typed in by hand
    $diesel = bulkDecode($record['diesel']);
    $totalVolume = 0;
    foreach (bulkRowKeys($diesel) as $key) {
        $row = $diesel[$key];
        $asset = bulkGetAsset($db, $row['dieselAssetId'] ?? 0);
        $actualLevel = bulkActualLevel($row['dieselStatus'] ?? '', $row['dieselLevel'] ?? '', floatval($asset['height'] ?? 0));
        $diesel[$key]['dieselActualLevel'] = bulkFixed($actualLevel, 2);
        if ($actualLevel != 0) {
            $result = $service->calculateLiquid($dieselRawMatCode,floatval($asset['diameter'] ?? 0), floatval($asset['length'] ?? 0), $actualLevel, $plantId, $batchDrum);
            $diesel[$key]['dieselVolume'] = bulkFixed($result['volumeLitres'], 0);
            $diesel[$key]['dieselWeight'] = bulkFixed($result['volumeMt'], 2);
        }
        else {
            $diesel[$key]['dieselWeight'] = '0.00';
        }
        $totalVolume += floatval($diesel[$key]['dieselVolume'] ?? 0);
    }
    $previousDiesel = bulkPreviousReading($previous['previous_diesel'] ?? null);
    $dieselUsage = floatval($previousDiesel) + floatval($diesel['dieselIncoming'] ?? 0) - $totalVolume;
    $diesel['previousDieselReading'] = bulkNullIfEmpty($previousDiesel);
    $diesel['totalDiesel'] = bulkNullIfEmpty(bulkFixed($totalVolume, 0));
    $diesel['totalDieselUsage'] = bulkNullIfEmpty(bulkFixed($dieselUsage, 0));

    // Diesel production = diesel usage - transport usage
    $otherDiesel = bulkDecode($record['other_diesel']);
    $transport = 0;
    foreach (bulkRowKeys($otherDiesel) as $key) {
        $transport += floatval($otherDiesel[$key]['otherDieselUsage'] ?? 0);
    }
    $otherDiesel['otherDieselTotalTransportUsage'] = bulkNullIfEmpty(bulkFixed($transport, 2));
    $otherDiesel['totalDieselProduction'] = bulkNullIfEmpty(bulkFixed(floatval(bulkFixed($dieselUsage, 0)) - $transport, 2));

    $sixtySeventyData = json_encode($sixtySeventy, JSON_PRETTY_PRINT);
    $pg76Data = json_encode($pg76, JSON_PRETTY_PRINT);
    $lfoData = json_encode($lfo, JSON_PRETTY_PRINT);
    $dieselData = json_encode($diesel, JSON_PRETTY_PRINT);
    $otherDieselData = json_encode($otherDiesel, JSON_PRETTY_PRINT);
    $id = $record['id'];

    $db->begin_transaction();
    if (!($update_stmt = $db->prepare("UPDATE Bitumen SET `60/70`=?, `pg76`=?, `lfo`=?, `diesel`=?, `other_diesel`=?, modified_by=? WHERE id=? AND status='0'"))) {
        $db->rollback();
        throw new RuntimeException($db->error);
    }
    $update_stmt->bind_param('sssssss', $sixtySeventyData, $pg76Data, $lfoData, $dieselData, $otherDieselData, $username, $id);
    if (!$update_stmt->execute()) {
        $error = $update_stmt->error;
        $update_stmt->close();
        $db->rollback();
        throw new RuntimeException($error);
    }
    $update_stmt->close();
    $db->commit();
}

function bulkGetAsset($db, $assetId)
{
    static $assets = array();
    $assetId = intval($assetId);
    if (array_key_exists($assetId, $assets)) {
        return $assets[$assetId];
    }

    $asset = array();
    if ($stmt = $db->prepare("SELECT height, diameter, length FROM Assets WHERE id = ? LIMIT 1")) {
        $stmt->bind_param('i', $assetId);
        if ($stmt->execute()) {
            $asset = $stmt->get_result()->fetch_assoc() ?: array();
        }
        $stmt->close();
    }
    $assets[$assetId] = $asset;
    return $asset;
}

function bulkFindRawMatCode($db, $code1, $code2)
{
    $code = $code1;
    if ($stmt = $db->prepare("SELECT raw_mat_code FROM Raw_Mat WHERE raw_mat_code IN (?, ?) LIMIT 1")) {
        $stmt->bind_param('ss', $code1, $code2);
        if ($stmt->execute()) {
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                $code = $row['raw_mat_code'];
            }
        }
        $stmt->close();
    }
    return $code;
}

// Same as calculateActualLevel() in bitumen.php: Empty status measures the empty space
function bulkActualLevel($status, $level, $height)
{
    if ((string) $status === '' || (string) $level === '') {
        return 0;
    }
    if ($status === 'Empty') {
        return $height - floatval($level);
    }
    return floatval($level);
}

// Saved JSON section; tank rows are the integer keys
function bulkDecode($json)
{
    $data = json_decode((string) $json, true);
    if (!is_array($data)) {
        return array();
    }
    return $data;
}

function bulkRowKeys($section)
{
    $keys = array();
    foreach ($section as $key => $value) {
        if (is_int($key) && is_array($value)) {
            $keys[] = $key;
        }
    }
    return $keys;
}

// JS toFixed()
function bulkFixed($value, $decimals)
{
    return number_format(floatval($value), $decimals, '.', '');
}

// bitumen.php saves header fields with empty(): "" and "0" become null
function bulkNullIfEmpty($value)
{
    if ($value === '' || $value === '0' || $value === null) {
        return null;
    }
    return $value;
}

// JS: previous_lfo || '0.00'
function bulkPreviousReading($value)
{
    if ($value === null || $value === '' || $value === 0) {
        return '0.00';
    }
    return (string) $value;
}
?>
