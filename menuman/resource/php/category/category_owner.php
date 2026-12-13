<?php
global $db;
require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/adapter/CategoryOwnerListAdapter.php";
$master = new MasterTemplate($db,"mm_owner","menuman","category_owner");
$master->setDBresponder($responder); 
$adaterp = new CategoryOwnerListAdapter();
$master->setAdapter($adaterp);

$adapter = $master->getAdapter();
$adapter ->setUseNumber(true,"No.","back.");
$adapter ->add("Restaurant","subdomain");
$adapter ->add("Email","email");

$master->getUItable()->setTitle("Reataurant With ".getSession("kr-current-category-name"));
$master->getUItable()->setHeader(array("No.","Restaurant","Email","Include"));
$master->getUItable()->setAction(false);
$master->setAutoReload(true);
$master->initialize();