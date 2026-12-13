<?php

$credential = array();
$credential["name"]     = isset($_SESSION["name"])?$_SESSION["name"]:"";
$credential["phone"]    = isset($_SESSION["phone"])?$_SESSION["phone"]:"";
$credential["address"]  = isset($_SESSION["address"])?$_SESSION["address"]:"";

$resp = ResponsePackage::getInstance();
$resp ->setStatus(ResponsePackage::$STATUS_OK);
$resp ->setContent($credential);
echo $resp ->getJSON();