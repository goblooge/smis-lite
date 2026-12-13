<?php

require_once("smis-framework/smis/ui/composite/Navigator.php");
require_once("smis-framework/smis/ui/composite/Menu.php");
require_once("smis-framework/smis/api/Plugin.php");
require_once("smis-base/php/smis-base.php");
show_error();
global $wpdb;
global $db;
global $PLUGINS;
global $NAVIGATOR;
function plugin_script_list_html($pluginPath)
{
	$scriptFolder = rtrim($pluginPath, "/") . "/script";
	if (!is_dir($scriptFolder)) {
		return "<em>No script folder</em>";
	}

	$files = glob($scriptFolder . "/*");
	if ($files === false || count($files) == 0) {
		return "<em>Script folder is empty</em>";
	}

	$list = array();
	foreach ($files as $file) {
		if (!is_file($file)) {
			continue;
		}
		$scriptPath = htmlspecialchars($file, ENT_QUOTES);
		$scriptName = htmlspecialchars(pathinfo($file, PATHINFO_FILENAME), ENT_QUOTES);
		$list[] = "<li><a href='#' onclick=\"call_script(this)\" data-script='" . $scriptName . "' data-plugin='" . $pluginPath . "'>" . $scriptName . "</a></li>";
	}
	if (count($list) == 0) {
		return "<em>Script folder is empty</em>";
	}
	return "<ul style='margin:0; padding-left:18px;'>" . implode("", $list) . "</ul>";
}

function plugin_get_init_config($pluginPath)
{
	$initFile = rtrim($pluginPath, "/") . "/init.php";
	if (!file_exists($initFile)) {
		return array();
	}

	$init = array();
	include $initFile;
	return is_array($init) ? $init : array();
}

function plugin_collect_folder_items($pluginPath, $folderName)
{
	$folder = rtrim($pluginPath, "/") . "/" . $folderName;
	if (!is_dir($folder)) {
		return array();
	}

	$files = glob($folder . "/*.php");
	if ($files === false) {
		return array();
	}

	$result = array();
	foreach ($files as $file) {
		if (!is_file($file)) {
			continue;
		}
		$result[] = pathinfo($file, PATHINFO_FILENAME);
	}

	sort($result, SORT_NATURAL | SORT_FLAG_CASE);
	return $result;
}

function plugin_normalize_list_value($value)
{
	$text = trim((string) $value);
	if ($text === "" || $text === "-" || strtolower($text) === "nothing") {
		return array();
	}

	$parts = preg_split('/\s*,\s*/', $text);
	$result = array();
	foreach ($parts as $part) {
		$part = trim($part);
		if ($part !== "") {
			$result[] = $part;
		}
	}
	return $result;
}

function plugin_normalize_named_list($value)
{
	$result = array();

	if (is_array($value)) {
		foreach ($value as $key => $item) {
			if (is_array($item)) {
				foreach (plugin_normalize_named_list($item) as $nestedName => $nestedDisplay) {
					$result[$nestedName] = $nestedDisplay;
				}
				continue;
			}

			$keyIsNamed = is_string($key) && !is_numeric($key);
			$itemText = trim((string) $item);

			if ($keyIsNamed) {
				$name = trim($key);
				if ($name === "") {
					continue;
				}
				$result[$name] = $itemText !== "" ? ($name . " : " . $itemText) : $name;
				continue;
			}

			if ($itemText !== "") {
				$result[$itemText] = $itemText;
			}
		}
		return $result;
	}

	foreach (plugin_normalize_list_value($value) as $item) {
		$result[$item] = $item;
	}

	return $result;
}

function plugin_clean_memcached_response()
{
	$pack = ResponsePackage::getInstance();
	$pack->setContent(0);
	$pack->setStatus(ResponsePackage::$STATUS_OK);
	$pack->setAlertVisible(true);

	if (!is_memcached_enabled()) {
		$pack->setAlertContent("Memcached Disabled", "Memcached is not enabled in this SMIS installation.", ResponsePackage::$TIPE_DANGER);
		return $pack;
	}

	require_once "smis-base/class/SmisMemCache.php";
	$memcached = SmisMemCache::getSmisMemCache();
	if (!$memcached->isSupported()) {
		$pack->setAlertContent("Memcached Unavailable", "Memcached is enabled, but the server/extension is not reachable.", ResponsePackage::$TIPE_DANGER);
		return $pack;
	}

	$result = $memcached->flushData();
	$pack->setContent($result ? 1 : 0);
	if ($result) {
		$pack->setAlertContent("Success", "Memcached cache was cleaned.", ResponsePackage::$TIPE_INFO);
	} else {
		$pack->setAlertContent("Failed", "Memcached flush did not complete.", ResponsePackage::$TIPE_DANGER);
	}
	return $pack;
}

function plugin_merge_init_and_folder_items($pluginPath, $initValue, $folderName)
{
	$folderItems = plugin_collect_folder_items($pluginPath, $folderName);
	$folderMap = array();
	foreach ($folderItems as $item) {
		$folderMap[$item] = $item;
	}

	$initMap = plugin_normalize_named_list($initValue);

	if (is_array($initValue)) {
		$items = $initMap + $folderMap;
	} elseif (count($initMap) === 0) {
		$items = $folderMap;
	} else {
		$items = $initMap;
	}

	uasort($items, 'strnatcasecmp');
	return array_values($items);
}

function plugin_render_simple_list($items)
{
	if (!is_array($items) || count($items) === 0) {
		return "-";
	}

	$safe = array();
	foreach ($items as $item) {
		$safe[] = htmlspecialchars($item, ENT_QUOTES);
	}
	return implode(", ", $safe);
}

function plugin_collect_named_folder_items($pluginPath, $folderName)
{
	$items = array();
	foreach (plugin_collect_folder_items($pluginPath, $folderName) as $item) {
		$items[$item] = array(
			'name' => $item,
			'description' => '',
			'from_init' => false,
			'exists_in_folder' => true,
		);
	}
	return $items;
}

function plugin_collect_init_named_items($value)
{
	$result = array();

	if (is_array($value)) {
		foreach ($value as $key => $item) {
			if (is_array($item)) {
				foreach (plugin_collect_init_named_items($item) as $nestedKey => $nestedItem) {
					$result[$nestedKey] = $nestedItem;
				}
				continue;
			}

			$keyIsNamed = is_string($key) && !is_numeric($key);
			$itemText = trim((string) $item);

			if ($keyIsNamed) {
				$name = trim($key);
				if ($name === '') {
					continue;
				}
				$result[$name] = array(
					'name' => $name,
					'description' => $itemText,
					'from_init' => true,
					'exists_in_folder' => false,
				);
				continue;
			}

			if ($itemText !== '') {
				$result[$itemText] = array(
					'name' => $itemText,
					'description' => '',
					'from_init' => true,
					'exists_in_folder' => false,
				);
			}
		}
		return $result;
	}

	foreach (plugin_normalize_list_value($value) as $item) {
		$result[$item] = array(
			'name' => $item,
			'description' => '',
			'from_init' => true,
			'exists_in_folder' => false,
		);
	}

	return $result;
}

function plugin_collect_display_entries($pluginPath, $initValue, $folderName)
{
	$folderItems = plugin_collect_named_folder_items($pluginPath, $folderName);
	$initItems = plugin_collect_init_named_items($initValue);

	foreach ($initItems as $name => $item) {
		if (isset($folderItems[$name])) {
			$item['exists_in_folder'] = true;
		}
		$folderItems[$name] = $item + (isset($folderItems[$name]) ? $folderItems[$name] : array());
	}

	uasort($folderItems, function ($a, $b) {
		return strnatcasecmp($a['name'], $b['name']);
	});

	return array_values($folderItems);
}

function plugin_render_entry_badges($entries, $label)
{
	if (!is_array($entries) || count($entries) === 0) {
		return "-";
	}

	$html = array();
	foreach ($entries as $entry) {
		$name = htmlspecialchars($entry['name'], ENT_QUOTES);
		$description = trim((string) $entry['description']);
		$hasDescription = $description !== '';
		$fromInit = !empty($entry['from_init']);
		$existsInFolder = !empty($entry['exists_in_folder']);
		$badgeClass = "badge";

		if ($fromInit && $existsInFolder) {
			$badgeClass .= " badge-info";
		} elseif ($fromInit && !$existsInFolder) {
			$badgeClass .= " badge-important";
		}

		if ($hasDescription) {
			$html[] = "<a href='#' class='" . $badgeClass . " plugin-entry-badge' data-entry-label='" . htmlspecialchars($label, ENT_QUOTES) . "' data-entry-name='" . $name . "' data-entry-description='" . htmlspecialchars($description, ENT_QUOTES) . "' onclick='return false;'>" . $name . "</a>";
		} else {
			$html[] = "<span class='" . $badgeClass . " plugin-entry-badge-static'>" . $name . "</span>";
		}
	}

	return implode(" ", $html);
}

function plugin_get_direct_directory_rows($directName, $db)
{
	$service = $db->escaped_string($directName);
	$tables = array("smis_adm_directory", "zsmis_adm_directory");

	foreach ($tables as $table) {
		$check = $db->get_row("SHOW TABLES LIKE '" . $table . "'");
		if ($check == null) {
			continue;
		}

		$query = "SELECT service, module, provider FROM " . $table . " WHERE service='" . $service . "'";
		$rows = $db->get_result($query);
		return is_array($rows) ? $rows : array();
	}

	return array();
}

function plugin_render_direct_badges($entries, $db)
{
	if (!is_array($entries) || count($entries) === 0) {
		return "-";
	}

	$html = array();
	foreach ($entries as $entry) {
		$nameRaw = $entry['name'];
		$name = htmlspecialchars($nameRaw, ENT_QUOTES);
		$description = trim((string) $entry['description']);
		$fromInit = !empty($entry['from_init']);
		$existsInFolder = !empty($entry['exists_in_folder']);
		$badgeClass = "badge";

		if ($fromInit && $existsInFolder) {
			$badgeClass .= " badge-success";
		} elseif ($fromInit && !$existsInFolder) {
			$badgeClass .= " badge-important";
		}

		$rows = plugin_get_direct_directory_rows($nameRaw, $db);
		$iconHtml = "";
		if (count($rows) > 0) {
			if (!$existsInFolder) {
				$iconHtml = " <i class='fa fa-trash plugin-direct-icon'></i>";
			} else {
				$hasLockedModule = false;
				foreach ($rows as $row) {
					$module = isset($row->module) ? trim((string) $row->module) : "";
					if ($module !== "") {
						$hasLockedModule = true;
						break;
					}
				}

				if ($hasLockedModule) {
					$iconHtml = " <i class='fa fa-lock plugin-direct-icon'></i>";
				} else {
					$iconHtml = " <i class='fa fa-check plugin-direct-icon'></i>";
				}
			}
		}

		if ($fromInit) {
			$warningText = $description !== "" ? $description : "-";
			$html[] = "<a href='#' class='" . $badgeClass . " plugin-entry-badge' data-entry-label='Direct' data-entry-name='" . $name . "' data-entry-description='" . htmlspecialchars($warningText, ENT_QUOTES) . "' onclick='return false;'>" . $name . $iconHtml . "</a>";
		} else {
			$html[] = "<span class='" . $badgeClass . " plugin-entry-badge-static'>" . $name . $iconHtml . "</span>";
		}
	}

	return implode(" ", $html);
}

function plugin_find_dependency($moduleName, $plugins)
{
	$needle = trim(strtolower($moduleName));
	if ($needle === "") {
		return null;
	}

	foreach ($plugins as $plugin) {
		$name = strtolower($plugin->getName());
		if ($name === $needle) {
			return $plugin;
		}

		if (strpos($name, "smis-") === 0 && substr($name, 5) === $needle) {
			return $plugin;
		}
	}

	return null;
}

function plugin_render_require_badges($requireValue, $plugins)
{
	$modules = plugin_normalize_list_value($requireValue);
	if (count($modules) === 0) {
		return "-";
	}

	$html = array();
	foreach ($modules as $module) {
		$plugin = plugin_find_dependency($module, $plugins);
		$badgeClass = "badge-important";

		if ($plugin !== null) {
			if ($plugin->is_installed() && $plugin->is_actived()) {
				$badgeClass = "badge-success";
			} elseif ($plugin->is_installed()) {
				$badgeClass = "badge-warning";
			}
		}

		$html[] = "<span class='badge " . $badgeClass . " plugin-dependency-badge'>" . htmlspecialchars($module, ENT_QUOTES) . "</span>";
	}

	return implode(" ", $html);
}

function plugin_has_incomplete_requirements($requireValue, $plugins)
{
	$modules = plugin_normalize_list_value($requireValue);
	if (count($modules) === 0) {
		return false;
	}

	foreach ($modules as $module) {
		$plugin = plugin_find_dependency($module, $plugins);
		if ($plugin === null) {
			return true;
		}

		if (!$plugin->is_installed() || !$plugin->is_actived()) {
			return true;
		}
	}

	return false;
}

/* sorting the plugins */
$plug = array();
$smisp = array();
foreach ($PLUGINS as $pn) {
	$pn_name = $pn->getName();
	if (startsWith($pn_name, "smis-"))
		$smisp[$pn_name] = $pn;
	else $plug[$pn_name] = $pn;
}
krsort($smisp);
ksort($plug);
foreach ($smisp as $pn) {
	array_unshift($plug, $pn);
}

/* end sorting the plugins */
if (isset($_POST['command'])) {
	if ($_POST['command'] == "list") {
		$list = "";
		foreach ($plug as $key => $p) {
			$status 	= "Activated";
			$status 	= $p->getStatus();
			$path 	= substr($p->getPath(), 0, -1);
			$class 	= $p->getName();
			$isInstalled = stripos($status['status'], "Not Installed") === false;
			$statusTone = $isInstalled ? "is-installed" : "is-not-installed";
			$pluginTitle = strtoupper(str_replace("_", " ", str_replace("-", " ", $class)));
			$pluginDescription = trim($p->getDescription());
			$pluginPath = trim($p->getPath());
			$initConfig = plugin_get_init_config($path);
			$pluginRequire = $p->getRequire();
			$hasIncompleteRequire = plugin_has_incomplete_requirements($pluginRequire, $PLUGINS);
			$pluginServiceEntries = plugin_collect_display_entries($path, isset($initConfig['service']) ? $initConfig['service'] : $p->getService(), "service");
			$pluginDirectEntries = plugin_collect_display_entries($path, isset($initConfig['direct']) ? $initConfig['direct'] : "", "direct");
			$pluginService = plugin_render_simple_list(plugin_merge_init_and_folder_items($path, isset($initConfig['service']) ? $initConfig['service'] : $p->getService(), "service"));
			$pluginSearch = strtoupper(implode(" ", array(
				$pluginTitle,
				$pluginDescription,
				$pluginPath,
				$pluginRequire,
				$pluginService
			)));
			$detailButton = "<button type='button' class='btn plugin-detail-btn' data-plugin='" . htmlspecialchars($class, ENT_QUOTES) . "'>Detail</button>";

			$composer 	= new Button("", "composer", "Composer");
			$composer->setAction("composer('" . $path . "')")
				->setIcon("fa fa-robot")
				->setIsButton(BUtton::$ICONIC_TEXT)
				->addClass("btn-special")
				->addAtribute("data-plugins", $path);

			$pwa 	= new Button("", "pwa", "PWA");
			$pwa->setAction("pwa('" . $path . "')")
				->setIcon("fa fa-mobile")
				->setIsButton(Button::$ICONIC_TEXT)
				->addClass("btn-inverse")
				->addAtribute("data-plugins", $path);

			$compatbl_button 	= new Button("", "test_compatible", "Test");
			$compatbl_button->setAction("compatible('" . $path . "')")
				->setIcon("fa fa-check")
				->setIsButton(BUtton::$ICONIC_TEXT)
				->addClass("btn-danger")
				->addAtribute("data-plugins", $path);


			$compatbl_button 	= new Button("", "import", "Import");
			$compatbl_button->setAction("import_database('" . $path . "')")
				->setIcon("fa fa-database")
				->setIsButton(BUtton::$ICONIC_TEXT)
				->addClass("btn-danger")
				->addAtribute("data-plugins", $path);

			$btngroup = new ButtonGroup("dropup");
			$btngroup->addButton($compatbl_button);
			$btngroup->addButton($pwa);
			$btngroup->addButton($composer);
			if (file_exists($path . "/diagnose.php")) {
				$diagnose_btn = new Button("", "diagnose", "Diagnose");
				$diagnose_btn->setAction("diagnose_system('" . $path . "')")
					->setIcon("fa fa-stethoscope")
					->setIsButton(Button::$ICONIC_TEXT)
					->addClass("btn-warning")
					->addAtribute("data-plugins", $path);
				$btngroup->addButton($diagnose_btn);
			}

			$pull_button 	= new Button("", "pull_request", "Git");
			$pull_button->setAction("pull_git('" . ($path == "smis-administrator" ? "./" : $path) . "')")
				->setIcon("fa fa-code-branch")
				->setIsButton(BUtton::$ICONIC_TEXT)
				->addClass("btn-info")
				->addAtribute("data-plugins", $path);

			$pname = startsWith($class, "smis") ? "<strong><i class='fa fa-asterisk'></i> " . str_replace("-", " ", $class) . "</strong>" : $class;

			$list .= "<div class='plugin-row plugin-card " . $statusTone . ($hasIncompleteRequire ? " plugin-require-alert" : "") . "' data-plugin='" . htmlspecialchars($class, ENT_QUOTES) . "' data-status='" . htmlspecialchars($status['status'], ENT_QUOTES) . "' data-expanded='0' data-search='" . htmlspecialchars($pluginSearch, ENT_QUOTES) . "'>";
			$list .= "<div class='plugin-card-main'>";
			$list .= "<div class='plugin-card-identity pname " . $class . "-parent' data-slug='" . htmlspecialchars($class, ENT_QUOTES) . "'>";
			$list .= "<div class='plugin-name-cell'>";
			$list .= "<div class='plugin-name'>" . strtoupper(str_replace("_", " ", $pname)) . "</div>";
			$list .= "<div class='plugin-identity-meta'>";
			$list .= "<div class='plugin-identity-row'><span class='plugin-identity-label'>Status</span><span class='plugin-identity-value plugin-status-wrap'>" . $status['status'] . "</span></div>";
			$list .= "<div class='plugin-identity-row'><span class='plugin-identity-label'>Version</span><span class='plugin-identity-value plugin-identity-version'>" . htmlspecialchars($p->getCurrentVersion(), ENT_QUOTES) . "</span></div>";
			$list .= "</div>";
			$list .= "<div class='plugin-subtitle'>" . htmlspecialchars($pluginPath, ENT_QUOTES) . "</div>";
			$list .= "<div class='plugin-card-section plugin-primary-action plugin-primary-action-inline'><div class='plugin-card-label'>Primary Action</div>" . $status['button'] . "</div>";
			$list .= "</div>";
			$list .= "</div>";
			$list .= "<div class='plugin-card-meta'>";
			$list .= "<div class='plugin-card-stack plugin-action-stack'>";
			$list .= "<div class='plugin-action-top-row'>";
			$list .= "<div class='plugin-card-section plugin-git-cell'><div class='plugin-card-label'>Git</div>" . (file_exists($path . "/.git/config") || $path == "smis-administrator" ? ($pull_button->getHtml()) : "<span class='plugin-empty-state'>No Git</span>") . "</div>";
			$list .= "<div class='plugin-card-section plugin-detail-toggle'><div class='plugin-card-label'>Details</div>" . $detailButton . "</div>";
			$list .= "</div>";
			$list .= "<div class='plugin-card-section plugin-tools-cell'><div class='plugin-card-label'>Tools</div>" . $btngroup->getHtml() . "</div>";
			$list .= "</div>";
			$list .= "</div>";
			$list .= "</div>";

			$list .= "<div class='detail " . $class . " plugin-card-details'>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Description</span><div class='plugin-detail-value'>" . ($pluginDescription != "" ? $pluginDescription : "-") . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Path</span><div class='plugin-detail-value plugin-code'>" . htmlspecialchars($pluginPath, ENT_QUOTES) . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Script Files</span><div class='plugin-detail-value'>" . plugin_script_list_html($path) . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Require Module</span><div class='plugin-detail-value'>" . plugin_render_require_badges($pluginRequire, $PLUGINS) . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Require Composer</span><div class='plugin-detail-value'>" . (count($p->getComposer()) > 0 ? implode(", ", $p->getComposer()) : "-") . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Service</span><div class='plugin-detail-value'>" . plugin_render_entry_badges($pluginServiceEntries, "Service") . "</div></div>";
			$list .= "<div class='plugin-detail-item'><span class='plugin-detail-label'>Direct</span><div class='plugin-detail-value'>" . plugin_render_direct_badges($pluginDirectEntries, $db) . "</div></div>";
			$list .= "</div>";
			$list .= "</div>";
		}

		$user = new User();
		$user->loadUser(getSession('user'));
		$NAVIGATOR->setUser($user->getCapability(), json_decode($user->getMenu(), true), $user);

		$json['list'] = $list;
		echo json_encode($json);
	} else if ($_POST['command'] == "sql_mode") {
		$db->query("set global sql_mode='';");
		$pack 	= ResponsePackage::getInstance();
		$pack->setStatus(ResponsePackage::$STATUS_OK)
			->setAlertVisible(true)
			->setAlertContent("SQL Mode Set", "The SQL Mode have been Set", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean") {
		clean_plugins($db);
		$pack 	= ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setAlertVisible(true)
			->setAlertContent("Cleaned Success", "Your Plugins Have Been Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean_database") {
		$database	= array();
		$database[]	= "smis_adm_error";
		$database[]	= "smis_adm_log";
		$database[]	= "smis_adm_entity_response";
		$database[]	= "smis_adm_service_responds";
		$database[]	= "smis_adm_service_requests";
		$database[]	= "smis_adm_cronjob";
		$database[]	= "smis_sb_log";
		$database[]	= "smis_adm_login";
		$database[]	= "smis_adm_log_api";

		$dbtable		= new DBTable($db, "");
		foreach ($database as $d) {
			$dbtable->setName($d);
			$dbtable->truncate();
		}
		//clean log
		$query = "PURGE BINARY LOGS BEFORE NOW();";
		$db->query($query);
		$pack 	= ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setAlertVisible(true)
			->setAlertContent("Cleaned Success", "Your Log Database is Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean_opcache") {
		opcache_reset();
		$pack = ResponsePackage::getInstance();
		$pack->setContent(1);
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(true);
		$pack->setAlertContent("Success", "Your OPCache is Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean_memcached" || $_POST['command'] == "clear_cache") {
		$pack = plugin_clean_memcached_response();
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean_opcache") {
		opcache_reset();
		$pack = ResponsePackage::getInstance();
		$pack->setContent(1);
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(true);
		$pack->setAlertContent("Success", "Your OPCache is Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "call_script") {
		$script = basename($_POST['script']);
		$plugin = rtrim($_POST['plugin'], '/');
		$file = $plugin . "/script/" . $script . ".php";
		if (!file_exists($file)) {
			$r = ResponsePackage::getInstance();
			$r->setWarning(true, $script, "Script not found");
			$r->echoJSON();
			return;
		}
		ob_start();
		include $file;
		$output = ob_get_clean();
		if (isset($resultm) && trim($resultm) != "") {
			$output = $resultm;
		}
		$r = ResponsePackage::getInstance();
		$r->setWarning(true, $script, $output);
		$r->echoJSON();
		return;
	} else if ($_POST['command'] == "clean_smis_temp") {
		loadLibrary("smis-libs-function-file");
		deleteFileDir("smis-temp", 1);
		$pack = ResponsePackage::getInstance();
		$pack->setContent(1);
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(true);
		$pack->setAlertContent("Success", "SMIS Temporary File was Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "clean_pwa") {

		unlink("index.html");
		unlink("index.js");
		unlink("sw.js");
		unlink("manifest.json");

		$pack = ResponsePackage::getInstance();
		$pack->setContent(1);
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(true);
		$pack->setAlertContent("Success", "Remove PWA File", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "diagnose" || $_POST['command'] == "diagnose_modal") {
		$html = "";
		if (isset($_POST['plugin']) && $_POST['plugin'] != "") {
			ob_start();
			require_once $_POST['plugin'] . "/diagnose.php";
			$html = ob_get_clean();
		}

		$diagTitle = (!empty($_POST['plugin']) && $_POST['plugin'] !== 'smis-administrator') ? strtoupper($_POST['plugin']) . " Module Diagnostic & Testing" : "SMIS Framework System Diagnostic";
		$pack = ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setWarning(true, $diagTitle, $html, Modal::$FULL_MODEL);
		echo json_encode($pack->getPackage());
		return;
	} else if ($_POST['command'] == "compatible") {
		require_once "smis-administrator/function/compatible.php";
		$result 	= compatible_test($_POST['plugins'], $PLUGINS);
		$pack 	= ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setWarning(true, "Testing Result", $result, Modal::$HALF_MODEL)
			->setAlertContent("Cleaned Success", "Your Log Database is Cleaned", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "import_database") {
		require_once "smis-administrator/function/load_sql_files.php";
		$folder = $_POST['plugins'] . "/resource/database/sql/";
		$files = load_sql_files($folder);
		$result = "File Detect : <ul>";
		foreach ($files as $file) {
			$sql = file_get_contents($file);
			if (!empty(trim($sql))) {
				$db->query($sql);
				$result .= "<li>" . $file . "</li>";
			}
		}
		$result .= "</ul>";
		$pack 	= ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setWarning(true, "Import Dobe", $result, Modal::$HALF_MODEL)
			->setAlertContent("Import Data Done", "Data Been Imported", ResponsePackage::$TIPE_INFO);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "compatible_all") {
		require_once "smis-administrator/function/compatible.php";
		$result = "";
		foreach ($PLUGINS as $pn) {
			$path 	= substr($pn->getPath(), 0, -1);
			$result .= compatible_test($path, $PLUGINS);
		}
		$pack 	= ResponsePackage::getInstance();
		$pack->setContent(1)
			->setStatus(ResponsePackage::$STATUS_OK)
			->setWarning(true, "Testing All Plugins Result", $result, Modal::$HALF_MODEL);
		echo json_encode($pack->getPackage());
	} else if ($_POST['command'] == "pull_git_process") {
		$response = ResponsePackage::getInstance();
		$response->setStatus(ResponsePackage::$STATUS_OK);
		$path 	= $_POST['path'];
		if (!file_exists("smis-libs-out/Git.php")) {
			$response->setAlert(true, "Not Available", "Git integration is disabled in SMIS Lite.", ResponsePackage::$TIPE_WARNING);
			echo json_encode($response->getPackage());
			return;
		}
		require_once "smis-libs-out/Git.php";

		$user   = $_POST['user'];
		$url    = $_POST['url'];
		$branch = $_POST['branch'];
		$pass   = $_POST['pass'];

		setSettings($db, "git-user-" . $path, $user);
		setSettings($db, "git-password-" . $path, $pass);
		setSettings($db, "git-url-" . $path, $url);
		setSettings($db, "git-branch-" . $path, $branch);
		if ($path != "./") {
			chdir($path);
		}
		if ($_POST['git'] == "push") {
			if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
				$hasil = shell_exec("git push -uv origin " . $branch);
			} else {
				ob_start();
				$git = Git::open('./');
				echo "push to https://" . $user . "@" . $url . "  " . $branch . "..... start\n";
				echo $git->push("https://" . $user . ":" . $pass . "@" . $url, $branch);
				echo "push to https://" . $user . "@" . $url . "  " . $branch . "..... done\n";
				$hasil = ob_get_clean();
			}
		} else if ($_POST['git'] == "pull") {
			if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
				$hasil = shell_exec("git pull");
			} else {
				ob_start();
				$git    = Git::open("./");
				echo "pull to https://" . $user . "@" . $url . "  " . $branch . "..... start\n";
				echo $git->pull("https://" . $user . ":" . $pass . "@" . $url, $branch);
				echo "pull to https://" . $user . "@" . $url . "  " . $branch . "..... done\n";
				$hasil = ob_get_clean();
			}
		} else if ($_POST['git'] == "add") {
			$folder = $_POST['folder'];
			if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
				$hasil = shell_exec("git add -A " . $folder);
			} else {
				ob_start();
				$git = Git::open("./");
				echo "add file and folder...start\n";
				echo $git->add($folder);
				echo "add file and folder.... done\n";
				$hasil = ob_get_clean();
			}
			$response->setContent($hasil);
		} else if ($_POST['git'] == "commit") {
			$comment    = $_POST["comment"];
			if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
				$hasil = shell_exec("git commit -m \"" . $comment . "\"");
			} else {
				ob_start();
				$git = Git::open('./');
				echo "commit with comment \"" . $comment . "\"....start\n";
				echo $git->commit($comment, false);
				echo "commit with comment \"" . $comment . "\"....done\n";
				$hasil = ob_get_clean();
			}
			$response->setContent($hasil);
		}
		if ($path != "./") {
			chdir("../");
		}

		$response->setContent($hasil);
		echo $response->getJSON();
	} else if ($_POST['command'] == "pull_git") {
		$path 	= $_POST['path'];
		$response = ResponsePackage::getInstance();
		$response->setStatus(ResponsePackage::$STATUS_OK);

		$uitable = new Table(array(), "");
		$uitable->setName("git");
		$uitable->addModal("path", "text", "Path", $path, "n", null, true);
		$uitable->addModal("user", "text", "Username", getSettings($db, "git-user-" . $path, ""));
		$uitable->addModal("pass", "password", "Password", getSettings($db, "git-password-" . $path, ""));
		$uitable->addModal("url", "text", "URL", getSettings($db, "git-url-" . $path, ""));
		$uitable->addModal("branch", "text", "Branch", getSettings($db, "git-branch-" . $path, "master"));
		$uitable->addModal("folder", "text", "Add", "./", "y", null, false, "git");
		$uitable->addModal("commit", "text", "Commit", "", "y", null, false, "git");
		$form = $uitable->getModal()->getForm();
		$form->setTitle("");

		$pull = new Button("", "", "Pull");
		$pull->setIsButton(Button::$ICONIC_TEXT);
		$pull->setClass("btn-danger");
		$pull->setAction("pull_git_process('" . $path . "')");
		$pull->setIcon("fa fa-cloud-download-alt");

		$push = new Button("", "", "Push");
		$push->setIsButton(Button::$ICONIC_TEXT);
		$push->setClass("btn-warning");
		$push->setAction("push_git_process('" . $path . "')");
		$push->setIcon("fa fa-cloud-upload-alt");

		$btngroup = new ButtonGroup("");
		$btngroup->addButton($push);
		$btngroup->addButton($pull);

		$form->addElement("", $btngroup);
		$form->addElement("", new Html("", "", '<div class="clear" style="width: 480px;"></div><pre id="git_result" style="min-height: 65px; width:620px"></pre>'));
		$response->setWarning(true, "Settings For " . $path, $form->getHtml(), Modal::$HALF_MODEL);
		echo $response->getJSON();
	} else if ($_POST['command'] == "git_clone") {
		//$clonex 	= $_POST['clonex'];
		$url = $_POST['url'];
		$username = $_POST['username'];
		$password = $_POST['password'];
		$folder = $_POST['folderalias'];

		$clonex = "";
		if (strpos($url, "https://") !== false) {
			$url = str_replace("https://", "", $url);
			$url = "https://" . $username . ":" . $password . "@" . $url . " " . $folder;
		} else if (strpos($url, "https://") !== false) {
			$url = str_replace("http://", "", $url);
			$url = "http://" . $username . ":" . $password . "@" . $url . " " . $folder;
		}
		$clonex = $url;
		$hasil = "";
		//if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
		$hasil = shell_exec("git clone " . $clonex);
		//} else {
		//    ob_start();
		//    require_once "smis-libs-out/Git.php";
		//    $git=Git::open('./');
		//    echo "clone ....start\n";
		//    echo $git->clone_to($clonex);
		//    echo "Clone ....done\n";
		//    $hasil=ob_get_clean();    
		//}

		$response = ResponsePackage::getInstance();
		$response->setStatus(ResponsePackage::$STATUS_OK);
		$response->setWarning(true, "Result Clone", (trim($hasil) == "" ? "Clone Successfull" : $hasil), Modal::$HALF_MODEL);
		echo $response->getJSON();
	} else if ($_POST['command'] == "composer") {
		require_once "smis-administrator/function/compatible.php";
		$plg 	= $_POST['plugins'];
		$composer = $PLUGINS[$plg]->getComposer();
		if (count($composer) > 0) {
			if (!file_exists("smis-composer")) {
				echo "\nCreate Composer Folder ";
				mkdir("smis-composer", 0777);
			}
			chdir("smis-composer");
			foreach ($composer as $c) {
				echo "\nAdding Require " . $c;
				echo shell_exec("composer require " . $c);
			}
			echo "\nInstall Requirement ";
			echo shell_exec("composer install");
		} else {
			echo "No Composer Component ";
		}
		chdir("../");
		return;
	} else if ($_POST['command'] == "pwa") {
		$module = $_POST['module'];
		$pack 	= ResponsePackage::getInstance();

		$f = getAllFileInDir("./", false, true);
		foreach ($f as $fx) {
			if (endsWith($fx, ".js")) {
				unlink($fx);
			}
		}
		unlink("index.html");
		unlink("manifest.json");
		unlink("sw.js");
		unlink("index.js");

		if (file_exists($module . "/pwa.php")) {
			ob_start();
			require_once $module . "/pwa.php";
			$rest 	= ob_get_clean();
			$pack->setStatus(ResponsePackage::$STATUS_OK)
				->setWarning(true, "PWA Process", "<pre>" . $rest . "</pre>");
		} else {
			$pack->setContent(1)
				->setStatus(ResponsePackage::$STATUS_OK)
				->setAlertVisible(true)
				->setAlertContent("No PWA", "This module have no Progresive Web Apps", ResponsePackage::$TIPE_DANGER);
		}
		echo json_encode($pack->getPackage());
	} else {
		$command = $_POST['command'];
		$name 	= isset($_POST['name']) ? $_POST['name'] : "";
		$pluginCommands = array("activate", "deactivate", "install", "uninstall", "update", "retry_update", "repair");
		$plugin = null;
		if (in_array($command, $pluginCommands)) {
			$plugin = isset($PLUGINS[$name]) ? $PLUGINS[$name] : null;
			if ($plugin == null) {
				$pack = ResponsePackage::getInstance();
				$pack->setContent(0);
				$pack->setStatus(ResponsePackage::$STATUS_OK);
				$pack->setWarning(true, "Plugin Not Found", "The requested plugin could not be found. Please reload the plugin list and try again.", Modal::$HALF_MODEL);
				echo json_encode($pack->getPackage());
				return;
			}
		}
		$commandResult = null;
		$caughtException = null;
		$dbLastError = null;
		global $db, $wpdb;

		// Clear previous database error state if available
		if (isset($db) && is_object($db) && method_exists($db, 'getLastError')) {
			$dbLastError = $db->getLastError();
		}

		try {
			if ($command == "activate")
				$commandResult = $plugin->setActivation("true");
			else if ($command == "deactivate")
				$commandResult = $plugin->setActivation("false");
			else if ($command == "install")
				$commandResult = $plugin->install();
			else if ($command == "uninstall")
				$commandResult = $plugin->uninstall();
			else if ($command == "update")
				$commandResult = $plugin->update();
			else if ($command == "retry_update")
				$commandResult = $plugin->update(true);
			else if ($command == "repair")
				$commandResult = $plugin->repair();
		} catch (Throwable $e) {
			$caughtException = $e;
		}

		$pack = ResponsePackage::getInstance();
		$pack->setStatus(ResponsePackage::$STATUS_OK);
		$pack->setAlertVisible(false);

		$message = $plugin != null ? trim((string)$plugin->getProcessMessage()) : "";

		// Detect failure indicators across all commands
		$isFailed = false;
		if ($caughtException !== null) {
			$isFailed = true;
		} else if ($commandResult === false) {
			$isFailed = true;
		} else if (is_string($commandResult) && stripos($commandResult, "Failed") !== false) {
			$isFailed = true;
		}

		// Check for database errors after execution
		$currentDbError = "";
		if (isset($db) && is_object($db) && method_exists($db, 'getLastError')) {
			$err = trim((string)$db->getLastError());
			if ($err != "" && $err !== $dbLastError) {
				$currentDbError = $err;
			}
		}
		if ($currentDbError == "" && isset($wpdb) && is_object($wpdb) && method_exists($wpdb, 'getLastError')) {
			$err = trim((string)$wpdb->getLastError());
			if ($err != "") {
				$currentDbError = $err;
			}
		}

		if ($isFailed || $currentDbError != "" || $message != "") {
			// Build comprehensive error details
			$errorDetails = array();
			if ($caughtException !== null) {
				$errorDetails[] = "<strong>Fatal / Exception:</strong> " . htmlspecialchars($caughtException->getMessage());
				$errorDetails[] = "<small class='text-muted'>at " . htmlspecialchars($caughtException->getFile()) . ":" . $caughtException->getLine() . "</small>";
			}
			if ($isFailed && $caughtException === null) {
				if (is_string($commandResult) && $commandResult != "") {
					$errorDetails[] = "<strong>Status:</strong> " . htmlspecialchars($commandResult);
				} else {
					$errorDetails[] = "<strong>Status:</strong> Plugin command '" . htmlspecialchars($command) . "' returned failure (false).";
				}
			}
			if ($currentDbError != "") {
				$errorDetails[] = "<strong>Database Error:</strong> " . $currentDbError;
			}
			if ($message != "") {
				$errorDetails[] = "<strong>Process Output / Details:</strong><br><pre style='max-height: 250px; overflow-y: auto; background: #282c34; color: #abb2bf; padding: 10px; border-radius: 4px;'>" . htmlspecialchars($message) . "</pre>";
			}

			$title = "Plugin " . ucfirst($command) . ($isFailed || $currentDbError != "" ? " Failed" : " Process Notice");
			$html = "<div class='alert alert-danger' style='margin-bottom: 12px; font-size: 14px;'>"
				. "<i class='fa fa-exclamation-triangle'></i> <strong>Plugin:</strong> " . htmlspecialchars($name) . " | <strong>Action:</strong> " . htmlspecialchars($command)
				. "</div>"
				. "<div style='line-height: 1.6;'>" . implode("<br>", $errorDetails) . "</div>";

			$pack->setContent(0);
			$pack->setWarning(true, $title, $html, Modal::$HALF_MODEL);
		} else {
			// Success
			$pack->setContent(1);
			$pack->setAlertVisible(true);
			$pack->setAlertContent("Success", "Plugin " . htmlspecialchars($name) . " " . htmlspecialchars($command) . " completed successfully.", ResponsePackage::$TIPE_INFO);
		}

		echo json_encode($pack->getPackage());
	}
	return;
}

$clean_plugin 	= new Button("", "", "Clean Plugin");
$clean_plugin->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn-primary")
	->setIcon("fa fa-archive")
	->setAction("clean()");

$clean_database	= new Button("", "", "Clean Database");
$clean_database->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn-inverse")
	->setIcon("fa fa-database")
	->setAction("clean_database()");

$test_all	= new Button("", "", "Test All Plugins");
$test_all->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn-danger")
	->setIcon("fa fa-check")
	->setAction("compatible_all()");

$clone	= new Button("", "", "Clone a Repository");
$clone->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn")
	->setIcon("fa fa-copy")
	->setAction("git_clone()");

$increase	= new Button("", "", "Clear Cache");
$increase->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn")
	->setIcon("fa fa-broom")
	->setAction("clear_cache()");

$clean_opcache = new Button("", "", "Clean OPCache");
$clean_opcache->setIsButton(Button::$ICONIC_TEXT);
$clean_opcache->setClass("btn-inverse");
$clean_opcache->setIcon("fa fa-trash");
$clean_opcache->setAction("clean_opcache()");

$clean_memcached = new Button("", "", "Clean Memcached");
$clean_memcached->setIsButton(Button::$ICONIC_TEXT);
$clean_memcached->setClass("btn-inverse");
$clean_memcached->setIcon("fa fa-bolt");
$clean_memcached->setAction("clean_memcached()");

$clean_temp = new Button("", "", "Clean SMIS Temp");
$clean_temp->setIsButton(Button::$ICONIC_TEXT);
$clean_temp->setClass("btn-success");
$clean_temp->setIcon("fa fa-trash");
$clean_temp->setAction("clean_smis_temp()");


$clean_pwa = new Button("", "", "Clean PWA");
$clean_pwa->setIsButton(Button::$ICONIC_TEXT);
$clean_pwa->setClass("btn-success");
$clean_pwa->setIcon("fa fa-trash");
$clean_pwa->setAction("clean_pwa()");

$sqlmode	= new Button("", "", "Free SQL Mode");
$sqlmode->setIsButton(Button::$ICONIC_TEXT)
	->setClass("btn")
	->setIcon("fa fa-cogs")
	->setAction("sql_mode()");

if (file_exists("smis-administrator/diagnose.php")) {
	$diagnose_top = new Button("", "", "Diagnose Framework");
	$diagnose_top->setIsButton(Button::$ICONIC_TEXT);
	$diagnose_top->setClass("btn-warning");
	$diagnose_top->setIcon("fa fa-stethoscope");
	$diagnose_top->setAction("diagnose_system('smis-administrator')");
}

$button_group = new ButtonGroup("");
$button_group->setMax(4, "Action");
if (isset($diagnose_top)) {
	$button_group->addButton($diagnose_top);
}
$button_group->addButton($clean_plugin);
$button_group->addButton($clean_database);
$button_group->addButton($clean_opcache);
$button_group->addButton($clean_memcached);
$button_group->addButton($test_all);
$button_group->addButton($clean_temp);
$button_group->addButton($clean_pwa);
$button_group->addButton($clone);
$button_group->addButton($sqlmode);
$button_group->addButton($increase);


$search = new Text("pg_search", "", "");
$btn = new Button("", "", "Search");
$btn->setIsButton(Button::$ICONIC_TEXT);
$btn->setClass("btn btn-primary");
$btn->setIcon("fa fa-search");
$btn->setAction("filter()");


$btngrup = new InputGroup("ipt");
$btngrup->addComponent($search);
$btngrup->addComponent($btn);

echo "<div class='plugin-page'>";
echo "<div class='plugin-hero'>";
echo "<div class='plugin-hero-copy'>";
echo "<p class='plugin-eyebrow'>Administrator Workspace</p>";
echo "<h1>" . getLanguage($db, "Administrator : Plugin") . "</h1>";
echo "<p class='plugin-hero-text'>Manage installation status, maintenance tools, integrations, and diagnostics for every plugin from one place.</p>";
echo "</div>";
echo "<div class='plugin-hero-stats'>";
echo "<div class='plugin-stat'><span class='plugin-stat-value' id='plugin_total'>0</span><span class='plugin-stat-label'>Total Plugins</span></div>";
echo "<div class='plugin-stat'><span class='plugin-stat-value' id='plugin_installed'>0</span><span class='plugin-stat-label'>Installed</span></div>";
echo "<div class='plugin-stat'><span class='plugin-stat-value' id='plugin_filtered'>0</span><span class='plugin-stat-label'>Visible</span></div>";
echo "</div>";
echo "</div>";
echo "<div class='plugin-toolbar'>";
echo "<div class='plugin-search-wrap'>" . $btngrup->getHtml() . "</div>";
echo "<div class='plugin-actions-wrap'>" . $button_group->getHtml() . "</div>";
echo "</div>";
echo "<div class='plugin-list-shell'>";
echo "<div id='list' class='plugin-list'></div>";
echo "</div>";
echo "</div>";

$gitmodal = new Table(array());
$gitmodal->setName("plugins_clone");
$gitmodal->addModal("url", "text", "URL", "", "n");
$gitmodal->addModal("username", "text", "Username", "", "n");
$gitmodal->addModal("password", "password", "Password", "", "n");
$gitmodal->addModal("folderalias", "text", "Folder Alias", "", "y", null, false, null, false, null, "can be empty");
$modal = $gitmodal->getModal();
$modal->setTitle("Clone a Repository");
echo $modal->getHtml();

echo addCSS("framework/bootstrap/css/bootstrap-switch.css");
echo addJS("framework/bootstrap/js/bootstrap-switch.js");
echo addJS("administrator/resource/js/module/plugins.js");
echo addCSS("administrator/resource/css/plugins.css");
