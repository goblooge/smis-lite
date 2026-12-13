<?php 
$dbcreator = new DBCreator($wpdb,"kiosk_trigger");
$dbcreator->addColumn("id_machine","int(11)");
$dbcreator->addColumn("invoked","varchar(32)"); //trigger, shutdown
$dbcreator->addColumn("params","varchar(64)"); //3mins 
$dbcreator->addColumn("amount","double");
$dbcreator->initialize();