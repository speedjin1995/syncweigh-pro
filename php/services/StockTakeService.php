<?php
require_once __DIR__ . '/../requires/functions.php';

/**
 * StockTakeService
 *
 * Stock Take (Bitumen) tank calculations, shared by the modal endpoints
 * (calculateBitumen.php, calculateLiquid.php, getPreviousStockTake.php)
 * and bulkRefreshStockTake.php. Errors are thrown as RuntimeException.
 */
class StockTakeService
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * Bitumen tank weight from level (mm) and temperature.
     * Lookup table hit returns [observedMT] only; otherwise [weight, volume, sg, tcf, observedMT].
     */
    public function calculateBitumen($plantId, $batchDrum, $level, $temp, $assetId)
    {
        // Lookup table levels are in cm
        $levelCm = (string) (floatval($level) / 10);
        $lookup = $this->lookupVolume('BITULOOKUP', $plantId, $batchDrum, $levelCm);
        if ($lookup !== null) {
            return array('observedMT' => floatval($lookup));
        }

        $calculationIdSG = getCalculationId($this->db, $plantId, $batchDrum, 'BITUSG');
        $calculationIdLevel = getCalculationId($this->db, $plantId, $batchDrum, 'BITULEVEL');

        // BITUSG is optional: without it, SG and TCF default to 1
        if (!$calculationIdLevel) {
            throw new RuntimeException("Invalid tank configuration");
        }

        $volume = getVolumeFromLevel($this->db, $calculationIdLevel, $level);

        // Asset "Temperature (SG)" flag: Y = multiply volume by SG, otherwise level only
        $useSg = 'N';
        if ($asset_stmt = $this->db->prepare("SELECT use_sg FROM Assets WHERE id = ? AND deleted = 0 LIMIT 1")) {
            $assetIdInt = intval($assetId);
            $asset_stmt->bind_param("i", $assetIdInt);
            if ($asset_stmt->execute()) {
                $assetRow = $asset_stmt->get_result()->fetch_assoc();
                if ($assetRow && $assetRow['use_sg'] === 'Y') {
                    $useSg = 'Y';
                }
            }
            $asset_stmt->close();
        }

        if ($useSg === 'Y' && !$calculationIdSG) {
            throw new RuntimeException("Invalid tank configuration");
        }

        if ($useSg === 'Y') {
            $sg = getSG($this->db, $calculationIdSG, $temp);
        }
        else {
            $sg = 1;
        }

        if ($calculationIdSG) {
            $tcf = getTCF($this->db, $calculationIdSG, $temp);
        }
        else {
            $tcf = 1;
        }

        if ($volume === null || $sg === null) {
            throw new RuntimeException("Calculation data missing");
        }

        $observedMT = getTonnes($volume, $sg);

        return array(
            'weight' => $observedMT * $tcf,
            'volume' => $volume,
            'sg' => $sg,
            'tcf' => $tcf,
            'observedMT' => $observedMT
        );
    }

    /**
     * LFO / diesel tank volume from level, rounded to whole litres.
     * Returns [volumeLitres, volumeKg, volumeMt] (plus the dimensions when calculated).
     */
    public function calculateLiquid($rawMatCode, $diameter, $length, $height, $plantId, $batchDrum)
    {
        if ($rawMatCode == 'LFFO001' || $rawMatCode == '3003/002') {
            $type = 'LFOLOOKUP';
        }
        else if ($rawMatCode == 'DIE001' || $rawMatCode == '3003/001') {
            $type = 'DIESELLOOKUP';
        }
        else {
            throw new RuntimeException("Unknown raw material " . $rawMatCode);
        }

        $rate = 0;
        if ($stmt = $this->db->prepare("SELECT rmu.rate FROM Raw_Mat rm LEFT JOIN Raw_Mat_UOM rmu ON rm.id = rmu.raw_mat_id WHERE rm.raw_mat_code = ? AND rm.status = 0 AND rmu.unit_id = 2 LIMIT 1")) {
            $stmt->bind_param("s", $rawMatCode);
            if ($stmt->execute()) {
                $rawMat = $stmt->get_result()->fetch_assoc();
                if ($rawMat) {
                    $rate = floatval($rawMat['rate']);
                }
            }
            $stmt->close();
        }
        if ($rate == 0) {
            throw new RuntimeException("Raw material rate not set for " . $rawMatCode);
        }

        $lookup = $this->lookupVolume($type, $plantId, $batchDrum, (string) $height);
        if ($lookup !== null) {
            $volumeLitres = round(floatval($lookup));
            $volumeKg = $volumeLitres / $rate;

            return array(
                'volumeLitres' => $volumeLitres,
                'volumeKg' => $volumeKg,
                'volumeMt' => $volumeKg / 1000
            );
        }

        if ($diameter <= 0 || $length <= 0 || $height < 0) {
            throw new RuntimeException("Invalid dimensions");
        }

        $volumeLitres = round(calculateLFOVolumeLitres($diameter, $length, $height));
        $volumeKg = (float) $volumeLitres / $rate;

        return array(
            'diameter' => $diameter,
            'length' => $length,
            'height' => $height,
            'volumeLitres' => $volumeLitres,
            'volumeKg' => $volumeKg,
            'volumeMt' => $volumeKg / 1000
        );
    }

    /**
     * Latest stock take before $before (Y-m-d H:i:s) with LFO or diesel stock.
     * Returns [id, declaration_datetime, previous_lfo, previous_diesel], or an empty array.
     */
    public function getPreviousStockTake($plantId, $batchDrum, $before)
    {
        if (!($stmt = $this->db->prepare("SELECT id, declaration_datetime, lfo, diesel FROM Bitumen WHERE plant_id=? AND batch_drum=? AND status='0' AND declaration_datetime<? AND ((JSON_EXTRACT(diesel, '$.totalDiesel') IS NOT NULL AND JSON_EXTRACT(diesel, '$.totalDiesel') > 0) OR (JSON_EXTRACT(lfo, '$.totalLfo') IS NOT NULL AND JSON_EXTRACT(lfo, '$.totalLfo') > 0)) ORDER BY declaration_datetime DESC LIMIT 1"))) {
            throw new RuntimeException("Something went wrong");
        }
        $stmt->bind_param('sss', $plantId, $batchDrum, $before);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException("Something went wrong");
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $message = array();
        if ($row) {
            $lfo = json_decode($row['lfo'], true);
            $diesel = json_decode($row['diesel'], true);
            $message['id'] = $row['id'];
            $message['declaration_datetime'] = $row['declaration_datetime'];
            $message['previous_lfo'] = $lfo['totalLfoLitre'] ?? 0;
            $message['previous_diesel'] = $diesel['totalDiesel'] ?? 0;
        }
        return $message;
    }

    // Exact level match in a preset lookup table; null when there is none
    private function lookupVolume($type, $plantId, $batchDrum, $level)
    {
        if (!($stmt = $this->db->prepare("SELECT cv.volume FROM Calculations c JOIN Calculation_Value cv ON cv.calculation_id = c.id WHERE c.type = ? AND c.plant_id = ? AND c.batch_drum = ? AND cv.level = ? AND c.deleted = 0 AND cv.deleted = 0 LIMIT 1"))) {
            throw new RuntimeException($this->db->error);
        }
        $stmt->bind_param("ssss", $type, $plantId, $batchDrum, $level);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new RuntimeException($error);
        }
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }
        return $row['volume'];
    }
}
