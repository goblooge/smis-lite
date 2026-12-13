<?php
global $db;
global $wpdb;
global $user;

require_once "smis-base/functions/smis-libs-function-base.php";

$currentUserId = $user->getID();
$activePlugins = getListActivePlugins(false);

$userPatronId = $user->getPatronID();
$hasPatron = !empty($userPatronId) && intval($userPatronId) > 0;
$patronSubscribed = $user->getPatronEventSubscribed();
if (!is_array($patronSubscribed)) {
    $patronSubscribed = array();
}
// If patron has NO subscriptions configured, user can manage their own subscriptions
$isPatronLocked = $hasPatron && !empty($patronSubscribed);
$patronName = $user->getPatron();
if ($hasPatron && empty($patronName)) {
    $patronRow = $wpdb->get_row("SELECT name FROM smis_adm_patron WHERE id = '" . intval($userPatronId) . "' LIMIT 1");
    if ($patronRow != null) {
        $patronName = $patronRow->name;
    }
}

// AJAX action handler for single event subscription toggle
if (isset($_POST["command"]) && $_POST["command"] == "toggle_event_subscription") {
    $eventName = isset($_POST["event_name"]) ? trim($_POST["event_name"]) : "";
    $subscribe = isset($_POST["subscribe"]) && intval($_POST["subscribe"]) === 1 ? 1 : 0;

    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);

    if ($isPatronLocked) {
        $res->setContent(0);
        $res->setAlert(true, "Read-Only Setting", "Your event subscriptions are managed automatically by your Access Template (" . htmlspecialchars($patronName, ENT_QUOTES, "UTF-8") . ") and cannot be modified directly.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        exit;
    }

    if ($eventName === "") {
        $res->setContent(0);
        $res->setAlert(true, "Event Subscription Error", "Event name cannot be empty.", ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        exit;
    }

    // Query event definition from database
    $queryEvent = "SELECT * FROM smis_base_broker_event WHERE event_name = '" . $wpdb->escapeString($eventName) . "' LIMIT 1";
    $eventData = $wpdb->get_row($queryEvent);

    if ($eventData == null || intval($eventData->is_enabled) !== 1) {
        $res->setContent(0);
        $res->setAlert(true, "Event Unavailable", "Event not found or is currently disabled.", ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        exit;
    }

    // Check if the owning module is active
    $mod = $eventData->module;
    $isModActive = in_array($mod, array("smis-base", "smis-administrator")) || isset($activePlugins[$mod]);
    if (!$isModActive) {
        $res->setContent(0);
        $res->setAlert(true, "Module Inactive", "Module '" . htmlspecialchars($mod, ENT_QUOTES, "UTF-8") . "' is currently inactive.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        exit;
    }

    // Check user account permission based on menu rules or is_public flag
    $isAuthorized = (isset($eventData->is_public) && intval($eventData->is_public) === 1)
        || $user->isAdministrator()
        || $user->isAllowAll()
        || $user->isAuthorize($eventData->access_page, $eventData->access_action);

    if (!$isAuthorized) {
        $res->setContent(0);
        $res->setAlert(true, "Access Denied", "You do not have permission to subscribe to this event.", ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        exit;
    }

    // Retrieve current user's event_subscribed list
    $subscribed = $user->getEventSubscribed();
    if (!is_array($subscribed)) {
        $subscribed = array();
    }

    if ($subscribe === 1) {
        if (!in_array($eventName, $subscribed)) {
            $subscribed[] = $eventName;
        }
    } else {
        $subscribed = array_values(array_diff($subscribed, array($eventName)));
    }

    $jsonSubscribed = json_encode($subscribed);
    $wpdb->query("UPDATE smis_adm_user SET event_subscribed = '" . $wpdb->escapeString($jsonSubscribed) . "' WHERE id = '" . intval($currentUserId) . "'");

    $res->setContent(1);
    $res->setAlert(
        true,
        "Subscription Updated",
        ($subscribe ? "Successfully subscribed to event " : "Successfully unsubscribed from event ") . "<strong>" . htmlspecialchars($eventName, ENT_QUOTES, "UTF-8") . "</strong>.",
        ResponsePackage::$TIPE_SUCCESS
    );
    $res->echoJSON();
    exit;
}

// AJAX action handler for batch toggling all events within a module
if (isset($_POST["command"]) && $_POST["command"] == "batch_toggle_module_events") {
    $targetModule = isset($_POST["module"]) ? trim($_POST["module"]) : "";
    $subscribe = isset($_POST["subscribe"]) && intval($_POST["subscribe"]) === 1 ? 1 : 0;

    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);

    if ($isPatronLocked) {
        $res->setContent(0);
        $res->setAlert(true, "Read-Only Setting", "Your event subscriptions are managed automatically by your Access Template (" . htmlspecialchars($patronName, ENT_QUOTES, "UTF-8") . ") and cannot be modified directly.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        exit;
    }

    if ($targetModule === "") {
        $res->setContent(0);
        $res->setAlert(true, "Error", "Module name cannot be empty.", ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        exit;
    }

    $isModActive = in_array($targetModule, array("smis-base", "smis-administrator")) || isset($activePlugins[$targetModule]);
    if (!$isModActive) {
        $res->setContent(0);
        $res->setAlert(true, "Module Inactive", "Module is currently inactive.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        exit;
    }

    $queryModuleEvents = "SELECT * FROM smis_base_broker_event WHERE module = '" . $wpdb->escapeString($targetModule) . "' AND is_enabled = 1";
    $modEvents = $wpdb->get_results($queryModuleEvents);

    $subscribed = $user->getEventSubscribed();
    if (!is_array($subscribed)) {
        $subscribed = array();
    }

    $affectedNames = array();
    if ($modEvents != null) {
        foreach ($modEvents as $ev) {
            $isAuthorized = (isset($ev->is_public) && intval($ev->is_public) === 1)
                || $user->isAdministrator()
                || $user->isAllowAll()
                || $user->isAuthorize($ev->access_page, $ev->access_action);

            if ($isAuthorized) {
                $affectedNames[] = $ev->event_name;
            }
        }
    }

    if ($subscribe === 1) {
        foreach ($affectedNames as $name) {
            if (!in_array($name, $subscribed)) {
                $subscribed[] = $name;
            }
        }
    } else {
        $subscribed = array_values(array_diff($subscribed, $affectedNames));
    }

    $jsonSubscribed = json_encode($subscribed);
    $wpdb->query("UPDATE smis_adm_user SET event_subscribed = '" . $wpdb->escapeString($jsonSubscribed) . "' WHERE id = '" . intval($currentUserId) . "'");

    $res->setContent(1);
    $res->setAlert(
        true,
        "Subscription Updated",
        ($subscribe ? "Successfully enabled all events for module " : "Successfully disabled all events for module ") . "<strong>" . htmlspecialchars($targetModule, ENT_QUOTES, "UTF-8") . "</strong>.",
        ResponsePackage::$TIPE_SUCCESS
    );
    $res->echoJSON();
    exit;
}

// AJAX action handler to generate test event for logged-in user
if (isset($_POST["command"]) && $_POST["command"] == "test_trigger_event") {
    $targetModule = isset($_POST["module"]) ? trim($_POST["module"]) : "";
    $eventName = isset($_POST["event_name"]) ? trim($_POST["event_name"]) : "";

    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);

    if ($targetModule === "" || $eventName === "") {
        $res->setContent(0);
        $res->setAlert(true, "Error", "Module and event name cannot be empty.", ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        exit;
    }

    require_once "smis-base/class/MessageBrokerManager.php";
    $mbm = MessageBrokerManager::getInstance($db);

    $currentUser = $user->getUsername();

    // Register test events if not yet present
    $mbm->addEvent("smis-administrator", "event-pool-test", "This is Event Pooler Test", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventest", 1, 0, MessageBrokerManager::$CONFIRM_SINGLE);
    $mbm->addEvent("smis-administrator", "event-pool-notice", "This is Event Pooler Notice", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventnotice", 1, 0, MessageBrokerManager::$CONFIRM_NOTICE);
    $mbm->addEvent("smis-administrator", "event-pool-prompt", "This is Event Pooler Prompt (Non-urgent Confirm)", "", "", "smis-administrator/resource/js/event/event-manager-test.js", "eventprompt", 1, 0, MessageBrokerManager::$CONFIRM_PROMPT);

    // Auto-subscribe user to test events so they can be dispatched immediately
    $subscribed = $user->getEventSubscribed();
    if (!is_array($subscribed)) {
        $subscribed = array();
    }
    $needsUpdate = false;
    if (!in_array("event-pool-test", $subscribed)) {
        $subscribed[] = "event-pool-test";
        $needsUpdate = true;
    }
    if (!in_array("event-pool-notice", $subscribed)) {
        $subscribed[] = "event-pool-notice";
        $needsUpdate = true;
    }
    if (!in_array("event-pool-prompt", $subscribed)) {
        $subscribed[] = "event-pool-prompt";
        $needsUpdate = true;
    }
    if ($needsUpdate && !$isPatronLocked) {
        $jsonSub = json_encode(array_values(array_unique($subscribed)));
        if (method_exists($user, "setEventSubscribed")) {
            $user->setEventSubscribed($subscribed);
        }
        $wpdb = $db->getWPDB();
        $wpdb->query("UPDATE smis_adm_user SET event_subscribed = '" . $wpdb->escapeString($jsonSub) . "' WHERE username = '" . $wpdb->escapeString($currentUser) . "'");
    }

    if ($eventName === "event-pool-prompt") {
        $payloadPrompt = array(
            "title" => "Event Pool Prompt (Non-urgent Confirm)",
            "message" => "Ini adalah prompt event-pool-prompt (need_confirm = 3). Masuk ke antrean dialog satu per satu, tapi jika halaman di-refresh dianggap selesai dan tidak muncul lagi.",
            "time" => date("H:i:s")
        );
        $resPrompt = $mbm->addEventTrigger("smis-administrator", "event-pool-prompt", $payloadPrompt, $currentUser, MessageBrokerManager::$CONFIRM_PROMPT);
        if ($resPrompt !== false) {
            $res->setContent(1);
            $res->echoJSON();
        } else {
            $res->setContent(0);
            $res->setAlert(true, "Event Trigger Failed", "Could not queue prompt event.", ResponsePackage::$TIPE_WARNING);
            $res->echoJSON();
        }
        exit;
    }

    if ($eventName === "event-pool-notice") {
        $payloadNotice = array(
            "title" => "Event Pool Notice (Toast Alert)",
            "message" => "Ini adalah notice event-pool-notice (need_confirm = 0). Langsung muncul seketika tanpa tertahan antrean dialog! (" . date("H:i:s") . ")",
            "time" => date("H:i:s")
        );
        $resNotice = $mbm->addEventTrigger("smis-administrator", "event-pool-notice", $payloadNotice, $currentUser, MessageBrokerManager::$CONFIRM_NOTICE);
        if ($resNotice !== false) {
            $res->setContent(1);
            $res->echoJSON();
        } else {
            $res->setContent(0);
            $res->setAlert(true, "Event Trigger Failed", "Could not queue notice event.", ResponsePackage::$TIPE_WARNING);
            $res->echoJSON();
        }
        exit;
    }

    // Default: Trigger event-pool-test (need_confirm = 1)
    $payloadTest = array(
        "title" => "Event Pool Test (Confirmation Required)",
        "message" => "Ini adalah dialog event-pool-test (need_confirm = 1). Masuk ke antrean dialog satu per satu. Tekan tombol Selesai untuk clearCurrent().",
        "time" => date("H:i:s")
    );

    $resTest = $mbm->addEventTrigger("smis-administrator", "event-pool-test", $payloadTest, $currentUser, MessageBrokerManager::$CONFIRM_SINGLE);

    if ($resTest !== false) {
        $res->setContent(1);
        $res->echoJSON();
    } else {
        $res->setContent(0);
        $res->setAlert(true, "Event Trigger Failed", "Could not queue test events.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
    }
    exit;
}

// Ensure test events and active module events are registered
if (file_exists("smis-administrator/resource/database/data/event-manager.php")) {
    require_once "smis-administrator/resource/database/data/event-manager.php";
}
if (is_array($activePlugins)) {
    foreach ($activePlugins as $pluginKey => $pluginVal) {
        $pluginEventFile = $pluginKey . "/resource/database/data/event-manager.php";
        if (file_exists($pluginEventFile)) {
            require_once $pluginEventFile;
        }
    }
}

// Retrieve all active events from database
$queryEvents = "SELECT * FROM smis_base_broker_event WHERE is_enabled = 1 ORDER BY module ASC, event_name ASC";
$allEvents = $wpdb->get_results($queryEvents);

$allowedEvents = array();
if ($allEvents != null) {
    foreach ($allEvents as $ev) {
        $mod = $ev->module;
        // Check if module is active in plugins
        $isModActive = in_array($mod, array("smis-base", "smis-administrator")) || isset($activePlugins[$mod]);
        if (!$isModActive) {
            continue;
        }

        // Check user access: is_public == 1 OR user has access permission for access_page & access_action
        $hasAccess = (isset($ev->is_public) && intval($ev->is_public) === 1)
            || $user->isAdministrator()
            || $user->isAllowAll()
            || $user->isAuthorize($ev->access_page, $ev->access_action);

        if ($hasAccess) {
            $allowedEvents[] = $ev;
        }
    }
}

$userSubscribed = $user->getEventSubscribed();
if (!is_array($userSubscribed)) {
    $userSubscribed = array();
}

// Group events by module (module hierarchy)
$groupedEvents = array();
if (!empty($allowedEvents)) {
    foreach ($allowedEvents as $ev) {
        $mod = $ev->module;
        if (!isset($groupedEvents[$mod])) {
            $groupedEvents[$mod] = array();
        }
        $groupedEvents[$mod][] = $ev;
    }
}
?>

<div class="smis-event-subscription-container">
    <?php if ($isPatronLocked) : ?>
        <div class="alert alert-info" style="margin-bottom: 18px; border-left: 4px solid #0284c7; background: #f0f9ff; color: #0c4a6e; display: flex; align-items: flex-start; gap: 12px; padding: 12px 16px;">
            <i class="fa fa-lock fa-lg" style="color: #0284c7; margin-top: 3px;"></i>
            <div>
                <strong style="font-size: 13px;">Managed by Access Template (<?php echo htmlspecialchars($patronName, ENT_QUOTES, "UTF-8"); ?>)</strong><br>
                <span style="font-size: 12px; color: #334155; line-height: 1.4; display: inline-block; margin-top: 2px;">
                    Your account inherits event subscriptions directly from the <strong><?php echo htmlspecialchars($patronName, ENT_QUOTES, "UTF-8"); ?></strong> template. Subscriptions are view-only and cannot be edited manually.
                </span>
            </div>
        </div>
    <?php else : ?>
        <div class="account-user-help" style="margin-bottom: 18px;">
            <i class="fa fa-info-circle"></i> Select event notifications you want to follow per module. You can only subscribe to events permitted for your account (<strong><?php echo htmlspecialchars($user->getUsername(), ENT_QUOTES, "UTF-8"); ?></strong>).
        </div>
    <?php endif; ?>

    <?php if (empty($groupedEvents)) : ?>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> No events are currently available for your account, or the related modules are disabled.
        </div>
    <?php else : ?>
        <div class="smis-event-card-grid">
            <?php foreach ($groupedEvents as $moduleName => $events) : 
                $countTotal = count($events);
                $cleanModuleName = strtoupper(str_replace(array("-", "_"), " ", $moduleName));
            ?>
                <div class="smis-event-card" id="card_mod_<?php echo htmlspecialchars($moduleName, ENT_QUOTES, "UTF-8"); ?>">
                    <div class="smis-event-card-heading">
                        <div class="smis-event-card-title">
                            <i class="fa fa-cube"></i> <?php echo htmlspecialchars($cleanModuleName, ENT_QUOTES, "UTF-8"); ?>
                        </div>
                        <span class="badge badge-info smis-event-card-badge"><?php echo $countTotal; ?> Event</span>
                    </div>

                    <div class="smis-event-card-actions">
                        <?php if ($isPatronLocked) : ?>
                            <span class="badge badge-inverse" style="font-size: 11px; padding: 3px 8px; font-weight: normal; background-color: #64748b;" title="Subscriptions are managed by your Access Template">
                                <i class="fa fa-lock"></i> Fixed by Template
                            </span>
                        <?php else : ?>
                            <div class="btn-group">
                                <button type="button" class="btn btn-mini btn-primary on-all" onclick="smis_batch_toggle_module_events('<?php echo htmlspecialchars($moduleName, ENT_QUOTES, "UTF-8"); ?>', 1)">
                                    <i class="fa fa-toggle-on"></i> On All
                                </button>
                                <button type="button" class="btn btn-mini btn-danger off-all" onclick="smis_batch_toggle_module_events('<?php echo htmlspecialchars($moduleName, ENT_QUOTES, "UTF-8"); ?>', 0)">
                                    <i class="fa fa-toggle-off"></i> Off All
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="smis-event-card-body">
                        <?php foreach ($events as $event) : 
                            $isSubscribed = in_array($event->event_name, $userSubscribed);
                            $isPublic = isset($event->is_public) && intval($event->is_public) === 1;
                        ?>
                            <div class="smis-event-item">
                                <div class="smis-event-item-info">
                                    <div class="smis-event-item-name">
                                        <i class="fa fa-bell-o"></i> <?php echo htmlspecialchars($event->event_name, ENT_QUOTES, "UTF-8"); ?>
                                        <?php if ($isPublic) : ?>
                                             <span class="badge badge-info" style="font-size: 10px; margin-left: 4px;"><i class="fa fa-globe"></i> Public</span>
                                        <?php endif; ?>
                                        <?php if ($isPatronLocked && $isSubscribed) : ?>
                                             <span class="badge badge-info" style="font-size: 10px; margin-left: 4px;" title="Inherited from Access Template"><i class="fa fa-users"></i> Access Template</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="smis-event-item-desc">
                                        <?php echo htmlspecialchars($event->event_description ?: "System event notification", ENT_QUOTES, "UTF-8"); ?>
                                    </div>
                                    <?php if ($event->module === "smis-administrator" && ($event->event_name === "event-pool-test" || $event->event_name === "event-pool-notice" || $event->event_name === "event-pool-prompt")) : ?>
                                        <div style="margin-top: 6px;">
                                            <button type="button" class="btn btn-mini btn-info" onclick="smis_test_trigger_event('<?php echo htmlspecialchars($event->module, ENT_QUOTES, "UTF-8"); ?>', '<?php echo htmlspecialchars($event->event_name, ENT_QUOTES, "UTF-8"); ?>')">
                                                <i class="fa fa-paper-plane"></i> Test Trigger Event
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="smis-event-item-switch">
                                    <label class="smis-switch-box <?php echo $isPatronLocked ? 'is-disabled' : ''; ?>" <?php echo $isPatronLocked ? 'title="Managed by Access Template (Read-Only)"' : ''; ?>>
                                        <input type="checkbox" 
                                               class="event-toggle-check event-mod-<?php echo htmlspecialchars($moduleName, ENT_QUOTES, "UTF-8"); ?>"
                                               id="event_sub_<?php echo htmlspecialchars($event->event_name, ENT_QUOTES, "UTF-8"); ?>" 
                                               <?php echo $isSubscribed ? "checked" : ""; ?> 
                                               <?php echo $isPatronLocked ? 'disabled="disabled"' : 'onchange="smis_toggle_event_subscription(\'' . htmlspecialchars($event->event_name, ENT_QUOTES, "UTF-8") . '\', this.checked)"'; ?>>
                                        <span class="smis-switch-slider">
                                            <span class="lbl-on">on</span>
                                            <span class="lbl-off">off</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
    .smis-event-subscription-container {
        padding: 0;
    }

    .smis-event-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 16px;
        align-items: stretch;
    }

    .smis-event-card {
        display: flex;
        flex-direction: column;
        border: 1px solid #cfe0f1;
        border-left: 4px solid #1f73b7;
        background: #ffffff;
        box-shadow: 0 4px 14px rgba(29, 60, 91, 0.06);
        border-radius: 4px;
        overflow: hidden;
    }

    .smis-event-card-heading {
        background: linear-gradient(90deg, #f7fbff 0%, #edf5fc 100%);
        border-bottom: 1px solid #dbe8f4;
        padding: 10px 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .smis-event-card-title {
        color: #163a5f;
        font-weight: 800;
        font-size: 13px;
        letter-spacing: .02em;
        text-transform: uppercase;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .smis-event-card-badge {
        font-size: 11px;
        padding: 2px 7px;
    }

    .smis-event-card-actions {
        padding: 8px 14px;
        background: #fafcfe;
        border-bottom: 1px dashed #dbe8f4;
    }

    .smis-event-card-actions .btn-group {
        display: inline-flex;
        gap: 4px;
    }

    .smis-event-card-actions .btn {
        border-radius: 3px !important;
        padding: 3px 8px;
        font-size: 11px;
        margin-left: 0;
    }

    .smis-event-card-body {
        padding: 10px 14px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .smis-event-item {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 75px;
        align-items: center;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px dashed #e2e8f0;
    }

    .smis-event-item:last-child {
        border-bottom: none;
    }

    .smis-event-item-name {
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .smis-event-item-desc {
        font-size: 12px;
        color: #64748b;
        margin-top: 3px;
        line-height: 1.4;
    }

    /* Modern Styled ON/OFF Switch Button */
    .smis-switch-box {
        position: relative;
        display: inline-block;
        width: 70px;
        height: 28px;
        margin: 0;
        user-select: none;
    }

    .smis-switch-box input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }

    .smis-switch-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #f1f5f9;
        border: 1px solid #cbd5e1;
        transition: all 0.25s ease;
        border-radius: 4px;
        display: flex;
        align-items: center;
        overflow: hidden;
    }

    .smis-switch-slider .lbl-on,
    .smis-switch-slider .lbl-off {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        width: 50%;
        text-align: center;
        line-height: 26px;
        transition: all 0.25s ease;
    }

    .smis-switch-slider .lbl-on {
        color: #fff;
        display: none;
    }

    .smis-switch-slider .lbl-off {
        color: #64748b;
        margin-left: auto;
        padding-right: 6px;
    }

    .smis-switch-slider:before {
        position: absolute;
        content: "";
        height: 22px;
        width: 28px;
        left: 2px;
        bottom: 2px;
        background-color: #ffffff;
        border: 1px solid #94a3b8;
        transition: all 0.25s ease;
        border-radius: 3px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }

    .smis-switch-box input:checked + .smis-switch-slider {
        background-color: #0284c7;
        border-color: #0284c7;
    }

    .smis-switch-box input:checked + .smis-switch-slider .lbl-on {
        display: block;
        padding-left: 6px;
    }

    .smis-switch-box input:checked + .smis-switch-slider .lbl-off {
        display: none;
    }

    .smis-switch-box input:checked + .smis-switch-slider:before {
        transform: translateX(36px);
        border-color: #0284c7;
        background-color: #ffffff;
    }

    .smis-switch-box.is-disabled {
        cursor: not-allowed;
    }

    .smis-switch-box.is-disabled .smis-switch-slider,
    .smis-switch-box input:disabled + .smis-switch-slider {
        cursor: not-allowed;
        opacity: 0.7;
    }
</style>

<script type="text/javascript">
    var smis_user_has_patron = <?php echo $isPatronLocked ? "true" : "false"; ?>;

    function smis_toggle_event_subscription(eventName, isChecked) {
        if (smis_user_has_patron) {
            if (typeof smis_alert === "function") {
                smis_alert("Read-Only", "Event subscriptions are locked by your Access Template and cannot be modified.", "alert-warning");
            }
            $("#event_sub_" + eventName).prop("checked", !isChecked);
            return false;
        }
        var d = {
            page: "smis-administrator",
            action: "account_user",
            command: "toggle_event_subscription",
            event_name: eventName,
            subscribe: isChecked ? 1 : 0
        };
        showLoading();
        $.post("", d, function(res) {
            dismissLoading();
            var json = getContent(res);
            if (json == null || json == "0") {
                $("#event_sub_" + eventName).prop("checked", !isChecked);
            }
        }).fail(function() {
            dismissLoading();
            $("#event_sub_" + eventName).prop("checked", !isChecked);
        });
    }

    function smis_batch_toggle_module_events(moduleName, subscribeVal) {
        if (smis_user_has_patron) {
            if (typeof smis_alert === "function") {
                smis_alert("Read-Only", "Event subscriptions are locked by your Access Template and cannot be modified.", "alert-warning");
            }
            return false;
        }
        var isChecked = subscribeVal === 1;
        var d = {
            page: "smis-administrator",
            action: "account_user",
            command: "batch_toggle_module_events",
            module: moduleName,
            subscribe: subscribeVal
        };
        showLoading();
        $.post("", d, function(res) {
            dismissLoading();
            var json = getContent(res);
            if (json == "1") {
                $(".event-mod-" + moduleName).prop("checked", isChecked);
            }
        }).fail(function() {
            dismissLoading();
        });
    }

    function smis_test_trigger_event(moduleName, eventName) {
        var d = {
            page: "smis-administrator",
            action: "account_user",
            command: "test_trigger_event",
            module: moduleName,
            event_name: eventName
        };
        showLoading();
        $.post("", d, function(res) {
            dismissLoading();
            var json = getContent(res);
            if (json == "1") {
                // Ensure EventPooler has loaded subscriber scripts, then immediately trigger realtime poll
                if (typeof EventPooler !== "undefined" && typeof EventPooler.getInstance === "function") {
                    EventPooler.getInstance().fetchJsSubscribed(function() {
                        if (typeof realtime === "function") {
                            realtime();
                        }
                    });
                } else if (typeof realtime === "function") {
                    realtime();
                }
            }
        }).fail(function() {
            dismissLoading();
        });
    }
</script>
