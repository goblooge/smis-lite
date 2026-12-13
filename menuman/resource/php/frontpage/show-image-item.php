<?php 
global $db;
$dbtaeb = new DBTable($db,"mm_item");
$item = $dbtaeb->select($_POST['id']);

$dbrespner = ResponsePackage::getInstance();
$dbrespner->setWarning(true,$item->name,"<img src='".get_fileurl($item->photo)."'  />");
echo $dbrespner->getJSON();