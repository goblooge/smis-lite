<?php 
global $db;
require_once "smis-base/class/MasterTemplate.php";
$head 	    = array ("No.","Uploaded","Description","Download");
$master     = new MasterTemplate($db,"mm_android","menuman","apk");
$master->getDBTable()->setOrder("id DESC");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);
$adapter = $master ->getAdapter();

$uitable ->addModal("id","hidden","","");
$uitable ->addModal("android","file-single-all","APK","","n");
$uitable ->addModal("description","text","Description","","n");

if($master  ->getDBResponder()->isSaveNew()){
    $master  ->getDBResponder()->addColumnFixValue("last_upload",date("Y-m-d H:i:s"));
}

$master  ->setModalComponentSize(Modal::$MEDIUM);
$adapter->setUseNumber(true,"No.","back.");
$adapter->add("Uploaded","last_upload","date d M Y H:i");
$adapter->add("Description","description");
$adapter->add("Download","android","file-name-link");
$master  ->setModalTitle("Android APK");
$master  ->initialize();