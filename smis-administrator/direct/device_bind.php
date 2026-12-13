<?php

global $db;
global $wpdb;

require_once "smis-administrator/class/UserAuthManager.php";
require_once "smis-base/class/DeviceLocker.php";
require_once "smis-base/class/LoginThrottler.php";

if (!function_exists("smis_device_bind_esc")) {
    function smis_device_bind_esc($val)
    {
        return htmlspecialchars((string) $val, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("smis_device_bind_csrf_token")) {
    function smis_device_bind_csrf_token()
    {
        $tok = issetSession("device_bind_csrf") ? (string) getSession("device_bind_csrf") : "";
        if ($tok === "") {
            try {
                $tok = bin2hex(random_bytes(16));
            } catch (Exception $e) {
                $tok = md5(uniqid("", true) . microtime(true));
            }
            setSession("device_bind_csrf", $tok);
        }
        return $tok;
    }
}

if (!function_exists("smis_device_bind_verify_csrf")) {
    function smis_device_bind_verify_csrf($submitted)
    {
        $expected = issetSession("device_bind_csrf") ? (string) getSession("device_bind_csrf") : "";
        $actual = (string) $submitted;
        if ($expected === "" || $actual === "") {
            return false;
        }
        return function_exists("hash_equals") ? hash_equals($expected, $actual) : $expected === $actual;
    }
}

if (!headers_sent()) {
    header("Content-Type: text/html; charset=utf-8");
    header("Cache-Control: no-store, no-cache, must-revalidate");
}

$baseUrl = rtrim((string) get_base_url(), "/");
$selfUrl = ($baseUrl !== "" ? $baseUrl : "") . "/smis-bind-device";
$deviceId = isset($_REQUEST["device_id"]) ? trim((string) $_REQUEST["device_id"]) : "";
$deviceName = isset($_REQUEST["device_name"]) ? trim((string) $_REQUEST["device_name"]) : "";
$csrfToken = smis_device_bind_csrf_token();

$portalUser = null;
if (issetSession("userid")) {
    $candidate = new User();
    if ($candidate->loadUser(getSession("userid")) && $candidate->checkSession(false) && !$candidate->isRevokeAccess()) {
        $portalUser = $candidate;
    }
}

$errorMsg = "";
$infoMsg = "";
$triggerBindUrl = "";
$action = isset($_POST["bind_action"]) ? trim((string) $_POST["bind_action"]) : "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $action !== "") {
    if (!smis_device_bind_verify_csrf(isset($_POST["csrf_token"]) ? $_POST["csrf_token"] : "")) {
        $errorMsg = "Session expired or invalid form token. Please try again.";
    } else if ($action === "logout") {
        if ($portalUser != null) {
            $portalUser->logout();
        }
        logout();
        $portalUser = null;
        $csrfToken = smis_device_bind_csrf_token();
        $infoMsg = "Signed out. Please sign in with the target account.";
    } else if ($action === "login") {
        $username = isset($_POST["username"]) ? trim((string) $_POST["username"]) : "";
        $password = isset($_POST["password"]) ? (string) $_POST["password"] : "";

        $lockout = LoginThrottler::checkLockout($wpdb, $username, $db);
        if (!empty($lockout["locked"])) {
            $mins = max(1, intval(ceil($lockout["remaining_seconds"] / 60)));
            $errorMsg = "Too many failed login attempts. Please try again in {$mins} minute(s).";
        } else {
            LoginThrottler::applyProgressiveDelay($wpdb, $username, $db);
            $userRow = ($username !== "" && $password !== "") ? User::authenticateCredentials($username, $password) : null;
            if ($userRow == null || (isset($userRow->revoke_access) && intval($userRow->revoke_access) === 1)) {
                $failInfo = LoginThrottler::recordFailure($wpdb, $username, $db);
                if (!empty($failInfo["locked"])) {
                    $mins = max(1, intval($failInfo["lock_minutes"]));
                    $errorMsg = "Too many failed login attempts. Account locked for {$mins} minute(s).";
                } else {
                    $errorMsg = "Invalid username or password.";
                }
            } else {
                LoginThrottler::recordSuccess($wpdb, $username);
                $loggedIn = new User();
                $loggedIn->setAutonomous(getSettings($db, "smis_autonomous_id", ""));
                if ($loggedIn->loadUser($userRow->id)) {
                    $loggedIn->login(0);
                    $portalUser = $loggedIn;
                    $csrfToken = smis_device_bind_csrf_token();
                } else {
                    $errorMsg = "Failed to load user profile.";
                }
            }
        }
    } else if ($action === "create_and_bind" && $portalUser != null) {
        $targetUserId = intval($portalUser->getID());
        $targetUsername = $portalUser->getUsername();

        if ($portalUser->isAdministrator() && isset($_POST["target_user_id"])) {
            $requestedId = intval($_POST["target_user_id"]);
            if ($requestedId > 0) {
                $targetUserObj = new User();
                if ($targetUserObj->loadUser($requestedId) && !$targetUserObj->isRevokeAccess()) {
                    $targetUserId = intval($targetUserObj->getID());
                    $targetUsername = $targetUserObj->getUsername();
                }
            }
        }

        $label = isset($_POST["token_label"]) ? trim((string) $_POST["token_label"]) : "";
        if ($label === "") {
            $label = $deviceName !== "" ? $deviceName : "Kiosk Device";
        }
        $rawTargetUrl = isset($_POST["target_url"]) ? trim((string) $_POST["target_url"]) : "";
        $validation = DeviceLocker::validateTargetUrl($rawTargetUrl);
        if (!$validation["valid"]) {
            $errorMsg = $validation["message"];
        } else {
            $manager = new UserAuthManager($db);
            $created = $manager->createToken($targetUserId, $targetUsername, $label, $validation["url"]);
            if ($created != null && isset($created->token)) {
                $triggerBindUrl = ($baseUrl !== "" ? $baseUrl : "") . "/sapi/user/login?token=" . rawurlencode($created->token);
            } else {
                $errorMsg = "Failed to create device token.";
            }
        }
    }
}

$selectedUserId = $portalUser != null ? intval($portalUser->getID()) : 0;
$selectedUsername = $portalUser != null ? $portalUser->getUsername() : "";
$selectableUsers = array();
if ($portalUser != null && $portalUser->isAdministrator()) {
    $uRows = $wpdb->get_results("SELECT id, username, realname FROM smis_adm_user WHERE prop!='del' AND (revoke_access IS NULL OR revoke_access=0) ORDER BY username ASC");
    if (is_array($uRows)) {
        $selectableUsers = $uRows;
    }
    if (isset($_REQUEST["target_user_id"]) && intval($_REQUEST["target_user_id"]) > 0) {
        $reqUid = intval($_REQUEST["target_user_id"]);
        $uCheck = new User();
        if ($uCheck->loadUser($reqUid) && !$uCheck->isRevokeAccess()) {
            $selectedUserId = $reqUid;
            $selectedUsername = $uCheck->getUsername();
        }
    }
}

$tokens = array();
if ($portalUser != null) {
    $manager = new UserAuthManager($db);
    $tokens = $manager->getUserTokensFlexible($selectedUserId, $selectedUsername);
}

$defaultLabel = $deviceName !== "" ? $deviceName : "Kiosk Device";
$siteTitle = trim((string) getSettings($db, "smis_autonomous_title", "SMIS"));
if ($siteTitle === "") {
    $siteTitle = "SMIS";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0" />
    <title>Bind Device - <?php echo smis_device_bind_esc($siteTitle); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.45;
        }
        .wrap { max-width: 560px; margin: 0 auto; }
        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        }
        h1 { margin: 0 0 6px; font-size: 20px; color: #0f172a; }
        h2 { margin: 0 0 10px; font-size: 16px; color: #1e293b; }
        .muted { color: #64748b; font-size: 13px; margin: 0 0 12px; }
        .device-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 12px;
            margin-bottom: 14px;
            word-break: break-all;
        }
        .alert-err {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        .alert-info {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #166534;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #334155;
            margin: 10px 0 4px;
        }
        input[type="text"], input[type="password"], select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: #fff;
        }
        .btn {
            display: inline-block;
            border: 0;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }
        .btn-primary { background: #1f5aa6; color: #fff; width: 100%; margin-top: 14px; }
        .btn-bind { background: #15803d; color: #fff; width: 100%; margin-top: 8px; }
        .btn-ghost { background: #e2e8f0; color: #1e293b; padding: 7px 12px; font-size: 12px; }
        .btn-disabled { background: #cbd5e1; color: #64748b; width: 100%; margin-top: 8px; cursor: not-allowed; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 8px; }
        .token-row {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            margin-top: 10px;
            background: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            margin-right: 6px;
        }
        .badge-free { background: #e2e8f0; color: #334155; }
        .badge-locked { background: #dbeafe; color: #1e40af; }
        .badge-ready { background: #fef3c7; color: #92400e; }
        .badge-bound { background: #dcfce7; color: #166534; }
        .code { font-family: monospace; font-size: 12px; color: #334155; word-break: break-all; margin-top: 4px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Bind Device — <?php echo smis_device_bind_esc($siteTitle); ?></h1>
        <p class="muted">Sign in to link this device to an SMIS Device Token.</p>

        <div class="device-box" id="deviceInfoBox">
            <strong>Device:</strong> <span id="devNameTxt"><?php echo smis_device_bind_esc($deviceName !== "" ? $deviceName : "Android Device"); ?></span><br />
            <strong>Device ID:</strong> <span id="devIdTxt"><?php echo smis_device_bind_esc($deviceId !== "" ? $deviceId : "-"); ?></span>
        </div>

        <?php if ($errorMsg !== "") { ?>
            <div class="alert-err"><?php echo smis_device_bind_esc($errorMsg); ?></div>
        <?php } ?>
        <?php if ($infoMsg !== "") { ?>
            <div class="alert-info"><?php echo smis_device_bind_esc($infoMsg); ?></div>
        <?php } ?>

        <?php if ($portalUser == null) { ?>
            <form method="post" action="<?php echo smis_device_bind_esc($selfUrl); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo smis_device_bind_esc($csrfToken); ?>" />
                <input type="hidden" name="bind_action" value="login" />
                <input type="hidden" name="device_id" id="loginDeviceId" value="<?php echo smis_device_bind_esc($deviceId); ?>" />
                <input type="hidden" name="device_name" id="loginDeviceName" value="<?php echo smis_device_bind_esc($deviceName); ?>" />

                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autocomplete="username" />

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" />

                <button type="submit" class="btn btn-primary">Sign In</button>
            </form>
        <?php } else { ?>
            <div class="topbar">
                <div>
                    <strong>Signed in as:</strong> <?php echo smis_device_bind_esc($portalUser->getUsername()); ?>
                </div>
                <form method="post" action="<?php echo smis_device_bind_esc($selfUrl); ?>" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?php echo smis_device_bind_esc($csrfToken); ?>" />
                    <input type="hidden" name="bind_action" value="logout" />
                    <input type="hidden" name="device_id" value="<?php echo smis_device_bind_esc($deviceId); ?>" />
                    <input type="hidden" name="device_name" value="<?php echo smis_device_bind_esc($deviceName); ?>" />
                    <button type="submit" class="btn btn-ghost">Switch Account</button>
                </form>
            </div>

            <?php if ($portalUser->isAdministrator() && count($selectableUsers) > 0) { ?>
                <form method="get" action="<?php echo smis_device_bind_esc($selfUrl); ?>" style="margin-top:8px;">
                    <input type="hidden" name="device_id" value="<?php echo smis_device_bind_esc($deviceId); ?>" />
                    <input type="hidden" name="device_name" value="<?php echo smis_device_bind_esc($deviceName); ?>" />
                    <label for="switchTargetUser">Target User Account</label>
                    <select id="switchTargetUser" name="target_user_id" onchange="this.form.submit()">
                        <?php foreach ($selectableUsers as $uOpt) {
                            $uid = intval($uOpt->id);
                            $sel = ($uid === $selectedUserId) ? " selected" : "";
                            $disp = trim((string) $uOpt->username) . (trim((string) $uOpt->realname) !== "" ? " (" . trim((string) $uOpt->realname) . ")" : "");
                            ?>
                            <option value="<?php echo $uid; ?>"<?php echo $sel; ?>><?php echo smis_device_bind_esc($disp); ?></option>
                        <?php } ?>
                    </select>
                </form>
            <?php } ?>
        <?php } ?>
    </div>

    <?php if ($portalUser != null) { ?>
        <div class="card">
            <h2>Option 1: Create New Token &amp; Bind</h2>
            <p class="muted">Account: <strong><?php echo smis_device_bind_esc($selectedUsername); ?></strong></p>
            <form method="post" action="<?php echo smis_device_bind_esc($selfUrl); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo smis_device_bind_esc($csrfToken); ?>" />
                <input type="hidden" name="bind_action" value="create_and_bind" />
                <input type="hidden" name="device_id" value="<?php echo smis_device_bind_esc($deviceId); ?>" />
                <input type="hidden" name="device_name" value="<?php echo smis_device_bind_esc($deviceName); ?>" />
                <input type="hidden" name="target_user_id" value="<?php echo intval($selectedUserId); ?>" />

                <label for="token_label">Device Label</label>
                <input type="text" id="token_label" name="token_label" value="<?php echo smis_device_bind_esc($defaultLabel); ?>" required />

                <label for="target_url">Target URL (Optional)</label>
                <input type="text" id="target_url" name="target_url" placeholder="Empty = Unrestricted, or e.g. index.php?smis-frontpage=0&amp;kiosk=1" />

                <button type="submit" class="btn btn-primary">Create Token &amp; Bind This Device</button>
            </form>
        </div>

        <div class="card">
            <h2>Option 2: Use Existing Token (<?php echo count($tokens); ?>)</h2>
            <?php if (count($tokens) === 0) { ?>
                <p class="muted">No active device tokens found for <strong><?php echo smis_device_bind_esc($selectedUsername); ?></strong>.</p>
            <?php } else { ?>
                <?php foreach ($tokens as $tok) {
                    $tokTarget = trim((string) ($tok->target_url ?? ""));
                    $tokDevId = trim((string) ($tok->device_id ?? ""));
                    $tokDevName = trim((string) ($tok->device_name ?? ""));
                    $tokLoginUrl = ($baseUrl !== "" ? $baseUrl : "") . "/sapi/user/login?token=" . rawurlencode($tok->token);
                    $canBindHere = ($tokDevId === "" || ($deviceId !== "" && $tokDevId === $deviceId));
                    ?>
                    <div class="token-row">
                        <div><strong><?php echo smis_device_bind_esc($tok->token_label); ?></strong></div>
                        <div style="margin-top:4px;">
                            <?php if ($tokDevId === "") { ?>
                                <span class="badge badge-ready">Ready To Bind</span>
                            <?php } else { ?>
                                <span class="badge badge-bound">Bound: <?php echo smis_device_bind_esc($tokDevName !== "" ? $tokDevName : $tokDevId); ?></span>
                            <?php } ?>
                            <?php if ($tokTarget === "") { ?>
                                <span class="badge badge-free">Free (Unrestricted)</span>
                            <?php } else { ?>
                                <span class="badge badge-locked">Locked</span>
                            <?php } ?>
                        </div>
                        <?php if ($tokTarget !== "") { ?>
                            <div class="code">Target: <?php echo smis_device_bind_esc($tokTarget); ?></div>
                        <?php } ?>
                        <?php if ($canBindHere) { ?>
                            <button type="button" class="btn btn-bind" onclick="triggerAndroidBind('<?php echo smis_device_bind_esc($tokLoginUrl); ?>')">
                                Bind This Device
                            </button>
                        <?php } else { ?>
                            <button type="button" class="btn btn-disabled" disabled>Bound to Another Device</button>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<script>
    function triggerAndroidBind(loginUrl) {
        if (!loginUrl) return;
        if (window._droidsmis && typeof window._droidsmis.bindLoginUrl === "function") {
            window._droidsmis.bindLoginUrl(loginUrl);
            return;
        }
        window.location.href = loginUrl;
    }

    (function syncDeviceIdFromBridge() {
        if (window._droidsmis && typeof window._droidsmis.getDeviceId === "function") {
            var devId = window._droidsmis.getDeviceId();
            var idEl = document.getElementById("devIdTxt");
            var hidId = document.getElementById("loginDeviceId");
            if (devId && idEl && (idEl.textContent === "-" || !idEl.textContent)) {
                idEl.textContent = devId;
            }
            if (devId && hidId && !hidId.value) {
                hidId.value = devId;
            }
        }
    })();

    <?php if ($triggerBindUrl !== "") { ?>
    triggerAndroidBind(<?php echo json_encode($triggerBindUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>);
    <?php } ?>
</script>
</body>
</html>
