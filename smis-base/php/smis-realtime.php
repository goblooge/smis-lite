<?php

/**
 * this is realtime mode search in here, for check the user login mode
 * check is user still have the session and etc. 
 * it will show many thing for user including message ping.
 * 
 * 
 * @author goblooge
 * @license LGL v3
 * @copyright Nurul Huda <goblooge@gmail.com>
 * @since 17 Nov 2014
 * @version 1.0
 * 
 */

global $db;
global $user;
$message = array();

$realtime_set = getSettings($db, "smis-enable-realtime", "0");
$timeout_realtime = getSettings($db, "smis-realtime", "30000");
$wss_enabled = getSettings($db, "smis-web-ws-enable", "0") == "1" && trim((string) getSettings($db, "smis-web-ws-url", "")) != "";
if($timeout_realtime == "1000" && !$wss_enabled){
    $timeout_realtime = "30000"; // Minimum non-WSS interval is 30 seconds
}
$message['realtime'] = $realtime_set == "0" ? "0" : $timeout_realtime;
$message['notification'] = $user->getNotification();

// Fetch up to 5 events from broker event queue not yet received by the current user
$message['event_queue'] = array();
if ($user && $user->getUsername() != "") {
    require_once "smis-base/class/MessageBrokerManager.php";
    $mbm = MessageBrokerManager::getInstance($db);
    $message['event_queue'] = $mbm->fetchPendingEventsForUser($user->getUsername(), 5);
}

$message['chat_queue'] = array();

$response = ResponsePackage::getInstance();
$response->setStatus(ResponsePackage::$STATUS_OK);
$response->setContent($message);

echo json_encode($response->getPackage());
