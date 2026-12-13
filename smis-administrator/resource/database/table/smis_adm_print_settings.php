<?php 
    global $wpdb;
    require_once "smis-base/class/DBCreator.php";
    $dbcreator=new DBCreator($wpdb,"smis_adm_print_settings");
    $dbcreator->addColumn("slug","varchar(32)");
    $dbcreator->addColumn("printer","varchar(64)");
    $dbcreator->addColumn("methode","varchar(16)");
    $dbcreator->addColumn("width","double");
    $dbcreator->addColumn("height","double");
    $dbcreator->addColumn("orientation","varchar(32)");
    $dbcreator->addColumn("char_per_line","int(11)");
    $dbcreator->addColumn("font_size","int(11)");
    $dbcreator->addColumn("line_height","int(11)");
    $dbcreator->addColumn("margin_top","double");
    $dbcreator->addColumn("margin_bottom","double");
    $dbcreator->addColumn("margin_left","double");
    $dbcreator->addColumn("margin_right","double");
    $dbcreator->addColumn("rotate_90","tinyint(1)");
    $dbcreator->initialize();