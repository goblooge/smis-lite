<?php 
    global $wpdb;
    global $smis_install_admin_password;
    global $smis_install_admin_created;
    require_once "smis-base/class/PasswordSecurity.php";
    $smis_install_admin_created = false;
    $existing_admin = $wpdb->get_var("SELECT id FROM smis_adm_user WHERE username='admin'");
    if($existing_admin!=null || !isset($smis_install_admin_password)){
        return;
    }
    $admin = array ();
    $admin ['id'] = "1";
    $admin ['username'] = "admin";
    $admin ['password'] = PasswordSecurity::hashForDatabase($wpdb, $smis_install_admin_password);
    $admin ['email'] = "admin@admin.com";
    $admin ['realname'] = "Admin Name";
    $admin ['authority'] = "administrator";
    $admin ['menu'] = "";
    $admin ['foto'] = "";
    $admin ['allow_all'] = "1";
    $smis_install_admin_created = $wpdb->insert ( "smis_adm_user", $admin )!==false;
?>
