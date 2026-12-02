<?php
session_start();
require_once 'db_connect.php';
require_once 'requires/permissions.php';

if (!isset($_SESSION['id'])) {
	echo json_encode(array("status"=> "failed", "message"=> "Session expired, please login again"));
	exit;
}

if (!hasModulePermission('Stock Management', 'Asset Management', ['cancelled'])) {
	echo json_encode(array("status"=> "failed", "message"=> "You do not have permission to delete this record"));
	exit;
}

if (empty($_POST['userID'])) {
	echo json_encode(array("status"=> "failed", "message"=> "Please fill in all the fields"));
	exit;
}

$id = trim($_POST['userID']);
$username = $_SESSION["username"];
$del = "1";

// Assets_Log row (action 3) is written by trigger TRG_UPD_ASSET
if ($stmt = $db->prepare("UPDATE Assets SET deleted=?, modified_by=? WHERE id=?")) {
	$stmt->bind_param('sss', $del, $username, $id);

	if ($stmt->execute()) {
		$stmt->close();
		$db->close();
		echo json_encode(array("status"=> "success", "message"=> "Deleted"));
	}
	else {
		$error = $stmt->error;
		$stmt->close();
		$db->close();
		echo json_encode(array("status"=> "failed", "message"=> $error));
	}
}
else {
	echo json_encode(array("status"=> "failed", "message"=> "Somethings wrong"));
}
?>
