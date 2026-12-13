<?php
global $db;
global $wpdb;
global $user;

require_once "smis-base/functions/smis-libs-function-base.php";

if (isset($_POST['super_command']) && $_POST['super_command'] == "event_subscribe_user") {
    $header = array('Name', 'Username', "Authority");
    $dbtable = new DBTable($db, "smis_adm_user");
    $dktable = new Table($header, "", NULL, true);
    $dktable->setName("event_subscribe_user");
    $dktable->setModel(Table::$SELECT);
    $dktable->setControlPosition(Table::$CONTROL_TOP);
    $dktable->setLimitationVisible(false);
    $dktable->setPaginationVisible(false);
    $dkadapter = new SimpleAdapter();
    $dkadapter->add("Name", "realname");
    $dkadapter->add("Username", "username");
    $dkadapter->add("Authority", "authority");
    $userResponder = new DBResponder($dbtable, $dktable, $dkadapter, "dokter");

    $super = new SuperCommand();
    $super->addResponder("event_subscribe_user", $userResponder);
    $init = $super->initialize();
    if ($init != null) {
        echo $init;
        return;
    }
}

if (isset($_POST['command'])) {
    require_once "smis-framework/smis/log/User.php";
    require_once "smis-base/php/smis-base.php";

    $activePlugins = getListActivePlugins(false);

    // Ensure core and active plugin events are registered in smis_base_broker_event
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

    if ($_POST['command'] == 'show') {
        $userid = isset($_POST['userid']) ? intval($_POST['userid']) : 0;
        if ($userid <= 0) {
            echo "<div class='alert alert-info'><i class='fa fa-info-circle'></i> Please select a user first.</div>";
            return;
        }

        $targetUser = new User();
        $targetUser->loadUser($userid);
        $userSubscribed = $targetUser->getEventSubscribed();
        if (!is_array($userSubscribed)) {
            $userSubscribed = array();
        }
        $patronSubscribed = $targetUser->getPatronEventSubscribed();
        if (!is_array($patronSubscribed)) {
            $patronSubscribed = array();
        }

        $queryEvents = "SELECT * FROM smis_base_broker_event WHERE is_enabled = 1 ORDER BY module ASC, event_name ASC";
        $allEvents = $wpdb->get_results($queryEvents);

        $groupedEvents = array();
        if ($allEvents != null) {
            foreach ($allEvents as $ev) {
                $mod = $ev->module;
                $isModActive = in_array($mod, array("smis-base", "smis-administrator")) || isset($activePlugins[$mod]);
                if (!$isModActive) {
                    continue;
                }

                $hasAccess = (isset($ev->is_public) && intval($ev->is_public) === 1)
                    || $targetUser->isAdministrator()
                    || $targetUser->isAllowAll()
                    || $targetUser->isAuthorize($ev->access_page, $ev->access_action);

                if ($hasAccess) {
                    if (!isset($groupedEvents[$mod])) {
                        $groupedEvents[$mod] = array();
                    }
                    $groupedEvents[$mod][] = $ev;
                }
            }
        }

        if (empty($groupedEvents)) {
            echo "<div class='alert alert-info'><i class='fa fa-info-circle'></i> No events are currently available for user <strong>" . htmlspecialchars((string)$targetUser->getUsername(), ENT_QUOTES, "UTF-8") . "</strong>, or the related modules are disabled.</div>";
            return;
        }

        $accordion = new Tabulator("user_event_subscribe_permission", "smis-access-card-grid", Tabulator::$ACCORDION);
        foreach ($groupedEvents as $modName => $events) {
            $modSlug = ArrayAdapter::format("slug", $modName);
            $modTitle = "<i class='fa fa-bell'></i> " . strtoupper(str_replace(array("-", "_"), " ", $modName));

            $onAll = new Button("", "", "On All");
            $onAll->setClass("btn-primary on-all")
                ->setIcon("fa fa-toggle-on")
                ->setIsButton(Button::$ICONIC_TEXT)
                ->setAction("user_event_subscribe.onall('" . htmlspecialchars($modName, ENT_QUOTES, "UTF-8") . "')");

            $offAll = new Button("", "", "Off All");
            $offAll->setClass("btn-danger off-all")
                ->setIcon("fa fa-toggle-off")
                ->setIsButton(Button::$ICONIC_TEXT)
                ->setAction("user_event_subscribe.ofall('" . htmlspecialchars($modName, ENT_QUOTES, "UTF-8") . "')");

            $btgrup = new ButtonGroup("", "", "");
            $btgrup->addButton($onAll)->addButton($offAll);

            $result = $btgrup->getHTML();

            foreach ($events as $ev) {
                $evName = $ev->event_name;
                $evSlug = preg_replace('/[^a-zA-Z0-9_]/', '_', $modName . "_" . $evName);
                $isSub = in_array($evName, $userSubscribed) ? "1" : "0";
                $isPatronSub = in_array($evName, $patronSubscribed);
                $patronBadge = $isPatronSub ? " <span class='badge badge-info' style='font-size:10px; font-weight:normal; margin-left:4px;' title='Subscribed via Access Template'><i class='fa fa-users'></i> Access Template</span>" : "";
                $desc = trim((string)$ev->event_description) !== "" ? $ev->event_description : "System event notification";

                $check = new CheckBox("ues_" . $evSlug, "<i class=\"fa fa-bell-o\"></i> " . htmlspecialchars($evName, ENT_QUOTES, "UTF-8") . $patronBadge, $isSub);
                $check->setAtribute("menu='" . htmlspecialchars($modName, ENT_QUOTES, "UTF-8") . "' submenu='" . htmlspecialchars($evName, ENT_QUOTES, "UTF-8") . "' ");
                $result .= "<div class='smis-access-item clear'>" . $check->getHtml() . "<div class='i_desc smis-access-item-desc'>" . htmlspecialchars($desc, ENT_QUOTES, "UTF-8") . "</div></div>";
            }

            $accordion->add("user_event_subscribe_" . $modSlug, $modTitle, $result, Tabulator::$TYPE_HTML);
        }

        echo $accordion->getHtml();
    } else if ($_POST['command'] == 'save') {
        $userid = isset($_POST['userid']) ? intval($_POST['userid']) : 0;
        $eventName = isset($_POST['submenu']) ? trim((string)$_POST['submenu']) : "";
        $value = isset($_POST['value']) && intval($_POST['value']) === 1 ? 1 : 0;

        $saveUser = new User();
        $saveUser->setAutonomous(getSettings($db, "smis_autonomous_id", ""));
        $saveUser->loadUser($userid);
        $subscribed = $saveUser->getEventSubscribed();
        if (!is_array($subscribed)) {
            $subscribed = array();
        }

        if ($eventName !== "") {
            if ($value === 1) {
                if (!in_array($eventName, $subscribed)) {
                    $subscribed[] = $eventName;
                }
            } else {
                $subscribed = array_values(array_diff($subscribed, array($eventName)));
            }
        }

        $jsonSubscribed = json_encode(array_values(array_unique($subscribed)));
        $saveUser->save("event_subscribed", $jsonSubscribed);

        $pack = ResponsePackage::getInstance();
        $pack->setStatus(ResponsePackage::$STATUS_OK);
        $pack->setAlertVisible(false);
        $pack->setAlertContent("Event Subscription Saved", "Event $eventName updated", ResponsePackage::$TIPE_INFO);
        $data = $pack->getPackage();
        $data['t'] = $subscribed;
        echo json_encode($data);
    } else if ($_POST['command'] == 'save_all') {
        $userid = isset($_POST['userid']) ? intval($_POST['userid']) : 0;
        $targetModule = isset($_POST['menu']) ? trim((string)$_POST['menu']) : "";
        $value = isset($_POST['value']) && intval($_POST['value']) === 1 ? 1 : 0;

        $saveUser = new User();
        $saveUser->setAutonomous(getSettings($db, "smis_autonomous_id", ""));
        $saveUser->loadUser($userid);
        $subscribed = $saveUser->getEventSubscribed();
        if (!is_array($subscribed)) {
            $subscribed = array();
        }

        $queryModuleEvents = "SELECT * FROM smis_base_broker_event WHERE module = '" . $wpdb->escapeString($targetModule) . "' AND is_enabled = 1";
        $modEvents = $wpdb->get_results($queryModuleEvents);
        $affectedNames = array();
        if ($modEvents != null) {
            foreach ($modEvents as $ev) {
                $isAuthorized = (isset($ev->is_public) && intval($ev->is_public) === 1)
                    || $saveUser->isAdministrator()
                    || $saveUser->isAllowAll()
                    || $saveUser->isAuthorize($ev->access_page, $ev->access_action);
                if ($isAuthorized) {
                    $affectedNames[] = $ev->event_name;
                }
            }
        }

        if ($value === 1) {
            foreach ($affectedNames as $name) {
                if (!in_array($name, $subscribed)) {
                    $subscribed[] = $name;
                }
            }
        } else {
            $subscribed = array_values(array_diff($subscribed, $affectedNames));
        }

        $jsonSubscribed = json_encode(array_values(array_unique($subscribed)));
        $saveUser->save("event_subscribed", $jsonSubscribed);

        $pack = ResponsePackage::getInstance();
        $pack->setStatus(ResponsePackage::$STATUS_OK);
        $pack->setAlertVisible(false);
        $pack->setAlertContent("Event Subscription Saved", "Module $targetModule events updated", ResponsePackage::$TIPE_INFO);
        $data = $pack->getPackage();
        $data['t'] = $subscribed;
        echo json_encode($data);
    }
    return;
}

$select = new Button('eventsubscribeshow', 'show', 'show');
$select->setClass("btn-primary");
$select->setAction("user_event_subscribe.chooser('user_event_subscribe','username','event_subscribe_user',event_subscribe_user)");
$select->setIcon("fa fa-check");
$select->setIsButton(Button::$ICONIC);

$uitable = new Table(array());
$uitable->setName("user_event_subscribe");
$uitable->addModal("id", "hidden", "", "")
    ->addModal("nama", "text", "Name", "")
    ->addModal("username", "text", "Username", "")
    ->addModal("authority", "text", "Authority", "");
$form = $uitable->getModal()->getForm();
$form->addElement("", $select);

echo $form->getHtml();
echo "<div id='clearer_event_subscribe' class='clear' style='border-bottom:1px dashed #c4d4e5; margin:12px 0 14px;'></div>";
echo "<div id='table_content_event_subscribe' class='well'>";
echo "</div>";
echo addCSS("framework/bootstrap/css/bootstrap-switch.css");
echo addJS("framework/bootstrap/js/bootstrap-switch.js");
echo addJS("framework/smis/js/table_action.js");
echo addJS("administrator/resource/js/module/user_event_subscribe.js?v=" . time());
echo addCSS("administrator/resource/css/authorization.css?v=" . time());
?>
<style>
#table_content_event_subscribe { padding: 0; }
#table_content_event_subscribe .smis-access-card-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    align-items: stretch;
}
#table_content_event_subscribe .smis-access-card-grid .accordion-group {
    display: flex;
    flex-direction: column;
    min-height: 100%;
    border: 1px solid #cfe0f1;
    border-left: 4px solid #1f73b7;
    background: #fff;
    box-shadow: 0 12px 28px rgba(29, 60, 91, 0.08);
}
#table_content_event_subscribe .smis-access-card-grid .accordion-heading {
    background: linear-gradient(90deg, #f7fbff 0%, #edf5fc 100%);
    border-bottom: 1px solid #dbe8f4;
}
#table_content_event_subscribe .smis-access-card-grid .accordion-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 12px;
    color: #163a5f;
    font-weight: 800;
    letter-spacing: .02em;
    text-transform: uppercase;
    text-decoration: none;
}
#table_content_event_subscribe .smis-access-card-grid .accordion-body { flex: 1; }
#table_content_event_subscribe .smis-access-card-grid .accordion-inner {
    display: flex;
    flex-direction: column;
    gap: 6px;
    height: 100%;
    min-height: 220px;
    padding: 10px 12px;
    overflow: visible;
}
#table_content_event_subscribe .btn-group {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
    margin-bottom: 2px;
}
#table_content_event_subscribe .btn-group > .btn {
    border-radius: 3px !important;
    margin-left: 0;
    padding: 5px 9px;
}
#table_content_event_subscribe .smis-access-item {
    display: block;
    padding: 5px 0;
    border-bottom: 1px dashed #d8e2ed;
}
#table_content_event_subscribe .smis-access-item:last-child { border-bottom: 0; }
#table_content_event_subscribe .div-check {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 92px;
    align-items: center;
    gap: 8px;
    float: none;
    width: 100% !important;
    height: auto;
    min-height: 30px;
    margin: 0;
    padding: 0;
}
#table_content_event_subscribe .div-check div.checkbox_text {
    grid-column: 1;
    grid-row: 1;
    float: none;
    width: auto;
    line-height: 1.25;
    border-bottom: 0;
    color: #173552;
    font-weight: 700;
    font-size: 13px;
}
#table_content_event_subscribe .div-check .has-switch {
    grid-column: 2;
    grid-row: 1;
    justify-self: end;
    min-width: 86px;
}
#table_content_event_subscribe .i_desc,
#table_content_event_subscribe .smis-access-item-desc {
    float: none;
    clear: none;
    margin: 0;
    padding: 0;
    max-width: 100%;
    min-width: 0;
    border-bottom: 0;
    color: #5b7088;
    font-size: 11px !important;
    line-height: 1.3;
    text-align: left;
    padding-left: 2px;
    margin-top: 1px;
}
@media (max-width: 1500px) {
    #table_content_event_subscribe .smis-access-card-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 1100px) {
    #table_content_event_subscribe .smis-access-card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 780px) {
    #table_content_event_subscribe .smis-access-card-grid { grid-template-columns: 1fr; }
}
</style>

