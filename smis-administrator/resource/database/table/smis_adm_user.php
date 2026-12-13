<?php
global $wpdb;
require_once "smis-base/class/DBCreator.php";
$password_column_type = "varchar(255)";
if ($wpdb->is_exist("smis_adm_user")) {
    $existing_user_columns = $wpdb->get_full_col_info("smis_adm_user");
    if (isset($existing_user_columns['password']) && isset($existing_user_columns['password']['type'])) {
        // Preserve the existing schema. Password column upgrades are manual.
        $password_column_type = $existing_user_columns['password']['type'];
    }
}
$dbcreator = new DBCreator($wpdb, "smis_adm_user");
$dbcreator->addColumn("username", "varchar(64)");
$dbcreator->addColumn("password", $password_column_type);
$dbcreator->addColumn("email", "varchar(64)");
$dbcreator->addColumn("realname", "varchar(64)");
$dbcreator->addColumn("authority", "varchar(16)");
$dbcreator->addColumn("menu", "text");
$dbcreator->addColumn("foto", "text");
$dbcreator->addColumn("last_login_ip", "varchar(16)");
$dbcreator->addColumn("last_login_time", "datetime");
$dbcreator->addColumn("last_change", "datetime");
$dbcreator->addColumn("last_fetch", "datetime");
$dbcreator->addColumn("timeout", "int(11)", DBCreator::$SIGN_NONE, false, 10, false, DBCreator::$ON_UPDATE_NONE, "");
$dbcreator->addColumn("session", "varchar(32)");
$dbcreator->addColumn("st_mmode", "varchar(8)");
$dbcreator->addColumn("color_slide", "int(11)");
$dbcreator->addColumn("color_invert", "int(11)");
$dbcreator->addColumn("color_grayscale", "int(11)");
$dbcreator->addColumn("is_active", "varchar(8)");
$dbcreator->addColumn("css", "varchar(64)");
$dbcreator->addColumn("slider", "tinyint(1)");
$dbcreator->addColumn("link_password", "varchar(32)");
$dbcreator->addColumn("patron_id", "int(11)");
$dbcreator->addColumn("patron_name", "varchar(64)");
$dbcreator->addColumn("pin", "varchar(8)");
$dbcreator->addColumn("allow_all", "tinyint(1)");
$dbcreator->addColumn("user_dashboard", "varchar(64)");
$dbcreator->addColumn("user_navigator", "varchar(64)");
$dbcreator->addColumn("user_home", "varchar(64)");
$dbcreator->addColumn("login_cookie", "varchar(64)");
$dbcreator->addColumn("language", "varchar(8)");
$dbcreator->addColumn("module", "varchar(32)");
$dbcreator->addColumn("description", "varchar(128)");
$dbcreator->addColumn("revoke_access", "tinyint(1)");
$dbcreator->addColumn("reset_token", "varchar(32)");
$dbcreator->addColumn("reset_token_time", "datetime");
$dbcreator->addColumn("event_subscribed", "text");
$dbcreator->addColumn("no_timeout", "tinyint(1)", DBCreator::$SIGN_NONE, false, 0);

$dbcreator->addUniqueKey("unik_username", array("username"));
$dbcreator->initialize();
