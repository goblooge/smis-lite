<?php
	$dbcreator = new DBCreator($wpdb,"mm_owner");
	$dbcreator->addColumn("username","varchar(32)");
	$dbcreator->addColumn("password","varchar(64)");
	$dbcreator->addColumn("subdomain","varchar(128)");
	$dbcreator->addColumn("welcome_voice","varchar(2048)");
	$dbcreator->addColumn("web_welcome_voice","varchar(2048)");
	$dbcreator->addColumn("email","varchar(128)");
	$dbcreator->addColumn("cdate","date");
	$dbcreator->addColumn("is_active","tinyint(1)");
	$dbcreator->addColumn("st_secret","varchar(256)");
	$dbcreator->addColumn("st_public","varchar(256)");
	$dbcreator->addColumn("st_currency","varchar(8)");
	$dbcreator->addColumn("cash_only","tinyint(1)");
	$dbcreator->addColumn("skip_timepick","tinyint(1)");
	$dbcreator->addColumn("voice_disabled","tinyint(1)");
	$dbcreator->addColumn("category","text");
	$dbcreator->addColumn("modifier","text");

	$dbcreator->addColumn("address","varchar(512)");
	$dbcreator->addColumn("phone","varchar(32)");
	$dbcreator->addColumn("longitude","varchar(512)");
	$dbcreator->addColumn("latitude","varchar(512)");

	$dbcreator->addColumn("machine_server","varchar(512)");
	$dbcreator->addColumn("vers","int(11)"); //versioning js
	$dbcreator->addColumn("updaters","int(11)");//version price and item
	$dbcreator->addColumn("repairing","tinyint(1)");
	$dbcreator->addColumn("printername","varchar(128)");
	$dbcreator->addColumn("single_mode","tinyint(1)");
	
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>