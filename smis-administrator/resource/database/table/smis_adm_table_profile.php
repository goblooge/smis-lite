<?php 
global $wpdb;
$dbcreator = new DBCreator($wpdb,"smis_adm_table_profile");
$dbcreator ->addColumn("t_name","varchar(128)");
$dbcreator ->addColumn("t_group_column","varchar(128)"); //column name separated with comma
$dbcreator ->addColumn("t_count_column","varchar(128)"); //column name separated with comma
$dbcreator ->addColumn("t_summary_column","varchar(128)"); //column that can be summarize
$dbcreator ->addColumn("t_time_column","varchar(128)"); //column that actually time and can be used as series
$dbcreator ->addColumn("t_percentage_column","varchar(128)"); //column that need to show as pie chart
$dbcreator ->addColumn("t_bar_column","varchar(128)"); //column need to put as bar chart
$dbcreator ->addColumn("t_line_column","varchar(128)"); //column need to put as line chart
$dbcreator ->addColumn("t_area_column","varchar(128)"); //column need to put as bar chart

$dbcreator ->setDuplicate(false);
$dbcreator ->addUniqueKey("t_name",array("t_name"));
$dbcreator ->initialize();