<?php 
global $wpdb;
$dbcreator = new DBCreator($wpdb,"kiosk_machine");
$dbcreator->addColumn("type","varchar(64)");
$dbcreator->addColumn("name","varchar(128)");
$dbcreator->addColumn("description","varchar(128)");
$dbcreator->addColumn("revenue","varchar(32)");
$dbcreator->addColumn("logo","text");

$dbcreator->addColumn("ip","varchar(32)");
$dbcreator->addColumn("code","varchar(128)");
$dbcreator->addColumn("second_delay","int(11)");
$dbcreator->addColumn("off_start","time");
$dbcreator->addColumn("off_end","time");
$dbcreator->addColumn("status","varchar(128)");
$dbcreator->addColumn("activate_trigger_command","tinyint(1)");

$dbcreator->addColumn("last_money_inserted","datetime");
$dbcreator->addColumn("last_synch","datetime");
$dbcreator->addColumn("last_message","varchar(128)");
$dbcreator->addColumn("last_clear","datetime");
$dbcreator->addColumn("owner","varchar(128)");
$dbcreator->addColumn("email","varchar(128)");

$dbcreator->addColumn("cur_day","int(11)");
$dbcreator->addColumn("cur_week","date");
$dbcreator->addColumn("cur_month","int(11)");
$dbcreator->addColumn("cur_year","int(1)");

$dbcreator->addColumn("this_yesterday","double");
$dbcreator->addColumn("this_day","double");
$dbcreator->addColumn("this_week","double");
$dbcreator->addColumn("this_month","double");
$dbcreator->addColumn("this_year","double");
$dbcreator->addColumn("cash_box","double");

$dbcreator->addColumn("machine_settings","text");
$dbcreator->addColumn("machine_currency","varchar(8)");

$dbcreator->addColumn("refill","tinyint(1)");
$dbcreator->addColumn("refill_by","varchar(64)");
$dbcreator->addColumn("refill_last_by","varchar(64)");
$dbcreator->addColumn("refill_off_time","datetime");
$dbcreator->addColumn("is_dead","tinyint(1)");
$dbcreator->addColumn("qrcode","varchar(32)");
$dbcreator->addColumn("channel_telegram","varchar(128)");
$dbcreator->addColumn("channel_email","varchar(128)");
$dbcreator->initialize();