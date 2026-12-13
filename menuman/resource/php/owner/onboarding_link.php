<?php 
global $db;
$id = $_POST['id'];
$dbt = new DBTable($db,"mm_owner");
$x = $dbt->select($id);
$subdomain = $x->subdomain;
$url = get_base_url()."onboard/".urlencode($subdomain);

$r = ResponsePackage::getInstance();
$r->setWarning(true,"Onboard Link",$url);
$r->echoJSON();