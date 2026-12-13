<?php
global $db;
require_once "smis-base/class/MasterTemplate.php";
$master = new MasterTemplate($db,"mm_item","menuman","category_item");
$adapter = $master->getAdapter();
$adapter ->setUseNumber(true,"No.","back.");
$adapter ->add("Restaurant","subdomain");
$adapter ->add("Item","name");
$master->getUItable()->setTitle("");
$master->getUItable()->setHeader(array("No.","Restaurant","Item"));
$master->getUItable()->setAction(false);
$master->getDBTable()->addCustomKriteria("category_id","='".getSession("kr-current-category")."'");
$master->setAutoReload(true);
$master->getUITable()->setControlPosition(Table::$CONTROL_TOP);
$master->initialize();