<?php
global $db;
//require_once "boba/function/send_bot_telegram.php";
$auth   = getSettings($db,"mm-clover-bridge-response-auth","1234567");
$token  = md5($_POST['ctime']."#".$auth);
if($token!=$_POST['token']){
    echo "Token Wrong >> ".$token." <> ".$_POST['token']." in time ".$_POST['ctime'];
    return;
}

if(isset($_POST['refund'])){
    if($_POST['is_success']=='1'){
        $dbtable = new DBTable($db,"boba_clover");
        $up['clover_id'] = $_POST['payment_id'];
        
        $data['refund'] = 1;
        $data['rf_amount'] = $_POST['amount']/100;
        $data['rf_message'] = $_POST['message'];
        $dbtable->update($data,$up);

    }else{
        echo "refund canceled success";
        return;
    }
    
}else{

    $data['clover_id']          = $_POST['id'];
    $data['is_success']         = $_POST['is_success'];
    $data['external_id']        = $_POST['ext_id'];
    $data['ctime']              = $_POST['ctime'];
    $data['token']              = $_POST['token'];
    $data['notes']              = $_POST['note'];   

    if(getSettings($db,"boba-clover-session-trait","0")=="1"  && strpos($data['notes'],"mismatch")!==false){
        $list = explode("-",$data['notes']);
        $vs = trim($list[1]);
        $vsx = explode(" vs ",$vs);
        $vsa = trim($vsx[0]);
        $vsb = trim($vsx[0]);
        
        $codeal = explode("#",$vsa);
        $codebl = explode("#",$vsb);
        
        $code_a = trim($codeal[1]);
        $code_b = trim($codebl[1]);

        if($code_a==$code_b){
            $data['is_success'] = "1";
        }
    }
    if($data['is_success']=="1"){
        //success
        $data['order_id']           = $_POST['order_id'];
        $data['amount']             = $_POST['amount']/100;
        $data['tip']                = $_POST['tip']/100;
        $data['tax']                = $_POST['tax']/100;
        $data['authcode']           = $_POST['authcode'];
        $data['offline']            = $_POST['offline'];
        $data['card_type']          = $_POST['card_type'];
        $data['card_num']           = $_POST['card_number'];
        $data['card_name']          = $_POST['card_name'];
        $data['card_transaction']   = $_POST['card_transaction'];
        $data['notes']              = $_POST['note'];   
    }
    
    if($data['is_success']=="-1"){
        echo "canceled";
        echo "Cancel >> ".$inserted_id;
        //send_bot_telegram($db,"Cancel Capture Payment From Clover ID : ".$data['clover_id']." with amount  Paid : ".$data['amount']."  at ".ArrayAdapter::format("date d M Y H:i:s",date("Y-m-d H:i:s")));
        return;
    }
    
    
    $dbtable = new DBTable($db,"boba_clover");
    $dbtable ->insert($data);
    $inserted_id = $dbtable->get_inserted_id();

    //update the boba_clover_request based on external id
    //to do make sure it bind between external and request id
    $cloverreq = new DBTable($db,"boba_clover_request");
    $extid = explode("#",$_POST['ext_id']);
    $reqid = array(
        "clover_ext_id"=>$extid[1],
    );
    $requp = array(
        "clover_charge_paid"=>$data['amount'],
        "clover_id"=>$data['clover_id'],
        "order_id"=> $data['order_id'],
        "clover_ext_id_responded"=>$_POST['ext_id']
    );
    $cloverreq ->update($requp,$reqid);
    
        
    if($data['is_success']=="1"){
        echo "Success >> ".$inserted_id;
        send_bot_telegram($db,"Success Capture Payment From Clover ID : ".$data['clover_id']." ext id (".$_POST['ext_id'].") with amount  Paid : ".$data['amount']."  at ".ArrayAdapter::format("date d M Y H:i:s",date("Y-m-d H:i:s")));

    }else if($data['is_success']=="-1"){
        echo "Cancel >> ".$inserted_id;
        send_bot_telegram($db,"Cancell Capture Payment From Clover ID : ".$data['clover_id']." ext id (".$_POST['ext_id'].") with amount  Paid : ".$data['amount']."  at ".ArrayAdapter::format("date d M Y H:i:s",date("Y-m-d H:i:s")));
    }
}
