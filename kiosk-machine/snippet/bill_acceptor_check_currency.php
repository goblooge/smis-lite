<?php
global $db;
require_once "kiosk-machine/function/get_bill_acceptor_money.php";
$machine = get_machine_acceptor($db, (string)($_POST['machine'] ?? ""));
$money = get_bill_acceptor_money_per_currency($db,$machine);
$result['money'] = $money;
$result['machine'] = $machine;

$res = new ResponsePackage();
$res ->setStatus(ResponsePackage::$STATUS_OK);
$res ->setContent($result);
echo json_encode($res->getPackage());
