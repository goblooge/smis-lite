<?php
global $db;
global $user;
require_once 'smis-base/class/Policy.php';
$policy = new Policy("smis-administrator", $user);
$policy->addFrontPage("diagnose", "diagnose");
if ($user->getCapability() == "administrator") {
	$dblog_system = array("apilog", "consumer", "cronjobtime", "provider", "requestlog", "responselog", "serverbus_log", "servicelog", "systemlog", "userlog");
	if (in_array($_POST['action'], $dblog_system)) {
		$db->switchController("dblog");
	}
	if (file_exists("smis-administrator/" . $_POST['action'] . ".php")) {
		$policy->setDefaultCookie(Policy::$DEFAULT_COOKIE_CHANGE);
		$policy->allow($_POST['page'], $_POST['action']);
	} else if (file_exists("smis-administrator/modul/" . $_POST['action'] . ".php")) {
		$policy->setDefaultCookie(Policy::$DEFAULT_COOKIE_KEEP);
		$policy->allow($_POST['page'], "modul/" . $_POST['action']);
		setChangeCookie(false);
	} else if (file_exists("smis-administrator/snippet/" . $_POST['action'] . ".php")) {
		$policy->setDefaultCookie(Policy::$DEFAULT_COOKIE_KEEP);
		$policy->allow($_POST['page'], "snippet/" . $_POST['action']);
		setChangeCookie(false);
	} else {
		$folder = getAllFileInDir("smis-administrator/resource/php/", false, false);
		foreach ($folder as $f) {
			$path = "smis-administrator/resource/php/" . $f . "/" . $_POST['action'] . ".php";
			if (file_exists($path)) {
				$policy->setDefaultCookie(Policy::$DEFAULT_COOKIE_KEEP);
				$policy->allow($_POST['page'], "resource/php/" . $f . "/" . $_POST['action']);
				setChangeCookie(false);
				break;
			}
			$path = "smis-administrator/snippet/" . $_POST['action'] . ".php";
			if (file_exists($path)) {
				$policy->setDefaultCookie(Policy::$DEFAULT_COOKIE_KEEP);
				$policy->allow($_POST['page'], "snippet/" . $_POST['action']);
				setChangeCookie(false);
				break;
			}
		}
	}
} else if ($user->getCapability() == "operator") {
	$policy->addPolicy("user_operator", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "modul/user_operator");
	$policy->addPolicy("manage", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/manage");
	$policy->addPolicy("authorization", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/authorization");
	$policy->addPolicy("user_event_subscribe", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/user_event_subscribe");
	$policy->addPolicy("user_bind_device", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/user_bind_device");
	$policy->addPolicy("admin_device_token", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/admin_device_token");
	$policy->addPolicy("admin_bind_request", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/admin_bind_request");
	$policy->addPolicy("patronize", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/patronize");
	$policy->addPolicy("patron_authorize", "user_operator", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/patron_authorize");
	$policy->addPolicy("help_front", "help_front", Policy::$DEFAULT_COOKIE_KEEP, "snippet/help_front");

	$policy->addAlias("user_operator", "operator");
	$policy->addAlias("manage", "operator");
	$policy->addAlias("authorization", "operator");
	$policy->addAlias("user_event_subscribe", "operator");
	$policy->addAlias("user_bind_device", "operator");
	$policy->addAlias("admin_device_token", "operator");
	$policy->addAlias("admin_bind_request", "operator");
	$policy->addAlias("patronize", "operator");
	$policy->addAlias("patron_authorize", "operator");
	$policy->addAlias("help_front", "operator");
	$policy->addPolicy("help_front", "help_front", Policy::$DEFAULT_COOKIE_KEEP, "snippet/help_front");
	$policy->addPolicy("account_user", "account_user", Policy::$DEFAULT_COOKIE_KEEP, "snippet/account_user");
	$policy->addPolicy("device_token", "device_token", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/device_token");
	$policy->addFrontPage("help_front", "snippet/help_front");
	$policy->addFrontPage("account_user", "snippet/account_user");
	$policy->addFrontPage("event-pooler-subscriber", "snippet/event-pooler-subscriber");
	$policy->initialize();
} else {
	$policy->addPolicy("reload_cache", "rebuild_cache", Policy::$DEFAULT_COOKIE_KEEP, "snippet/rebuild_cache");
	$policy->addPolicy("help_front", "help_front", Policy::$DEFAULT_COOKIE_KEEP, "snippet/help_front");
	$policy->addPolicy("account_user", "account_user", Policy::$DEFAULT_COOKIE_KEEP, "snippet/account_user");
	$policy->addPolicy("device_token", "device_token", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/user/device_token");
	$policy->addFrontPage("help_front", "snippet/help_front");
	$policy->addFrontPage("account_user", "snippet/account_user");
	$policy->addFrontPage("event-pooler-subscriber", "snippet/event-pooler-subscriber");
	$policy->initialize();
}
