<?php 
/**this is getting command */
global $db;
$posted_machine = trim((string)($_POST['machine'] ?? ""));
$escaped_machine = addslashes($posted_machine);
$query = "SELECT * FROM kiosk_command WHERE is_taken = 0 AND machine = '".$escaped_machine."' ORDER BY c_time ASC, id ASC limit 0,1";
$command = $db->get_row($query);
if($command==null){
    echo "null";
}else{
    $result = array(
        "command"=>$command->command,
        "params"=>$command->params
    );
    echo json_encode($result);
    $query = "UPDATE kiosk_command SET is_taken = 1 WHERE id='".intval($command->id)."' ";
    $db->query($query);
}



$m = new DBTable($db,"kiosk_machine");
$mc = $m->select(array("name"=>$posted_machine));

/**info that its still running */
$up = array("last_synch"=>date("Y-m-d H:i:s"));
$idx = array("id"=>$mc->id);
$m->update($up,$idx);

global $querylog;
$querylog->addMessage("Entering Trigger");

/**cek is there any new coin input and how long in second */
require_once "kiosk-machine/function/get_bill_acceptor_money.php";
$posted_machine = (string)($_POST['machine'] ?? "");
$money = get_bill_acceptor_money($db, $posted_machine);
$querylog->addMessage("Found Money ".$money);
if(intval($money)!=0){
    $dtime = get_delay_last_money_put($db, $posted_machine);
    $querylog->addMessage("Last Money Put ".$dtime);

    if($dtime == null || trim((string)$dtime) == ""){
        $totalSecondsDiff = intval($mc->second_delay) + 1;
        $querylog->addMessage("Last Money Put missing, wait for next cycle");
    }else{
        $d1 = strtotime($dtime);
        $d2 = strtotime("now");
        $totalSecondsDiff = $d2-$d1;
    }
    $querylog->addMessage("Diff ".$totalSecondsDiff." vs ".intval($mc->second_delay));
    $current = null;
    if($totalSecondsDiff<=intval($mc->second_delay)){
        $querylog->addMessage("Finding Correct Trigger ");
        $query = "SELECT * FROM kiosk_trigger WHERE id_machine='".$mc->id."' AND prop!='del' ORDER BY amount DESC ";
        $dresult = $db->get_result($query);
        foreach($dresult as $c){
            $querylog->addMessage("Money - ".intval($money)." vs ".intval($c->amount));
            if(intval($money)>=intval($c->amount)){
                $querylog->addMessage("Correct Trigger Found ");
                $current = $c;
                break;
            }
        }
    }else{
        $querylog->addMessage("Delay Too late");
    }

    if($current!=null){
        $querylog->addMessage("Generate Command ".$_POST['machine']." ".$c->params);
        /**generate command */
        $kcom = new DBTable($db,"kiosk_command");
        if($mc->activate_trigger_command=="1"){
            $kcom->insert(array(
                "c_time"=>date("Y-m-d H:i:s"),
                "command"=>$c->params,
                "user"=>"trigger",
                "machine"=>$_POST['machine'],
                "is_taken"=>0
            ));  
        }else{

            $kcom->insert(array(
                "c_time"=>date("Y-m-d H:i:s"),
                "command"=>$c->params,
                "user"=>"trigger",
                "machine"=>$_POST['machine'],
                "is_taken"=>1
            ));   
        }
        /**and take the thing out */
        set_bill_acceptor_token($db, $posted_machine, md5(date("Y-m-d H:i:s") . $posted_machine . rand(0,1000)));

        $amount = $c->amount;
        $pick = "1";
        if($mc->revenue=="half"){
            $query = "SELECT pick FROM kiosk_mlog WHERE machine='".$_POST['machine']."' ORDER BY id DESC";
            $pick = $db->get_var($query);
            if($pick=="0"){
                $pick="1";
            }else{
                $pick="0";
            }
        }
        $mlog = new DBTable($db,"kiosk_mlog");
        $mlog->insert(array(
            "ctime"=>date("Y-m-d H:i:s"),
            "money"=>$amount,
            "machine"=>$_POST['machine'],
            "pick"=>$pick
        ));
    }
}
