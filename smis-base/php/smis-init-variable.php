<?php 

/**
 * this file used for initializin the
 * smis basic varible.
 * @used 		: - index.php
 *				  - smis-base/php/smis-upload.php
 *				  - smis-framework/smis/database/Database.php
 * @author 		: Nurul Huda
 * @copyright 	: goblooge@gmail.com
 * @version		: 1.0.1
 * @since		: 14 Mar 2014
 * @copyright	: LGPLv3
 * */

global $PLUGINS;
global $NAVIGATOR;
global $CACHED_SETTINGS;
global $user;
global $wpdb;
global $querylog;
global $db;
global $notification;
global $DEBUGGABLE;

if(!is_array($CACHED_SETTINGS)){
    $CACHED_SETTINGS = array();
}
//$wpdb            = new DBController();
$iduser          = getSession('userid');

$user            = new User();
if($iduser!=""){
    $user->loadUser($iduser);
}
$querylog        = null;

$db              = new Database($wpdb,$user,null);

$is_log_separated = getSettings($db,"smis-dblog-separated-db","0")=="1";
if($is_log_separated){
    $log_mode       = getSettings($db,"smis-dblog-mode","mysql");
    $log_server     = getSettings($db,"smis-dblog-server",SMIS_SERVER);
    $log_db         = getSettings($db,"smis-dblog-db",SMIS_DATABASE);
    $log_username   = getSettings($db,"smis-dblog-username",SMIS_USERNAME);
    $log_password   = getSettings($db,"smis-dblog-password",SMIS_PASSWORD);
    $log_port       = getSettings($db,"smis-dblog-port","3306")*1;

    $log_connector  = new DBConnector($log_server,$log_db,$log_username,$log_password,$log_mode,$log_port);
    $log_result     = $log_connector->connect();
    if($log_result==null){
        $querylog       = new QueryLog($wpdb, $user);
    }else{
        $log_wpdb       = new DBController($log_connector);
        $querylog       = new QueryLog($log_wpdb, $user);
        $db->addController("dblog",$log_wpdb);
    }
}else{
    $querylog       = new QueryLog($wpdb, $user);
}
$db ->setQueryLog($querylog);

$notification    = new Notification($db);
$querylog->setEnabled(getSettings($db,"smis_log_system","false"));

$NAVIGATOR       = new Navigator();
$DEBUGGABLE      = getSettings($db, "smis-debuggable-mode", "0");