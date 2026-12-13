<?php
	$dbcreator = new DBCreator($wpdb,"mm_modifier");
	$dbcreator->addColumn("group_id","int(11)");
	$dbcreator->addColumn("name","varchar(64)");
	$dbcreator->addColumn("price","double");
	$dbcreator->addColumn("photo","varchar(128)");
	$dbcreator->addColumn("is_quantity","tinyint(1)");
	$dbcreator->addColumn("order_number","int(11)");
	$dbcreator->addColumn("subdomain","varchar(64)");
	$dbcreator->addColumn("exclude","text");
	$dbcreator->addColumn("voice","varchar(2048)");
	$dbcreator->addColumn("no_automatic","tinyint(1)");

	$dbcreator->addColumn("last_edit","datetime");	
	$dbcreator->addColumn("last_operator","varchar(64)");	
	$dbcreator->addColumn("last_ip","varchar(16)");	

	$dbcreator->addIndexKey("gridx",array("group_id"));
	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>