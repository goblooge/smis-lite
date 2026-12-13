<?php
/**
 * smis-event-confirm
 * Endpoint for client-side EventPooler.clearCurrent() confirmation
 *
 * @author Nurul Huda <goblooge@gmail.com>
 * @license LGPL v2
 */

global $db;
global $user;

$response = ResponsePackage::getInstance();

if ($user == null || !$user->isLogin()) {
    $response->setStatus("logout");
    $response->setContent(null);
    $response->echoJSON();
    return;
}

$eventId = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
$confirmData = isset($_POST['data']) ? $_POST['data'] : null;

if ($eventId <= 0) {
    $response->setStatus("error");
    $response->setContent(array("status" => "error", "message" => "Invalid event ID"));
    $response->echoJSON();
    return;
}

require_once "smis-base/class/MessageBrokerManager.php";
$mbm = MessageBrokerManager::getInstance($db);
$result = $mbm->confirmEvent($eventId, $user->getUsername(), $confirmData);

$response->setStatus($result['status']);
$response->setContent($result);
$response->echoJSON();

