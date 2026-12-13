<?php
session_start();
require_once "db_connect.php";
require_once "requires/permissions.php";

if(isset($_POST['userID'])){
	$id = filter_input(INPUT_POST, 'userID', FILTER_SANITIZE_STRING);
    $format = 'MODAL';
    $type = 'Weight';
    $acctType = '';

    if (isset($_POST['format']) && $_POST['format'] != ''){
        $format = $_POST['format'];
    }

    if (isset($_POST['type']) && $_POST['type'] != ''){
        $type = $_POST['type'];
    }

    if (isset($_POST['acctType']) && $_POST['acctType'] != ''){
        $acctType = $_POST['acctType'];
    }

    if ($format == 'EXPANDABLE' && $type == 'Log'){
        $canViewPrice = hasModulePermissionDb($db, 'Report', 'Audit Log', ['include_price']);

        if ($update_stmt = $db->prepare("SELECT * FROM Weight_Log WHERE id=?")) {
            $update_stmt->bind_param('s', $id);
            
            // Execute the prepared query.
            if (! $update_stmt->execute()) {
                echo json_encode(
                    array(
                        "status" => "failed",
                        "message" => "Something went wrong"
                    )); 
            }
            else{
                $result = $update_stmt->get_result();
                $message = array();
                
                foreach ($result->fetch_assoc() as $key => $row) {
                    if ($row == null){
                        $row = '';
                    }
                    $message[$key] = $row;
                }

                if (!$canViewPrice) {
                    unset($message['unit_price']);
                    unset($message['sub_total']);
                    unset($message['sst']);
                    unset($message['total_price']);
                }

                $message['can_view_price'] = $canViewPrice;

                echo json_encode(
                    array(
                        "status" => "success",
                        "message" => $message
                    ));  
            }
        }
    } elseif ($format == 'STOCKTAKE') {
        $plantCode = filter_input(INPUT_POST, 'userID', FILTER_SANITIZE_STRING);
        $declarationDate = filter_input(INPUT_POST, 'declarationDate', FILTER_SANITIZE_STRING);
        $declarationDt = DateTime::createFromFormat('d-m-Y H:i', $declarationDate);
        $batchDrum = filter_input(INPUT_POST, 'batchDrum', FILTER_SANITIZE_STRING);

        if (!$declarationDt) {
            echo json_encode(array("status" => "failed", "message" => "Invalid date/time"));
            exit;
        }

        // Incoming window: previous stock take (same plant + batch/drum) -> picked datetime
        $endDate = $declarationDt->format('Y-m-d H:i:00');
        $startDate = $declarationDt->format('Y-m-d 00:00:00'); // fallback when no previous stock take
        if ($prev_stmt = $db->prepare("SELECT declaration_datetime FROM Bitumen WHERE plant_code = ? AND batch_drum = ? AND status = '0' AND declaration_datetime < ? ORDER BY declaration_datetime DESC LIMIT 1")) {
            $prev_stmt->bind_param('sss', $plantCode, $batchDrum, $endDate);
            if ($prev_stmt->execute()) {
                $prev_result = $prev_stmt->get_result();
                if ($prev_row = $prev_result->fetch_assoc()) {
                    $startDate = $prev_row['declaration_datetime'];
                }
            }
            $prev_stmt->close();
        }

        // Handle the case for stock take to get total diesel and total lfo
        $rawMatCode = [
            'DIE001', // Diesel BT
            'LFFO001', // LFO BT
            'BTBI001', // Bitumen BT
            '3001/001', // Bitumen AJIL
            '3003/001', // Diesel AJIL
            '3003/002' // LFO AJIL
        ];
        $placeholders = implode(',', array_fill(0, count($rawMatCode), '?'));
        if ($update_stmt = $db->prepare("SELECT raw_mat_code, supplier_code, SUM(CASE WHEN supplier_weight_uom > 0 THEN 0 ELSE supplier_weight END) AS supplier_weight, SUM(CASE WHEN supplier_weight_uom > 0 THEN supplier_weight_uom ELSE 0 END) AS supplier_weight_uom FROM Weight WHERE is_complete = 'Y' AND is_cancel <> 'Y' AND status = 0 AND transaction_status = 'Purchase' AND raw_mat_code IN ($placeholders) AND plant_code = ? AND tare_weight1_date > ? AND tare_weight1_date <= ? AND batch_drum = ? GROUP BY raw_mat_code, supplier_code")) {
            $bindTypes = str_repeat('s', count($rawMatCode)) . 'ssss';
            $bindParams = array_merge($rawMatCode, [$plantCode, $startDate, $endDate, $batchDrum]);
            $update_stmt->bind_param($bindTypes, ...$bindParams);
            
            // Execute the prepared query.
            if (! $update_stmt->execute()) {
                echo json_encode(
                    array(
                        "status" => "failed",
                        "message" => "Something went wrong"
                    )); 
            }
            else{
                $result = $update_stmt->get_result();
                $message = array('dieselIncoming' => 0, 'lfoIncoming' => 0, 'bitumenIncoming' => 0, 'lfoIncomingBySupplier' => array());

                while ($row = $result->fetch_assoc()) {
                    if ($row['raw_mat_code'] == 'DIE001' || $row['raw_mat_code'] == '3003/001') {
                        // Convert kg to litre for diesel
                        if ($conversion_stmt = $db->prepare("SELECT * FROM Raw_Mat rm JOIN Raw_Mat_UOM rmu ON rm.id = rmu.raw_mat_id WHERE rm.raw_mat_code = ? AND rmu.unit_id = 2")) {
                            $conversion_stmt->bind_param('s', $row['raw_mat_code']);
                            $conversion_stmt->execute();
                            $conversion_result = $conversion_stmt->get_result();
                            
                            if ($conversion_row = $conversion_result->fetch_assoc()) {
                                $rate = (float) $conversion_row['rate'] ?? 0; // conversion rate from kg to litre
                                $litre = (float) ($row['supplier_weight_uom'] ?? 0) + ($row['supplier_weight'] ?? 0) * $rate; // typed value as-is; convert only rows without one
                                $message['dieselIncoming'] += $litre;
                            } else {
                                $message['dieselIncoming'] += 0; // Default to 0 if no conversion found
                            }
                        } else {
                            $message['dieselIncoming'] += 0; // Default to 0 if query fails
                        }

                        $conversion_stmt->close();
                    } elseif ($row['raw_mat_code'] == 'LFFO001' || $row['raw_mat_code'] == '3003/002') {
                        // Convert kg to litre for lfo
                        if ($conversion_stmt = $db->prepare("SELECT * FROM Raw_Mat rm JOIN Raw_Mat_UOM rmu ON rm.id = rmu.raw_mat_id WHERE rm.raw_mat_code = ? AND rmu.unit_id = 2")) {
                            $conversion_stmt->bind_param('s', $row['raw_mat_code']);
                            $conversion_stmt->execute();
                            $conversion_result = $conversion_stmt->get_result();
                            
                            if ($conversion_row = $conversion_result->fetch_assoc()) {
                                $rate = (float) $conversion_row['rate'] ?? 0; // conversion rate from kg to litre
                                $litre = (float) ($row['supplier_weight_uom'] ?? 0) + ($row['supplier_weight'] ?? 0) * $rate; // typed value as-is; convert only rows without one
                                $message['lfoIncoming'] += $litre;
                                $supplierCode = $row['supplier_code'] ?? '';
                                if (!isset($message['lfoIncomingBySupplier'][$supplierCode])) {
                                    $message['lfoIncomingBySupplier'][$supplierCode] = 0;
                                }
                                $message['lfoIncomingBySupplier'][$supplierCode] += $litre;
                            } else {
                                $message['lfoIncoming'] += 0; // Default to 0 if no conversion found
                            }
                        } else {
                            $message['lfoIncoming'] += 0; // Default to 0 if query fails
                        }

                        $conversion_stmt->close();
                    } elseif ($row['raw_mat_code'] == 'BTBI001' || $row['raw_mat_code'] == '3001/001') {
                        // Convert kg to mt for bitumen incoming
                        if ($conversion_stmt = $db->prepare("SELECT * FROM Raw_Mat rm JOIN Raw_Mat_UOM rmu ON rm.id = rmu.raw_mat_id WHERE rm.raw_mat_code = ? AND rmu.unit_id = 2")) {
                            $conversion_stmt->bind_param('s', $row['raw_mat_code']);
                            $conversion_stmt->execute();
                            $conversion_result = $conversion_stmt->get_result();
                            
                            if ($conversion_row = $conversion_result->fetch_assoc()) {
                                $rate = (float) $conversion_row['rate'] ?? 0; // conversion rate from kg to litre
                                $litre = (float) ($row['supplier_weight_uom'] ?? 0) + ($row['supplier_weight'] ?? 0) * $rate; // typed value as-is; convert only rows without one
                                $message['bitumenIncoming'] += $litre;
                            } else {
                                $message['bitumenIncoming'] += 0; // Default to 0 if no conversion found
                            }
                        } else {
                            $message['bitumenIncoming'] += 0; // Default to 0 if query fails
                        }

                        $conversion_stmt->close();
                    }
                }

                $update_stmt->close();
                $db->close();

                echo json_encode(
                    array(
                        "status" => "success",
                        "message" => $message
                    ));  
            }
        }
    } else{
        if ($update_stmt = $db->prepare("SELECT * FROM Weight WHERE id=?")) {
            $update_stmt->bind_param('s', $id);
            
            // Execute the prepared query.
            if (! $update_stmt->execute()) {
                echo json_encode(
                    array(
                        "status" => "failed",
                        "message" => "Something went wrong"
                    )); 
            }
            else{
                $result = $update_stmt->get_result();
                $message = array();
                
                while ($row = $result->fetch_assoc()) {
                    if ($format == 'EXPANDABLE'){
                        $message['id'] = $row['id'];

                        if ($row['transaction_status'] == 'Purchase'){
                            if ($customer_stmt = $db->prepare("SELECT * FROM Supplier WHERE supplier_code=? AND status = '0'")) {
                                $customer_stmt->bind_param('s', $row['supplier_code']);
                                $customer_stmt->execute();
                                $customer_result = $customer_stmt->get_result();
                                
                                if ($row2 = $customer_result->fetch_assoc()) {
                                    $message['name'] = $row2['name'];
                                    $message['address_line_1'] = $row2['address_line_1'] ?? '';
                                    $message['address_line_2'] = $row2['address_line_2'] ?? '';
                                    $message['address_line_3'] = $row2['address_line_3'] ?? '';
                                    $message['phone_no'] = $row2['phone_no'] ?? '';
                                    $message['fax_no'] = $row2['fax_no'] ?? '';
                                } 
                            }
                            $message['product_rawmat_name'] = $row['raw_mat_name'];
                        }else{
                            if ($customer_stmt = $db->prepare("SELECT * FROM Customer WHERE customer_code=? AND status = '0'")) {
                                $customer_stmt->bind_param('s', $row['customer_code']);
                                $customer_stmt->execute();
                                $customer_result = $customer_stmt->get_result();
                                
                                if ($row2 = $customer_result->fetch_assoc()) {
                                    $message['name'] = $row2['name'];
                                    $message['address_line_1'] = $row2['address_line_1'] ?? '';
                                    $message['address_line_2'] = $row2['address_line_2'] ?? '';
                                    $message['address_line_3'] = $row2['address_line_3'] ?? '';
                                    $message['phone_no'] = $row2['phone_no'] ?? '';
                                    $message['fax_no'] = $row2['fax_no'] ?? '';
                                }
                            } 

                            $message['product_rawmat_name'] = $row['product_name'];
                        } 
                        $message['transporter'] = $row['transporter'] ?? '';
                        $message['site_name'] = $row['site_name'] ?? '';
                        $message['destination'] = $row['destination'] ?? '';
                        $message['plant_name'] = $row['plant_name'] ?? '';
                        // Update SO popup pre-selects these filters
                        $message['plant_code'] = $row['plant_code'] ?? '';
                        $message['customer_code'] = $row['customer_code'] ?? '';
                        $message['customer_name'] = $row['customer_name'] ?? '';
                        $message['product_code'] = $row['product_code'] ?? '';
                        $message['product_name'] = $row['product_name'] ?? '';
                        $message['batch_drum'] = $row['batch_drum'] ?? '';
                        // Update PO popup pre-selects these filters
                        $message['supplier_code'] = $row['supplier_code'] ?? '';
                        $message['supplier_name'] = $row['supplier_name'] ?? '';
                        $message['raw_mat_code'] = $row['raw_mat_code'] ?? '';
                        $message['raw_mat_name'] = $row['raw_mat_name'] ?? '';
                        $message['lorry_plate_no1'] = $row['lorry_plate_no1'] ?? '';
                        $message['transaction_id'] = $row['transaction_id'] ?? '';
                        $message['transaction_status'] = $row['transaction_status'] ?? '';
                        $message['invoice_no'] = $row['invoice_no'] ?? '';
                        $message['delivery_no'] = $row['delivery_no'] ?? '';
                        $message['purchase_order'] = $row['purchase_order'] ?? '';
                        $message['gross_weight1_date'] = !empty($row['gross_weight1_date']) ? date("d/m/Y H:i:s", strtotime($row['gross_weight1_date'])) : '';
                        $message['tare_weight1_date'] = !empty($row['tare_weight1_date']) ? date("d/m/Y H:i:s", strtotime($row['tare_weight1_date'])) : '';
                        $message['created_date'] = !empty($row['created_date']) ? date("d/m/Y H:i:s", strtotime($row['created_date'] . ' +8 hours')) : '';
                        $message['manual_weight_reason'] = $row['manual_weight_reason'] ?? '';
                        $message['is_edit'] = $row['is_edit'] ?? 'N';
                        $message['edit_reason'] = $row['edit_reason'] ?? '';
                        $message['gross_weight1'] = $row['gross_weight1'] ?? '';
                        $message['tare_weight1'] = $row['tare_weight1'] ?? '';
                        $message['nett_weight1'] = $row['nett_weight1'] ?? '';
                        $message['reduce_weight'] = $row['reduce_weight'] ?? '';
                        $message['final_weight'] = $row['final_weight'] ?? '';
                        $message['order_weight'] = $row['order_weight'] ?? 0;
                        $message['po_supply_weight'] = $row['po_supply_weight'] ?? 0;

                        if ($acctType == 'DO'){
                            $soNo = $row['purchase_order'];
                            $prod = $row['product_code'];
                            $cust = $row['customer_code'];
                            $fromDate = DateTime::createFromFormat('d-m-Y H:i:s', $_POST['fromDate']);
                            $fromDateTime = $fromDate->format('Y-m-d H:i:s');
                            $toDate = DateTime::createFromFormat('d-m-Y H:i:s', $_POST['toDate']);
                            $toDateTime = $toDate->format('Y-m-d H:i:s');
                            $weighingData = array();
                            $totalDeliverAmt = 0;

                            if ($stmt = $db->prepare("
                                SELECT * 
                                FROM Weight 
                                WHERE purchase_order = ? 
                                  AND product_code = ?
                                  AND customer_code = ?
                                  AND tare_weight1_date >= ? 
                                  AND tare_weight1_date <= ? 
                                  AND is_complete = 'Y' 
                                  AND is_cancel <> 'Y' 
                                  AND status = '0' 
                                  AND transaction_status = 'Sales'
                            ")) {
                                // Bind parameters: all strings here ("sss")
                                $stmt->bind_param("sssss", $soNo, $prod, $cust, $fromDateTime, $toDateTime);
                            
                                // Execute safely
                                $stmt->execute();
                                $result = $stmt->get_result();
                            
                                while ($row = $result->fetch_assoc()) {
                                    $weighingData[] = array(
                                        "id"               => $row['id'],
                                        "transaction_id"   => $row['transaction_id'],
                                        "transaction_status"=> $row['transaction_status'],
                                        "customer_name"    => $row['customer_name'],
                                        "lorry_plate_no1"  => $row['lorry_plate_no1'],
                                        "product_name"     => $row['product_name'],
                                        "delivery_no"      => $row['delivery_no'] ?? '',
                                        "gross_weight1"    => $row['gross_weight1'],
                                        "gross_weight1_date"=> $row['gross_weight1_date'],
                                        "tare_weight1"     => $row['tare_weight1'],
                                        "tare_weight1_date"=> $row['tare_weight1_date'],
                                        "nett_weight1"     => $row['nett_weight1'],
                                        'transporter_code' => $row['transporter_code'],
                                        'transporter'      => $row['transporter'],
                                        'destination_code' => $row['destination_code'],
                                        'destination'      => $row['destination'],
                                        'unit_price'       => $row['unit_price'] ?? '0.00',
                                        'synced'           => $row['synced']
                                    );
                            
                                    $totalDeliverAmt += $row['nett_weight1'];
                                }
                            
                                $stmt->close();
                            }
                            
                            $message['totalDeliverAmt'] = $totalDeliverAmt;
                            $message['weights'] = $weighingData;

                        }elseif ($acctType == 'GR') {
                            $poNo = $row['purchase_order'];
                            $rawMatCode = $row['raw_mat_code'];
                            $supplierCode = $row['supplier_code'];
                            $fromDate = DateTime::createFromFormat('d-m-Y H:i:s', $_POST['fromDate']);
                            $fromDateTime = $fromDate->format('Y-m-d H:i:s');
                            $toDate = DateTime::createFromFormat('d-m-Y H:i:s', $_POST['toDate']);
                            $toDateTime = $toDate->format('Y-m-d H:i:s');

                            $gr_stmt = $db->prepare("
                                SELECT * 
                                FROM Weight 
                                WHERE purchase_order = ? 
                                  AND tare_weight1_date >= ? 
                                  AND tare_weight1_date <= ? 
                                  AND is_complete = 'Y' 
                                  AND is_cancel <> 'Y' 
                                  AND status = '0' 
                                  AND transaction_status = 'Purchase' 
                                  AND raw_mat_code = ? 
                                  AND supplier_code = ?
                            ");
                            $gr_stmt->bind_param('sssss', $poNo, $fromDateTime, $toDateTime, $rawMatCode, $supplierCode);
                            $gr_stmt->execute();
                            $grRecords = $gr_stmt->get_result();
                            $weighingData = array();

                            while($row = $grRecords->fetch_assoc()) {
                                $weighingData[] = array( 
                                    "id"=>$row['id'],
                                    "transaction_id"=>$row['transaction_id'],
                                    "transaction_status"=>$row['transaction_status'],
                                    "supplier_name"=>$row['supplier_name'],
                                    "lorry_plate_no1"=>$row['lorry_plate_no1'],
                                    "raw_mat_name"=>$row['raw_mat_name'],
                                    "delivery_no"=>$row['delivery_no'] ?? '',
                                    "gross_weight1"=>$row['gross_weight1'],
                                    "gross_weight1_date"=>$row['gross_weight1_date'],
                                    "tare_weight1"=>$row['tare_weight1'],
                                    "tare_weight1_date"=>$row['tare_weight1_date'],
                                    "nett_weight1"=>$row['nett_weight1'],
                                    'transporter_code' => $row['transporter_code'],
                                    'transporter' => $row['transporter'],
                                    'destination_code' => $row['destination_code'],
                                    'destination' => $row['destination'],
                                    'unit_price' => $row['unit_price'] ?? '0.00',
                                    'supplier_weight' => $row['supplier_weight'],
                                    'synced' => $row['synced']
                                );
                            }
                            $gr_stmt->close();

                            $message['weights'] = $weighingData;
                        }
                    }else{
                        $message['id'] = $row['id'];
                        $message['transaction_id'] = $row['transaction_id'];
                        $message['transaction_status'] = $row['transaction_status'];
                        $message['weight_type'] = $row['weight_type'];
                        $message['customer_type'] = $row['customer_type'];
                        $message['transaction_date'] = $row['transaction_date'];
                        $message['lorry_plate_no1'] = $row['lorry_plate_no1'];
                        $message['lorry_plate_no2'] = $row['lorry_plate_no2'];
                        $message['supplier_weight_uom'] = $row['supplier_weight_uom'];
                        $message['po_supply_weight'] = $row['po_supply_weight'];
                        $message['order_weight'] = $row['order_weight'];
                        $message['order_weight_uom'] = $row['order_weight_uom'];
                        $message['tin_no'] = $row['tin_no'];
                        $message['id_no'] = $row['id_no'];
                        $message['id_type'] = $row['id_type'];
                        $message['customer_code'] = $row['customer_code'];
                        $message['customer_name'] = $row['customer_name'];
                        $message['plant_code'] = $row['plant_code'];
                        $message['plant_name'] = $row['plant_name'];
                        $message['agent_code'] = $row['agent_code'];
                        $message['agent_name'] = $row['agent_name'];
                        $message['supplier_code'] = $row['supplier_code'];
                        $message['supplier_name'] = $row['supplier_name'];
                        $message['product_code'] = $row['product_code'];
                        $message['product_name'] = $row['product_name'];
                        $message['ex_del'] = $row['ex_del'];
                        $message['raw_mat_code'] = $row['raw_mat_code'];
                        $message['raw_mat_name'] = $row['raw_mat_name'];
                        $message['site_code'] = $row['site_code'];
                        $message['site_name'] = $row['site_name'];
                        $message['container_no'] = $row['container_no'];
                        $message['invoice_no'] = $row['invoice_no'];
                        $message['purchase_order'] = $row['purchase_order'];
                        $message['delivery_no'] = $row['delivery_no'];
                        $message['transporter_code'] = $row['transporter_code'];
                        $message['transporter'] = $row['transporter'];
                        $message['destination_code'] = $row['destination_code'];
                        $message['destination'] = $row['destination'];
                        $message['remarks'] = $row['remarks'];
                        $message['manual_weight_reason'] = $row['manual_weight_reason'];
                        $message['gross_weight1'] = $row['gross_weight1'];
                        $message['gross_weight1_date'] = $row['gross_weight1_date'];
                        $message['tare_weight1'] = $row['tare_weight1'];
                        $message['tare_weight1_date'] = $row['tare_weight1_date'];
                        $message['nett_weight1'] = $row['nett_weight1'];
                        $message['gross_weight2'] = $row['gross_weight2'];
                        $message['gross_weight2_date'] = $row['gross_weight2_date'];
                        $message['tare_weight2'] = $row['tare_weight2'];
                        $message['tare_weight2_date'] = $row['tare_weight2_date'];
                        $message['nett_weight2'] = $row['nett_weight2'];
                        $message['reduce_weight'] = $row['reduce_weight'];
                        $message['final_weight'] = $row['final_weight'];
                        $message['weight_different'] = $row['weight_different'];
                        $message['is_complete'] = $row['is_complete'];
                        $message['is_edit'] = $row['is_edit'];
                        $message['edit_reason'] = $row['edit_reason'];
                        $message['is_cancel'] = $row['is_cancel'];
                        $message['manual_weight'] = $row['manual_weight'];
                        $message['indicator_id'] = $row['indicator_id'];
                        $message['weighbridge_id'] = $row['weighbridge_id'];
                        $message['created_date'] = $row['created_date'];
                        $message['created_by'] = $row['created_by'];
                        $message['modified_date'] = $row['modified_date'];
                        $message['modified_by'] = $row['modified_by'];
                        $message['indicator_id_2'] = $row['indicator_id_2'];
                        $message['product_description'] = $row['product_description'];
                        $message['unit_price'] = $row['unit_price'];
                        $message['sub_total'] = $row['sub_total'];
                        $message['sst'] = $row['sst'];
                        $message['total_price'] = $row['total_price'];
                        $message['final_weight'] = $row['final_weight'];
                        $message['load_drum'] = $row['load_drum'];
                        $message['no_of_drum'] = $row['no_of_drum'];
                        $message['batch_drum'] = $row['batch_drum'];

                        $message['sales_order_status'] = '';
                        $message['sales_order_closed'] = false;
                        $message['sales_order_days_closed'] = null;
                        if ($row['transaction_status'] == 'Sales') {
                            if ($so_stmt = $db->prepare("SELECT status, DATEDIFF(NOW(), closed_date) AS days_closed FROM Sales_Order WHERE order_no=? AND customer_code=? AND product_code=? AND deleted='0' LIMIT 1")) {
                                $so_stmt->bind_param('sss', $row['purchase_order'], $row['customer_code'], $row['product_code']);
                                $so_stmt->execute();
                                $so_result = $so_stmt->get_result();

                                if ($so_row = $so_result->fetch_assoc()) {
                                    $message['sales_order_status'] = $so_row['status'];
                                    $message['sales_order_closed'] = ($so_row['status'] == 'Close' || $so_row['status'] == 'Closed');
                                    $message['sales_order_days_closed'] = $so_row['days_closed'];
                                }

                                $so_stmt->close();
                            }
                        }

                        $message['purchase_order_status'] = '';
                        $message['purchase_order_closed'] = false;
                        $message['purchase_order_days_closed'] = null;
                        if ($row['transaction_status'] == 'Purchase') {
                            if ($po_stmt = $db->prepare("SELECT status, DATEDIFF(NOW(), closed_date) AS days_closed FROM Purchase_Order WHERE po_no=? AND supplier_code=? AND raw_mat_code=? AND deleted='0' LIMIT 1")) {
                                $po_stmt->bind_param('sss', $row['purchase_order'], $row['supplier_code'], $row['raw_mat_code']);
                                $po_stmt->execute();
                                $po_result = $po_stmt->get_result();

                                if ($po_row = $po_result->fetch_assoc()) {
                                    $message['purchase_order_status'] = $po_row['status'];
                                    $message['purchase_order_closed'] = ($po_row['status'] == 'Close' || $po_row['status'] == 'Closed');
                                    $message['purchase_order_days_closed'] = $po_row['days_closed'];
                                }

                                $po_stmt->close();
                            }
                        }

                        if ($update_stmt2 = $db->prepare("SELECT * FROM Vehicle WHERE veh_number=?")) {
                            $update_stmt2->bind_param('s', $row['lorry_plate_no1']);
                            $update_stmt2->execute();
                            $result2 = $update_stmt2->get_result();
                            
                            if ($row2 = $result2->fetch_assoc()) {
                                $message['vehicleNoTxt'] = null; // Replace "123" with the actual value if needed
                            } 
                            else {
                                $message['vehicleNoTxt'] = $row['lorry_plate_no1']; // Debugging line
                            }
                        } 
                        else {
                            // Log error if the statement couldn't be prepared
                            $message['vehicleNoTxt'] = $db->error;
                        }
                    
                        // Check and retrieve vehicle details for lorry_plate_no2
                        if ($update_stmt3 = $db->prepare("SELECT * FROM Vehicle WHERE veh_number=?")) {
                            $update_stmt3->bind_param('s', $row['lorry_plate_no2']);
                            $update_stmt3->execute();
                            $result3 = $update_stmt3->get_result();
                            
                            if ($row3 = $result3->fetch_assoc()) {
                                $message['vehicleNoTxt2'] = null; // Replace "123" with the actual value if needed
                            } 
                            else {
                                $message['vehicleNoTxt2'] = $row['lorry_plate_no2']; // Debugging line
                            }
                        } 
                        else {
                            // Log error if the statement couldn't be prepared
                            $message['vehicleNoTxt2'] = $db->error;
                        }
                    }
                }
                
                echo json_encode(
                    array(
                        "status" => "success",
                        "message" => $message
                    ));   
            }
        }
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
