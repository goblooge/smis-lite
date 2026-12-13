<?php
global $NAVIGATOR;
global $db;

$menu_name = getSettings($db,"smis-admin-menu-name","Administrator");

$admin      = new Menu("fa fa-user-secret");
$admin      ->addProperty('title',$menu_name);
$admin      ->addProperty('name',$menu_name);
$admin      ->addSubMenu("User Management","smis-administrator","user","Manage User" ,"fa fa-users");
$admin      ->addSubMenu("Plugins Management","smis-administrator","plugins","Plugins Management of this Autonomous","fa fa-plug");
$admin      ->addSeparator();
$admin      ->addSubMenu("Basic Data","smis-administrator","basicdata","Feedback and Notification User" ,"fa fa-lightbulb");
$admin      ->addSubMenu("Settings","smis-administrator","settings","Settings of this Autonomous","fa fa-cogs");
$admin      ->addSubMenu("Printer","smis-administrator","printer","Printer" ,"fa fa-print");
$admin      ->addSubMenu("About SMIS Lite","smis-administrator","smis","About SMIS Lite" ,"fa fa-asterisk");
$NAVIGATOR  ->addMenu($admin,'smis-administrator');

$operator   = new Menu("fa fa-users");
$operator   ->addProperty('title',"Operator");
$operator   ->addProperty('name','Operator');
$operator   ->addSubMenu("User Management","operator","user_operator","Acess User" ,"fa fa-lightbulb","","","smis-administrator");
$NAVIGATOR  ->addMenu($operator,'operator');

?>
