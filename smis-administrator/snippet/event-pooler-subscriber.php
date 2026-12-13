<?php
$r = ResponsePackage::getInstance();
global $user;
global $wpdb;

require_once "smis-base/functions/smis-libs-function-base.php";

$activePlugins = getListActivePlugins(false);
$scriptPaths = array();
$subscribedEventsList = array();

/**
 * Helper to validate script file path or URL
 *
 * @param string $path
 * @return bool
 */
function isValidScriptPath($path)
{
    if ($path === "") {
        return false;
    }
    if (preg_match('/^https?:\/\//i', $path)) {
        return true;
    }
    if (file_exists($path)) {
        return true;
    }
    if (isset($_SERVER['DOCUMENT_ROOT']) && !empty($_SERVER['DOCUMENT_ROOT']) && file_exists(rtrim($_SERVER['DOCUMENT_ROOT'], "/") . "/" . $path)) {
        return true;
    }
    return false;
}

if ($user != null && $user->isLogin()) {
    // 1. Retrieve events subscribed to by the current user
    $subscribedEvents = $user->getEventSubscribed();
    if (!is_array($subscribedEvents)) {
        $subscribedEvents = array();
    }

    // 2. Query all active events from smis_base_broker_event
    $query = "SELECT * FROM smis_base_broker_event WHERE is_enabled = 1";
    $events = $wpdb->get_results($query);

    if ($events != null) {
        foreach ($events as $ev) {
            $mod = $ev->module;

            // Check if the owning module is active
            $isModActive = in_array($mod, array("smis-base", "smis-administrator")) || isset($activePlugins[$mod]);
            if (!$isModActive) {
                continue;
            }

            $isPublic = isset($ev->is_public) && intval($ev->is_public) === 1;
            $isSubscribed = in_array($ev->event_name, $subscribedEvents);

            // Check menu authorization
            $hasMenuAccess = $user->isAdministrator()
                || $user->isAllowAll()
                || $user->isAuthorize($ev->access_page, $ev->access_action);

            // Load JS file if event is public OR subscribed by user with granted access
            if ($isPublic || ($isSubscribed && $hasMenuAccess)) {
                $rawPath = trim((string)$ev->event_js_path);
                $jsPath = preg_match('/^https?:\/\//i', $rawPath) ? $rawPath : ltrim($rawPath, "/");

                if (isValidScriptPath($jsPath)) {
                    $scriptPaths[] = $jsPath;
                }

                $subscribedEventsList[] = array(
                    "id" => isset($ev->id) ? intval($ev->id) : null,
                    "module" => $ev->module,
                    "event_name" => $ev->event_name,
                    "event_description" => isset($ev->event_description) ? $ev->event_description : "",
                    "access_page" => $ev->access_page,
                    "access_action" => $ev->access_action,
                    "event_js_path" => $jsPath,
                    "event_function" => isset($ev->event_function) ? $ev->event_function : "",
                    "need_confirm" => isset($ev->need_confirm) ? intval($ev->need_confirm) : 0,
                    "is_public" => $isPublic ? 1 : 0
                );
            }
        }
    }
} else {
    // Non-login users are not fetched; public scripts can be explicitly included via frontpage
    $r->setStatus("logout");
    $r->setContent(null);
    $r->echoJSON();
    return;
}

// Ensure unique script paths
$scriptPaths = array_values(array_unique($scriptPaths));

// Retrieve any active pending events for the current user
global $db;
$pendingEvents = array();
if ($user != null && $user->getUsername() != "") {
    require_once "smis-base/class/MessageBrokerManager.php";
    $mbm = MessageBrokerManager::getInstance($db);
    $pendingEvents = $mbm->fetchPendingEventsForUser($user->getUsername(), 5);
    if (!is_array($pendingEvents)) {
        $pendingEvents = array();
    }
}

// Response payload
$payload = array(
    "scripts" => $scriptPaths,
    "events"  => $subscribedEventsList,
    "pending_events" => $pendingEvents
);

$r->setStatus(ResponsePackage::$STATUS_OK);
$r->setContent($payload);
$r->echoJSON();
