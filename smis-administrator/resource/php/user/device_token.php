<?php
global $db;
global $user;

require_once "smis-base/class/MasterTemplate.php";
require_once "smis-administrator/class/UserAuthManager.php";
require_once "smis-administrator/class/DeviceBindRequestManager.php";
require_once "smis-administrator/class/adapter/UserAuthAdapter.php";

if (!function_exists("smis_user_auth_escape_html")) {
    function smis_user_auth_escape_html($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
    }
}

if (!function_exists("smis_user_auth_create_qr_file")) {
    function smis_user_auth_create_qr_file($url, $tokenId)
    {
        $fileName = "smis-temp/user-auth-qr-" . intval($tokenId) . ".png";
        require_once "smis-libs-out/phpqrcode/qrlib.php";
        QRcode::png($url, $fileName, QR_ECLEVEL_M, 6, 2);
        return $fileName;
    }
}

if (!function_exists("smis_user_auth_build_qr_modal")) {
    function smis_user_auth_build_qr_modal($token, $username, $loginUrl, $qrUrl, $isNew = false)
    {
        $targetUrl = trim((string) ($token->target_url ?? ""));
        $modeHtml = $targetUrl === ""
            ? "<span class='label label-default'>Free (Unrestricted)</span>"
            : "<span class='label label-primary'>Locked</span> <code>" . smis_user_auth_escape_html($targetUrl) . "</code>";

        $headerHtml = $isNew
            ? "<p>This token belongs to <strong>" . smis_user_auth_escape_html($username) . "</strong>.</p>
               <p>Save this token in the mobile app. The same token can be used many times until revoked.</p>"
            : "<p><strong>" . smis_user_auth_escape_html($token->token_label) . "</strong></p>
               <p>" . (trim((string) $token->device_id) == ""
                    ? "<span class='label label-warning'>Not bound yet</span>"
                    : "<span class='label label-success'>Bound to " . smis_user_auth_escape_html($token->device_name) . "</span>") . "</p>";

        return "<div class='smis-user-auth-qr-modal'>
            " . $headerHtml . "
            <p><strong>Mode:</strong> " . $modeHtml . "</p>
            <div class='smis-user-auth-qr-preview'><img src='" . smis_user_auth_escape_html($qrUrl) . "?v=" . time() . "' alt='QR Token' /></div>
            <div class='smis-user-auth-link'><label>Login URL</label><input type='text' readonly value='" . smis_user_auth_escape_html($loginUrl) . "' onclick='this.select()' /></div>
            <div class='smis-user-auth-link'><label>Token</label><input type='text' readonly value='" . smis_user_auth_escape_html($token->token) . "' onclick='this.select()' /></div>
            <div class='smis-user-auth-bind-action'>
                <button type='button' class='btn btn-primary btn-block smis-bind-this-device-btn' data-login-url='" . smis_user_auth_escape_html($loginUrl) . "'>
                    <i class='fa fa-link'></i> Bind This Device
                </button>
            </div>
        </div>";
    }
}

$targetUserObj = (isset($smisDeviceTokenTargetUser) && is_object($smisDeviceTokenTargetUser)) ? $smisDeviceTokenTargetUser : $user;
$deviceTokenTableName = (isset($smisDeviceTokenTableName) && trim((string) $smisDeviceTokenTableName) !== "")
    ? trim((string) $smisDeviceTokenTableName)
    : "device_token";
$isAdminDelegatedTable = ($deviceTokenTableName === "admin_device_token");

$authManager = new UserAuthManager($db);
$currentUserId = $targetUserObj != null ? intval($targetUserObj->getID()) : 0;
$currentUsername = $targetUserObj != null ? (string) $targetUserObj->getUsername() : "";

if (isset($_POST["command"]) && $_POST["command"] == "list_target_urls") {
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    $res->setContent(array(
        "urls" => DeviceBindRequestManager::getBindableTargetUrls($db)
    ));
    $res->echoJSON();
    return;
}

if (isset($_POST["command"]) && $_POST["command"] == "edit") {
    $id = isset($_POST["id"]) ? intval($_POST["id"]) : 0;
    $token = $authManager->getActiveByUserAndId($currentUserId, $id);
    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);
    if ($token == null) {
        $res->setContent(null);
        $res->setAlert(true, "Token Not Found", "The selected token does not belong to this account or has been revoked.", ResponsePackage::$TIPE_WARNING);
    } else {
        $res->setContent(array(
            "id" => $token->id,
            "token_label" => isset($token->token_label) ? (string) $token->token_label : "",
            "target_url" => isset($token->target_url) ? (string) $token->target_url : ""
        ));
    }
    $res->echoJSON();
    return;
}

if (isset($_POST["command"]) && $_POST["command"] == "save") {
    if ($currentUserId <= 0 || $currentUsername === "") {
        $res = ResponsePackage::getInstance();
        $res->setStatus(ResponsePackage::$STATUS_OK);
        $res->setContent(array("success" => "0"));
        $res->setAlert(true, "User Not Selected", "Please select a target user first.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        return;
    }

    $id = isset($_POST["id"]) ? intval($_POST["id"]) : 0;
    $label = isset($_POST["token_label"]) ? trim($_POST["token_label"]) : "";
    $rawTargetUrl = isset($_POST["target_url"]) ? trim((string) $_POST["target_url"]) : "";
    $urlValidation = DeviceLocker::validateTargetUrl($rawTargetUrl);

    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK);

    if (!$urlValidation["valid"]) {
        $res->setContent(array("success" => "0"));
        $res->setAlert(true, "Invalid Target URL", $urlValidation["message"], ResponsePackage::$TIPE_DANGER);
        $res->echoJSON();
        return;
    }

    if ($id > 0) {
        $updated = $authManager->updateToken($currentUserId, $id, $label, $urlValidation["url"]);
        if ($updated == null) {
            $res->setContent(array("success" => "0"));
            $res->setAlert(true, "Token Not Found", "The selected token does not belong to this account or has been revoked.", ResponsePackage::$TIPE_WARNING);
        } else {
            $res->setContent(array("success" => "1", "id" => $updated->id));
            $res->setAlert(true, "Token Updated", "Device token settings updated successfully.", ResponsePackage::$TIPE_INFO);
        }
        $res->echoJSON();
        return;
    }

    $token = $authManager->createToken($currentUserId, $currentUsername, $label, $urlValidation["url"]);
    $loginUrl = rtrim(get_base_url(), "/") . "/sapi/user/login?token=" . rawurlencode($token->token);
    $qrFile = smis_user_auth_create_qr_file($loginUrl, $token->id);
    $qrUrl = rtrim(get_base_url(), "/") . "/" . ltrim($qrFile, "/");
    $content = smis_user_auth_build_qr_modal($token, $currentUsername, $loginUrl, $qrUrl, true);

    $res->setContent(array("success" => "1", "id" => $token->id));
    $res->setAlert(true, "Token Created", "New device token created successfully.", ResponsePackage::$TIPE_INFO);
    $res->setWarning(true, "Device Token", $content);
    $res->echoJSON();
    return;
}

if (isset($_POST["command"]) && $_POST["command"] == "del") {
    $id = isset($_POST["id"]) ? intval($_POST["id"]) : 0;
    $ok = $authManager->revokeToken($currentUserId, $id);
    $res = ResponsePackage::getInstance();
    $res->setContent($ok ? 1 : 0);
    if ($ok) {
        $res->setAlert(true, "Token Revoked", "This token has been revoked and can no longer be used.", ResponsePackage::$TIPE_INFO);
    } else {
        $res->setAlert(true, "Token Not Found", "The selected token does not belong to this account.", ResponsePackage::$TIPE_WARNING);
    }
    $res->echoJSON();
    return;
}

if (isset($_POST["command"]) && $_POST["command"] == "showqr") {
    $id = isset($_POST["id"]) ? intval($_POST["id"]) : 0;
    $token = $authManager->getActiveByUserAndId($currentUserId, $id);
    if ($token == null) {
        $res = ResponsePackage::getInstance();
        $res->setContent(0);
        $res->setAlert(true, "Token Not Found", "The selected token does not belong to this account.", ResponsePackage::$TIPE_WARNING);
        $res->echoJSON();
        return;
    }

    $loginUrl = rtrim(get_base_url(), "/") . "/sapi/user/login?token=" . rawurlencode($token->token);
    $qrFile = smis_user_auth_create_qr_file($loginUrl, $token->id);
    $qrUrl = rtrim(get_base_url(), "/") . "/" . ltrim($qrFile, "/");
    $content = smis_user_auth_build_qr_modal($token, $currentUsername, $loginUrl, $qrUrl, false);

    $res = ResponsePackage::getInstance();
    $res->setContent(1);
    $res->setWarning(true, "Device Token", $content);
    $res->echoJSON();
    return;
}

$template = new MasterTemplate($db, "smis_adm_user_auth", "smis-administrator", $deviceTokenTableName);
if ($isAdminDelegatedTable) {
    $template->setAutoReload(false);
    $template->addRegulerData("target_userid", "user_bind_device_id", "free-id-value");
}
$adapter = new UserAuthAdapter();
$template->setAdapter($adapter);

$table = $template->getUITable();
$table->setHeader(array("No.", "Label", "Status", "Target URL", "Device", "Created", "Last Used", "Last IP"));
$table->setTitle("Device Token");
$table->setReloadButtonEnable(false);
$table->setPrintButtonEnable(false);
$table->setClipboardButtonEnable(false);
$table->setEditButtonEnable(true);
$table->setDetailButtonEnable(false);
$table->setButtonMode(Button::$ICONIC);

$showQr = new Button("", "", "QR");
$showQr->setIsButton(Button::$ICONIC)
    ->setIcon("fa fa-qrcode")
    ->setClass("btn-info");
$revoke = new Button("", "", "Revoke");
$revoke->setIsButton(Button::$ICONIC)
    ->setIcon("fa fa-trash")
    ->setClass("btn-danger");

$table->setMaxContentButton(2, "Action");
$table->addContentButton("showqr", $showQr)
    ->addContentButton("del", $revoke);

$safeTableVar = preg_replace('/[^a-zA-Z0-9_]/', '', $deviceTokenTableName);
$table->addModal("id", "hidden", "", "")
    ->addModal("token_label", "text", "Token Label", "")
    ->addModal("target_url", "text", "Target URL (Optional)", "", "y", null, false, $safeTableVar . "|fa fa-list");

$template->setModalTitle("Device Token");
$template->setAutofocus(true);
$template->setNextEnter(true);
$template->setWssEnabled(true);

$dbtable = $template->getDBTable();
$dbtable->setShowAll(true);
$dbtable->setOrder("id DESC", true);
$dbtable->addCustomKriteria("user_id", "='" . $currentUserId . "'");

$template->initialize();
if ($template->getDBResponder()->isPreload()) {
    $safeTableVar = preg_replace('/[^a-zA-Z0-9_]/', '', $deviceTokenTableName);
?>
    <style>
        #<?php echo $safeTableVar; ?>_add_form_form {
            max-width: none;
        }

        .smis-user-auth-qr-modal {
            text-align: center;
        }

        .smis-user-auth-qr-preview {
            margin: 12px 0 16px;
        }

        .smis-user-auth-qr-preview img {
            max-width: 260px;
            width: 100%;
            height: auto;
            border: 1px solid #ddd;
            padding: 10px;
            background: #fff;
        }

        .smis-user-auth-link {
            margin-bottom: 12px;
            text-align: left;
        }

        .smis-user-auth-link label {
            display: block;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .smis-user-auth-link input {
            width: 100%;
            box-sizing: border-box;
        }

        .smis-user-auth-bind-action {
            display: none;
            margin-top: 12px;
        }

        .smis-android-webview .smis-user-auth-bind-action {
            display: block;
        }
    </style>
    <script>
        $(document).ready(function() {
            $("#<?php echo $safeTableVar; ?>_target_url").attr("placeholder", "Empty = Unrestricted, set URL = Lock to this page");
            if (window._droidsmis && typeof window._droidsmis.bindLoginUrl === "function") {
                $("body").addClass("smis-android-webview");
                $(document)
                    .off("click.smisBindDevice", ".smis-bind-this-device-btn")
                    .on("click.smisBindDevice", ".smis-bind-this-device-btn", function() {
                        var loginUrl = $(this).attr("data-login-url");
                        if (loginUrl) {
                            window._droidsmis.bindLoginUrl(loginUrl);
                        }
                    });
            }
            if (typeof <?php echo $safeTableVar; ?> !== "undefined" && <?php echo $safeTableVar; ?>) {
                <?php echo $safeTableVar; ?>.showqr = function(id) {
                    var data = this.getRegulerData(id);
                    data.command = "showqr";
                    data.id = id;
                    showLoading();
                    $.post(this.getURL(), data, function(res) {
                        getContent(res);
                        dismissLoading();
                    });
                };
                <?php echo $safeTableVar; ?>.more_option = function(field) {
                    if (field === "<?php echo $safeTableVar; ?>_target_url") {
                        window.smisOpenTargetUrlPickerModal("#<?php echo $safeTableVar; ?>_target_url", <?php echo $safeTableVar; ?>.getURL(), {
                            page: "smis-administrator",
                            action: "<?php echo $safeTableVar; ?>",
                            command: "list_target_urls",
                            target_userid: $("#user_bind_device_id").val() || ""
                        });
                    }
                };
            }
            if (typeof window.smisOpenTargetUrlPickerModal !== "function") {
                window.smisOpenTargetUrlPickerModal = function(targetInputSelector, postUrl, postPayload) {
                    var modalId = "smis_target_url_picker_modal";
                    if ($("#" + modalId).length === 0) {
                        var $newModal = $(
                            "<div tabindex='-1' data-backdrop='static' data-keyboard='false' class='modal fade hide' id='" + modalId + "'>" +
                                "<div class='modal-header'>" +
                                    "<a class='close' id='smis_target_url_picker_close_x'><i class='fa fa-times-circle fa-lg'></i></a>" +
                                    "<h3><i class='fa fa-list'></i> Select Bindable Target URL</h3>" +
                                "</div>" +
                                "<div class='modal-body'>" +
                                    "<input type='text' id='smis_target_url_picker_search' class='form-control' style='width:100%; box-sizing:border-box; margin-bottom:10px;' placeholder='Filter URL, title, or category...' />" +
                                    "<div id='smis_target_url_picker_list' style='max-height:360px; overflow-y:auto;'></div>" +
                                "</div>" +
                                "<div class='modal-footer'>" +
                                    "<button type='button' class='btn btn-default' id='smis_target_url_picker_close_btn'>Close</button>" +
                                "</div>" +
                            "</div>"
                        );
                        $("body").append($newModal);
                    }

                    var $modal = $("#" + modalId);
                    $modal.data("targetInputSelector", targetInputSelector);

                    var esc = function(str) {
                        return String(str == null ? "" : str)
                            .replace(/&/g, "&amp;")
                            .replace(/</g, "&lt;")
                            .replace(/>/g, "&gt;")
                            .replace(/\"/g, "&quot;")
                            .replace(/'/g, "&#039;");
                    };

                    var allUrls = [];
                    var renderList = function(keyword) {
                        var kw = $.trim(keyword || "").toLowerCase();
                        var $list = $("#smis_target_url_picker_list");
                        var html = "";
                        var count = 0;
                        $.each(allUrls, function(_, item) {
                            var hay = ((item.title || "") + " " + (item.url || "") + " " + (item.category || "") + " " + (item.description || "")).toLowerCase();
                            if (kw !== "" && hay.indexOf(kw) === -1) {
                                return;
                            }
                            count++;
                            var dispUrl = item.url === "" ? "(Empty — Free / Unrestricted)" : item.url;
                            html += "<a href='#' class='list-group-item smis-target-url-pick-item' style='display:block; padding:8px 12px; border:1px solid #ddd; margin-bottom:-1px; text-decoration:none; color:#333;' data-url='" + esc(item.url || "") + "'>" +
                                "<div style='display:flex; justify-content:space-between; align-items:center;'>" +
                                    "<strong>" + esc(item.title || dispUrl) + "</strong>" +
                                    "<span class='label label-default'>" + esc(item.category || "Route") + "</span>" +
                                "</div>" +
                                "<div style='margin-top:3px;'><code>" + esc(dispUrl) + "</code></div>" +
                                (item.description ? "<div class='text-muted' style='font-size:12px; margin-top:2px;'>" + esc(item.description) + "</div>" : "") +
                            "</a>";
                        });
                        if (count === 0) {
                            html = "<div class='alert alert-info' style='margin:0;'>No matching URLs found.</div>";
                        } else {
                            html = "<div class='list-group' style='margin:0;'>" + html + "</div>";
                        }
                        $list.html(html);
                    };

                    $("#smis_target_url_picker_search").val("");
                    $("#smis_target_url_picker_list").html("<div class='text-center text-muted' style='padding:20px;'><i class='fa fa-spinner fa-spin'></i> Loading URLs...</div>");

                    $("#smis_target_url_picker_search")
                        .off("keyup.smisUrlPicker")
                        .on("keyup.smisUrlPicker", function() {
                            renderList($(this).val());
                        });

                    $(document)
                        .off("click.smisUrlPickerPick", "#" + modalId + " .smis-target-url-pick-item")
                        .on("click.smisUrlPickerPick", "#" + modalId + " .smis-target-url-pick-item", function(e) {
                            e.preventDefault();
                            var chosenUrl = $(this).attr("data-url") || "";
                            var selector = $("#" + modalId).data("targetInputSelector") || targetInputSelector;
                            $("#" + modalId).smodal("hide");
                            $(selector).val(chosenUrl).trigger("change");
                        });

                    $(document)
                        .off("click.smisUrlPickerClose", "#smis_target_url_picker_close_x, #smis_target_url_picker_close_btn")
                        .on("click.smisUrlPickerClose", "#smis_target_url_picker_close_x, #smis_target_url_picker_close_btn", function(e) {
                            e.preventDefault();
                            $("#" + modalId).smodal("hide");
                        });

                    if (typeof $modal.smodal === "function") {
                        $("#" + modalId).smodal("show");
                    } else {
                        $modal.modal("show");
                    }

                    $.post(postUrl, postPayload, function(res) {
                        var data = typeof getContent === "function" ? getContent(res) : null;
                        if (data && $.isArray(data.urls)) {
                            allUrls = data.urls;
                        } else {
                            try {
                                var parsed = typeof res === "string" ? JSON.parse(res) : res;
                                allUrls = (parsed && parsed.content && $.isArray(parsed.content.urls)) ? parsed.content.urls : [];
                            } catch (ex) {
                                allUrls = [];
                            }
                        }
                        renderList($("#smis_target_url_picker_search").val());
                    });
                };
            }
        });
    </script>
<?php
}
