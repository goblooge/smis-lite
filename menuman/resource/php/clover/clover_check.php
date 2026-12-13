<?php 
global $db;



$ext_id  = trim($_POST['ext_id']);
$dbtbale = new DBTable($db,"boba_clover");

$query = "SELECT * FROM boba_clover WHERE external_id LIKE '%#".$ext_id."' AND prop!='del' ";
//$clover   = $dbtbale ->select(array("external_id"=>$ext_id));
$clover = $db->get_row($query);

$response = new ResponsePackage();
$response ->setStatus(ResponsePackage::$STATUS_OK);
$msg = "";
$success = "";

$query = "SELECT SUM(clover_charge_paid) as paid FROM boba_clover_request WHERE clover_session_number = '".trim($_POST['clover_session'])."' ";
$paid_clover = $db->get_var($query);
if($paid_clover==null){
    $paid_clover = 0;
}
$paid_clover = round($paid_clover,2);

if($clover!=null){
    if($clover->is_success=="1"){
        //$reward_percent = getSettings($db,"nail-percent-reward",2);
        
        setSession('clover-success-id',$clover->id);
        setSession('clover-success-amount', $clover->amount);
        setSession('clover-success-ext-id', $ext_id);

        //check those external id is same as reqest base on external id
        $query = "SELECT * FROM boba_clover_request WHERE clover_ext_id = '".$ext_id."' ";
        $row = $db->get_row($query);
        $success = "partial";
        //$response ->setAlertContent("Payment Success Partially","Payment Success Partially");
        $response ->updateElementHTML("#progress_result",null,"Payment Success but only partially");

        if($row!=null){
            if( ceil($row->clover_charge_amount*100) == ceil($row->clover_charge_paid*100)){
                $success = "success";
                $response ->updateElementHTML("#progress_result",null,"Payment Have Been Success Charged ".ArrayAdapter::format("only-money",$row->clover_charge_paid));
            }else{
                $response ->updateElementHTML("#progress_result",null,"Your card has insufficient fund","Please add another form of payment to complete order. Thank you."); 
                
                $addbut = ButtonGroup::generateButton("","","Use Another Card","request_clover()","btn-primary","","fa fa-credit-card");
                $response ->addWarningButton($addbut);

                $addbut = ButtonGroup::generateButton("","","Use Another Methode","hideWarning()","btn-primary","","fa fa-check");
                $response ->addWarningButton($addbut);
            }
        }
        setSession('clover-success-id',$clover->id);
        setSession('clover-success-ext-id', $ext_id);
        $msg.=" Clover Paid (".$ext_id .") ".ceil($row->clover_charge_paid*100) ." = ".ceil($row->clover_charge_amount*100) ."  (session : ".$_POST['clover_session'].")  total paid "+$paid_clover;
        //no print for customer here
    }else{
        $response ->setContent("failed");
        //$response ->setAlertVisible(true);
        //$response ->setAlertContent("Payment Failed","The payment was voided due to an issue, please click Card again to proceed.",ResponsePackage::$TIPE_DANGER);
        $response ->updateElementHTML("#progress_result",null,"<h3>The payment was voided due to an issue, please click Card again to proceed. </h3>","normal_model",true);
        $addbut = ButtonGroup::generateButton("","","Use Another Card","request_clover()","btn-primary btn-left","","fa fa-credit-card");
        $tryagain = ButtonGroup::generateButton("","","Try Again","request_clover()","btn-success btn-right","","fa fa-synch-alt");
        $response ->addWarningButton($addbut);
        $response ->addWarningButton($tryagain);

        $msg.=" Clover Failed (".$ext_id .")  total paid "+$paid_clover;
    }
}else{
    $success = "not-yet";
    $msg.=" Clover ".$ext_id ." Not Paid Yet (session : ".$_POST['clover_session'].") ";
}




setSession('clover-success-amount', $paid_clover);
setSession('clover-success-session-id', trim($_POST['clover_session']));

$response ->updateElementHTML("#clover_money",$paid_clover,null); 
$response ->setContent($success);

/*if($msg!=""){
    require_once "boba/function/send_bot_telegram.php";
    send_bot_telegram($db,$msg);    
}*/

echo $response->getJSON();
