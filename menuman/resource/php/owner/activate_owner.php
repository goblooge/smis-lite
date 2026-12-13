<?php
global $db;
$dbtaeb = new DBTable($db,"mm_owner");
require_once "smis-base/class/UserManager.php";
$us = UserManager::getInstance($db);
if($_POST['command']=="activate"){
    $o = $dbtaeb->select($_POST['id']);
    $dbtaeb->update(array("is_active"=>1),array("id"=>$_POST['id']));
    $us->setAlwaysUpdateOnAdd(true);
    $us->addUser("Restaurant Owner","menuman",$o->username,$o->username,$o->password,$o->email);
}else if($_POST['command']=="deactivate"){
    $dbtaeb->update(array("is_active"=>0),array("id"=>$_POST['id']));
    $us->delUser($o->username);
}else if($_POST['command']=="upgrading"){
    $versio = getSettings($db,"smis-cache-version","1");
    $versio = intval($versio)+1;
    setSettings($db,"smis-cache-version",$versio);

    $query = "UPDATE mm_owner set vers = vers+1 where id = '".$_POST['id']."' ";
    $db->query($query);
}else if($_POST['command']=="updating"){
    $query = "UPDATE mm_owner set updaters = updaters+1 where id = '".$_POST['id']."' ";
    $db->query($query);
    ob_start();
    require_once "menuman/direct/api-fetch.php";
    require_once "menuman/snippet/do_front_update.php";
    ob_get_clean();

    setSettings($db,"kr-last-update",date("Y-m-d H:i:s"));
}else if($_POST['command']=="reapiring"){
    $query = "UPDATE mm_owner set repairing = if(repairing=0,1,0)  where id = '".$_POST['id']."' ";
    $db->query($query);
}

$res = ResponsePackage::getInstance();
$res->echoJSON();