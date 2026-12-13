<?php 

global $db;
require_once "kiosk-machine/class/dbtable/KioskMachine.php";
$KioskMachine = KioskMachine::getInstance($db);
$src = $KioskMachine->getQRCodeImagePath($_POST['id_machine']);
$r = ResponsePackage::getInstance();
$r->setWarning(true,"QRCode of ".$KioskMachine->_getName(),"<img src='$src' />");
$r->echoJSON();