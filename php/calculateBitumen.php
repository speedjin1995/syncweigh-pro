<?php
session_start();
require_once "db_connect.php";
require_once "requires/functions.php";

if(isset($_POST['plantId'], $_POST['batchDrum'], $_POST['level'], $_POST['temp'])){
    $plantId = filter_input(INPUT_POST, 'plantId', FILTER_SANITIZE_STRING);
    $batchDrum = filter_input(INPUT_POST, 'batchDrum', FILTER_SANITIZE_STRING);
    $level = filter_input(INPUT_POST, 'level', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $temp = filter_input(INPUT_POST, 'temp', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $assetId = isset($_POST['assetId']) ? intval($_POST['assetId']) : 0;

    // Convert $level from mm to cm first
    $levelCm = floatval($level) / 10;

    // Lookup to calculation table first to get preset values before we calculate
    if ($calculation_stmt = $db->prepare("SELECT cv.level, cv.volume FROM Calculations c JOIN Calculation_Value cv ON cv.calculation_id = c.id WHERE c.type = 'BITULOOKUP' AND c.plant_id = ? AND c.batch_drum = ? AND cv.level = ? AND c.deleted = 0 AND cv.deleted=0")){
        $calculation_stmt->bind_param("sss", $plantId, $batchDrum, $levelCm);
        if (!$calculation_stmt->execute()) {
            echo json_encode(
                array(
                    "status"=> "failed", 
                    "message"=> $calculation_stmt->error
                ));

            $calculation_stmt->close();
            exit;
        }else{
            $result = $calculation_stmt->get_result();
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $observedMT = floatval($row['volume']);
                    $message = array();
                    $message['observedMT'] = $observedMT;
                }
            }else{
                $calculationIdSG = getCalculationId($db, $plantId, $batchDrum, 'BITUSG');
                $calculationIdLevel = getCalculationId($db, $plantId, $batchDrum, 'BITULEVEL');
                
                // BITUSG is optional: without it, SG and TCF default to 1
                if (!$calculationIdLevel) {
                    echo json_encode(
                        array(
                            "status" => "failed",
                            "message" => "Invalid tank configuration"
                        ));
                    exit;
                }

                $volume = getVolumeFromLevel($db, $calculationIdLevel, $level);

                // Asset "Temperature (SG)" flag: Y = multiply volume by SG, otherwise level only
                $useSg = 'N';
                if ($asset_stmt = $db->prepare("SELECT use_sg FROM Assets WHERE id = ? AND deleted = 0 LIMIT 1")) {
                    $asset_stmt->bind_param("i", $assetId);
                    if ($asset_stmt->execute()) {
                        $assetRow = $asset_stmt->get_result()->fetch_assoc();
                        if ($assetRow && $assetRow['use_sg'] === 'Y') {
                            $useSg = 'Y';
                        }
                    }
                    $asset_stmt->close();
                }

                if ($useSg === 'Y' && !$calculationIdSG) {
                    echo json_encode(
                        array(
                            "status" => "failed",
                            "message" => "Invalid tank configuration"
                        ));
                    exit;
                }

                if ($useSg === 'Y') {
                    $sg = getSG($db, $calculationIdSG, $temp);
                } else {
                    $sg = 1;
                }

                if ($calculationIdSG) {
                    $tcf = getTCF($db, $calculationIdSG, $temp);
                } else {
                    $tcf = 1;
                }

                if ($volume === null || $sg === null) {
                    echo json_encode(
                        array(
                            "status" => "failed",
                            "message" => "Calculation data missing"
                        ));
                    exit;
                }

                $observedMT = getTonnes($volume, $sg);
                $correctedMT = $observedMT * $tcf;

                $message = array();
                $message['weight'] = $correctedMT;
                $message['volume'] = $volume;
                $message['sg'] = $sg;
                $message['tcf'] = $tcf;
                $message['observedMT'] = $observedMT;
            }
        }
    }

    echo json_encode(
        array(
            "status" => "success",
            "message" => $message
        ));
}
else{
    echo json_encode(
        array(
            "status" => "failed",
            "message" => "Missing Attribute"
        ));
}
?>
