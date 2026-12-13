<?php
/* Modern responsive SMIS installation wizard */
$BRANDING_TITLE = "SMIS";
$BRANDING_INSTALL_DESCRIPTION = "Safethree&#8482; is trademark by &copy; <a href='#' onclick='goblooge(); return false;'>goblooge</a>, All Rights Reserved. By installing this software you agree to the <a href='#' onclick='license(); return false;'>Terms &amp; Conditions</a>.";
if (file_exists("branding.php")) {
    require("branding.php");
}

require_once 'smis-base/php/smis-logo.php';

$isTempReady = is_dir("smis-temp") && is_writable("smis-temp");
$temp_notice = "";
if (!$isTempReady) {
    $temp_status = !is_dir("smis-temp")
        ? "The <strong>smis-temp</strong> folder does not exist yet."
        : "The <strong>smis-temp</strong> folder is not writable by the web server.";
    $temp_notice = "
        <div class='alert alert-warning'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
            <h4><i class='fa fa-exclamation-triangle'></i> Installation Folder Not Ready</h4>
            <p>" . $temp_status . "</p>
            <p style='margin-bottom:0;'>Create the <strong>smis-temp</strong> folder in the application root and ensure the web server has write permission, then reload this page.</p>
        </div>";
}

$logoSrc = htmlspecialchars((string) getLogo(), ENT_QUOTES, "UTF-8");
$titleHtml = htmlspecialchars((string) $BRANDING_TITLE, ENT_QUOTES, "UTF-8");
?>
<style type="text/css">
    html, body {
        min-height: 100%;
        height: auto !important;
        max-height: none !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        background: radial-gradient(circle at top right, #1e3a5f 0%, #0f172a 55%, #090d16 100%) !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
        -webkit-font-smoothing: antialiased;
    }

    #non_printing_area.smis,
    .smis {
        position: static !important;
        width: 100% !important;
        max-width: none !important;
        max-height: none !important;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
    }

    .smis-installer-viewport {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 28px 16px;
        box-sizing: border-box;
    }

    #smis-modal.smis-installer-card {
        position: relative !important;
        top: auto !important;
        left: auto !important;
        right: auto !important;
        bottom: auto !important;
        margin: 0 auto !important;
        width: 100% !important;
        max-width: 760px !important;
        background: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.14) !important;
        border-radius: 16px !important;
        box-shadow: 0 24px 64px rgba(2, 6, 23, 0.55) !important;
        overflow: hidden;
        z-index: 10 !important;
    }

    .smis-installer-hero {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        color: #f8fafc;
        padding: 24px 28px;
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        border-bottom: 1px solid #e2e8f0;
    }

    .smis-installer-logo-wrap {
        width: 64px;
        height: 64px;
        border-radius: 14px;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px;
        box-sizing: border-box;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
        flex-shrink: 0;
    }

    .smis-installer-logo-wrap img {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        display: block;
    }

    .smis-installer-hero-meta {
        flex: 1;
        min-width: 220px;
    }

    .smis-installer-badge {
        display: inline-block;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #93c5fd;
        background: rgba(37, 99, 235, 0.2);
        border: 1px solid rgba(147, 197, 253, 0.3);
        padding: 3px 10px;
        border-radius: 999px;
        margin-bottom: 6px;
    }

    #smis-modal.smis-installer-card .smis-installer-hero-meta h2.smis-installer-title {
        margin: 0 0 4px 0 !important;
        font-size: 22px !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
        color: #ffffff !important;
    }

    .smis-installer-hero-meta p {
        margin: 0;
        font-size: 13px;
        line-height: 1.45;
        color: #cbd5e1;
    }

    .smis-installer-hero-meta a {
        color: #60a5fa;
        text-decoration: underline;
    }

    .smis-installer-quicklinks {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-self: flex-start;
    }

    .smis-installer-chip-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #e2e8f0 !important;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 8px;
        padding: 6px 12px;
        text-decoration: none !important;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .smis-installer-chip-btn:hover {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff !important;
    }

    .smis-installer-body {
        padding: 24px 28px 20px;
        background: #ffffff;
    }

    #install-show:empty {
        display: none;
    }

    #install-show .alert {
        margin: 0 0 18px 0 !important;
        border-radius: 10px !important;
        padding: 14px 16px !important;
        box-shadow: none !important;
    }

    #install-show .alert h4 {
        margin: 0 0 6px 0;
        font-size: 15px;
        font-weight: 700;
    }

    #install-show textarea {
        box-sizing: border-box;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        border-radius: 8px;
    }

    .smis-installer-section-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin: 0 0 14px 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .smis-env-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 11px;
        font-weight: 600;
        text-transform: none;
        letter-spacing: normal;
        padding: 3px 10px;
        border-radius: 999px;
    }

    .smis-env-pill.ready {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    .smis-env-pill.warn {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .smis-installer-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 14px 16px;
    }

    .smis-col-8 { grid-column: span 8; }
    .smis-col-6 { grid-column: span 6; }
    .smis-col-4 { grid-column: span 4; }
    .smis-col-12 { grid-column: span 12; }

    .smis-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin: 0 0 6px 0;
    }

    .smis-field input[type="text"],
    .smis-field input[type="password"],
    .smis-field select {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        min-width: 0 !important;
        height: 40px !important;
        line-height: 1.4 !important;
        padding: 8px 12px !important;
        margin: 0 !important;
        font-size: 14px !important;
        color: #0f172a !important;
        background-color: #f8fafc !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    .smis-field input[type="text"]:focus,
    .smis-field input[type="password"]:focus,
    .smis-field select:focus {
        outline: none !important;
        background-color: #ffffff !important;
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
    }

    .smis-password-wrap {
        display: flex !important;
        align-items: stretch !important;
        width: 100% !important;
    }

    .smis-password-wrap input {
        flex: 1 1 auto !important;
        min-width: 0 !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border-right: 0 !important;
    }

    .smis-password-toggle {
        flex: 0 0 42px !important;
        width: 42px !important;
        height: 40px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: #f1f5f9 !important;
        border: 1px solid #cbd5e1 !important;
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
        color: #475569 !important;
        cursor: pointer;
        padding: 0 !important;
        font-size: 14px !important;
        box-sizing: border-box !important;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .smis-password-toggle:hover {
        background: #e2e8f0 !important;
        color: #0f172a !important;
    }

    .smis-installer-footer {
        padding: 16px 28px 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .smis-installer-footer-hint {
        font-size: 12px;
        color: #64748b;
    }

    .smis-installer-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .smis-btn-install {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%) !important;
        border: none !important;
        border-radius: 10px !important;
        color: #ffffff !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        padding: 10px 22px !important;
        cursor: pointer;
        box-shadow: 0 8px 18px rgba(37, 99, 235, 0.28);
        transition: transform 0.12s ease, box-shadow 0.12s ease, opacity 0.15s ease;
    }

    .smis-btn-install:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 10px 22px rgba(37, 99, 235, 0.36);
    }

    .smis-btn-install:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }

    .smis-btn-reload {
        display: none;
        align-items: center;
        gap: 6px;
        background: #059669 !important;
        border: none !important;
        border-radius: 10px !important;
        color: #ffffff !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        padding: 10px 18px !important;
        cursor: pointer;
    }

    .smis-installer-progress-card {
        display: flex;
        align-items: center;
        gap: 12px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 18px;
    }

    @media (max-width: 640px) {
        .smis-col-8, .smis-col-6, .smis-col-4 {
            grid-column: span 12;
        }
        .smis-installer-hero,
        .smis-installer-body,
        .smis-installer-footer {
            padding-left: 18px;
            padding-right: 18px;
        }
        .smis-installer-actions {
            width: 100%;
        }
        .smis-btn-install,
        .smis-btn-reload {
            width: 100%;
        }
    }
</style>

<div id="body">
    <div class="smis-installer-viewport">
        <div id="smis-modal" class="smis-installer-card">
            <div class="smis-installer-hero">
                <div class="smis-installer-logo-wrap">
                    <img id="smis_logo_image" src="<?php echo $logoSrc; ?>" alt="<?php echo $titleHtml; ?> Logo" />
                </div>
                <div class="smis-installer-hero-meta">
                    <span class="smis-installer-badge">System Setup Wizard</span>
                    <h2 class="smis-installer-title"><?php echo $titleHtml; ?> Installation</h2>
                    <p><?php echo $BRANDING_INSTALL_DESCRIPTION; ?></p>
                </div>
                <div class="smis-installer-quicklinks">
                    <a href="#" class="smis-installer-chip-btn" onclick="license(); return false;">
                        <i class="fa fa-file-contract"></i> License
                    </a>
                    <a href="#" class="smis-installer-chip-btn" onclick="help(); return false;">
                        <i class="fa fa-question-circle"></i> Help
                    </a>
                </div>
            </div>

            <div class="smis-installer-body">
                <div id="install-show"><?php echo $temp_notice; ?></div>

                <div class="smis-installer-section-title">
                    <span><i class="fa fa-database"></i> Database Configuration</span>
                    <span class="smis-env-pill <?php echo $isTempReady ? "ready" : "warn"; ?>">
                        <i class="fa <?php echo $isTempReady ? "fa-check-circle" : "fa-exclamation-circle"; ?>"></i>
                        <?php echo $isTempReady ? "smis-temp writable" : "smis-temp not writable"; ?>
                    </span>
                </div>

                <div class="smis-installer-grid" id="smis-installer-form-grid">
                    <div class="smis-field smis-col-8">
                        <label for="server">Database Host / Server</label>
                        <input type="text" id="server" name="server" value="localhost" placeholder="e.g. localhost or 127.0.0.1" />
                    </div>

                    <div class="smis-field smis-col-4">
                        <label for="port">Port</label>
                        <input type="text" id="port" name="port" value="3306" placeholder="3306" />
                    </div>

                    <div class="smis-field smis-col-6">
                        <label for="database">Database Name</label>
                        <input type="text" id="database" name="database" value="smis" placeholder="e.g. smis" />
                    </div>

                    <div class="smis-field smis-col-6">
                        <label for="php_mode">Connector</label>
                        <select id="php_mode" name="php_mode">
                            <option value="mysql">MYSQL</option>
                            <option value="mysqli" selected="selected">MYSQLI (Recommended)</option>
                            <option value="pdo">PDO</option>
                        </select>
                    </div>

                    <div class="smis-field smis-col-6">
                        <label for="username">Database Username</label>
                        <input type="text" id="username" name="username" value="root" autocomplete="off" placeholder="e.g. root" />
                    </div>

                    <div class="smis-field smis-col-6">
                        <label for="password">Database Password</label>
                        <div class="smis-password-wrap">
                            <input type="password" id="password" name="password" value="" autocomplete="new-password" placeholder="Leave empty if none" />
                            <button type="button" class="smis-password-toggle" id="btn-toggle-db-pass" title="Show/Hide Password">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <?php if (is_multisite()) { ?>
                        <div class="smis-field smis-col-12">
                            <label for="configname">Config Name</label>
                            <input type="text" id="configname" name="configname" value="" placeholder="Multisite configuration slug" />
                        </div>
                    <?php } else { ?>
                        <input type="hidden" id="configname" name="configname" value="smis-config.php" />
                    <?php } ?>
                </div>
            </div>

            <div class="smis-installer-footer">
                <span class="smis-installer-footer-hint">
                    <i class="fa fa-info-circle"></i> Make sure the empty target database already exists on your MySQL server.
                </span>
                <div class="smis-installer-actions">
                    <button type="button" id="btn-smis-install" class="smis-btn-install" onclick="install()">
                        <i class="fa fa-download"></i> <span>Install &amp; Initialize</span>
                    </button>
                    <button type="button" id="btn-smis-reload" class="smis-btn-reload" onclick="window.location.reload()">
                        <i class="fa fa-sign-in-alt"></i> Continue to Login
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="install-license" class="hide">
        <?php require_once 'smis-base/php/smis-install-license.php'; ?>
    </div>

    <div id="install-goblooge" class="hide">
        <?php require_once 'smis-base/php/smis-install-goblooge.php'; ?>
    </div>

    <div id="install-help" class="hide">
        <?php require_once 'smis-base/php/smis-install-help.php'; ?>
    </div>

    <div id="install-progress" class="hide">
        <div class="smis-installer-progress-card">
            <i class="fa fa-spinner fa-spin fa-lg"></i>
            <div>
                <strong>Installing in Progress</strong>
                <div style="font-size:13px;">Creating tables, initializing default configuration, and generating admin credentials...</div>
            </div>
        </div>
    </div>

    <div id="install-pre-error" class="hide">
        <div class="alert alert-warning">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            <h4><i class="fa fa-exclamation-triangle"></i> Input Field Not Correct</h4>
            <p style="margin-bottom:0;">Please fill Server, Database Name, and Username properly.</p>
        </div>
    </div>
</div>

<script type="text/javascript">
    function license() {
        $("#install-show").html($("#install-license").html());
    }

    function help() {
        $("#install-show").html($("#install-help").html());
    }

    function goblooge() {
        $("#install-show").html($("#install-goblooge").html());
    }

    function install() {
        if ($.trim($("#server").val()) === "" || $.trim($("#database").val()) === "" || $.trim($("#username").val()) === "") {
            $("#install-show").html($("#install-pre-error").html());
            return;
        }

        var $btn = $("#btn-smis-install");
        $btn.prop("disabled", true);
        $("#install-show").html($("#install-progress").html());

        $.post("", {
            page: "smis-base",
            action: "smis-install-action",
            command: "install",
            server: $("#server").val(),
            port: $("#port").val(),
            database: $("#database").val(),
            username: $("#username").val(),
            password: $("#password").val(),
            php_mode: $("#php_mode").val(),
            config_name: $("#configname").val()
        }, function (res) {
            $btn.prop("disabled", false);
            try {
                var json = $.parseJSON(res);
                $("#install-show").html(json.msg || "");
                if (json && json.status === "success") {
                    $("#smis-installer-form-grid").slideUp(180);
                    $btn.hide();
                    $("#btn-smis-reload").css("display", "inline-flex");
                }
            } catch (e) {
                $("#install-show").html(res);
            }
        }).fail(function () {
            $btn.prop("disabled", false);
            $("#install-show").html(
                "<div class='alert alert-danger'>" +
                    "<button type='button' class='close' data-dismiss='alert'>&times;</button>" +
                    "<h4>Request Failed</h4>" +
                    "<p style='margin-bottom:0;'>Unable to contact the installation endpoint. Please verify server connectivity and try again.</p>" +
                "</div>"
            );
        });
    }

    $(document).ready(function () {
        $("#btn-toggle-db-pass").off("click").on("click", function () {
            var $pwd = $("#password");
            var isPwd = $pwd.attr("type") === "password";
            $pwd.attr("type", isPwd ? "text" : "password");
            $(this).find("i").toggleClass("fa-eye", !isPwd).toggleClass("fa-eye-slash", isPwd);
        });

        $("#smis-installer-form-grid input").off("keydown.smisInstall").on("keydown.smisInstall", function (e) {
            if (e.keyCode === 13) {
                e.preventDefault();
                install();
            }
        });
    });
</script>
