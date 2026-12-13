<?php

global $db;

if (!headers_sent()) {
    header("Content-Type: application/json; charset=utf-8");
}

require_once "smis-administrator/class/FastLoginManager.php";

$mode = isset($_POST["mode"]) ? $_POST["mode"] : (isset($_GET["mode"]) ? $_GET["mode"] : "request");
$challenge = isset($_POST["challenge"]) ? $_POST["challenge"] : (isset($_GET["challenge"]) ? $_GET["challenge"] : "");
$token = isset($_POST["token"]) ? $_POST["token"] : (isset($_POST["auth_token"]) ? $_POST["auth_token"] : (isset($_GET["token"]) ? $_GET["token"] : (isset($_GET["auth_token"]) ? $_GET["auth_token"] : "")));
$deviceId = isset($_POST["device_id"]) ? $_POST["device_id"] : (isset($_POST["mac_address"]) ? $_POST["mac_address"] : (isset($_GET["device_id"]) ? $_GET["device_id"] : ""));
$deviceName = isset($_POST["device_name"]) ? $_POST["device_name"] : (isset($_GET["device_name"]) ? $_GET["device_name"] : "");
$autoLogin = isset($_POST["auto_login"]) ? $_POST["auto_login"] : (isset($_GET["auto_login"]) ? $_GET["auto_login"] : "0");

$manager = new FastLoginManager($db);
$response = array(
    "status" => "error",
    "message" => "Fast login request failed.",
    "data" => array()
);

if ($mode == "request") {
    $challengeRow = $manager->createChallenge();
    $approveUrl = $manager->buildApproveUrl($challengeRow->challenge_token);
    $statusUrl = $manager->buildStatusUrl($challengeRow->challenge_token);
    $qrFile = FastLoginManager::createQrFile($approveUrl, $challengeRow->id);
    $qrUrl = rtrim(get_base_url(), "/") . "/" . ltrim($qrFile, "/");

    $response["status"] = "success";
    $response["message"] = "Fast login challenge created.";
    $response["data"] = array(
        "challenge" => $challengeRow->challenge_token,
        "status" => "pending",
        "approve_url" => $approveUrl,
        "scan_url" => $approveUrl,
        "status_url" => $statusUrl,
        "qr_url" => $qrUrl,
        "created_time" => $challengeRow->created_time,
        "expired_time" => $challengeRow->expired_time,
        "time_limit" => FastLoginManager::getTimeLimit($db),
        "instruction" => "Scan this QR from the mobile app, then the app should send auth_token, device_id, and optional device_name to approve the web login."
    );
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode == "mobile-request") {
    if ($token == "") {
        $response["message"] = "Token is required.";
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }
    if (trim((string) $deviceId) == "") {
        $response["message"] = "Device ID is required.";
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $created = $manager->createApprovedChallengeWithToken($token, $deviceId, $deviceName);
    if (!$created["status"]) {
        $response["message"] = $created["message"];
        $response["data"] = $created["data"];
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $challengeToken = $created["data"]["challenge"];
    $webScanUrl = rtrim(get_base_url(), "/") . "/sapi/fast-login?mode=web-scan&challenge=" . rawurlencode($challengeToken);
    $payload = "SMISFASTLOGIN:" . $challengeToken;
    $qrFile = FastLoginManager::createQrFile($payload, crc32($challengeToken));
    $qrUrl = rtrim(get_base_url(), "/") . "/" . ltrim($qrFile, "/");

    $response["status"] = "success";
    $response["message"] = "Mobile fast login QR created.";
    $response["data"] = array_merge($created["data"], array(
        "scan_payload" => $payload,
        "web_scan_url" => $webScanUrl,
        "qr_url" => $qrUrl,
        "instruction" => "Show this QR on mobile, then let the web browser scan it to continue login."
    ));
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($challenge == "") {
    $response["message"] = "Challenge is required.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode == "approve") {
    if ($token == "") {
        $response["message"] = "Token is required.";
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }
    if (trim((string) $deviceId) == "") {
        $response["message"] = "Device ID is required.";
        echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return;
    }

    $approved = $manager->approveChallengeWithToken($challenge, $token, $deviceId, $deviceName);
    $response["status"] = $approved["status"] ? "success" : "error";
    $response["message"] = $approved["message"];
    $response["data"] = $approved["data"];
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode == "status") {
    if ($autoLogin == "1") {
        $status = $manager->consumeApprovedChallenge($challenge);
    } else {
        $status = $manager->getChallengeStatus($challenge);
    }
    $response["status"] = $status["status"] ? "success" : "error";
    $response["message"] = $status["message"];
    $response["data"] = $status["data"];
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

if ($mode == "web-scan") {
    $status = $manager->consumeApprovedChallenge($challenge);
    $response["status"] = $status["status"] ? "success" : "error";
    $response["message"] = $status["message"];
    $response["data"] = $status["data"];
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

$response["message"] = "Unsupported fast login mode.";
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
