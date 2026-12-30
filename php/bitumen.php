<?php
session_start();
require_once 'db_connect.php';

if(!isset($_SESSION['id'])){
	echo '<script type="text/javascript">location.href = "../login.php";</script>'; 
} else{
	$username = $_SESSION["username"];
}
// Check if the user is already logged in, if yes then redirect him to index page
$id = $_SESSION['id'];
$phoneNo = $_SESSION['plant'];
$faxNo = date("Y-m-d H:i:s");

// Processing form data when form is submitted
if (empty($_POST["bitumenId"])) {
    $bitumenId = null;
} else {
    $bitumenId = trim($_POST["bitumenId"]);
}

if (empty($_POST["plant"])) {
    $plant = null;
} else {
    $plant = trim($_POST["plant"]);
}

if (empty($_POST["plantCode"])) {
    $plantCode = null;
} else {
    $plantCode = trim($_POST["plantCode"]);
} 

if (empty($_POST["batchDrum"])) {
    $batchDrum = null;
} else {
    $batchDrum = trim($_POST["batchDrum"]);
} 

if (empty($_POST["remarks"])) {
    $remarks = null;
} else {
    $remarks = trim($_POST["remarks"]);
}

if (empty($_POST["productionQty"])) {
    $productionQty = null;
} else {
    $productionQty = trim($_POST["productionQty"]);
}

if (empty($_POST["datetime"])) {
    $declarationDatetime = null;
} else {
    $declarationDt = DateTime::createFromFormat('d-m-Y H:i', $_POST["datetime"]);
    if ($declarationDt === false) {
        echo json_encode(array("status" => "failed", "message" => "Invalid declaration date/time"));
        exit;
    }
    $declarationDatetime = $declarationDt->format('Y-m-d H:i:s');
}

# Processing for 60/70 data
if (empty($_POST["totalSixtySeventy"])) {
    $totalSixtySeventy = null;
} else {
    $totalSixtySeventy = trim($_POST["totalSixtySeventy"]);
}

if (empty($_POST["bitumenIncoming"])) {
    $bitumenIncoming = null;
} else {
    $bitumenIncoming = trim($_POST["bitumenIncoming"]);
}

// Levels are saved in mm (bitumen) or m (LFO / diesel) whatever unit the form showed
// The unit is kept in each tank row: insertStockTakeLog.php reads every top-level LFO key as a tank
function postedLevelUnit($field, $default)
{
    $unit = $_POST[$field] ?? '';
    return in_array($unit, array('mm', 'cm', 'm'), true) ? $unit : $default;
}

function convertLevel($value, $from, $to)
{
    if ($from === $to || !is_numeric($value)) {
        return $value;
    }
    $mm = array('mm' => 1, 'cm' => 10, 'm' => 1000);
    return (string) round($value * $mm[$from] / $mm[$to], 6);
}

$bitumenLevelUnit = postedLevelUnit('bitumenLevelUnit', 'mm');
$lfoLevelUnit = postedLevelUnit('lfoLevelUnit', 'm');
$dieselLevelUnit = postedLevelUnit('dieselLevelUnit', 'm');

if (!empty($_POST["no"]) && count($_POST["no"]) > 0) {
    $sixtySeventyData = [];
    $no = $_POST["no"];
    $assetId = $_POST["assetId"];
    $name = $_POST["name"];
    $bitumenStatus = $_POST["bitumenStatus"];
    $temp = $_POST["temp"];
    $level = $_POST["level"];
    $actualLevel = $_POST["actualLevel"];
    $sixtyseventy = $_POST["sixtyseventy"];

    foreach ($no as $key => $value) {
        $sixtySeventyData[] = array(
            "no" => $no[$key],
            "assetId" => $assetId[$key],
            "name" => $name[$key],
            "bitumenStatus" => $bitumenStatus[$key],
            "temperature" => $temp[$key],
            "level" => $level[$key],
            "actualLevel" => convertLevel($actualLevel[$key], $bitumenLevelUnit, 'mm'),
            "bitumenLevelUnit" => $bitumenLevelUnit,
            "sixtyseventy" => $sixtyseventy[$key],
        );
    }

    $sixtySeventyData['bitumenIncoming'] = $bitumenIncoming;
    $sixtySeventyData['totalSixtySeventy'] = $totalSixtySeventy;
    // $sixtySeventyData['totalTemperature'] = $_POST["totalTemp"];
    // $sixtySeventyData['totalLevel'] = $_POST["totalLevel"];
    $sixtySeventyData = json_encode($sixtySeventyData, JSON_PRETTY_PRINT);
} else {
    $sixtySeventyData = [];

    $sixtySeventyData['bitumenIncoming'] = $bitumenIncoming;
    $sixtySeventyData['totalSixtySeventy'] = $totalSixtySeventy;
    $sixtySeventyData = json_encode($sixtySeventyData, JSON_PRETTY_PRINT);
}

# Processing for lfo data
if (empty($_POST["previousLfoReading"])) {
    $previousLfoReading = null;
} else {
    $previousLfoReading = trim($_POST["previousLfoReading"]);
}

if (empty($_POST["lfoIncoming"])) {
    $lfoIncoming = null;
} else {
    $lfoIncoming = trim($_POST["lfoIncoming"]);
}

if (empty($_POST["lfoLastMeterReading"])) {
    $lfoLastMeterReading = null;
} else {
    $lfoLastMeterReading = trim($_POST["lfoLastMeterReading"]);
}

if (empty($_POST["totalLfoLitre"])) {
    $totalLfoLitre = null;
} else {
    $totalLfoLitre = trim($_POST["totalLfoLitre"]);
}

if (empty($_POST["totalLfo"])) {
    $totalLfo = null;
} else {
    $totalLfo = trim($_POST["totalLfo"]);
}

if (empty($_POST["totalLfoUsage"])) {
    $totalLfoUsage = null;
} else {
    $totalLfoUsage = trim($_POST["totalLfoUsage"]);
}

if (!empty($_POST["lfoNo"]) && count($_POST["lfoNo"]) > 0) {
    $lfoData = [];
    $lfoNo = $_POST["lfoNo"];
    $lfoSupplier = isset($_POST["lfoSupplier"]) ? $_POST["lfoSupplier"] : [];
    $lfoAssetId = $_POST["lfoAssetId"];
    $lfoName = $_POST["lfoName"];
    $lfoStatus = $_POST["lfoStatus"];
    $lfoIncomingVolume = $_POST["lfoIncomingVolume"];
    $lfoLevel = $_POST["lfoLevel"];
    $lfoActualLevel = $_POST["lfoActualLevel"];
    $lfoVolume = $_POST["lfoVolume"];
    $lfoWeight = $_POST["lfoWeight"];

    foreach ($lfoNo as $key => $no) {
        $lfoData[] = array(
            "no" => $no,
            "lfoSupplier" => (isset($lfoSupplier[$key]) && $lfoSupplier[$key] !== '') ? $lfoSupplier[$key] : '-',
            "lfoAssetId" => $lfoAssetId[$key],
            "lfoName" => $lfoName[$key],
            "lfoStatus" => $lfoStatus[$key],
            "lfoIncomingVolume" => $lfoIncomingVolume[$key],
            "lfoLevel" => convertLevel($lfoLevel[$key], $lfoLevelUnit, 'm'),
            "lfoActualLevel" => convertLevel($lfoActualLevel[$key], $lfoLevelUnit, 'm'),
            "lfoLevelUnit" => $lfoLevelUnit,
            "lfoVolume" => $lfoVolume[$key],
            "lfoWeight" => $lfoWeight[$key]
        );
    }

    $lfoData['previousLfoReading'] = $previousLfoReading;
    $lfoData['lfoIncoming'] = $lfoIncoming;
    $lfoData['lfoLastMeterReading'] = $lfoLastMeterReading;
    $lfoData['totalLfoLitre'] = $totalLfoLitre;
    $lfoData['totalLfo'] = $totalLfo;
    $lfoData['totalLfoUsage'] = $totalLfoUsage;
    $lfoData = json_encode($lfoData, JSON_PRETTY_PRINT);
} else {
    $lfoData = [];

    $lfoData['previousLfoReading'] = $previousLfoReading;
    $lfoData['lfoIncoming'] = $lfoIncoming;
    $lfoData['lfoLastMeterReading'] = $lfoLastMeterReading;
    $lfoData['totalLfoLitre'] = $totalLfoLitre;
    $lfoData['totalLfo'] = $totalLfo;
    $lfoData['totalLfoUsage'] = $totalLfoUsage;
    $lfoData = json_encode($lfoData, JSON_PRETTY_PRINT);
}

# Processing for diesel data
// if (empty($_POST["dieselSupplierTransport"])) {
//     $dieselSupplierTransport = null;
// } else {
//     $dieselSupplierTransport = trim($_POST["dieselSupplierTransport"]);
// }

// if (empty($_POST["dieselUsageTransport"])) {
//     $dieselUsageTransport = null;
// } else {
//     $dieselUsageTransport = trim($_POST["dieselUsageTransport"]);
// }

// if (empty($_POST["dieselWeightTransport"])) {
//     $dieselWeightTransport = null;
// } else {
//     $dieselWeightTransport = trim($_POST["dieselWeightTransport"]);
// }

// if (empty($_POST["dieselSupplierHotoil"])) {
//     $dieselSupplierHotoil = null;
// } else {
//     $dieselSupplierHotoil = trim($_POST["dieselSupplierHotoil"]);
// }

// if (empty($_POST["dieselUsageHotoil"])) {
//     $dieselUsageHotoil = null;
// } else {
//     $dieselUsageHotoil = trim($_POST["dieselUsageHotoil"]);
// }

// if (empty($_POST["dieselWeightHotoil"])) {
//     $dieselWeightHotoil = null;
// } else {
//     $dieselWeightHotoil = trim($_POST["dieselWeightHotoil"]);
// }

// if (empty($_POST["dieselSupplierBurner"])) {
//     $dieselSupplierBurner = null;
// } else {
//     $dieselSupplierBurner = trim($_POST["dieselSupplierBurner"]);
// }

// if (empty($_POST["dieselUsageBurner"])) {
//     $dieselUsageBurner = null;
// } else {
//     $dieselUsageBurner = trim($_POST["dieselUsageBurner"]);
// }

// if (empty($_POST["dieselWeightBurner"])) {
//     $dieselWeightBurner = null;
// } else {
//     $dieselWeightBurner = trim($_POST["dieselWeightBurner"]);
// }

if (empty($_POST["dieselIncoming"])) {
    $dieselIncoming = null;
} else {
    $dieselIncoming = trim($_POST["dieselIncoming"]);
}

if (empty($_POST["previousDieselReading"])) {
    $previousDieselReading = null;
} else {
    $previousDieselReading = trim($_POST["previousDieselReading"]);
}

if (empty($_POST["dieselLastMeterReading"])) {
    $dieselLastMeterReading = null;
} else {
    $dieselLastMeterReading = trim($_POST["dieselLastMeterReading"]);
}

if (empty($_POST["totalDiesel"])) {
    $totalDiesel = null;
} else {
    $totalDiesel = trim($_POST["totalDiesel"]);
}

if (empty($_POST["totalDieselUsage"])) {
    $totalDieselUsage = null;
} else {
    $totalDieselUsage = trim($_POST["totalDieselUsage"]);
}

if (!empty($_POST["dieselNo"]) && count($_POST["dieselNo"]) > 0) {
    $dieselData = [];
    // $dieselData[] = array(
    //     "dieselSupplierTransport" => $dieselSupplierTransport,
    //     "dieselUsageTransport" => $dieselUsageTransport,
    //     "dieselWeightTransport" => $dieselWeightTransport,
    // );
    // $dieselData[] = array(
    //     "dieselSupplierHotoil" => $dieselSupplierHotoil,
    //     "dieselUsageHotoil" => $dieselUsageHotoil,
    //     "dieselWeightHotoil" => $dieselWeightHotoil,
    // );
    // $dieselData[] = array(
    //     "dieselSupplierBurner" => $dieselSupplierBurner,
    //     "dieselUsageBurner" => $dieselUsageBurner,
    //     "dieselWeightBurner" => $dieselWeightBurner,
    // );

    // $dieselSupplier = $_POST["dieselSupplier"];
    // $dieselUsage = $_POST["dieselUsage"];
    $dieselNo = $_POST["dieselNo"];
    $dieselAssetId = $_POST["dieselAssetId"];
    $dieselName = $_POST["dieselName"];
    $dieselStatus = $_POST["dieselStatus"];
    $dieselIncomingVolume = $_POST["dieselIncomingVolume"];
    $dieselLevel = $_POST["dieselLevel"];
    $dieselActualLevel = $_POST["dieselActualLevel"];
    $dieselVolume = $_POST["dieselVolume"];
    $dieselWeight = $_POST["dieselWeight"];

    foreach ($dieselNo as $key => $no) {
        $dieselData[] = array(
            "no" => $no,
            "dieselAssetId" => $dieselAssetId[$key],
            "dieselName" => $dieselName[$key],
            "dieselStatus" => $dieselStatus[$key],
            "dieselIncomingVolume" => $dieselIncomingVolume[$key],
            "dieselLevel" => convertLevel($dieselLevel[$key], $dieselLevelUnit, 'm'),
            "dieselActualLevel" => convertLevel($dieselActualLevel[$key], $dieselLevelUnit, 'm'),
            "dieselLevelUnit" => $dieselLevelUnit,
            "dieselVolume" => $dieselVolume[$key],
            // "dieselSupplier" => $dieselSupplier[$key],
            // "dieselUsage" => $dieselUsage[$key],
            "dieselWeight" => $dieselWeight[$key]
        );
    }

    $dieselData['dieselIncoming'] = $dieselIncoming;
    $dieselData['previousDieselReading'] = $previousDieselReading;
    $dieselData['dieselLastMeterReading'] = $dieselLastMeterReading;
    $dieselData['totalDiesel'] = $totalDiesel;
    $dieselData['totalDieselUsage'] = $totalDieselUsage;
    $dieselData = json_encode($dieselData, JSON_PRETTY_PRINT);
} else {
    $dieselData = [];
    // $dieselData[] = array(
    //     "dieselSupplierTransport" => $dieselSupplierTransport,
    //     "dieselUsageTransport" => $dieselUsageTransport,
    //     "dieselWeightTransport" => $dieselWeightTransport,
    // );
    // $dieselData[] = array(
    //     "dieselSupplierHotoil" => $dieselSupplierHotoil,
    //     "dieselUsageHotoil" => $dieselUsageHotoil,
    //     "dieselWeightHotoil" => $dieselWeightHotoil,
    // );
    // $dieselData[] = array(
    //     "dieselSupplierBurner" => $dieselSupplierBurner,
    //     "dieselUsageBurner" => $dieselUsageBurner,
    //     "dieselWeightBurner" => $dieselWeightBurner,
    // );

    $dieselData['dieselIncoming'] = $dieselIncoming;
    $dieselData['previousDieselReading'] = $previousDieselReading;
    $dieselData['dieselLastMeterReading'] = $dieselLastMeterReading;
    $dieselData['totalDiesel'] = $totalDiesel;
    $dieselData['totalDieselUsage'] = $totalDieselUsage;
    $dieselData = json_encode($dieselData, JSON_PRETTY_PRINT);
}

# Processing for Other Diesel Table data
if (empty($_POST["otherDieselTotalTransportUsage"])) {
    $otherDieselTotalTransportUsage = null;
} else {
    $otherDieselTotalTransportUsage = trim($_POST["otherDieselTotalTransportUsage"]);
}

if (empty($_POST["otherDieselBurnerUsage"])) {
    $otherDieselBurnerUsage = null;
} else {
    $otherDieselBurnerUsage = trim($_POST["otherDieselBurnerUsage"]);
}

if (empty($_POST["totalDieselProduction"])) {
    $totalDieselProduction = null;
} else {
    $totalDieselProduction = trim($_POST["totalDieselProduction"]);
}

if (!empty($_POST["otherDieselNo"]) && count($_POST["otherDieselNo"]) > 0) {
    $otherDieselData = [];
    $no = $_POST["otherDieselNo"];
    $otherDieselType = $_POST["otherDieselType"];
    $otherDieselVehicleNo = $_POST["otherDieselVehicleNo"];
    $otherDieselFirstReading = $_POST["otherDieselFirstReading"];
    $otherDieselSecondReading = $_POST["otherDieselSecondReading"];
    $otherDieselUsage = $_POST["otherDieselUsage"];

    foreach ($no as $key => $value) {
        $otherDieselData[] = array(
            "no" => $no[$key],
            "otherDieselType" => $otherDieselType[$key],
            "otherDieselVehicleNo" => $otherDieselVehicleNo[$key],
            "otherDieselFirstReading" => $otherDieselFirstReading[$key],
            "otherDieselSecondReading" => $otherDieselSecondReading[$key],
            "otherDieselUsage" => $otherDieselUsage[$key]
        );
    }

    $otherDieselData['otherDieselTotalTransportUsage'] = $otherDieselTotalTransportUsage;
    $otherDieselData['otherDieselBurnerUsage'] = $otherDieselBurnerUsage;
    $otherDieselData['totalDieselProduction'] = $totalDieselProduction;
    $otherDieselData = json_encode($otherDieselData, JSON_PRETTY_PRINT);
} else {
    $otherDieselData = [];
    $otherDieselData['otherDieselTotalTransportUsage'] = $otherDieselTotalTransportUsage;
    $otherDieselData['otherDieselBurnerUsage'] = $otherDieselBurnerUsage;
    $otherDieselData['totalDieselProduction'] = $totalDieselProduction;
    $otherDieselData = json_encode($otherDieselData, JSON_PRETTY_PRINT);
}

# Processing for hotoil data
if (!empty($_POST["hotoilNo"]) && count($_POST["hotoilNo"]) > 0) {
    $hotoilData = [];
    $hotoilNo = $_POST["hotoilNo"];
    $hotoilWeight = $_POST["hotoilWeight"];

    foreach ($hotoilNo as $key => $no) {
        $hotoilData[] = array(
            "no" => $no,
            "hotoilWeight" => $hotoilWeight[$key]
        );
    }

    $hotoilData['totalHotoil'] = $_POST["totalHotoil"];
    $hotoilData = json_encode($hotoilData, JSON_PRETTY_PRINT);
} else {
    $hotoilData = NULL;
}

# Processing for pg76No data
if (empty($_POST["totalPg76"])) {
    $totalPg76 = null;
} else {
    $totalPg76 = trim($_POST["totalPg76"]);
}

if (!empty($_POST["pg76No"]) && count($_POST["pg76No"]) > 0) {
    $pg76Data = [];
    $pg76No = $_POST["pg76No"];
    $pg76Incoming = $_POST["pg76Incoming"];
    $pg76AssetId = $_POST["pg76AssetId"];
    $pg76Name = $_POST["pg76Name"];
    $pg76Status = $_POST["pg76Status"];
    $pg76Temp = $_POST["pg76Temp"];
    $pg76Level = $_POST["pg76Level"];
    $pg76ActualLevel = $_POST["pg76ActualLevel"];
    $pgSeventySix = $_POST["pgSeventySix"];

    foreach ($pg76No as $key => $no) {
        $pg76Data[] = array(
            "no" => $no,
            "pg76Incoming" => $pg76Incoming[$key],
            "pg76AssetId" => $pg76AssetId[$key],
            "pg76Name" => $pg76Name[$key],
            "pg76Status" => $pg76Status[$key],
            "pg76Temp" => $pg76Temp[$key],
            "pg76Level" => $pg76Level[$key],
            "pg76ActualLevel" => $pg76ActualLevel[$key],
            "pgSeventySix" => $pgSeventySix[$key]
        );
    }

    $pg76Data['totalPg76'] = $totalPg76;
    $pg76Data = json_encode($pg76Data, JSON_PRETTY_PRINT);
} else {
    $pg76Data = [];

    $pg76Data['totalPg76'] = $totalPg76;
    $pg76Data = json_encode($pg76Data, JSON_PRETTY_PRINT);

}


if (empty($_POST["40mm"])) {
    $fortymm = null;
} else {
    $fortymm = trim($_POST["40mm"]);
} 

if (empty($_POST["28mm"])) {
    $twentyeightmm = null;
} else {
    $twentyeightmm = trim($_POST["28mm"]);
} 

if (empty($_POST["20mm"])) {
    $twenty_mm = null;
} else {
    $twenty_mm = trim($_POST["20mm"]);
} 

if (empty($_POST["14mm"])) {
    $fourteen_mm = null;
} else {
    $fourteen_mm = trim($_POST["14mm"]);
} 

if (empty($_POST["10mm"])) {
    $ten_mm = null;
} else {
    $ten_mm = trim($_POST["10mm"]);
} 

if (empty($_POST["QD"])) {
    $qd = null;
} else {
    $qd = trim($_POST["QD"]);
} 

if (empty($_POST["fibreNameMr6"])) {
    $fibreNameMr6 = null;
} else {
    $fibreNameMr6 = trim($_POST["fibreNameMr6"]);
}

if (empty($_POST["fibreTypeMr6"])) {
    $fibreTypeMr6 = 0.00;
} else {
    $fibreTypeMr6 = trim($_POST["fibreTypeMr6"]);
}

if (empty($_POST["fibreBagsMr6"])) {
    $fibreBagsMr6 = 0;
} else {
    $fibreBagsMr6 = trim($_POST["fibreBagsMr6"]);
}

if (empty($_POST["fibreQtyMr6"])) {
    $fibreQtyMr6 = 0.00;
} else {
    $fibreQtyMr6 = trim($_POST["fibreQtyMr6"]);
}

if (empty($_POST["fibreNameRpf"])) {
    $fibreNameRpf = null;
} else {
    $fibreNameRpf = trim($_POST["fibreNameRpf"]);
}

if (empty($_POST["fibreTypeRpf"])) {
    $fibreTypeRpf = 0.00;
} else {
    $fibreTypeRpf = trim($_POST["fibreTypeRpf"]);
}

if (empty($_POST["fibreBagsRpf"])) {
    $fibreBagsRpf = 0;
} else {
    $fibreBagsRpf = trim($_POST["fibreBagsRpf"]);
}

if (empty($_POST["fibreQtyRpf"])) {
    $fibreQtyRpf = 0.00;
} else {
    $fibreQtyRpf = trim($_POST["fibreQtyRpf"]);
}

if (empty($_POST["fibreNameNova"])) {
    $fibreNameNova = null;
} else {
    $fibreNameNova = trim($_POST["fibreNameNova"]);
}

if (empty($_POST["fibreTypeNova"])) {
    $fibreTypeNova = 0.00;
} else {
    $fibreTypeNova = trim($_POST["fibreTypeNova"]);
}

if (empty($_POST["fibreBagsNova"])) {
    $fibreBagsNova = 0;
} else {
    $fibreBagsNova = trim($_POST["fibreBagsNova"]);
}

if (empty($_POST["fibreQtyNova"])) {
    $fibreQtyNova = 0.00;
} else {
    $fibreQtyNova = trim($_POST["fibreQtyNova"]);
}

if (empty($_POST["fibreNameForta"])) {
    $fibreNameForta = null;
} else {
    $fibreNameForta = trim($_POST["fibreNameForta"]);
}

if (empty($_POST["fibreTypeForta"])) {
    $fibreTypeForta = 0.00;
} else {
    $fibreTypeForta = trim($_POST["fibreTypeForta"]);
}

if (empty($_POST["fibreBagsForta"])) {
    $fibreBagsForta = 0;
} else {
    $fibreBagsForta = trim($_POST["fibreBagsForta"]);
}

if (empty($_POST["fibreQtyForta"])) {
    $fibreQtyForta = 0.00;
} else {
    $fibreQtyForta = trim($_POST["fibreQtyForta"]);
}

# Processing for fibreNo data
if (!empty($_POST["fibreNo"]) && count($_POST["fibreNo"]) > 0) {
    $fibreData = [];
    $fibreNo = $_POST["fibreNo"];
    $fibreName = $_POST["fibreName"];
    $fibreType = $_POST["fibreType"];
    $fibreNoOfBags = $_POST["fibreNoOfBags"];
    $fibreQty = $_POST["fibreQty"];

    $fibreData[] = array(
        "fibreNameMr6" => $fibreNameMr6,
        "fibreTypeMr6" => $fibreTypeMr6,
        "fibreBagsMr6" => $fibreBagsMr6,
        "fibreQtyMr6" => $fibreQtyMr6,
    );
    $fibreData[] = array(
        "fibreNameRpf" => $fibreNameRpf,
        "fibreTypeRpf" => $fibreTypeRpf,
        "fibreBagsRpf" => $fibreBagsRpf,
        "fibreQtyRpf" => $fibreQtyRpf,
    );
    $fibreData[] = array(
        "fibreNameNova" => $fibreNameNova,
        "fibreTypeNova" => $fibreTypeNova,
        "fibreBagsNova" => $fibreBagsNova,
        "fibreQtyNova" => $fibreQtyNova,
    );
    $fibreData[] = array(
        "fibreNameForta" => $fibreNameForta,
        "fibreTypeForta" => $fibreTypeForta,
        "fibreBagsForta" => $fibreBagsForta,
        "fibreQtyForta" => $fibreQtyForta,
    );

    foreach ($fibreNo as $key => $no) {
        $fibreData[] = array(
            "no" => $no,
            "fibreName" => $fibreName[$key],
            "fibreType" => $fibreType[$key],
            "fibreBags" => $fibreNoOfBags[$key],
            "fibreQty" => $fibreQty[$key],
        );
    }

    $fibreData = json_encode($fibreData, JSON_PRETTY_PRINT);
} else {
    $fibreData = [];

    $fibreData[] = array(
        "fibreNameMr6" => $fibreNameMr6,
        "fibreTypeMr6" => $fibreTypeMr6,
        "fibreBagsMr6" => $fibreBagsMr6,
        "fibreQtyMr6" => $fibreQtyMr6,
    );
    $fibreData[] = array(
        "fibreNameRpf" => $fibreNameRpf,
        "fibreTypeRpf" => $fibreTypeRpf,
        "fibreBagsRpf" => $fibreBagsRpf,
        "fibreQtyRpf" => $fibreQtyRpf,
    );
    $fibreData[] = array(
        "fibreNameNova" => $fibreNameNova,
        "fibreTypeNova" => $fibreTypeNova,
        "fibreBagsNova" => $fibreBagsNova,
        "fibreQtyNova" => $fibreQtyNova,
    );
    $fibreData[] = array(
        "fibreNameForta" => $fibreNameForta,
        "fibreTypeForta" => $fibreTypeForta,
        "fibreBagsForta" => $fibreBagsForta,
        "fibreQtyForta" => $fibreQtyForta,
    );

    $fibreData = json_encode($fibreData, JSON_PRETTY_PRINT);
}

if (empty($_POST["rs1k"])) {
    $rs1k = null;
} else {
    $rs1k = trim($_POST["rs1k"]);
} 

if (empty($_POST["k140"])) {
    $k140 = null;
} else {
    $k140 = trim($_POST["k140"]);
} 

if (empty($_POST["ss1k"])) {
    $ss1k = null;
} else {
    $ss1k = trim($_POST["ss1k"]);
} 

if (empty($_POST["others"])) {
    $others = null;
} else {
    $others = trim($_POST["others"]);
} 

if (empty($_POST["transport"])) {
    $transport = null;
} else {
    $transport = trim($_POST["transport"]);
} 

if (empty($_POST["burner"])) {
    $burner = null;
} else {
    $burner = trim($_POST["burner"]);
} 

if (empty($_POST["opcDo"])) {
    $opcDo = null;
} else {
    $opcDo = trim($_POST["opcDo"]);
} 

if (empty($_POST["opcIncoming"])) {
    $opcIncoming = null;
} else {
    $opcIncoming = trim($_POST["opcIncoming"]);
} 

if (empty($_POST["opcQty"])) {
    $opcQty = null;
} else {
    $opcQty = trim($_POST["opcQty"]);
} 

if (empty($_POST["limeDo"])) {
    $limeDo = null;
} else {
    $limeDo = trim($_POST["limeDo"]);
} 

if (empty($_POST["limeIncoming"])) {
    $limeIncoming = null;
} else {
    $limeIncoming = trim($_POST["limeIncoming"]);
} 

if (empty($_POST["limeQty"])) {
    $limeQty = null;
} else {
    $limeQty = trim($_POST["limeQty"]);
} 

# Processing for data
$data = array(
    "40mm" => $fortymm,
    "28mm" => $twentyeightmm,
    "20mm" => $twenty_mm,
    "14mm" => $fourteen_mm,
    "10mm" => $ten_mm,
    "QD" => $qd,
    "rs1k" => $rs1k,
    "k140" => $k140,
    "ss1k" => $ss1k,
    "others" => $others,
    "transport" => $transport,
    "burner" => $burner,
    "opcDo" => $opcDo,
    "opcIncoming" => $opcIncoming,
    "opcQty" => $opcQty,
    "limeDo" => $limeDo,
    "limeIncoming" => $limeIncoming,
    "limeQty" => $limeQty,
);

$data = json_encode($data, JSON_PRETTY_PRINT);

if(!empty($bitumenId)){
    $db->begin_transaction();

    // Lock the plant row so concurrent saves for this plant run the overlap check one at a time
    $lock_stmt = $db->prepare("SELECT id FROM Plant WHERE id = ? FOR UPDATE");
    if (!$lock_stmt || !$lock_stmt->bind_param('s', $plant) || !$lock_stmt->execute()) {
        $db->rollback();
        $db->close();
        echo json_encode(array("status" => "failed", "message" => "Unable to verify declaration date/time, please try again"));
        exit;
    }
    $lock_stmt->close();

    // Current record decides whether this is the same group (stay between neighbours) or a moved one (after latest)
    $current = null;
    if ($current_stmt = $db->prepare("SELECT plant_id, batch_drum, declaration_datetime FROM Bitumen WHERE id = ?")) {
        $current_stmt->bind_param('s', $bitumenId);
        if ($current_stmt->execute()) {
            $current = $current_stmt->get_result()->fetch_assoc();
        }
        $current_stmt->close();
    }

    if (!$current) {
        $db->rollback();
        $db->close();
        echo json_encode(array("status" => "failed", "message" => "Stock take record not found"));
        exit;
    }

    $sameGroup = ((string) $current['plant_id'] === (string) $plant && $current['batch_drum'] === $batchDrum);
    $overlapError = getStockTakeOverlapError($db, $plant, $batchDrum, $declarationDatetime, (int) $bitumenId, $sameGroup ? $current['declaration_datetime'] : null);

    if ($overlapError !== null) {
        $db->rollback();
        $db->close();
        echo json_encode(array("status" => "failed", "message" => $overlapError));
        exit;
    }

    if ($update_stmt = $db->prepare("UPDATE Bitumen SET `60/70`=?, `pg76`=?, `lfo`=?, `diesel`=?, `other_diesel`=?, `hotoil`=?, `fibre`=?, `data`=?, `production_qty`=?, `declaration_datetime`=?, `plant_id`=?, `plant_code`=?, `batch_drum`=?, `remarks`=?, modified_by=? WHERE id=?")) {
        $update_stmt->bind_param('ssssssssssssssss', $sixtySeventyData, $pg76Data, $lfoData, $dieselData, $otherDieselData, $hotoilData, $fibreData, $data, $productionQty, $declarationDatetime, $plant, $plantCode, $batchDrum, $remarks, $username, $bitumenId);

        // Execute the prepared query.
        if (! $update_stmt->execute()) {
            $error = $update_stmt->error;
            $update_stmt->close();
            $db->rollback();
            echo json_encode(
                array(
                    "status"=> "failed",
                    "message"=> $error
                )
            );
        }
        else{
            $update_stmt->close();
            $db->commit();
            $db->close();

            echo json_encode(
                array(
                    "status"=> "success",
                    "message"=> "Updated Successfully!!"
                )
            );
        }
    }
    else {
        $db->rollback();
        echo json_encode(array("status" => "failed", "message" => $db->error));
    }
}
else
{ 
    $db->begin_transaction();

    // Running no. per plant + batch/drum; FOR UPDATE makes concurrent saves wait for the counter
    $counterCol = ($batchDrum == 'Drum') ? 'stock_take_drum' : 'stock_take_batch';
    $curcount = null;
    if ($counter_stmt = $db->prepare("SELECT $counterCol AS curcount FROM Plant WHERE id = ? FOR UPDATE")) {
        $counter_stmt->bind_param('s', $plant);
        if ($counter_stmt->execute()) {
            $counter_row = $counter_stmt->get_result()->fetch_assoc();
            $curcount = $counter_row ? (int) $counter_row['curcount'] : null;
        }
        $counter_stmt->close();
    }

    if ($curcount === null) {
        $db->rollback();
        $db->close();
        echo json_encode(array("status" => "failed", "message" => "Unable to generate stock take no for this plant"));
        exit;
    }

    // Checked after the plant row lock above, so two users can't both pass with overlapping times
    $overlapError = getStockTakeOverlapError($db, $plant, $batchDrum, $declarationDatetime);
    if ($overlapError !== null) {
        $db->rollback();
        $db->close();
        echo json_encode(array("status" => "failed", "message" => $overlapError));
        exit;
    }

    $stockTakeNo = $plantCode . '/ST-' . ($batchDrum == 'Drum' ? 'D' : 'B') . '-' . str_pad($curcount, 5, '0', STR_PAD_LEFT);

    if ($insert_stmt = $db->prepare("INSERT INTO Bitumen (`stock_take_no`, `60/70`, `pg76`, `lfo`, `diesel`, `other_diesel`, `hotoil`, `fibre`, `data`, production_qty,  `declaration_datetime`, `plant_id`, `plant_code`, `batch_drum`, `remarks`, `created_by`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")) {
        $insert_stmt->bind_param('ssssssssssssssss', $stockTakeNo, $sixtySeventyData, $pg76Data, $lfoData, $dieselData, $otherDieselData, $hotoilData, $fibreData, $data, $productionQty, $declarationDatetime, $plant, $plantCode, $batchDrum, $remarks, $username);

        // Execute the prepared query.
        if (! $insert_stmt->execute()) {
            $error = $insert_stmt->error;
            $insert_stmt->close();
            $db->rollback();
            echo json_encode(
                array(
                    "status"=> "failed",
                    "message"=> $error
                )
            );
        }
        else{
            $insert_stmt->close();

            $plantU_stmt = $db->prepare("UPDATE Plant SET $counterCol = $counterCol + 1 WHERE id = ?");
            if ($plantU_stmt && $plantU_stmt->bind_param('s', $plant) && $plantU_stmt->execute()) {
                $plantU_stmt->close();
                $db->commit();
                echo json_encode(
                    array(
                        "status"=> "success",
                        "message"=> "Added Successfully!! (" . $stockTakeNo . ")"
                    )
                );
            }
            else {
                $db->rollback();
                echo json_encode(
                    array(
                        "status"=> "failed",
                        "message"=> "Failed to update stock take running no"
                    )
                );
            }

            $db->close();
        }
    }
    else {
        $db->rollback();
        echo json_encode(array("status" => "failed", "message" => $db->error));
    }
}

/**
 * Stock takes for the same plant + batch/drum must not overlap, because incoming is
 * counted from the previous take up to this one (php/getWeight.php STOCKTAKE).
 * Add (no $origDatetime): must be after the latest take.
 * Edit ($origDatetime given): must stay between its previous and next takes.
 * Returns an error message, or null when the datetime is allowed.
 */
function getStockTakeOverlapError($db, $plant, $batchDrum, $datetime, $excludeId = 0, $origDatetime = null) {
    if (empty($datetime)) {
        return "Declaration date/time is required";
    }

    if (strtotime($datetime) > time()) {
        return "Declaration date/time cannot be in the future (now " . date('d-m-Y H:i') . ")";
    }

    $describe = function($row) {
        $when = date('d-m-Y H:i', strtotime($row['declaration_datetime']));
        return !empty($row['stock_take_no']) ? $row['stock_take_no'] . " (" . $when . ")" : "(" . $when . ")";
    };

    $findTake = function($condition, $order, $value) use ($db, $plant, $batchDrum, $excludeId) {
        $sql = "SELECT stock_take_no, declaration_datetime FROM Bitumen WHERE plant_id = ? AND batch_drum = ? AND status = '0' AND id <> ?" . $condition . " ORDER BY declaration_datetime " . $order . " LIMIT 1";
        if (!($stmt = $db->prepare($sql))) {
            return false;
        }
        if ($value === null) {
            $stmt->bind_param('ssi', $plant, $batchDrum, $excludeId);
        } else {
            $stmt->bind_param('ssis', $plant, $batchDrum, $excludeId, $value);
        }
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    };

    // PHP 8.1+ mysqli throws on query errors by default; treat that the same as a false return
    try {
        if ($origDatetime === null) {
            $prev = $findTake("", "DESC", null);
            $next = null;
        } else {
            $prev = $findTake(" AND declaration_datetime < ?", "DESC", $origDatetime);
            $next = $findTake(" AND declaration_datetime > ?", "ASC", $origDatetime);
        }
    } catch (mysqli_sql_exception $e) {
        $prev = false;
        $next = false;
    }

    if ($prev === false || $next === false) {
        return "Unable to verify declaration date/time, please try again";
    }

    $newTime = strtotime($datetime);
    if ($prev && $newTime <= strtotime($prev['declaration_datetime'])) {
        return "Declaration date/time must be after the last stock take " . $describe($prev);
    }
    if ($next && $newTime >= strtotime($next['declaration_datetime'])) {
        return "Declaration date/time must be before the next stock take " . $describe($next);
    }

    return null;
}
?>