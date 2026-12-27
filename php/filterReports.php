<?php
## Database configuration
session_start();
require_once 'db_connect.php';
require_once 'requires/permissions.php';

## Read value
$draw = $_POST['draw'];
$row = $_POST['start'];
$rowperpage = $_POST['length']; // Rows display per page
$columnIndex = $_POST['order'][0]['column']; // Column index
$columnName = $_POST['columns'][$columnIndex]['data']; // Column name
$columnSortOrder = $_POST['order'][0]['dir']; // asc or desc
$searchValue = mysqli_real_escape_string($db,$_POST['search']['value']); // Search value

## Search 
$searchQuery = "";
if (!isset($_SESSION['id']) || !hasModulePermission('Report', 'Public', ['view'])) {
  $searchQuery .= " and transaction_status NOT IN ('LocalSO', 'LocalPO')";
}

// Report screens that pass includeCancel = 'Y' also list cancelled records
$cancelCondition = (isset($_POST['includeCancel']) && $_POST['includeCancel'] == 'Y') ? "" : " AND is_cancel <> 'Y'";

if($_POST['fromDate'] != null && $_POST['fromDate'] != ''){
  $dateTime = DateTime::createFromFormat('d-m-Y H:i', $_POST['fromDate']);
  $fromDateTime = $dateTime->format('Y-m-d H:i:00');
  $searchQuery .= " and tare_weight1_date >= '".$fromDateTime."'";
}

if($_POST['toDate'] != null && $_POST['toDate'] != ''){
  $dateTime = DateTime::createFromFormat('d-m-Y H:i', $_POST['toDate']);
  $toDateTime = $dateTime->format('Y-m-d H:i:59');
	$searchQuery .= " and tare_weight1_date <= '".$toDateTime."'";
}

if($_POST['status'] != null && $_POST['status'] != '' && $_POST['status'] != '-'){
	$searchQuery .= " and transaction_status = '".mysqli_real_escape_string($db, $_POST['status'])."'";
}

if (!empty($_POST['customer']) && is_array($_POST['customer'])) {
  // Sanitize and quote each customer code
  $customerList = array_map(function($cust) use ($db) {
      return "'" . mysqli_real_escape_string($db, $cust) . "'";
  }, $_POST['customer']);

  $searchQuery .= " AND customer_code IN (" . implode(',', $customerList) . ")";
}

if (!empty($_POST['supplier']) && is_array($_POST['supplier'])) {
  // Sanitize and quote each supplier code
  $supplierList = array_map(function($supplier) use ($db) {
      return "'" . mysqli_real_escape_string($db, $supplier) . "'";
  }, $_POST['supplier']);

  $searchQuery .= " AND supplier_code IN (" . implode(',', $supplierList) . ")";
}

if($_POST['vehicle'] != null && $_POST['vehicle'] != '' && $_POST['vehicle'] != '-'){
	$searchQuery .= " and lorry_plate_no1 like '%".$_POST['vehicle']."%'";
}

if($_POST['customerType'] != null && $_POST['customerType'] != '' && $_POST['customerType'] != '-'){
	$searchQuery .= " and customer_type = '".$_POST['customerType']."'";
}

if (!empty($_POST['product']) && is_array($_POST['product'])) {
  // Sanitize and quote each product code
  $productList = array_map(function($product) use ($db) {
      return "'" . mysqli_real_escape_string($db, $product) . "'";
  }, $_POST['product']);

  $searchQuery .= " AND product_code IN (" . implode(',', $productList) . ")";
}

if (!empty($_POST['rawMaterial']) && is_array($_POST['rawMaterial'])) {
  // Sanitize and quote each rawMat code
  $rawMatList = array_map(function($rawMat) use ($db) {
      return "'" . mysqli_real_escape_string($db, $rawMat) . "'";
  }, $_POST['rawMaterial']);

  $searchQuery .= " AND raw_mat_code IN (" . implode(',', $rawMatList) . ")";
}

if($_POST['destination'] != null && $_POST['destination'] != '' && $_POST['destination'] != '-'){
	$searchQuery .= " and destination = '".$_POST['destination']."'";
}

if($_POST['plant'] != null && $_POST['plant'] != '' && $_POST['plant'] != '-'){
	$searchQuery .= " and plant_code = '".$_POST['plant']."'";
}

if($_POST['purchaseOrder'] != null && $_POST['purchaseOrder'] != '' && $_POST['purchaseOrder'] != '-'){
  $searchQuery .= " and purchase_order = '".mysqli_real_escape_string($db, $_POST['purchaseOrder'])."'";
}

if($_POST['batchDrum'] != null && $_POST['batchDrum'] != '' && $_POST['batchDrum'] != '-'){
	$searchQuery .= " and batch_drum = '".$_POST['batchDrum']."'";
}

if($searchValue != ''){
  $searchQuery .= " and (transaction_id like '%".$searchValue."%' or lorry_plate_no1 like '%".$searchValue."%')";
}

$allQuery = "select count(*) as allcount from Weight where is_complete = 'Y'".$cancelCondition;
// if($_SESSION["roles"] != 'ADMIN' && $_SESSION["roles"] != 'SADMIN'){
if (($_POST['status'] == 'Sales' && !hasModulePermission('Report', 'Sales', ['view_all_plants'])) || ($_POST['status'] == 'Purchase' && !hasModulePermission('Report', 'Purchase', ['view_all_plants'])) || (in_array($_POST['status'], ['Local', 'LocalSO', 'LocalPO'], true) && !hasModulePermission('Report', 'Public', ['view_all_plants']))){
  $username = implode("', '", $_SESSION["plant"]);
  $allQuery = "select count(*) as allcount from Weight where is_complete = 'Y'".$cancelCondition." and plant_code IN ('$username')";
}

$sel = mysqli_query($db, $allQuery); 
$records = mysqli_fetch_assoc($sel);
$totalRecords = $records['allcount'];

## Total number of record with filtering
$filteredQuery = "select count(*) as allcount from Weight where is_complete = 'Y'".$cancelCondition.$searchQuery;
// if($_SESSION["roles"] != 'ADMIN' && $_SESSION["roles"] != 'SADMIN'){
if (($_POST['status'] == 'Sales' && !hasModulePermission('Report', 'Sales', ['view_all_plants'])) || ($_POST['status'] == 'Purchase' && !hasModulePermission('Report', 'Purchase', ['view_all_plants'])) || (in_array($_POST['status'], ['Local', 'LocalSO', 'LocalPO'], true) && !hasModulePermission('Report', 'Public', ['view_all_plants']))){
  $username = implode("', '", $_SESSION["plant"]);
  $filteredQuery = "select count(*) as allcount from Weight where is_complete = 'Y'".$cancelCondition." and plant_code IN ('$username')".$searchQuery;
}

$sel = mysqli_query($db, $filteredQuery);
$records = mysqli_fetch_assoc($sel);
$totalRecordwithFilter = $records['allcount'];

## Map computed columns to SQL expressions
if ($columnName == 'customer') {
  $columnName = "CASE WHEN transaction_status IN ('Sales', 'Local', 'LocalSO') THEN customer_name ELSE supplier_name END";
} elseif ($columnName == 'product_code') {
  $columnName = "CASE WHEN transaction_status IN ('Sales', 'Local', 'LocalSO') THEN product_code ELSE raw_mat_code END";
} elseif ($columnName == 'product_name') {
  $columnName = "CASE WHEN transaction_status IN ('Sales', 'Local', 'LocalSO') THEN product_name ELSE raw_mat_name END";
}

## Fetch records
$empQuery = "select * from Weight where is_complete = 'Y'".$cancelCondition.$searchQuery."order by ".$columnName." ".$columnSortOrder." limit ".$row.",".$rowperpage;
// if($_SESSION["roles"] != 'ADMIN' && $_SESSION["roles"] != 'SADMIN'){
if (($_POST['status'] == 'Sales' && !hasModulePermission('Report', 'Sales', ['view_all_plants'])) || ($_POST['status'] == 'Purchase' && !hasModulePermission('Report', 'Purchase', ['view_all_plants'])) || (in_array($_POST['status'], ['Local', 'LocalSO', 'LocalPO'], true) && !hasModulePermission('Report', 'Public', ['view_all_plants']))){
  $username = implode("', '", $_SESSION["plant"]);
  $empQuery = "select * from Weight where is_complete = 'Y'".$cancelCondition." and plant_code IN ('$username')".$searchQuery."order by ".$columnName." ".$columnSortOrder." limit ".$row.",".$rowperpage;
}

$empRecords = mysqli_query($db, $empQuery); 
$data = array();
$salesCount = 0;
$purchaseCount = 0;
$localCount = 0;

while($row = mysqli_fetch_assoc($empRecords)) {
  if($row['transaction_status'] == 'Sales'){
    $salesCount++;
  }
  else if($row['transaction_status'] == 'Purchase'){
    $purchaseCount++;
  }
  else{
    $localCount++;
  }

  $data[] = array( 
    "id"=>$row['id'],
    "transaction_id"=>$row['transaction_id'],
    "transaction_status"=>(['Local' => 'Public', 'LocalSO' => 'Public (SO)', 'LocalPO' => 'Public (PO)'][$row['transaction_status']] ?? $row['transaction_status']),
    "weight_type"=>$row['weight_type'],
    "transaction_date"=>$row['transaction_date'],
    "lorry_plate_no1"=>$row['lorry_plate_no1'],
    "lorry_plate_no2"=>$row['lorry_plate_no2'],
    "supplier_weight"=>$row['supplier_weight'],
    "customer_code"=>$row['customer_code'],
    "customer_name"=>$row['customer_name'],
    "supplier_code"=>$row['supplier_code'],
    "supplier_name"=>$row['supplier_name'],
    "customer"=>($row['transaction_status'] == 'Sales' || in_array($row['transaction_status'], ['Local', 'LocalSO'], true) ? $row['customer_name'] : $row['supplier_name']),
    "product_code"=>($row['transaction_status'] == 'Sales' || in_array($row['transaction_status'], ['Local', 'LocalSO'], true) ? $row['product_code'] : $row['raw_mat_code']),
    "product_name"=>($row['transaction_status'] == 'Sales' || in_array($row['transaction_status'], ['Local', 'LocalSO'], true) ? $row['product_name'] : $row['raw_mat_name']),
    "container_no"=>$row['container_no'],
    "invoice_no"=>$row['invoice_no'],
    "purchase_order"=>$row['purchase_order'],
    "delivery_no"=>$row['delivery_no'],
    "transporter_code"=>$row['transporter_code'],
    "transporter"=>$row['transporter'],
    "destination_code"=>$row['destination_code'],
    "destination"=>$row['destination'],
    "remarks"=>$row['remarks'],
    "gross_weight1"=>$row['gross_weight1'],
    "gross_weight1_date"=>$row['gross_weight1_date'],
    "tare_weight1"=>$row['tare_weight1'],
    "tare_weight1_date"=>$row['tare_weight1_date'],
    "nett_weight1"=>$row['nett_weight1'],
    "gross_weight2"=>$row['gross_weight2'],
    "gross_weight2_date"=>$row['gross_weight2_date'],
    "tare_weight2"=>$row['tare_weight2'],
    "tare_weight2_date"=>$row['tare_weight2_date'],
    "nett_weight2"=>$row['nett_weight2'],
    "final_weight"=>$row['final_weight'],
    "weight_different"=>$row['weight_different'],
    "is_complete"=>$row['is_complete'],
    "is_cancel"=>$row['is_cancel'],
    "is_edit"=>$row['is_edit'],
    "edit_reason"=>$row['edit_reason'],
    "cancelled_reason"=>$row['cancelled_reason'],
    "manual_weight"=>$row['manual_weight'],
    "indicator_id"=>$row['indicator_id'],
    "weighbridge_id"=>$row['weighbridge_id'],
    "created_date"=>$row['created_date'],
    "created_by"=>$row['created_by'],
    "modified_date"=>$row['modified_date'],
    "modified_by"=>$row['modified_by'],
    "indicator_id_2"=>$row['indicator_id_2'],
    "product_description"=>$row['product_description']
  );
}

## Response
$response = array(
  "draw" => intval($draw),
  "iTotalRecords" => $totalRecords,
  "iTotalDisplayRecords" => $totalRecordwithFilter,
  "aaData" => $data,
  "salesTotal" => $salesCount,
  "purchaseTotal" => $purchaseCount,
  "localTotal" => $localCount,
  "sql" => $empQuery
);

echo json_encode($response);

?>