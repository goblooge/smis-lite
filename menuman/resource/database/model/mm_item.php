<?php
	$dbcreator = new DBCreator($wpdb,"mm_item");
	$dbcreator->addColumn("name","varchar(64)");
	$dbcreator->addColumn("price","double");
	$dbcreator->addColumn("modifier","text");
    $dbcreator->addColumn("category_id","int(11)");
    $dbcreator->addColumn("category_name","varchar(64)");
    $dbcreator->addColumn("photo","varchar(256)");
	$dbcreator->addColumn("order_number","int(11)");
	$dbcreator->addColumn("description","varchar(128)");
	$dbcreator->addColumn("image_text","varchar(128)");
	$dbcreator->addColumn("subdomain","varchar(64)");
	$dbcreator->addColumn("is_single_variant","tinyint(1)");
	$dbcreator->addColumn("out_of_stock","tinyint(1)");
	$dbcreator->addColumn("variant_voice","varchar(128)");
	$dbcreator->addColumn("web_variant_voice","varchar(128)");

	$dbcreator->addColumn("last_edit","datetime");	
	$dbcreator->addColumn("last_operator","varchar(64)");	
	$dbcreator->addColumn("last_ip","varchar(16)");	

	$dbcreator->setDuplicate(false);
	$dbcreator->addIndexKey("idx",array("subdomain"));
	$dbcreator->initialize();
?>