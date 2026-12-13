<?php 
global $db;

unsetSession('clover-success-id');
unsetSession('clover-success-amount');
unsetSession('clover-success-ext-id');

$server         = getSettings($db,"mm-clover-bridge-url","");
$port           = getSettings($db,"mm-clover-bridge-port","");
$auth           = getSettings($db,"mm-clover-bridge-auth","");

if($port!=""){
    $port = ":".$port;
}

$p_ext_id = substr(md5("mm-id-".date("Y-m-d his")),0,10);
$p_desc         = "Service Num ".$p_ext_id." for ";
$p_amount       = doubleval(getSessionContent('cart','total'));
$p_tip          = 0;

$date   = date("Y-m-d H:i:s");
$param  = "authdate=".urlencode($date)."&";
$param .= "authtoken=".md5($date."#".$auth)."&";
$param .= "amount=".$p_amount."&";
$param .= "tip=".$p_tip."&";
$param .= "ext_id=".$p_ext_id."&";
$param .= "request=clover";

$clovereq = new DBTable($db,"boba_clover_request");
$clv = array(
    "clover_session_number"=>trim($_POST['clover_session_number']),
    "clover_charge_amount"=>ceil($p_amount*100)/100,
    "clover_ext_id"=>$p_ext_id,
    "ctime"=>date("Y-m-d H:i:s")
);
$clovereq->insert($clv);

$url = $server.$port."/?".$param;

$table  = new Table(array());
$table->setName("clover");
$table->addModal("url","hidden","",$url);
$table->addModal("money","hidden","",0);
$table->addModal("amount","hidden","",$_POST['amount']);
$table->addModal("ext_id","hidden","",$p_ext_id);
$form = $table->getModal()->getForm();
$js = addJS("menuman/resource/js/clover.js",false);

$resp = new ResponsePackage();
$resp ->setContent("1");
$resp ->setStatus(ResponsePackage::$STATUS_OK);
$resp ->setWarning(true,"Proceed to Payment Device",$form->getHtml().$js."<h1>Ext Transaction ID : ".$p_ext_id."</h1>");
//$resp ->addShowHideElement("#trysave",false);
echo $resp->getJSON();