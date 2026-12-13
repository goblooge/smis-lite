<?php 
global $db;
$subdomain = $_POST['subdomain'];
$distance = doubleval(trim(str_replace("km","",$_POST['distance'])))*0.6213711922;

$dbt = new DBTable($db,"mm_customer");

$dbta = new DBTable($db,"mm_milleage");
$dbta->addCustomKriteria("subdomain","='$subdomain' ");
$dbta->addCustomKriteria(" mill ",">=$distance");
$dbta->setOrder(" mill ASC");
$dbta->setMaximum(1);
$max = $dbta->getData();
if(count($max)==0){
    $dbta->setOrder(" mill DESC");
    $dbta->addCustomKriteria(" mill ","<=$distance");
    $max = $dbta->getData();
    if(count($max)==0){
        $r = ResponsePackage::getInstance();
        $r->setAlert(true,"Distance Not Set","THe Delivery Price of this Restaurant did not set yet",ResponsePackage::$TIPE_DANGER);
        $r->setContent(0);
        $r->echoJSON();
        return;
    }
}
$r = ResponsePackage::getInstance();
$r->setContent($max[0]->price);
$r->echoJSON();