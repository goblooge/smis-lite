<?php
global $user;
global $db;
global $wpdb;

require_once "smis-framework/smis/ui/composite/Tabulator.php";
require_once "smis-base/class/PasswordSecurity.php";

if (isset($_POST['command']) && $_POST['command'] != "") {
    $command = $_POST['command'];

    if ($command == "save_language") {
        setSession("language", $_POST['selected_lang']);
        $r = ResponsePackage::getInstance();
        $r->setStatus(ResponsePackage::$STATUS_OK);
        $r->setContent(1);
        $r->setAlert(true, "Language Changes", "", ResponsePackage::$TIPE_INFO);
        $r->setReload(true, 1000);
        $r->echoJSON();
        return;
    } else if ($command == "save_pass") {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $re_password = $_POST['re_password'];

        if ($new_password != $re_password || $new_password == "" || strlen($new_password) < 8) {
            $r = ResponsePackage::getInstance();
            $r->setStatus(ResponsePackage::$STATUS_OK);
            $r->setAlert(true, "Password Error", "New Password and Re Type Password must be same and cannot be empty and minimum is 8 character", ResponsePackage::$TIPE_WARNING);
            $r->setContent(0);
            $r->echoJSON();
            return;
        }

        $btal = new DBTable($db, "smis_adm_user");
        $row = $btal->select(array("username" => $user->getUsername()));
        $old_p = $row->password;
        if (!PasswordSecurity::verify($old_password, $old_p)) {
            $r = ResponsePackage::getInstance();
            $r->setStatus(ResponsePackage::$STATUS_OK);
            $r->setContent(0);
            $r->setAlert(true, "Old Password is Wrong", "Please Type the Old Password", ResponsePackage::$TIPE_DANGER);
            $r->echoJSON();
            return;
        }

        try {
            $new_hash = PasswordSecurity::hashForDatabase($wpdb, $new_password);
        } catch (RuntimeException $e) {
            $r = ResponsePackage::getInstance();
            $r->setStatus(ResponsePackage::$STATUS_OK);
            $r->setContent(0);
            $r->setAlert(true, "Database Update Required", "Ask the administrator to change smis_adm_user.password to VARCHAR(255).", ResponsePackage::$TIPE_DANGER);
            $r->echoJSON();
            return;
        }
        $updated = $btal->update(array(
            "password" => $new_hash,
            "last_change" => date("Y-m-d H:i:s")
        ), array("id" => $row->id));
        if ($updated === false) {
            $r = ResponsePackage::getInstance();
            $r->setStatus(ResponsePackage::$STATUS_OK);
            $r->setContent(0);
            $r->setAlert(true, "Password Change Failed", "The password could not be saved.", ResponsePackage::$TIPE_DANGER);
            $r->echoJSON();
            return;
        }
        User::revokePersistentLogin($row->id, true);
        $r = ResponsePackage::getInstance();
        $r->setStatus(ResponsePackage::$STATUS_OK);
        $r->setContent(1);
        $r->setAlert(true, "Password Change Success", "", ResponsePackage::$TIPE_INFO);
        $r->echoJSON();
        return;
    } else if ($command == "toggle_event_subscription" || $command == "batch_toggle_module_events" || $command == "test_trigger_event") {
        require "smis-administrator/resource/php/user/event_subscription.php";
        return;
    } else if ($command == "save" || $command == "del" || $command == "showqr" || $command == "edit") {
        require "smis-administrator/resource/php/user/device_token.php";
        return;
    } else if ($command == "save_settings" || $command == "save_user_settings") {
        require "smis-administrator/resource/php/user/user_settings.php";
        return;
    }
}

$table = new Table(array());
$table->setName("account_user");
$table->addModal("realname", "text", "Name", $user->getNameOnly(), "n", null, true);
$table->addModal("username", "text", "Username", $user->getUsername(), "n", null, true);
$table->addModal("foto", "file-single-image", "Photo", $user->getFoto(), "n", null, true);
$table->addModal("", "label", "Password", "", "n", null, true);
$table->addModal("old_password", "password", "Old Password", "");
$table->addModal("new_password", "password", "New Password", "");
$table->addModal("re_password", "password", "New Re Type", "");

if (is_language_enable()) {
    $dbt = new DBTable($db, "smis_adm_language");
    $dbt->setShowAll(true);
    $dbt->addCustomKriteria("is_active", "=1");
    $data = $dbt->getData();
    $optiobuild = new OptionBuilder();
    $optiobuild->add("English", "", 1);
    foreach ($data as $x) {
        $optiobuild->add($x->language, $x->code);
    }
    $table->addModal("select_language", "select", "Language", $optiobuild->getContent());
}

$form = $table->getModal()->getForm();
$form->setTitle("My Account");
$bt = ButtonGroup::generateButton($id, "", "Change Password", "change_password()", "btn-special", "", "fa fa-save");
$form->addElement("", $bt);

ob_start();
?>
<div class="account-user-panel">
    <div class="account-user-help">
        <i class="fa fa-info-circle"></i> Profile information and password settings for your account (<strong><?php echo htmlspecialchars($user->getUsername(), ENT_QUOTES, "UTF-8"); ?></strong>). Enter your current password and specify a new password of at least 8 characters to change your password.
    </div>
    <div class="account-user-form-container">
        <?php echo $form->getHtml(); ?>
    </div>
</div>
<script>
    function change_password() {
        var d = {
            page: "smis-administrator",
            action: "account_user",
            command: "save_pass",
            old_password: $("#account_user_old_password").val(),
            new_password: $("#account_user_new_password").val(),
            re_password: $("#account_user_re_password").val()
        };
        showLoading();
        $.post("", d, function(res) {
            var j = getContent(res);
            if (j == "1") {
                $("#account_user_old_password").val("");
                $("#account_user_new_password").val("");
                $("#account_user_re_password").val("");
            }
            dismissLoading();
        });
    }

    $(document).ready(function() {
        $("#account_user_select_language").on("change", function() {
            var d = {
                page: "smis-administrator",
                action: "account_user",
                command: "save_language",
                selected_lang: $("#account_user_select_language").val()
            };
            showLoading();
            $.post("", d, function(res) {
                dismissLoading();
                getContent(res);
            });
        });
    });
</script>
<?php
$accountHtml = ob_get_clean();

// 2. Build Device Token Tab Content
ob_start();
require "smis-administrator/resource/php/user/device_token.php";
$deviceTokenInner = ob_get_clean();

ob_start();
?>
<div class="account-user-token-panel">
    <div class="account-user-help">
        <i class="fa fa-mobile-alt"></i> Device tokens are used for quick passwordless login on mobile apps or QR scanners. The token is linked to your account (<strong><?php echo htmlspecialchars($user->getUsername(), ENT_QUOTES, "UTF-8"); ?></strong>) and can be revoked at any time.
    </div>
    <?php echo $deviceTokenInner; ?>
</div>
<?php
$deviceTokenHtml = ob_get_clean();

// 3. Build Event Subscriptions Tab Content
ob_start();
require "smis-administrator/resource/php/user/event_subscription.php";
$eventSubscriptionHtml = ob_get_clean();

// 4. Build User Settings Tab Content
ob_start();
require "smis-administrator/resource/php/user/user_settings.php";
$userSettingsHtml = ob_get_clean();

// 5. Inisialisasi Tabulator
$tabulator = new Tabulator("account_user_tabulator", "account-user-tabulator", Tabulator::$POTRAIT);
$tabulator->add("tab_profile", "Profile & Password", $accountHtml, Tabulator::$TYPE_HTML, "fa fa-user-cog");
$tabulator->add("tab_settings", "Settings", $userSettingsHtml, Tabulator::$TYPE_HTML, "fa fa-cogs");
$tabulator->add("tab_device_token", "Device Token", $deviceTokenHtml, Tabulator::$TYPE_HTML, "fa fa-mobile-alt");
$tabulator->add("tab_event_sub", "Event Subscriptions", $eventSubscriptionHtml, Tabulator::$TYPE_HTML, "fa fa-bell");
?>
<style>
    .account-user-tabulator {
        margin-top: 10px;
    }

    .account-user-tabulator .nav-tabs {
        margin-bottom: 0;
        border-bottom: 2px solid #e2e8f0;
    }

    .account-user-tabulator .nav-tabs > li > a {
        font-size: 13px;
        font-weight: 600;
        padding: 10px 20px;
        border-radius: 4px 4px 0 0;
        color: #475569;
        border: 1px solid transparent;
        transition: all 0.2s ease;
    }

    .account-user-tabulator .nav-tabs > li > a i {
        margin-right: 6px;
    }

    .account-user-tabulator .nav-tabs > li.active > a,
    .account-user-tabulator .nav-tabs > li.active > a:hover,
    .account-user-tabulator .nav-tabs > li.active > a:focus {
        border: 1px solid #e2e8f0;
        border-bottom-color: #fff;
        border-top: 3px solid #2b78e4;
        color: #1e293b;
        background: #ffffff;
    }

    .account-user-tabulator .tab-content {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: none;
        padding: 24px;
        min-height: 480px;
        border-radius: 0 0 4px 4px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }

    .account-user-form-container #account_user_add_form_form {
        max-width: 480px;
    }

    .account-user-help {
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        line-height: 1.6;
        border-radius: 4px;
        font-size: 13px;
        margin-bottom: 20px;
    }
</style>
<?php
echo $tabulator->getHtml();

