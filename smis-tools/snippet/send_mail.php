<?php 
    global $db;
$to         = $_POST['to'];
$subject    = $_POST['subject'];
$credential = $_POST['credential'];
$content    = $_POST['content'];
$attachment = $_POST['attachment']=='""'?"":$_POST['attachment'];
$cc         = $_POST['cc']=='""'?"":$_POST['cc'];
$bcc        = $_POST['bcc']=='""'?"":$_POST['bcc'];

$is_cronjob = getSettings($db,"smis-email-cronjob","0");

if($is_cronjob=="1"){
    require_once "smis-tools/class/dbtable/MailDBTable.php";

    $mdb = MailDBTable::getInstance($db);
    $mdb->insertMail($to,$subject,$credential,$content,$attachment,$cc,$bcc,$is_cronjob);

    $response = ResponsePackage::getInstance();
    $response ->setStatus(ResponsePackage::$STATUS_OK);
    $response ->setWarning(true,"Log","Email Will Sent Soon");
    echo $response ->getJSON();
    return;
}

require "smis-tools/snippet/send_mail_action.php";