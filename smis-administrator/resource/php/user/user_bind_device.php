<?php
global $db;
global $user;

require_once "smis-base/functions/smis-libs-function-base.php";
require_once "smis-framework/smis/log/User.php";
require_once "smis-administrator/class/DeviceBindRequestManager.php";

$isAllowedManager = $user != null && ($user->isAdministrator() || $user->getCapability() === "operator");

if (isset($_POST["super_command"]) && $_POST["super_command"] == "bind_device_user") {
    if (!$isAllowedManager) {
        return;
    }
    $header = array("Name", "Username", "Authority");
    $dbtable = new DBTable($db, "smis_adm_user", array("id", "realname", "username", "authority"));
    if ($user->getCapability() === "operator") {
        $dbtable->addCustomKriteria("authority", "!='administrator'");
    }
    $dktable = new Table($header, "", NULL, true);
    $dktable->setName("bind_device_user");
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
    $super->addResponder("bind_device_user", $userResponder);
    $init = $super->initialize();
    if ($init != null) {
        echo $init;
        return;
    }
}

if (!$isAllowedManager) {
    echo "<div class='alert alert-danger'>Only an administrator or operator can manage device bindings.</div>";
    return;
}

// Build Target URL input with ComponentFactory more_option button for the Approve modal
$approveUrlComponent = ComponentFactory::createComponent(
    "approve_bind_target_url",
    "approve_bind_request",
    "target_url",
    "Target URL (Optional)",
    "text",
    "",
    "Target URL (Optional)",
    null,
    "y",
    false,
    "pending_bind_request|fa fa-list",
    false,
    null,
    "Empty = Unrestricted, or click button to choose URL"
);
?>

<div class="panel panel-info" id="pending_bind_requests_panel" style="margin-bottom:16px;">
    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center;">
        <span>
            <i class="fa fa-mobile-alt"></i> <strong>Pending Device Bind Requests</strong>
            <span class="badge" id="pending_bind_requests_count" style="margin-left:6px; background:#d9534f;">0</span>
        </span>
        <button type="button" class="btn btn-xs btn-default" id="btn_refresh_bind_requests">
            <i class="fa fa-sync-alt"></i> Refresh
        </button>
    </div>
    <div class="panel-body" id="pending_bind_requests_body" style="padding:12px;">
        <div class="text-muted"><i class="fa fa-spinner fa-spin"></i> Checking pending device requests...</div>
    </div>
</div>

<!-- Modal 1: Approve Pending Bind Request (assign User + Label + Fix Target URL with ComponentFactory More Option) -->
<div tabindex="-1" data-backdrop="static" data-keyboard="false" class="modal fade hide" id="smis_approve_bind_modal">
    <div class="modal-header">
        <a class="close" onclick="$('#smis_approve_bind_modal').smodal('hide')"><i class="fa fa-times-circle fa-lg"></i></a>
        <h3><i class="fa fa-link"></i> Approve &amp; Bind Device</h3>
    </div>
    <div class="modal-body">
        <input type="hidden" id="approve_bind_request_id" value="0" />
        <div class="well well-sm" id="approve_bind_device_summary" style="margin-bottom:14px;"></div>

        <div class="form-group" style="margin-bottom:10px;">
            <label for="approve_bind_user_id">Assign to User <span class="text-danger">*</span></label>
            <select id="approve_bind_user_id" class="form-control" style="width:100%; box-sizing:border-box;"></select>
        </div>

        <div class="form-group" style="margin-bottom:10px;">
            <label for="approve_bind_token_label">Device / Token Label</label>
            <input type="text" id="approve_bind_token_label" class="form-control" style="width:100%; box-sizing:border-box;" maxlength="64" placeholder="e.g. Front Kiosk 1" />
        </div>

        <div class="form-group" style="margin-bottom:4px;">
            <label for="approve_bind_target_url">Target URL (Optional &mdash; leave empty for Free access)</label>
            <?php echo $approveUrlComponent->getHtml(); ?>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-default" onclick="$('#smis_approve_bind_modal').smodal('hide')">Cancel</button>
        <button type="button" class="btn btn-primary" id="btn_confirm_approve_bind">
            <i class="fa fa-check"></i> Approve &amp; Bind
        </button>
    </div>
</div>

<?php
$select = new Button("binddeviceshow", "show", "show");
$select->setClass("btn-primary");
$select->setAction("user_bind_device.chooser('user_bind_device','username','bind_device_user',bind_device_user)");
$select->setIcon("fa fa-check");
$select->setIsButton(Button::$ICONIC);

$uitable = new Table(array());
$uitable->setName("user_bind_device");
$uitable->addModal("id", "hidden", "", "")
    ->addModal("nama", "text", "Name", "")
    ->addModal("username", "text", "Username", "")
    ->addModal("authority", "text", "Authority", "");
$form = $uitable->getModal()->getForm();
$form->addElement("", $select);

echo $form->getHtml();
echo "<div id='clearer_bind_device' class='clear' style='border-bottom:1px dashed #c4d4e5; margin:12px 0 14px;'></div>";
echo "<div id='bind_device_empty_notice' class='alert alert-info'><i class='fa fa-info-circle'></i> Select a user from the User tab (<strong>Action &rarr; Bind Device</strong>) or use the selector above to manage that user's existing Device Tokens.</div>";
echo "<div id='table_content_bind_device' style='display:none;'>";

$smisDeviceTokenTargetUser = null;
$smisDeviceTokenTableName = "admin_device_token";
require "smis-administrator/resource/php/user/device_token.php";

echo "</div>";
echo addJS("administrator/resource/js/module/user_bind_device.js?v=" . time());
