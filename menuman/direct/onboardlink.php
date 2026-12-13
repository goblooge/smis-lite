<?php
$slug = $_GET['slug'];

//username
$dbtable = new DBTable($db,"smis_adm_user");
$usr = $dbtable->select(array("username"=>$slug));

$dbtable = new DBTable($db,"mm_owner");
$owner = $dbtable->select(array("username"=>$slug));

if($usr==null || $owner==null){
    echo "Restaurant Not Found";
    return;
}

setSession("stripe-onboarding-user",$owner->subdomain);
setSession("userid",$usr->id);

require_once "kiosk-stripe/module/onboarding.php";