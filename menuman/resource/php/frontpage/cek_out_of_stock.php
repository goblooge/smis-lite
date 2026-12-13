<?php 

$dbtael = new DBTable($db,"mm_item",array("id"));
$dbtael->setShowAll(true);
$dbtael->addCustomKriteria("out_of_stock","=1");
$dx = $dbtael->getData("","");

$ct = array();
foreach($dx as $d){
    $ct[] = intval($d->id);
}

$r = ResponsePackage::getInstance();
$r->setContent($ct);
$r->echoJSON();