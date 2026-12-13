<?php

$re = ResponsePackage::getInstance();
$arr =  array(
    "hour"=>date("H",strtotime("+10 minutes")),
    "minute"=>date("i",strtotime("+10 minutes"))
);

$shour = getSettings($db,"ks-opening-start","00:00");
$sh = explode(":",$shour);
$arr['hour'] = $arr['hour']>$sh[0]?intval($arr['hour']):$sh[0];
$arr['minute'] = $arr['minute']>$sh[1]?intval($arr['minute']):$sh[1];

$ehour = getSettings($db,"ks-opening-end","23:00");
$eh = explode(":",$ehour);

$axx['hour'] = intval($eh[0]);
$axx['minute'] = intval($eh[1]);

$f["start"] = $arr;
$f["end"] = $axx;

$total = getSessionContent('cart','total',0);
if($total==0){
    $re->setContent(null);
    $re->setWarning(true,"Please Pick Item","<strong>Please put atleast one time into your cart !!<strong>");

    $buttn = new Button("","","Close");
    $buttn->setClass("menuman-blue menuman-big menuman-round");
    $buttn->setAction("$('#warning').smodal('hide')");
    $re->addWarningButton($buttn);

}else{
    $re->setContent($f);
}

$re->echoJSON();