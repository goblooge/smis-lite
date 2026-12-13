<?php 
global $user;
$tabs = new Tabulator("kiosk_money","Kiosk Money",Tabulator::$POTRAIT);
$tabs->add("money_customer","Money Service","",Tabulator::$TYPE_HTML," fa fa-cogs");
if($user->isAdministrator() ){
    $tabs->add("money_accept","Money Accept","",Tabulator::$TYPE_HTML," fa fa-money-bill-wave");
    $tabs->add("money_log","Money Log","",Tabulator::$TYPE_HTML," fa fa-money-check");
}
//$tabs->add("online_payment","Online Payment","",Tabulator::$TYPE_HTML," fa fa-globe-europe");
$tabs->add("money_cashbox","Cash `Box","",Tabulator::$TYPE_HTML," fa fa-money-check");
$tabs->setPartialLoad(true, "kiosk-machine", "kiosk_money", "kiosk_money",true);

$tabs->setPrototype("","","kiosk-machine");
echo $tabs->getHtml();
