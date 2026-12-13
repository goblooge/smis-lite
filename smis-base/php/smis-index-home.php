<?php

/**
 *  this is the default index after user login
 *  to the system.
 * 
 * @author      : Nurul Huda
 * @copyright   : goblooge@gmail.com
 * @since       : 17 Aug 2014
 * @version     : 1.0.1
 * @license     : LGPLv2
 * */

global $db;
global $user;

/**home overrider */
$home = $user->getHome();
if ($home == "") {
	$home = getSettings($db, "smis-backend-home", "");
}
if ($home != "" && file_exists($home . "/home.php")) {
	require_once $home . "/home.php";
	return;
}

$system_dashboard = "";
$dashboard = $user->getDashboard();
if ($dashboard == "") {
	$dashboard = getSettings($db, "smis-backend-dashboard", "");
}

/**dashboard adder */
if ($dashboard != "") {
	ob_start();
	$json = json_decode($dashboard, true);
	$list_dashboard = array();
	if ($json == null) {
		$list_dashboard[] = $dashboard;
	} else {
		$list_dashboard = $json;
	}
	foreach ($list_dashboard as $dashbard) {
		if (file_exists($dashbard . "/dashboard.php")) {
			require_once $dashbard . "/dashboard.php";
		}
	}
	$system_dashboard = ob_get_clean();
}

$front = new TablePrint("data_diri");
$front->addTableClass("table table-hover table-striped table-condensed");
$front->setMaxWidth(false);
$front->addColumn(getLanguage($db, "Name"), 1, 1)
	->addColumn($user->getName(), 1, 1)
	->commit("body");
$front->addColumn(getLanguage($db, "Authority"), 1, 1)
	->addColumn($user->getCapability(), 1, 1)
	->commit("body");
$front->addColumn(getLanguage($db, "IP Address"), 1, 1)
	->addColumn($user->getIp(), 1, 1)
	->commit("body");
$front->addColumn(getLanguage($db, "Time"), 1, 1)
	->addColumn(date('d F Y, H:i:s') . " (" . getSettings($db, "smis_autonomous_timezone", "Asia/Jakarta") . ")", 1, 1)
	->commit("body");
$warn = getLanguage($db, "If You Not") . " <strong>" . $user->getName() . "</strong>, " . getLanguage($db, "Please") . " <a class='btn btn-primary fa fa-power-off' href='#' onclick='logout()'> " . getLanguage($db, "Log Out") . "...</a>";
$front->addColumn($warn, 2, 1)
	->commit("body");

$pengumuman = getSettings($db, "smis_annoucement", "");
$pengumuman_name = strtoupper(getSettings($db, "smis_annoucement_name", "ANNOUNCEMENT"));

$notif = $user->getNotification();
if ($notif > 0) {
	if ($notif <= 10) 		$notif = "<font class='label label-info'>" . $notif . "</font>";
	else if ($notif <= 20) $notif = "<font class='label label-inverse'>" . $notif . "</font>";
	else if ($notif <= 30) $notif = "<font class='label label-success'>" . $notif . "</font>";
	else if ($notif <= 40) $notif = "<font class='label label-info'>" . $notif . "</font>";
	else if ($notif <= 50) $notif = "<font class='label label-warning'>" . $notif . "</font>";
	else if ($notif > 50) 	$notif = "<font class='label label-important'>" . $notif . "</font>";
} else {
	$notif = "";
}

// 1. Build Notification Content & Panel
ob_start();
if (file_exists("smis-tools/module/notification.php")) {
	require_once "smis-tools/module/notification.php";
} else {
	echo "<div class='muted' style='padding:10px;'>No notifications.</div>";
}
$notifHtml = ob_get_clean();

$notifTitle = "<i class='fa fa-bell'></i> " . getLanguage($db, "NOTIFICATION") . ($notif != "" ? " " . $notif : "");
$panelNotif = new Panel("panel_notification", $notifTitle, $notifHtml);
$panelNotif->setClass("panel-default");

// 2. Build General Panel
$generalTitle = "<i class='fa fa-user'></i> " . getLanguage($db, "GENERAL");
$panelGeneral = new Panel("panel_general", $generalTitle, $front->getHtml());
$panelGeneral->setClass("panel-default");

// 3. Build Announcement Panel (if present)
$leftHtml = "";
if ($pengumuman != "" && $pengumuman != "<p><br></p>") {
	$pengumumanTitle = "<i class='fa fa-bullhorn'></i> " . htmlspecialchars($pengumuman_name, ENT_QUOTES, "UTF-8");
	$panelPengumuman = new Panel("panel_pengumuman", $pengumumanTitle, "<div class='smis-announcement-body'>" . $pengumuman . "</div>");
	$panelPengumuman->setClass("panel-warning");
	$leftHtml .= $panelPengumuman->getHtml() . "<div style='margin-bottom: 20px;'></div>";
}
$leftHtml .= $panelGeneral->getHtml();

// 4. Plugins update check for administrator
$pluginsHtml = "";
if ($user->getCapability() == "administrator") {
	global $PLUGINS;
	$plug 	= array();
	$smisp 	= array();
	if (is_array($PLUGINS)) {
		foreach ($PLUGINS as $pn) {
			$pn_name = $pn->getName();
			if (startsWith($pn_name, "smis-")) {
				$smisp[$pn_name] = $pn;
			} else {
				$plug[$pn_name] = $pn;
			}
		}
	}
	krsort($smisp);
	ksort($plug);
	foreach ($smisp as $pn) {
		array_unshift($plug, $pn);
	}

	$plugin_update = array();
	foreach ($plug as $key => $p) {
		$status = $p->is_actived() && $p->is_update();
		if ($status) {
			$plugin_update[$key] = $p;
		}
	}

	if (count($plugin_update) > 0) {
		$b = new Button("", "", "Update");
		$b->setIsButton(Button::$ICONIC_TEXT);
		$b->setIcon("fa fa-chevron-circle-up");
		$b->setClass("btn btn-success");

		$table = new TablePrint("");
		$table->setDefaultBootrapClass(true)
			->setMaxWidth(false);

		$table->addColumn("THIS PLUGINS NEED TO BE UPDATED", 4, 1)
			->commit("title");
		$table->addColumn("Plugins", 1, 1)
			->addColumn("Current Version", 1, 1)
			->addColumn("Update Version", 1, 1)
			->addColumn("", 1, 1)
			->commit("title");
		foreach ($plugin_update as $key => $p) {
			$b->setAction("update_plugins('" . $p->getName() . "',this)");
			$table->addColumn(strtoupper($p->getName()), 1, 1)
				->addColumn($p->getCurrentVersion(), 1, 1)
				->addColumn($p->getVersion(), 1, 1)
				->addColumn($b->getHtml())
				->commit("body");
		}
		$panelPlugins = new Panel("panel_plugins", "<i class='fa fa-list-alt'></i> " . getLanguage($db, "PLUGINS NEED TO BE UPDATED"), $table->getHtml());
		$panelPlugins->setClass("panel-danger");
		$pluginsHtml = "<div style='margin-bottom: 20px;'>" . $panelPlugins->getHtml() . "</div>";
	}
}

// 5. Build Side-by-Side RowSpan
$row = new RowSpan("home_main_row", "smis-home-main-row");
$row->addSpan($leftHtml, 5);
$row->addSpan($panelNotif->getHtml(), 7);
?>
<style>
	.smis-home-main-row {
		margin-top: 10px;
	}
	.smis-home-main-row .panel {
		border: 1px solid #e2e8f0;
		border-radius: 4px;
		box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
		margin-bottom: 20px;
		background: #ffffff;
	}
	.smis-home-main-row .panel-heading {
		padding: 10px 16px;
		border-bottom: 1px solid #e2e8f0;
		border-top-left-radius: 4px;
		border-top-right-radius: 4px;
	}
	.smis-home-main-row .panel-title {
		font-size: 14px;
		font-weight: 700;
		letter-spacing: 0.3px;
		margin: 0;
	}
	.smis-home-main-row .panel-title i {
		margin-right: 6px;
	}
	.smis-home-main-row .panel-body {
		padding: 16px;
	}
	.smis-home-main-row .panel-warning {
		border-color: #fbd38d;
	}
	.smis-home-main-row .panel-warning > .panel-heading {
		background-color: #fffaf0;
		color: #c05621;
		border-color: #fbd38d;
	}
	.smis-announcement-body {
		font-size: 13px;
		line-height: 1.6;
		color: #4a5568;
	}
</style>
<?php
if ($system_dashboard != "") {
	echo "<div style='margin-bottom: 20px;'>" . $system_dashboard . "</div>";
}
if ($pluginsHtml != "") {
	echo $pluginsHtml;
}
echo $row->getHtml();
