<?php
session_start();
require_once "db_connect.php";
require_once "services/StockTakeService.php";

if(isset($_POST['rawMatCode'], $_POST['diameter'], $_POST['length'], $_POST['height'], $_POST['plantId'], $_POST['batchDrum'])){
    $rawMatCode = filter_input(INPUT_POST, 'rawMatCode', FILTER_SANITIZE_STRING);
    $diameter = filter_input(INPUT_POST, 'diameter', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $length = filter_input(INPUT_POST, 'length', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $height = filter_input(INPUT_POST, 'height', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $plantId = filter_input(INPUT_POST, 'plantId', FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $batchDrum = filter_input(INPUT_POST, 'batchDrum', FILTER_SANITIZE_STRING);

    try {
        $service = new StockTakeService($db);
        $message = $service->calculateLiquid($rawMatCode, $diameter, $length, $height, $plantId, $batchDrum);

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
