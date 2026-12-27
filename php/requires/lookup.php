<?php
function convertDatetimeToDate($datetime){
    $date = new DateTime($datetime);
  
    return $date->format('d/m/Y'); 
}

// Build an "and column IN (...)" filter from a multi-select value (array or comma separated string)
function buildCodeInFilter($db, $column, $value) {
    if (!is_array($value)) {
        $value = explode(',', (string)$value);
    }

    $codes = array();
    foreach ($value as $code) {
        $code = trim($code);

        if ($code !== '' && $code !== '-') {
            $codes[] = "'" . mysqli_real_escape_string($db, $code) . "'";
        }
    }

    if (count($codes) === 0) {
        return '';
    }

    return " and ".$column." IN (" . implode(',', $codes) . ")";
}

function searchCustomerByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Customer WHERE customer_code=? AND status='0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchSupplierByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Supplier WHERE supplier_code=? AND status='0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantCodeById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['plant_code'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE plant_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantIdByName($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE name=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantByName($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE name=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchPlantById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProjectByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Site WHERE site_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchTransporterNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Transporter WHERE transporter_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Product WHERE product_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductIdByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Product WHERE product_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductIdByName($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Product WHERE name=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductBasicUomByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT Unit.* FROM Product JOIN Unit ON Product.basic_uom = Unit.id WHERE product_code=? AND Product.status = '0' AND Unit.status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['unit'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchProductWithBasicUomByName($value, $db) {
    $id = null;

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT Product.*, Unit.unit FROM Product LEFT JOIN Unit ON Product.basic_uom = Unit.id WHERE name=? AND Product.status = '0' AND Unit.status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchUnitById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Unit WHERE id=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['unit'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

/*
 * Default UOM used when a product / raw material has no basic UOM or KG rate set up.
 * Returns array('id' => Unit.id, 'unit' => unit label)
 */
function getDefaultUom($db) {
    return array('id' => searchUnitIdByCode('MT', $db), 'unit' => 'MT');
}

/*
 * KG conversion of a product ($type 'SO', id = Product.id) or raw material ($type 'PO', id = Raw_Mat.id).
 * KG x rate = basic UOM quantity.
 * No KG rate set (unit_id 2): basic UOM KG -> rate 1, anything else -> default MT (rate 0.001).
 * Returns array('rate' => float, 'basic_uom' => unit label, 'is_default' => true when no KG rate was found)
 */
function getKgConversion($value, $type, $db) {
    $basicUomId = '';
    $rate = 0;

    if ($type == 'PO') {
        $itemQuery = "SELECT basic_uom FROM Raw_Mat WHERE id=?";
        $uomQuery = "SELECT rate FROM Raw_Mat_UOM WHERE raw_mat_id=? AND unit_id='2' AND status='0' LIMIT 1";
    } else {
        $itemQuery = "SELECT basic_uom FROM Product WHERE id=?";
        $uomQuery = "SELECT rate FROM Product_UOM WHERE product_id=? AND unit_id='2' AND status='0' LIMIT 1";
    }

    if(isset($value) && $value != ''){
        if ($select_stmt = $db->prepare($itemQuery)) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $basicUomId = $row['basic_uom'];
            }
            $select_stmt->close();
        }

        if ($select_stmt = $db->prepare($uomQuery)) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $rate = (float) $row['rate'];
            }
            $select_stmt->close();
        }
    }

    $basicUom = searchUnitById($basicUomId, $db);

    if ($rate > 0) {
        return array('rate' => $rate, 'basic_uom' => $basicUom, 'is_default' => false);
    }

    if (strtoupper($basicUom) == 'KG') {
        return array('rate' => 1, 'basic_uom' => $basicUom, 'is_default' => true);
    }

    $defaultUom = getDefaultUom($db);
    return array('rate' => 0.001, 'basic_uom' => $defaultUom['unit'], 'is_default' => true);
}

function searchUnitIdByCode($value, $db) {
    $id = '';

    if(isset($value)){
        $value = strtoupper($value);

        if ($select_stmt = $db->prepare("SELECT * FROM Unit WHERE UPPER(unit)=?")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE raw_mat_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawMatIdByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE raw_mat_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['id'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawMatByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE raw_mat_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawMatByName($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE name=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row;
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawMatCodeById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE id=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['raw_mat_code'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchRawMatNameById($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE id=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchAgentNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Agents WHERE agent_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchDestinationNameByCode($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Destination WHERE destination_code=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['name'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchDestinationCodeByName($value, $db) {
    $id = '';

    if(isset($value)){
        if ($select_stmt = $db->prepare("SELECT * FROM Destination WHERE name=? AND status = '0'")) {
            $select_stmt->bind_param('s', $value);
            $select_stmt->execute();
            $result = $select_stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $id = $row['destination_code'];
            }
            $select_stmt->close();
        }
    }

    return $id;
}

function searchFilePathById($value, $db) {
    $id = null;

    if ($select_stmt = $db->prepare("SELECT * FROM files WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $id = $row['filepath'];
        }
        $select_stmt->close();
    }

    return $id;
}

function searchNamebyId($value, $db) {
    $id = null;

    if ($select_stmt = $db->prepare("SELECT * FROM Users WHERE username=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $id = $row['name'];
        }
        $select_stmt->close();
    }

    return $id;
}

function searchCancelReasonById($value, $db) {
    $id = null;

    if ($select_stmt = $db->prepare("SELECT * FROM Reasons WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $id = $row['reason'];
        }
        $select_stmt->close();
    }

    return $id;
}

function excelSerialToDate($serial) {
    // Excel date starts from 1900-01-01, subtract 1 for correct calculation
    $baseDate = strtotime('1899-12-30');
    return date('Y-m-d', strtotime("+$serial days", $baseDate));
}

####################################### Audit Log Lookup #######################################
function searchActionNameById($value, $db) {
    $id = null;

    if ($select_stmt = $db->prepare("SELECT * FROM Log_Action WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $id = $row['description'];
        }
        $select_stmt->close();
    }

    return $id;
}

function searchCustomerAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Customer WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchDestinationAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Destination WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchProductAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Product WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchRawMatAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Raw_Mat WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchSupplierAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Supplier WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchVehicleAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Vehicle WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchAgentAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Agents WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchTransporterAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Transporter WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchUnitAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Unit WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchUserAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Users WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchPlantAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Plant WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchSiteAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Site WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchWeightAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Customer WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchSoAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Customer WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

function searchPoAuditById($value, $db) {
    $data = array();

    if ($select_stmt = $db->prepare("SELECT * FROM Customer WHERE id=?")) {
        $select_stmt->bind_param('s', $value);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $data = $row;
        }
        $select_stmt->close();
    }

    return $data;
}

?>