<?php
session_start();
require_once "db_connect.php";
require_once "services/StockTakeService.php";

if(isset($_POST['plantId'], $_POST['batchDrum'], $_POST['level'], $_POST['temp'])){
    $plantId = filter_input(INPUT_POST, 'plantId', FILTER_SANITIZE_STRING);
    $batchDrum = filter_input(INPUT_POST, 'batchDrum', FILTER_SANITIZE_STRING);
    $level = filter_input(INPUT_POST, 'level', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $temp = filter_input(INPUT_POST, 'temp', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $assetId = isset($_POST['assetId']) ? intval($_POST['assetId']) : 0;

    try {
        $service = new StockTakeService($db);
        $message = $service->calculateBitumen($plantId, $batchDrum, $level, $temp, $assetId);

        echo json_encode(
            array(
                "status" => "success",
                "message" => $message
            ));
    }
    catch (Exception $e) {
        echo json_encode(
            array(
                "status" => "failed",
                "message" => $e->getMessage()
            ));
    }
}
else{
    echo json_encode(
        array(
            "status" => "failed",
            "message" => "Missing Attribute"
        ));
}
?>
