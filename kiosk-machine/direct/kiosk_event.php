<?php 
/**this is where macine sent an event */
global $db;
global $user;
global $querylog;
$machine = $_POST['machine'];
if (!function_exists("kiosk_machine_send_machine_telegram")) {
    function kiosk_machine_send_machine_telegram($db, $message, $machine)
    {
        $machine = trim((string)$machine);
        if (file_exists("lib-telegram/function/telegram_send_text.php")) {
            require_once "lib-telegram/function/telegram_send_text.php";
            $channel = "";
            if ($machine !== "") {
                $channel = trim((string)$db->get_var("SELECT channel_telegram FROM kiosk_machine WHERE name='" . addslashes($machine) . "' LIMIT 1"));
            }
            return telegram_send_text($db, $message, $channel === "" ? "kiosk-machine" : $channel);
        }
        return false;
    }
}
try{
    if(isset($_POST['settings'])){
        $settings = $_POST['settings'];
        $dbtabel = new DBTable($db,"kiosk_machine");
        $dbtabel->update(array("machine_settings"=>$settings),array("name"=>$machine));
        $querylog->addMessage($settings);
    }else{
        $message = json_decode($_POST['message'],true);
        $money = json_decode($_POST['money_status'],true);
        
        /**kiosk log */
        $dbtable= new DBTable($db,"kiosk_event_log");
        $querylog->addMessage($message);
        $warning_change = "";
        foreach($message as $m){
            $u['ctime'] = $m['time'];
            $u['status'] = $m['status'];
            $u['message'] = $m['message'];
            $u['title'] = $m['title'];
            $u['machine'] = $machine;
            $dbtable->insert($u);

            $msg = trim($m['message']);
            if(strpos($msg,"Dispensed")!==false && $msg!="Dispensed OK" || strpos($msg,"Can't pay exact amount")!=false || $u['status']=="error" ){
                $warning_change  .= $m['time']." - ".$msg."\n";
            }
            if(strtolower(trim($m['status']))=="danger"){
                $warning_change  .= $m['time']." - Danger -> ".$msg."\n";
            }
            
        }

        //sent to telegram
        if($warning_change!=""){
            $warning_change = "<strong> KIOSK ".$machine."</strong>\n".$warning_change;
            kiosk_machine_send_machine_telegram($db,$warning_change,$machine);
        }
        
        /**kiosk money inserted */
        $dbtable= new DBTable($db,"kiosk_money_box");
        $query = "UPDATE kiosk_money_box set prop='del' WHERE machine ='".$machine."' ";
        $db->query($query);
        $querylog->addMessage($message);
        foreach($money as $m){
            $i['money'] = $m['value'];
            $i['type'] = $m['type'];
            $i['stored_box'] = $m['stored'];
            $i['inhibited'] = $m['inhibited'];
            $i['route'] = $m['route'];
            $i['currency'] = $m['currency'];
            $i['prop'] = "";
            $i['machine'] = $machine;
            $i['ctime'] = date("Y-m-d H:i:s");
            $uid = array("machine"=>$machine,"money"=>$i['money'],"type"=>$i['type']);
            if($dbtable->is_exist($uid,true)){
                $dbtable->update($i,array("machine"=>$machine,"money"=>$i['money'],"type"=>$i['type']));
            }else{
                $dbtable->insert($i);
            }
        }
        
       
        $message = "<strong>KISOK ".$machine."</strong>\n";
        $bytes = disk_free_space("/"); 
        $si_prefix = array( 'B', 'KB', 'MB', 'GB', 'TB', 'EB', 'ZB', 'YB' );
        $base = 1024;
        $class = min((int)log($bytes , $base) , count($si_prefix) - 1);
        $message .= "Storage Left : <strong>".sprintf('%1.2f' , $bytes / pow($base,$class)) . ' ' . $si_prefix[$class] . "</strong>\n";

        /**searching for max item */
        $querylog->addMessage("Start Searcing Max");
        $update_id = array();
        $query = "SELECT * FROM kiosk_money_box where prop!='del' and machine ='".$machine."' and stored_box>max_item and max_item>0 and  (abs( TIMESTAMPDIFF(SECOND,  '".date("Y-m-d H:i:s")."',last_warning)) >= 300 || last_warning='0000-00-00 00:00:00' )";
        $max_money = $db->get_result($query);
        $querylog->addMessage($query);
        if(count($max_money)>0){
            $message .= "<strong>More Than Setup</strong>\n";
            $num = 0;
            foreach($max_money as $m){
                $message .= (++$num).". ".$m->type." ".$m->money." ".$m->currency." (".$m->stored_box." more than ".$m->max_item.")\n";
                $update_id[] = $m->id;
            }
            
        }
        /**searching for min item */
        $querylog->addMessage("Start Searcing Min");
        $query = "SELECT * FROM kiosk_money_box where prop!='del' and machine ='".$machine."' and stored_box<=min_item and min_item>0 and   (abs( TIMESTAMPDIFF(SECOND,  '".date("Y-m-d H:i:s")."',last_warning )) >= 300 || last_warning='0000-00-00 00:00:00' )";
        $max_money = $db->get_result($query);
        $querylog->addMessage($query);
        if(count($max_money)>0){
            $message .= "<strong>Less Than Setup</strong>\n";
            $num = 0;
            $querylog->addMessage("Masuk Ke Less");
            foreach($max_money as $m){
                $message .= (++$num).". ".$m->type." ".$m->money." ".$m->currency." (".$m->stored_box." less than ".$m->max_item.")\n";
                $update_id[] = $m->id;
            }
            
        }
        /**update all last warning */
        $querylog->addMessage("How many item ".count($update_id)." >> ".implode(",",$update_id)." --> ".$message);
        if(count($update_id)>0){
            $last_warn = "update kiosk_money_box set last_warning = '".date("Y-m-d H:i:s")."' WHERE id IN (".implode(",",$update_id).") ";
            $db->query($last_warn);
            $querylog->addMessage("Masuk Ke Telegram");
            $querylog->addMessage("SIAP KIRIM TELEGAM <pre>$message</pre>");
            kiosk_machine_send_machine_telegram($db,$message,$machine);
        }

        require_once "kiosk-machine/function/kiosk_refill_helper.php";
        $cmdUsername = (isset($user) && is_object($user) && method_exists($user, "getUsername")) ? $user->getUsername() : "system";
        kiosk_sync_box_route_commands($db, (string)$machine, $cmdUsername);
    
    
    
    }
}catch(Exception $e){
    $querylog->addMessage("Error System");
    $querylog->addMessage($e->getMessage());
}


/**response that good */
if(isset($_POST['is_local_command']) && $_POST['is_local_command']=="1"){
    require_once "kiosk-machine/direct/kiosk_command.php";
}else{
    echo "1";
}
