<?php
session_start();

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    exit('Session expired, please login again');
}

require_once 'db_connect.php';
require_once 'requires/permissions.php';
require_once 'requires/lookup.php';

if (!hasModulePermission('Stock Management', 'Stock Take', ['print'])) {
    http_response_code(403);
    exit('You do not have permission to print this record');
}

$id = $_GET['id'] ?? '';
$stmt = $db->prepare("SELECT * FROM Bitumen WHERE id = ?");
$stmt->bind_param('s', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    http_response_code(404);
    exit('Record not found');
}

if (!hasModulePermission('Stock Management', 'Stock Take', ['view_all_plants'])
    && !in_array($row['plant_code'], (array) ($_SESSION['plant'] ?? []))) {
    http_response_code(403);
    exit('You do not have permission to print this record');
}

$company = $db->query("SELECT * FROM Company WHERE id = 1")->fetch_assoc();
$plant = searchPlantById($row['plant_id'], $db);
$plantName = $plant['name'] ?? $row['plant_code'];

// The first four entries are fixed products, each with its own key suffix
$saved = json_decode($row['fibre'] ?? '', true) ?: [];
$fixed = ['Mr6' => 'MR6', 'Rpf' => 'RPF', 'Nova' => 'Nova Fiber', 'Forta' => 'Forta Fiber'];
$items = [];
foreach (array_keys($fixed) as $i => $key) {
    $items[] = [
        $saved[$i]["fibreName$key"] ?? $fixed[$key],
        $saved[$i]["fibreType$key"] ?? 0,
        $saved[$i]["fibreBags$key"] ?? 0,
    ];
}
foreach (array_slice($saved, 4) as $item) {
    $items[] = [$item['fibreName'] ?? '', $item['fibreType'] ?? 0, $item['fibreBags'] ?? 0];
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fiber &amp; Additive Stock</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; color: #000; max-width: 186mm; margin: 0 auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px; text-align: center; font-weight: normal; }
        tr { break-inside: avoid; }
        .header { display: flex; align-items: center; gap: 6mm; }
        .header img { width: 24mm; }
        .header th { font-weight: bold; }
        .date { display: flex; justify-content: space-between; margin: 5mm 0 1mm; }
        .items td { height: 13mm; }
        .sign td { width: 50%; height: 34mm; text-align: left; vertical-align: top; border-top: 0; }
        .sign td:first-child { border-right: 0; }
        .sign td:last-child { border-left: 0; }
        .sign p { margin: 12mm 0 0; }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <img src="../assets/images/eastrock_logo.jpg" alt="East Rock">
        <table>
            <tr>
                <th><?=e($company['name'])?><br><?=e($company['company_reg_no'])?></th>
                <th style="width: 25%">PLANT:</th>
            </tr>
            <tr>
                <th>FIBER &amp; ADDITIVE STOCK</th>
                <th><?=e(strtoupper($plantName))?></th>
            </tr>
        </table>
    </div>
    <div class="date">
        <span>DATE : <?=$row['declaration_datetime'] ? date('d/m/Y', strtotime($row['declaration_datetime'])) : ''?></span>
        <span>BATCH/DRUM : <?=e(strtoupper($row['batch_drum'] ?? ''))?></span>
    </div>
    <table class="items">
        <thead>
            <tr>
                <th style="width: 20%">PRODUCT</th>
                <th style="width: 13%">TYPE: BAGS/KG</th>
                <th style="width: 13%">NO OF BAGS / KG</th>
                <th>SUPPLIER</th>
                <th style="width: 13%">INCOMING</th>
                <th style="width: 15%">NO DO</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as [$name, $type, $bags]) {
                // No bag size means the stock is loose and the quantity is already in KG
                $isLoose = (float) $type == 0 && (float) $bags > 0; ?>
                <tr>
                    <td><?=e(strtoupper(trim($name)))?></td>
                    <td><?=(float) $type == 0 ? '' : e($type)?></td>
                    <td><?=e($bags) . ($isLoose ? ' KG' : '')?></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    <table class="sign">
        <tr>
            <td>MEASURED BY :<p><?=e(strtoupper($row['created_by'] ?? ''))?></p></td>
            <td>CHECKED BY :</td>
        </tr>
    </table>
</body>
</html>
