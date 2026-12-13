<?php 
global $db;
$lastminute = strtotime('-1 minutes');
$dt  = date('Y-m-d H:i:s', $lastminute);

$finaltext = "";

/**check for the back online kiosk */
$query = "SELECT * FROM kiosk_machine WHERE prop!='del' AND last_synch > '$dt' AND is_dead=1";
$list = $db->get_result($query);
if(count($list)>0){
    $text = "Back Online Machine";
    $text.= " at ".ArrayAdapter::format("date d M Y H:i:s",date("Y-m-d H:i:s"))."\n\n";
    $num = 0;
    foreach($list as $t){
        $num++;
        $text .= "$num. ".$t->name." last detect at ".ArrayAdapter::format("date d M Y H:i:s",$t->last_synch)."\n\n";
    }
    $finaltext .= $text;
   
    //upadte the dead machine, that already notified
    $query = "UPDATE kiosk_machine SET is_dead=0 WHERE prop!='del' AND last_synch > '$dt' AND is_dead=1";
    $db->query($query);
}


/**check for the dead kiosk */
$query = "SELECT * FROM kiosk_machine WHERE prop!='del' AND last_synch <= '$dt' AND is_dead=0";
$list = $db->get_result($query);
if(count($list)>0){
    $text = "\nOffline Machine";
    $text.= " at ".ArrayAdapter::format("date d M Y H:i:s",date("Y-m-d H:i:s"))."\n\n";
    $num = 0;
    foreach($list as $t){
        $num++;
        $text .= "$num. ".$t->name." last detect at ".ArrayAdapter::format("date d M Y H:i:s",$t->last_synch)."\n\n";
    }
    $finaltext .= $text;
    //upadte the dead machine, that already notified
    $query = "UPDATE kiosk_machine SET is_dead=1 WHERE prop!='del' AND last_synch <= '$dt' AND is_dead=0";
    $db->query($query);
}
if(trim($finaltext)!=""){
    require_once "lib-telegram/function/telegram_send_text.php";
    telegram_send_text($db,$finaltext,"kiosk-machine");    
}
