<?php
	$dbcreator = new DBCreator($wpdb,"mm_android");
	$dbcreator->addColumn("android","varchar(64)");
	$dbcreator->addColumn("description","varchar(128)");
	$dbcreator->addColumn("last_upload","datetime");
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>