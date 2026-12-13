<?php
require_once "smis-base/class/MasterTemplate.php";
global $db;
$master = new MasterTemplate($db,"mm_owner","menuman","onboarding");
$master ->setDBResponder($dbres);

$title = "On Boarding";
$uitable = $master->getUITable();
$uitable ->addModal ( "username", "text", "Username", "","n")
         ->addModal ( "password", "password", "Password", "","n" )
         ->addModal ( "re_password", "password", "Re Type","","n" )
         ->addModal ( "email", "text", "E-Mail", "","n" )
         ->addModal ( "subdomain", "text", "Work Space", "","n" );

$master->getUITable()->setSaveButtonName("Submit");
$master->setModalTitle( $title );
$master->setModalComponentSize(Modal::$MEDIUM);

$master->addResource("js","menuman/resource/js/onboarding.js","after",false);   
$master->addResource("css","menuman/resource/css/onboarding.css","after",false);   
$master->addJSColumn("username");
$master->addJSColumn("password");
$master->addJSColumn("re_password");
$master->addJSColumn("email");
$master->addJSColumn("subdomain");

if($master->getDBResponder()->isSave()){
    $master->getDBResponder()->addColumnFixValue("cdate",date("Y-m-d"));
}

$master->setNoTable(true);
//$master->getModal()->addFooter(new HTML("","","<div id='modal_alert_front_register_add_form' style='clear:both; margin:20px;'>HOLA</div>") );
$master->getModal()->addFooter(new HTML("","","<div id='modal_alert_onboarding_add_form' style='clear:both; margin:20px;'></div>") );
$master->setFormVisibility(true);
$master->setAutoReload(false);
$master->setDateEnable(true);
if($master->getDBResponder()->isPreload()){
    echo  "<div class='f-banner'><img src='menuman/resource/image/icon-192x192.png' ></div>";
}

$master->initialize();