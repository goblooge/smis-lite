<?php
	$dbcreator = new DBCreator($wpdb,"custom_mytable");
	$dbcreator->addColumn("name","varchar(64)");
	$dbcreator->addColumn("address","varchar(128)");
	$dbcreator->addColumn("phone","varchar(32)");
    $dbcreator->addColumn("orderjson","text");
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>