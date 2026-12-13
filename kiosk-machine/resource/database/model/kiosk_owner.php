<?php
	$dbcreator = new DBCreator($wpdb,"kiosk_owner");
    $dbcreator->addColumn("name","varchar(64)");
    $dbcreator->addColumn("username","varchar(64)");
	$dbcreator->addColumn("phone","varchar(16)");
	$dbcreator->addColumn("password","varchar(32)");
    $dbcreator->addColumn("email","varchar(64)");
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();