<?php
/*
$hasil = 0; 
$sub = "";
$con = issetSession("kr-subdomain");
$welcome = "";
$device_serial = "";
if($con){
    $sub = getSession("kr-subdomain");
    $device_serial = getSession("kr-device-serial");
    if($sub=="onboarding"){
        $hasil=0;
        $sub="";
    }else if($sub!=""){
        $hasil = 1;
    }else{
        $hasil = 0;
        $sub="";//no more pizzaguys
    }
}else{
    $hasil = 0;
    $sub="";//no more pizzaguys
}*/

//$dbt = new DBTable($db,"mm_owner");
//$r = $dbt->select(array("subdomain"=>$sub));
global $db;
$device_serial = "";
$device_serial = getSession("kr-device-serial");

$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$r = $db->get_row($query);
$welcome = trim($r->welcome_voice);
if($welcome!=""){
    $welcome = get_base_url()."/smis-upload/".$welcome;
}

$response = ResponsePackage::getInstance();
$response->setContent(array(
    "sub"=>1,
    "subdomain"=>$r->subdomain,
    "device_serial"=>$device_serial,
    "welcome"=>"welcome-".$r->subdomain,
    "qrcode"=>"bt-qrcode",
    "timeframe"=>$r->skip_timepick==1?"bt-proceed-no-card":"bt-timeframe",
    "skip_timepick"=>intval($r->skip_timepick),
    "payment"=>"bt-payment",
    "button"=>"bt-click",
    "category"=>$r->category,
    "cash_only"=>$r->cash_only
));
$response->echoJSON();