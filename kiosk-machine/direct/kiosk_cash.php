<?php
global $db, $user;
show_error();
$money      = isset($_GET['money']) ? ($_GET['money']/100) : 0;
$currency   = isset($_GET['currency']) ? $_GET['currency'] : "USD";
$timestamp	= isset($_GET['timestamp']) ? $_GET['timestamp'] : "";
$hash	    = isset($_GET['hash']) ? $_GET['hash'] : "";
$guid	    = isset($_GET['guid'])?$_GET['guid']:"";
$mname	    = isset($_GET['machine']) ? $_GET['machine'] : "";
$is_test    = isset($_GET['is_test']) ? $_GET['is_test'] : "0";
$is_closed  = isset($_GET['closed']) && $_GET['closed']=="1";

if($is_closed){
    $dbtable    = new DBTable($db,"kiosk_machine");
    $kiosk      = $dbtable ->select(array("name"=>$mname));
    $code       = ($kiosk != null && isset($kiosk->code)) ? $kiosk->code : "";
    
    $response  = "======= INSERT ON ".date("Y-m-d H:i:s")."==========\n";
    $response .= "Closed       : 1\n";
    $response .= "machine      : $mname\n";
    $machine_hash       =  md5($code."-".$mname."-".$timestamp);
    if($machine_hash == $hash){
        $query = "";
        require_once "kiosk-machine/function/get_bill_acceptor_money.php";
         clear_bill_acceptor_token($db,$mname);
        $response .= "Accepted      : Yes\n";
    }else{
        $response .= "Accepted      : No\n";
    }
    $response .= "Hash      : $hash\n";
    $response .= "Machine Hash      : $machine_hash\n";
    echo $response;
    return;
}

$cur_date   = date("Y-m-d H:i:s");
$acc_status = 0;
$response  = "======= INSERT ON ".date("Y-m-d H:i:s")."==========\n";
$response .= "Money       : ".$currency." ".$money."\n";
$response .= "Time        : ".$timestamp."\n";
$response .= "Hash NV9+   : ".$hash."\n";
$response .= "GUID        : ".$guid."\n";
$response .= "is Test     : ".($is_test=="1"?"Yes":"No")."\n";

if($is_test=="1" && getSettings($db,"kiosk-accept-test","0")=="0"){
    /**this is test but not accept test */
    $response .= "Error       : Test Not Accept \n";
}else{
    $date       = date("Y-m-d H:i:s");
    $dbtable    = new DBTable($db,"kiosk_machine");
    $kiosk      = $dbtable ->select(array("name"=>$mname));
    if($kiosk==null){
        /**kiosk machine not found in database */
        $response .= "Error       : Kiosk Not Found\n";
    }else{
        $delay      = $kiosk->second_delay*1 >10 ?$kiosk->second_delay:10;
        
        $diff = strtotime($cur_date) - strtotime($timestamp);
        if($diff>$delay){
            /**response too long probably because delay */
            $response .= "Error       : Time Out = ".$delay."s < ".$diff."s\n";
            $response .= "Current Time: ".$cur_date."\n";
            $response .= "Send Time   : ".$timestamp."\n";
        }else{
            $code        = $kiosk->code;
            $server_hash = md5($code."-".$mname."-".$timestamp."-".$_GET['money']."-".$currency);
            if(strlen($hash)<32){
                $response .= "Client Add Hash : $hash \n";
                $hash     = "00".$hash;
                $response .= "To Client Hash : $hash \n";
            }
            if($server_hash!=strtolower($hash) ){
                /**bill reject because hash wrong */
                $response .= "Error       : Hash Rejected\n";
                $response .= "Server Hash : ".$server_hash."\n";
                $response .= "Machine Hash: ".$hash."\n";
            }else{
                require_once "kiosk-machine/function/kiosk_refill_helper.php";
                $mdbtable = new DBTable($db,"kiosk_money");
                $hashExists = $db->get_var("SELECT id FROM kiosk_money WHERE gen_hash='" . kiosk_sql_escape($db, $server_hash) . "' AND (prop IS NULL OR prop!='del') LIMIT 1");
                $guidExists = (!$hashExists && $guid !== "")
                    ? $db->get_var("SELECT id FROM kiosk_money WHERE guid='" . kiosk_sql_escape($db, $guid) . "' AND (prop IS NULL OR prop!='del') LIMIT 1")
                    : null;
                if($hashExists){
                    /**already save in server */
                    $response .= "Error       : Hash Already Saved\n";
                    $response .= "Server Hash : ".$server_hash."\n";
                    $response .= "Machine Hash: ".$hash."\n";
                }else if($guidExists){
                    /**already save in server */
                    $response .= "Error       : Guid Already Saved\n";
                    $response .= "Guid : ".$guid."\n";
                    $response .= "Machine Hash: ".$hash."\n";
                }else{
                    /**new saving */
                    require_once "kiosk-machine/function/kiosk_refill_mode.php";
                    list($isRefill, $refill_by, $is_refill_grace) = kiosk_is_refill_deposit($db, $kiosk, $timestamp);
                    $log_access_id = "0";
                    $log_access_menu = "";
                    if (!$isRefill) {
                        require_once "kiosk-machine/function/get_bill_acceptor_money.php";
                        $log_access = get_log_id($db,$mname);
                        if($log_access!=null){
                            $log_access_id = $log_access->id;
                            $log_access_menu = $log_access->menu;
                        }
                    }

                    if(trim($kiosk->machine_currency)!=""){
                        $currency = trim($kiosk->machine_currency);
                    }

                    $newd['money']          = $money;
                    $newd['currency']       = $currency;
                    $newd['code']           = $code;
                    $newd['guid']           = $guid;
                    $newd['gen_datetime']   = $timestamp;
                    $newd['gen_hash']       = $server_hash;
                    $newd['second_delay']   = $diff;
                    $newd['machine']        = $mname;
                    $newd['dtime']          = $cur_date;
                    $newd['id_access_log']  = $log_access_id;
                    $newd['menu']           = $log_access_menu;
                    if($isRefill){
                        /**refill mode (or late refill report right after switching back to payment) */
                        $newd['status']         = 1;
                        $newd['tax_bind']       = "Refill By ".$refill_by;
                        $response .= "State       : As Refill By $refill_by ".($is_refill_grace?"(grace after switch to payment)":"")."\n";
                    }else{
                        /**new saving */
                        $newd['status']         = 0;
                        $newd['tax_bind']       = 0;                        
                        $response .= "State       : As Payment\n";
                    }
                    
                    $mdbtable->insert($newd);
                    $response .= "Success     : Coin/Money Accepted\n";
                    $acc_status = 1;

                    // Update cached machine totals incrementally in O(1) (recovers via range SUM only on period rollover)
                    kiosk_update_machine_totals($db, $kiosk, (float)$money, $cur_date);

                    // Broadcast real-time WSS notice:
                    // - In refill mode, rate-limit dashboard refill notice and avoid waking customer checkout pollers.
                    // - In payment mode, emit targeted cash-inserted-<machine> + fallback cash_inserted immediately.
                    try {
                        if ($isRefill) {
                            if (kiosk_should_emit_refill_wss($mname, 2)) {
                                kiosk_emit_refill_wss($db, $mname, doubleval($money), (string)$currency);
                            }
                        } else {
                            require_once "smis-base/class/MessageBrokerManager.php";
                            $mbm = MessageBrokerManager::getInstance($db);
                            if (method_exists($mbm, "addPublicEventTrigger")) {
                                $cashPayload = array(
                                    "machine" => (string)$mname,
                                    "money" => doubleval($money),
                                    "currency" => (string)$currency,
                                    "timestamp" => time()
                                );
                                // 1. Dedicated targeted per-machine event (only this specific kiosk machine receives it)
                                $mbm->addPublicEventTrigger("kiosk-machine", "cash-inserted-" . $mname, $cashPayload);
                                // 2. Generic broadcast event as fallback
                                $mbm->addPublicEventTrigger("kiosk-machine", "cash_inserted", $cashPayload);
                            }
                        }
                    } catch (Throwable $e) {
                        // Suppress error so cash acceptance response is never blocked
                    }

                    // Send Telegram notification per insert ONLY in payment mode;
                    // refill dumps emit one consolidated summary when switching back to payment mode.
                    if (!$isRefill) {
                        try {
                            if(file_exists("lib-telegram/function/telegram_send_text.php")){
                                require_once "lib-telegram/function/telegram_send_text.php";
                                $telegram_channel = trim((string)($kiosk->channel_telegram ?? ""));
                                telegram_send_text($db,"Coin Put As Payment  at ".$cur_date." with amout ".$currency." ".$money, $telegram_channel===""?"kiosk-machine":$telegram_channel);
                            }
                        } catch (\Throwable $e) {
                            // Suppress telegram errors so cash acceptance never fails
                        }
                    }

                    $cmdUsername = (isset($user) && is_object($user) && method_exists($user, "getUsername")) ? $user->getUsername() : "system";
                    if (!$isRefill) {
                        kiosk_sync_box_route_commands($db, (string)$kiosk->name, $cmdUsername);
                    }


                    //save state if cashbox
                    if(isset($_GET['state']) && $_GET['state']=="cashbox"){
                        $newx['money']          = $money;
                        $newx['currency']       = $currency;
                        $newx['guid']           = $guid;
                        $newx['gen_datetime']   = $timestamp;
                        $newx['gen_hash']       = $server_hash;
                        $newx['machine']        = $mname;
                        $newx['dtime']          = $cur_date;
                        $xtable = new DBTable($db,"kiosk_cashbox");
                        $xtable->insert($newx);
                    }

                }
            }
        }    
    }
}

$response .= "============= PROCESS END =====================\n";

/**acceess log to database */
$newlog['money']          = $money;
$newlog['currency']       = $currency;
$newlog['gen_datetime']   = $timestamp;
$newlog['gen_hash']       = $hash;
$newlog['machine']        = $mname;
$newlog['dtime']          = $cur_date;
$newlog['dlog']           = $response;
$newlog['status']         = $acc_status;
$newlog['guid']           = $guid;
$lobtable = new DBTable($db,"kiosk_money_log");
$lobtable ->insert($newlog);

/**access log to file*/
try{
    $my_file = 'smis-temp/'.date("Y_m_d").'_bill_acceptor.txt';
    $handle  = @fopen($my_file, 'a');
    if ($handle) {
        fwrite($handle, $response);
        fclose($handle);
        $response .= "INFO : Log Saved ".$currency." ".$money."\n";
    } else {
        $response .= "INFO : Log Not Saved Unable to open log file\n";
    }
}catch(Exception $e){
    $response .= "INFO : Log Not Saved ".$e->getMessage()."\n";
}
$response .= "===================== END =====================\n\n\n";
echo $response;

//require_once "kiosk/function/send_bot_telegram.php";
//send_bot_telegram($db,$response);
