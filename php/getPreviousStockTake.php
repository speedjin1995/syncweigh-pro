<?php
session_start();
require_once "db_connect.php";
require_once "services/StockTakeService.php";

if(isset($_POST['declarationDate'], $_POST['plantId'], $_POST['batchDrum'])){
    $declarationDate = filter_input(INPUT_POST, 'declarationDate', FILTER_SANITIZE_STRING);
    $formattedDate = DateTime::createFromFormat('d-m-Y H:i', $declarationDate)->format('Y-m-d H:i:s');
    $plantId = filter_input(INPUT_POST, 'plantId', FILTER_SANITIZE_STRING);
    $batchDrum = filter_input(INPUT_POST, 'batchDrum', FILTER_SANITIZE_STRING);

    try {
        $service = new StockTakeService($db);
        $message = $service->getPreviousStockTake($plantId, $batchDrum, $formattedDate);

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

    $db->close();
}
else{
    echo json_encode(
        array(
            "status" => "failed",
            "message" => "Missing Attribute"
        ));
}
?>
