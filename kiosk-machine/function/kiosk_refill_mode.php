<?php

/**
 * @brief Switch a kiosk machine between refill and payment mode.
 *        Besides the legacy `refill` / `refill_by` flags, it records
 *        `refill_last_by` and `refill_off_time` so that late bill/coin
 *        reports (notes inserted during refill but delivered after the
 *        switch, or notes inserted before the machine processed
 *        spo_scs_disable) are still saved as refill instead of becoming
 *        unclaimed payment money that the next customer would receive.
 * @param Database $db
 * @param int|string $machineId
 * @param bool $enabled
 * @param string $username
 * @return void
 */
function kiosk_set_refill_mode($db, $machineId, $enabled, $username){
    $dbtable = new DBTable($db, "kiosk_machine");
    $dbtable->update(array("refill" => $enabled ? 1 : 0, "refill_by" => $enabled ? $username : ""), array("id" => $machineId));
    /** new columns are updated separately so the core toggle never fails before the DB migration runs */
    if($enabled){
        $dbtable->update(array("refill_last_by" => $username), array("id" => $machineId));
    }else{
        $dbtable->update(array("refill_off_time" => date("Y-m-d H:i:s")), array("id" => $machineId));
    }
}

/**
 * @brief Decide whether an incoming deposit must be saved as refill.
 * @param Database $db
 * @param object $kiosk kiosk_machine row
 * @param string $noteTimestamp device timestamp of the inserted note/coin
 * @return array [bool is_refill, string refill_by, bool is_grace]
 */
function kiosk_is_refill_deposit($db, $kiosk, $noteTimestamp){
    if((string)$kiosk->refill === "1"){
        return array(true, (string)$kiosk->refill_by, false);
    }
    $offTime = isset($kiosk->refill_off_time) ? trim((string)$kiosk->refill_off_time) : "";
    if($offTime === "" || $offTime === "0000-00-00 00:00:00"){
        return array(false, "", false);
    }
    $grace   = intval(getSettings($db, "kiosk-refill-grace-second", "30"));
    if($grace < 0){
        $grace = 0;
    }
    $offTs   = strtotime($offTime);
    $noteTs  = strtotime((string)$noteTimestamp);
    $nowTs   = time();
    if($offTs === false){
        return array(false, "", false);
    }
    if($noteTs === false){
        $noteTs = $nowTs;
    }
    /** note inserted before the switch, or within the grace window after it */
    if($noteTs <= $offTs + $grace && $nowTs <= $offTs + $grace + 120){
        $by = isset($kiosk->refill_last_by) ? trim((string)$kiosk->refill_last_by) : "";
        return array(true, $by === "" ? "late refill" : $by, true);
    }
    return array(false, "", false);
}
