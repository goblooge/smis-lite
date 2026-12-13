<?php
	$dbcreator = new DBCreator($wpdb,"mm_modifier_group");
	$dbcreator->addColumn("description","varchar(128)");
	$dbcreator->addColumn("group_name","varchar(64)");
	$dbcreator->addColumn("is_multiple","tinyint(1)");
	$dbcreator->addColumn("order_number","int(11)");
	$dbcreator->addColumn("number_of_modifier","int(11)");
	$dbcreator->addColumn("is_depth","tinyint(1)");
	$dbcreator->addColumn("id_child","int(11)");
	$dbcreator->addColumn("is_quantity","tinyint(1)");
	$dbcreator->addColumn("subdomain","varchar(64)");
	$dbcreator->addColumn("mod_voice","varchar(2048)");	
	$dbcreator->addColumn("web_mod_voice","varchar(2048)");	

	$dbcreator->addColumn("last_edit","datetime");	
	$dbcreator->addColumn("last_operator","varchar(64)");	
	$dbcreator->addColumn("last_ip","varchar(16)");	


	$dbcreator->setDuplicate(false);
	$dbcreator->initialize();
?>