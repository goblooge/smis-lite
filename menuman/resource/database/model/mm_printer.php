<?php
	$dbcreator = new DBCreator($wpdb,"mm_printer");
	$dbcreator->addColumn("name","varchar(64)");
	// $dbcreator->addColumn("photo","varchar(128)");
	// $dbcreator->addColumn("order_number","int(11)");
	// $dbcreator->addColumn("modifier_used","text");
	// $dbcreator->addColumn("show_desc","tinyint(1)");
	$dbcreator->addColumn("category_used","text");
	$dbcreator->addColumn("subdomain","varchar(64)");
	// $dbcreator->addColumn("last_edit","datetime");	
	// $dbcreator->addColumn("last_operator","varchar(64)");	
	// $dbcreator->addColumn("last_ip","varchar(16)");	

	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>