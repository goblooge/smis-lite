<?php
	$dbcreator = new DBCreator($wpdb,"mm_variant");
	$dbcreator->addColumn("name","varchar(64)");
	$dbcreator->addColumn("price","double");
	$dbcreator->addColumn("order_number","int(11)");
	$dbcreator->addColumn("id_item","int(11)");
	$dbcreator->addColumn("photo","varchar(128)");
	$dbcreator->addColumn("description","varchar(128)");	
	$dbcreator->addColumn("subdomain","varchar(64)");
	$dbcreator->addColumn("modifiers_exclude","text");

	$dbcreator->addColumn("last_edit","datetime");	
	$dbcreator->addColumn("last_operator","varchar(64)");	
	$dbcreator->addColumn("last_ip","varchar(16)");	

	$dbcreator->setDuplicate(false);
	$dbcreator->addIndexKey("idx",array("id_item"));
	$dbcreator->addIndexKey("subd",array("subdomain"));
	$dbcreator->initialize();
?>