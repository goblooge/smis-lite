<?php
global $db;
global $wpdb;

if (!headers_sent()) {
    header("Content-Type: application/json; charset=utf-8");
}

require_once "smis-base/class/PasswordSecurity.php";
require_once "smis-framework/smis/log/User.php";
require_once "smis-base/class/MessageBrokerManager.php";

$username = isset($_POST['username']) ? trim((string)$_POST['username']) : (isset($_GET['username']) ? trim((string)$_GET['username']) : "");
$password = isset($_POST['password']) ? (string)$_POST['password'] : (isset($_GET['password']) ? (string)$_GET['password'] : "");
$machine  = isset($_POST['machine']) ? trim((string)$_POST['machine']) : (isset($_GET['machine']) ? trim((string)$_GET['machine']) : $username);

if ($username === "" || $password === "") {
    http_response_code(400);
    echo json_encode(array(
        "status" => "error",
        "code" => 400,
        "message" => "Username and password are required."
    ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Authenticate against SMIS user repository
$userRow = User::authenticateCredentials($username, $password);
if ($userRow == null) {
    http_response_code(401);
    echo json_encode(array(
        "status" => "error",
        "code" => 401,
        "message" => "Invalid username or password."
    ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Generate fresh session token
$sessionId = bin2hex(random_bytes(16));
$wpdb = $db->getWPDB();

$wpdb->query("UPDATE smis_adm_user SET session = '" . $wpdb->escapeString($sessionId) . "', last_login_time = CURRENT_TIMESTAMP(), last_fetch = CURRENT_TIMESTAMP(), is_active = 'active' WHERE id = '" . intval($userRow->id) . "'");

// Also update kiosk_machine last_synch if matching machine found
$machineTarget = $machine !== "" ? $machine : $username;
$wpdb->query("UPDATE kiosk_machine SET last_synch = CURRENT_TIMESTAMP() WHERE name = '" . $wpdb->escapeString($machineTarget) . "'");

$eventName = "machine-event-" . $machineTarget;

echo json_encode(array(
    "status" => "success",
    "code" => 200,
    "session_id" => $sessionId,
    "username" => $userRow->username,
    "machine" => $machineTarget,
    "event_name" => $eventName,
    "patron" => isset($userRow->patron_name) ? $userRow->patron_name : "",
    "message" => "Authentication successful."
), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;

