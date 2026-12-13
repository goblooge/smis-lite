<?php

global $db;
global $user;
global $NAVIGATOR;
global $querylog;

if (!headers_sent()) {
    header("Content-Type: application/json; charset=utf-8");
}

require_once "smis-base/functions/smis-libs-function-system.php";

function smis_user_detail_log($message, $context = null)
{
    global $querylog;
    if (!isset($querylog) || $querylog == null) {
        return;
    }

    $querylog->addMessage("[UserDetail] " . $message);
    if ($context !== null) {
        if (!is_string($context)) {
            $context = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $querylog->addMessage("[UserDetail] " . $context);
    }
}

function smis_user_detail_build_status($userRow)
{
    if ($userRow == null) {
        return "unknown";
    }

    if (isset($userRow->revoke_access) && $userRow->revoke_access == "1") {
        return "revoked";
    }

    $active = isset($userRow->is_active) ? trim((string) $userRow->is_active) : "";
    if ($active == "") {
        return "inactive";
    }

    return $active;
}

function smis_user_detail_serialize_menu(Menu $menu, $settings, $capabilityFunction = true)
{
    if ($menu->getType() == Menu::$TIPE_SEPARATOR) {
        return null;
    }

    if ($capabilityFunction && !$menu->is_capable($settings)) {
        return null;
    }

    $isTopMenu = $menu->getType() == Menu::$TIPE_MENU;
    if ($isTopMenu) {
        $item = array(
            "name" => $menu->getName(),
            "title" => $menu->getDescription(),
            "icon" => $menu->getProperty("icon")
        );
    } else {
        $item = array(
            "name" => $menu->getName(),
            "title" => $menu->getDescription(),
            "page" => $menu->getPage(),
            "action" => $menu->getAction(),
            "icon" => $menu->getProperty("icon")
        );
    }

    if ($isTopMenu) {
        $item["children"] = array();
        $lastTypePrint = -1;
        foreach ($menu->getSubMenu() as $child) {
            if ($lastTypePrint == Menu::$TIPE_SEPARATOR && $child->getType() == Menu::$TIPE_SEPARATOR) {
                continue;
            }

            $childItem = smis_user_detail_serialize_menu($child, $settings, $capabilityFunction);
            if ($childItem !== null) {
                $item["children"][] = $childItem;
                $lastTypePrint = $child->getType();
            }
        }
    }

    return $item;
}

function smis_user_detail_get_accessible_menu_json(Navigator $navigator, User $currentUser)
{
    $result = array();
    $menuSettings = $currentUser->getMenu();

    $navigator->setUser($currentUser->getCapability(), $menuSettings, $currentUser);

    $menus = array();
    foreach ($navigator->getMenus() as $slug => $menu) {
        $menus[$menu->getName()] = array(
            "slug" => $slug,
            "menu" => $menu
        );
    }
    ksort($menus);

    foreach ($menus as $oneMenu) {
        $slug = $oneMenu["slug"];
        $menu = $oneMenu["menu"];

        if ($slug == "smis-administrator") {
            if (!$currentUser->isAdministrator()) {
                continue;
            }
            $serialized = smis_user_detail_serialize_menu($menu, array(), false);
        } else if ($currentUser->isAllowAll()) {
            $serialized = smis_user_detail_serialize_menu($menu, array(), false);
        } else if (is_array($menuSettings) && isset($menuSettings[$slug]) && is_array($menuSettings[$slug])) {
            $serialized = smis_user_detail_serialize_menu($menu, $menuSettings[$slug], true);
        } else {
            continue;
        }

        if ($serialized !== null) {
            $serialized["slug"] = $slug;
            $result[] = $serialized;
        }
    }

    return $result;
}

function smis_user_detail_ensure_navigation($db)
{
    global $PLUGINS;
    global $NAVIGATOR;

    if (!isset($PLUGINS) || !is_array($PLUGINS)) {
        $PLUGINS = array();
    }

    if (count($NAVIGATOR->getMenus()) > 0) {
        return;
    }

    if (count($PLUGINS) == 0 && function_exists("init_plugins")) {
        init_plugins($db);
    }

    if (count($PLUGINS) > 0 && function_exists("init_navigation")) {
        init_navigation();
    }
}

$response = array(
    "status" => "error",
    "message" => "Unable to load user detail.",
    "data" => array()
);

$userId = trim((string) $user->getID());
$username = trim((string) $user->getUsername());
smis_user_detail_log("Initial user state", array(
    "user_id" => $userId,
    "username" => $username,
    "session_userid" => getSession("userid")
));

if ($userId == "" && getSession("userid") != "") {
    $fallbackUser = new User();
    $fallbackUser->loadUser(getSession("userid"));
    if (trim((string) $fallbackUser->getID()) != "") {
        $user = $fallbackUser;
        $userId = trim((string) $user->getID());
        $username = trim((string) $user->getUsername());
        smis_user_detail_log("Recovered user from session userid", array(
            "user_id" => $userId,
            "username" => $username
        ));
    }
}

if ($userId == "" && $username != "") {
    $fallbackUser = new User();
    if ($fallbackUser->loginByUsername($username)) {
        $user = $fallbackUser;
        $userId = trim((string) $user->getID());
        $username = trim((string) $user->getUsername());
        smis_user_detail_log("Recovered user from username fallback", array(
            "user_id" => $userId,
            "username" => $username
        ));
    }
}

if ($userId == "" || $username == "") {
    smis_user_detail_log("User authentication required after fallback", array(
        "user_id" => $userId,
        "username" => $username,
        "session_userid" => getSession("userid")
    ));
    if (!headers_sent()) {
        header("HTTP/1.1 401 Unauthorized");
    }
    $response["message"] = "User authentication required.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

smis_user_detail_ensure_navigation($db);

$dbtable = new DBTable($db, "smis_adm_user");
$userRow = $dbtable->select($userId);

if ($userRow == null) {
    smis_user_detail_log("User row not found", array(
        "user_id" => $userId,
        "username" => $username
    ));
    if (!headers_sent()) {
        header("HTTP/1.1 404 Not Found");
    }
    $response["message"] = "User detail not found.";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return;
}

//check the current system separator dll
if(!defined("SMIS_THOUSAND_SEPARATOR")){
    define('SMIS_THOUSAND_SEPARATOR',".");
}
if(!defined("SMIS_DECIMAL_SEPARATOR")){
    define('SMIS_DECIMAL_SEPARATOR',",");
}
if(!defined("SMIS_DATE_FORMAT")){
    define('SMIS_DATE_FORMAT',"yyyy-mm-dd");
}
if(!defined("SMIS_DATETIME_FORMAT")){
    define('SMIS_DATETIME_FORMAT',"yyyy-mm-dd hh:ii");
}
if(!defined("SMIS_TIME_FORMAT")){
    define('SMIS_TIME_FORMAT',"hh:ii");
}
if(!defined("SMIS_CURRENCY")){
    define('SMIS_CURRENCY',"$");
}


$response["status"] = "success";
$response["message"] = "User detail loaded successfully.";
$response["data"] = array(
    "id" => $userId,
    "name" => $user->getNameOnly(),
    "username" => $username,
    "authority" => $user->getCapability(),
    "status" => smis_user_detail_build_status($userRow),
    "last_login_time" => isset($userRow->last_login_time) ? $userRow->last_login_time : "",
    "last_login_ip" => isset($userRow->last_login_ip) ? $userRow->last_login_ip : "",
    "autonomous_id" => getSettings($db, "smis_autonomous_id", ""),
    "autonomous_name" => getSettings($db, "smis_autonomous_title", ""),
    "userphoto" => get_fileurl($userRow->foto),
    "SMIS_THOUSAND_SEPARATOR" => SMIS_THOUSAND_SEPARATOR,
    "SMIS_DECIMAL_SEPARATOR" => SMIS_DECIMAL_SEPARATOR,
    "SMIS_DATE_FORMAT" => SMIS_DATE_FORMAT,
    "SMIS_DATETIME_FORMAT" => SMIS_DATETIME_FORMAT,
    "SMIS_TIME_FORMAT" => SMIS_TIME_FORMAT,
    "SMIS_CURRENCY" => SMIS_CURRENCY,
    "SMIS_LANGUAGE" => "en"
);

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
