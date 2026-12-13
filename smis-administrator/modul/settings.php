<?php

require_once 'smis-framework/smis/api/SettingsBuilder.php';
global $db;
$smis = new SettingsBuilder($db, "smis_settings", "smis-administrator", "settings");
$smis->setShowDescription(false);
$smis->setTabulatorMode(Tabulator::$POTRAIT);
$name = curPageURL();

$smis->addTabs("system", "System Settings", " fa fa-server");
if ($smis->isGroup("system")) {
    $smis->setShowDescription(true);
    $rounding = new OptionBuilder();
    $rounding->add("Round", "round", "1")
        ->add("Ceil", "ceil")
        ->add("Floor", "floor");


    $select  = new OptionBuilder();
    $select->add("1 day", 1);
    $select->add("7 days", 7);
    $select->add("15 days", 15);
    $select->add("30 days", 30);

    $smis->addItem("system", new SettingsItem($db, "smis_autonomous_name", "Autonomous Name", "SMIS Lite", "text", "Autonomous Name of this system"));
    $smis->addItem("system", new SettingsItem($db, "smis_autonomous_id", "Autonomous ID", "smis-lite", "text", "Autonomous ID of this system"));
    $smis->addItem("system", new SettingsItem($db, "smis_autonomous_timezone", "Autonomous Time Zone", "Asia/Jakarta", "text", "Timezone of Autonomous"));
    $smis->addItem("system", new SettingsItem($db, "smis-simple-rounding-uang", "Rounding Money Until", "", "text", "Number -1 For No Rounding"));
    $smis->addItem("system", new SettingsItem($db, "smis-simple-rounding-model", "Rounding Model", $rounding->getContent(), "select", " (Ceil - Always Up, Floor - Always Down, Round - x >= 5 Up, x < 5 Down) "));
    $smis->addSection("system", "Alert Behaviour");
    $smis->addItem("system", new SettingsItem($db, "smis-alert-enabled", "Enabled Alert", "1", "checkbox", ""));
    $smis->addItem("system", new SettingsItem($db, "smis-alert-onlogin-fail-title", "Login Failed Title", "", "text", "Alert Title on Login Failed"));
    $smis->addItem("system", new SettingsItem($db, "smis-alert-onlogin-fail-content", "Login Failed Content", "", "text", "Alert Message on Login Failed"));
    $smis->addSection("system", "Session Behaviour");
    $smis->addItem("system", new SettingsItem($db, "smis-login-remember", "Enabled Remember", "0", "checkbox", ""));
    $smis->addItem("system", new SettingsItem($db, "smis-login-remember-user-decide", "Let User Decide if want to remember", "0", "checkbox", ""));
    $smis->addItem("system", new SettingsItem($db, "smis-login-remember-duration", "Duration Remembering", $select->getContent(), "select", ""));
    $smis->addItem("system", new SettingsItem($db, "smis-bearer-time-limit", "Bearer Time Limit (second)", "300", "text", "Default 300 second. Mobile bearer must use UTC / Greenwich timestamp inside this time window."));
    $smis->addSection("system", "Local Socket Service");
    $smis->addItem("system", new SettingsItem($db, "smis-local-ws-enable", "Local WSS Enable", "0", "checkbox", ""));
    $smis->addItem("system", new SettingsItem($db, "smis-local-ws-url", "Local WS URL", "http://localhost:8083/websocket", "text", ""));
    $smis->addSection("system", "Web Socket Service");
    $smis_current_dir = htmlspecialchars(getcwd(), ENT_QUOTES, "UTF-8");
    $smis->addItem("system", new SettingsItem($db, "smis-web-ws-enable", "Server WSS Enable", "0", "checkbox", "Enable WebSocket service for real-time chat and immediate event pushes. <a href='#' onclick=\"help('smis-administrator','wss')\">(See Help)</a>"));
    $smis->addItem("system", new SettingsItem($db, "smis-web-ws-url", "Server WS URL", "https://myweb.com/websocket", "text", "Client WebSocket URL (e.g. <code>wss://yourdomain.com/websocket</code>). Auto-deploy: <code>sudo bash deploy-wss.sh</code> or manual: <code>cd " . $smis_current_dir . " && php websocket.php</code> <a href='#' onclick=\"help('smis-administrator','wss')\">(See Help)</a>"));

    $wss_server_enabled = getSettings($db, "smis-web-ws-enable", "0") == "1" && trim((string) getSettings($db, "smis-web-ws-url", "")) != "";
    $current_realtime = getSettings($db, "smis-realtime", "30000");
    if (!$wss_server_enabled && $current_realtime == "1000") {
        setSettings($db, "smis-realtime", "30000");
        $current_realtime = "30000";
    }

    $realtime = new OptionBuilder();
    if ($wss_server_enabled) {
        $realtime->add("Immediately (Must Use WSS)", "1000", $current_realtime == "1000" ? "1" : "0");
    }
    $realtime->add("Super Computer (30 Second)", "30000", $current_realtime == "30000" ? "1" : "0");
    $realtime->add("Server PC (1 Minute)", "60000", $current_realtime == "60000" ? "1" : "0");
    $realtime->add("Desktop PC (3 Minute)", "180000", $current_realtime == "180000" ? "1" : "0");
    $realtime->add("Old PC (5 Minute)", "300000", $current_realtime == "300000" ? "1" : "0");

    $smis->addSection("system", "Real Time");
    $smis->addItem("system", new SettingsItem($db, "smis-enable-realtime", "Enable Realtime", "0", "checkbox", "System Would Check to Server Regulary"));
    $smis->addItem("system", new SettingsItem($db, "smis-enable-realtime-prevent-logout", "Realtime Prevent Log Out", "0", "checkbox", "Only if Real Time Activated"));
    $smis->addItem("system", new SettingsItem($db, "smis-realtime", "Realtime", $realtime->getContent(), "select", "Time Interval System Will Check Regulary" . (!$wss_server_enabled ? " (Without WSS, minimum interval is 30 seconds)" : "")));

    if (is_language_enable() == 1) {
        $dbt = new DBTable($db, "smis_adm_language", array("id", "code", "language"));
        $dbt->setShowAll(true);
        $list = $dbt->getData();
        $opt = new OptionBuilder();
        $opt->add("-", "", "1");
        foreach ($list as $l) {
            $opt->add($l->language, $l->code);
        }
        $smis->addSection("system", "Language");
        $smis->addItem("system", new SettingsItem($db, "smis-default-language", "Default Language", $opt->getContent(), "select"));
    }
}

$smis->addTabs("developer", "System Developer", " fa fa-user-secret");
if ($smis->isGroup("developer")) {


    $smis->addSection("developer", "Debuggable & Cache");
    $smis->addItem("developer", new SettingsItem($db, "smis-debuggable-mode", "Debuggable", "0", "checkbox", "Enable Debuggable"));
    $smis->addItem("developer", new SettingsItem($db, "smis-cache-version", "Cache Version", "", "text", "if wanna make client clear the cache then simply change this (better using numeric incremental)"));
    $smis->addItem("developer", new SettingsItem($db, "smis-no-password-change", "User Cant Change Password", "", "checkbox", " Stop User to change password"));

    $smis->addSection("developer", "PHP ini Overrider");
    $smis->addItem("developer", new SettingsItem($db, "override_php_ini", "Override PHP ini", "0", "checkbox", "Override PHP.ini setting on running time"));
    $smis->addItem("developer", new SettingsItem($db, "max_execution_time", "Max Execution Time", "30", "text", "default 30, in second"));
    $smis->addItem("developer", new SettingsItem($db, "memory_limit", "Max Memory Limit", "16M", "text", "default 16M"));
    $smis->addItem("developer", new SettingsItem($db, "post_max_size", "Max POST SIZE", "4M", "text", "default 4M"));
    $smis->addItem("developer", new SettingsItem($db, "upload_max_filesize", "Max POST SIZE", "8M", "text", "default 8M"));
    $smis->addSection("developer", "Synchronize");
    $smis->addItem("developer", new SettingsItem($db, "smis-adm-synch-times", "How Many Synch Table at a time", "1", "text", "Default is 1, values less than 1 are treated as 1"));
    $smis->addSection("developer", "Database Logger System");
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-separated-db", "DBLog Separated Enabled", "0", "checkbox", "", false, "", "deploy_log"));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-server", "DBLog Server", "", "text", ""));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-db", "DBLog Database", "", "text", ""));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-username", "DBLog Username", "", "text", ""));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-password", "DBLog Password", "", "password", ""));
    $mode_connect = new OptionBuilder();
    $mode_connect->add("MySQL", "mysql", 1);
    $mode_connect->add("MySQLi", "mysqli", 0);
    $mode_connect->add("PDO", "pdo", 0);
    $mode_connect->add("MongoDB", "mongodb", 0);
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-mode", "Connection Mode", $mode_connect->getContent(), "select", ""));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-port", "DBLog Port", "3306", "text", "Default: 3306 (MySQL) / 27017 (MongoDB)"));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-mongo-uri", "MongoDB URI (Optional)", "", "text", "Optional. If Server, Port, Username, and Password above are already filled, this field is NOT needed. Only use this if you need a custom/cluster connection string (e.g. mongodb+srv://... or custom authSource)."));
    $smis->addItem("developer", new SettingsItem($db, "smis-dblog-mongo-ttl-days", "MongoDB Log Retention (Days)", "7", "text", "Set how many days logs will live before MongoDB automatically deletes them via TTL index (e.g. 7 or 6). Set to 0 to keep logs forever."));
}

$smis->addTabs("customize", "Customize", "fa fa-paint-brush");
if ($smis->isGroup("customize")) {


    $timout = new OptionBuilder();
    $timout->add("Fast (5 minutes)", "400000", "0");
    $timout->add("Middle (10 minutes)", "700000", "1");
    $timout->add("Slow (15 minutes)", "1000000", "0");

    $smis->addItem("customize", new SettingsItem($db, "smis-enable-registration", "Enable Registration", "0", "checkbox", "Enabled Other User to Register"));
    $smis->addItem("customize", new SettingsItem($db, "smis-max-timout-ajax-request", "Max Ajax Time Out", "5000", "text", "Maximum time consume in milisecond of the ajax before define as Request Time Out (RTO), Do not fill less than 5000 ms"));

    $smis->addItem("customize", new SettingsItem($db, "smis_autonomous_sound", "Enable Sound Notification", "0", "checkbox", "Sound When Notification Arrive (Must Enabled Realtime) "));
    $smis->addItem("customize", new SettingsItem($db, "smis-enable-login-timeout", "Enabled Login Time Out", "1", "checkbox", "System will automatically log out if inactive"));
    $smis->addItem("customize", new SettingsItem($db, "smis-multisite-enabled", "Enable Multisite", "0", "checkbox", "Activated Site Map On Multisite"));
    $smis->addItem("customize", new SettingsItem($db, "smis-login-timeout", "Time out", $timout->getContent(), "select", "Delay time before the user is automatically logged out"));
    $smis->addItem("customize", new SettingsItem($db, "smis-multiple-login", "Multiple Login", "0", "checkbox", "Allow a single user to log in from multiple computers simultaneously"));

    $smis->addItem("customize", new SettingsItem($db, "smis-admin-menu-name", "The Administrator Menu Name", "Administrator", "text", "Change Admin Menu Name"));
    $smis->addItem("customize", new SettingsItem($db, "smis-admin-multitab", "Multi tab Enabled", "0", "checkbox", "Enabled multitab model"));
    $smis->addItem("customize", new SettingsItem($db, "smis-admin-no-search-menu", "No Search menu", "0", "checkbox", "Rwemove Search Menu"));
}

$smis->addTabs("profile", "Profile", " fa fa-users");
if ($smis->isGroup("profile")) {
    $smis->addSection("profile", "Logo");
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_logo", "Logo", "", "file-single-image", "Default Logo"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_non_interlaced_logo", "Logo Non Interlaced", "", "file-single-image", "Logo for Non-Interlaced (without Alpha channel)"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_bw_logo", "Black and White Logo", "", "file-single-image", "Back and White Logo"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_loading_logo", "Logo Loading", "", "file-single-image", "Logo for Loading Bar"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_favicon", "Favicon", "", "file-single-image", "Logo for Favicon"));
    $smis->addSection("profile", "Base Information");
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_title", "Name", "", "text", "Organization / institution name"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_sub_title", "Sub Name", "", "text", "Organization / institution subtitle or department"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_abbrevation", "Abbrevation", "", "text", "Organization / institution abbreviation"));
    $smis->addSection("profile", "System Information");
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_code", "No. Code", "", "text", "Organization / institution code"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_tanggal", "Registered Data", "", "date", "Registration date of the organization"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_address", "Full Address", "Full Address with the telephone", "textarea", "Full address including telephone number"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_address_mini", "Minimum Address", "", "textarea", "Minimum Address"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_kodepos", "Postal Code", "", "text", "Post Code"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_contact", "Phone 1", "(0322) ", "text", "Phone 1"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_contact2", "Phone 2", "(0322) ", "text", "Phone 2"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_fax", "Fax", "", "text", "Faxmile Number"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_email", "E-Mail", "", "text", "E-mail"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_website", "Website", "", "text", "URL Web"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_npwp", "Tax Number", "", "text", "Tax Number"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_province", "Province", "", "text", "Province Name"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_town", "Town", "", "text", "Town"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_district", "Disctrict", "", "text", "Disctrict"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_village", "Village", "", "text", "Village"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_type", "Type Of Instance", "", "text", "Type of Instance"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_class", "Class", "", "text", "Class of Instance"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_direktur", "Director Name", "", "text", "Director Name of Instance"));
    $smis->addItem("profile", new SettingsItem($db, "smis_autonomous_meta_color", "Meta Color", "#FFFFFF", "text", "Pick Color for meta tag default white #FFFFFF "));

    $smis->addSection("profile", "Wallpaper");
    $smis->addItem("profile", new SettingsItem($db, "background-wallpaper", "Background Wallpaper", "", "file-single-image", "Image Default Background Wallpaper"));
    $list_bg = getAllFileInDir("smis-theme/");
    $themes = new OptionBuilder();
    foreach ($list_bg as $slug) {
        $themes->add($slug, $slug, 0, "Original");
    }


    $list = getListActivePlugins(false);
    foreach ($list as $name => $link) {
        if (file_exists($link . "/resource/css/styles.css")) {
            $themes->add($name . "-styles", $link, $current_css == $link ? "1" : "0", "Module");
        }

        $flist = getAllFileInDir($link . "/resource/css/");
        foreach ($flist as $f) {
            if ($f != "styles.css" && strpos($f, "styles-") !== false) {
                $nm = str_replace("styles-", "", $f);
                $nm = str_replace(".css", "", $nm);
                $themes->add($name . "/" . $nm . "-styles", $link . "/" . $nm, $current_css == $link . "/" . $nm ? "1" : "0", "Module");
            }
        }
    }

    $smis->addItem("profile", new SettingsItem($db, "smis-color-theme", "Color Theme", $themes->getContent(), "select", "Default Colour Theme"));
    $smis->addItem("profile", new SettingsItem($db, "smis-color-theme-custom", "Custom CSS", "", "textarea", "Custom CSS"));
}

$smis->addTabs("maintenance", "Maintenance", " fa fa-server");
if ($smis->isGroup("maintenance")) {
    $smis->addItem("maintenance", new SettingsItem($db, "smis_maintenance_mode", "Maintenance Mode", "0", "checkbox", "Activated Maintenance Mode"));
    $smis->addItem("maintenance", new SettingsItem($db, "smis_maintenance_mode_msg", "Maintenance Message", "Sori Gan Lagi Maintenance", "summernote", "Message of Maintenance Mode"));
    $smis->addItem("maintenance", new SettingsItem($db, "smis_annoucement", "Announcement", "", "summernote", "Annoucement of all user"));
    $smis->addItem("maintenance", new SettingsItem($db, "smis_annoucement_name", "Announcement Name", "", "text", "Name of Announcement"));
}

$smis->addTabs("fpsettings", "Frontpage Settings", " fa fa-desktop");
if ($smis->isGroup("fpsettings")) {

    $clanding = getSettings($db, "smis-frontpage-landing", "");
    $clogin = getSettings($db, "smis-frontpage-login", "");
    $chtaccess = getSettings($db, "smis-frontpage-htaccess", "");

    $landing    = new OptionBuilder();
    $landing->add("", "", $clanding == "" ? "1" : "0");

    $login      = new OptionBuilder();
    $login->add("", "", $clogin == "" ? "1" : "0");

    $vi_path      = new OptionBuilder();
    $vi_path->add("", "", $chtaccess == "" ? "1" : "0");

    $list = getListActivePlugins(false);
    foreach ($list as $name => $link) {
        if (file_exists($link . "/frontpage.php")) {
            $landing->add($name, $link, $clanding == $link ? "1" : "0");
        }
        if (file_exists($link . "/login-page.php")) {
            $login->add($name, $link, $clogin == $link ? "1" : "0");
        }
        if (file_exists($link . "/htaccess.php")) {
            $vi_path->add($name, $link, $chtaccess == $link ? "1" : "0");
        }
    }

    $ff = new OptionBuilder();
    $ff->add("Full Front Page", 1, "0");
    $ff->add("No Front Page", 0, "0");
    $ff->add("Semi Front Page - Allow Ajax Request", 2, "0");

    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-enabled", "Front Page Enable", $ff->getContent(), "select", "if activate then frontpage not just a login page"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-override", "Full Override Frontpage", "0", "checkbox", "if activate then frontpage will not use smis-module"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-hide-loginpage", "Hide Login Frontpage", "0", "checkbox", "if activate login page will be hide when frontpage is called"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-landing", "Select Front Page Landing", $landing->getContent(), "select", "Select Landing Page"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-login", "Select Login Page Landing", $login->getContent(), "select", "Select Login Page"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-htaccess", "Select .htaccess handler", $vi_path->getContent(), "select", "if htaccess handler pushed any non standard access will redirect there", false, "", "htaccess"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-frontpage-reset", "Reset Password", "0", "checkbox", "Enabled Reset Password"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-pwa-enabled", "Enabled PWA", "0", "checkbox", "Enabled Progresive Web Apps"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-captcha-login-enabled", "Captcha On Login", "0", "checkbox", "Adding Captcha while login"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-reload-on-login", "Reload On Login", "0", "checkbox", "Reload System On Login"));
    $smis->addItem("fpsettings", new SettingsItem($db, "smis-jquery-custom", "path custom JQuery resource", "", "text", "path of custom jquery resource default jquery-2.1.1.min.js "));
}


$smis->addTabs("backend", "Backend", " fa fa-user-secret");
if ($smis->isGroup("backend")) {
    $smis->addSection("backend", "User Interface");
    $cdashboard = getSettings($db, "smis-backend-dashboard", "");
    $chome = getSettings($db, "smis-backend-home", "");
    $cnavigator = getSettings($db, "smis-backend-navigator", "");
    $mailreset = getSettings($db, "smis-mail-reset", "");

    $home    = new OptionBuilder();
    $home->add("", "", $chome == "" ? "1" : "0");

    $nav      = new OptionBuilder();
    $nav->add("", "", $cnavigator == "" ? "1" : "0");

    $dashboard  = new OptionBuilder();
    $dashboard->add("", "", $cdashboard == "" ? "1" : "0");

    $reset = new OptionBuilder();
    $reset->add("", "", $mailreset == "" ? "1" : "0");


    $list = getListActivePlugins(false);
    foreach ($list as $name => $link) {
        if (file_exists($link . "/home.php")) {
            $home->add($name, $link, $chome == $link ? "1" : "0");
        }
        if (file_exists($link . "/navigator.php")) {
            $nav->add($name, $link, $cnavigator == $link ? "1" : "0");
        }
        if (file_exists($link . "/dashboard.php")) {
            $dashboard->add($name, $link, $cdashboard == $link ? "1" : "0");
        }
        if (file_exists($link . "/mail-reset.php")) {
            $reset->add($name, $link, $mailreset == $link ? "1" : "0");
        }
    }
    $smis->addItem("backend", new SettingsItem($db, "smis-backend-dashboard", "Select Dashboard Overrider", $dashboard->getContent(), "select", "Create Dashboard Handler"));
    $smis->addItem("backend", new SettingsItem($db, "smis-backend-home", "Select Home Overrider", $home->getContent(), "select", "Override Home Page"));
    $smis->addItem("backend", new SettingsItem($db, "smis-backend-navigator", "Override Navigator", $nav->getContent(), "select", "Override Navigator"));

    $smis->addSection("backend", "Web Socket");
    $smis->addItem("backend", new SettingsItem($db, "smis-ws-url", "Web Socket URL", "", "text", "example: goblooge.com"));
    $smis->addItem("backend", new SettingsItem($db, "smis-ws-hostname", "Web Socket Hostname", "", "text", "example : ws://goblooge.com:2014/websocket.php", false, "", "wss"));
    $smis->addItem("backend", new SettingsItem($db, "smis-ws-port", "Web Socket Port", "2014", "text", "example: 2014"));

    $smis->addSection("backend", "Mail Password Overrider");
    $smis->addItem("backend", new SettingsItem($db, "smis-mail-reset", "Module to Override Mail Reset", "", "select", ""));
}

$smis->addTabs("security", "Security", "fa fa-lock");
if ($smis->isGroup("security")) {
    $smis->addItem("security", new SettingsItem($db, "smis_login_throttle_enabled", "Enable Login & Captcha Throttle", "0", "checkbox", "Aktifkan pembatasan percobaan login dan captcha per kombinasi username & IP (default: mati / 0)"));
    $smis->addItem("security", new SettingsItem($db, "smis_login_max_attempt", "Maksimal Percobaan Login", "3", "text", "Jumlah login gagal pada kombinasi username & IP yang sama sebelum IP tersebut dikunci sementara untuk username terkait"));
    $smis->addItem("security", new SettingsItem($db, "smis_login_lock_minutes", "Durasi Lockout (Menit)", "3", "text", "Lama kombinasi username & IP dikunci sementara setelah melebihi maksimal percobaan login"));
    $smis->addItem("security", new SettingsItem($db, "smis_login_delay_seconds", "Delay Login Gagal (Detik)", "1", "text", "Delay per kegagalan (progresif, maksimal 10 detik). Isi 0 untuk menonaktifkan"));
    $smis->addItem("security", new SettingsItem($db, "smis_login_captcha_max_attempt", "Maksimal Gagal Captcha", "10", "text", "Jumlah salah captcha pada kombinasi username & IP yang sama sebelum ditahan sementara"));
    $smis->addItem("security", new SettingsItem($db, "smis_login_captcha_lock_minutes", "Durasi Lockout Captcha (Menit)", "3", "text", "Lama kombinasi username & IP ditahan setelah salah captcha melebihi batas maksimal"));
}

if ($smis->isGroupAdded("speaker", "Speaker", "fa fa-speaker")) {
    $smis->addCurrent("smis-speaker-pitch", "Speaker Pitch", "1.2999999523162842", "text", "");
    $smis->addCurrent("smis-speaker-rate", "Speaker Rate", "0.8999999761581421", "text", "");
}

if ($smis->isGroupAdded("seo", "SEO", "fa fa-share")) {
    $smis->addCurrent("smis-head-meta", "Head Meta", "", "textarea", "this is meta tag that could be put on head");
}

if ($smis->isGroupAdded("api", "API", "fa fa-key")) {
    $smis->addCurrent("smis-bearer-time-limit", "Bearer Time Limit", "300", "text",  "time limit in second");
}





$smis->setShowHelpButton(true);
$smis->setPartialLoad(true);
$smis->setWssEnabled(true);
$smis->addResource("js", "smis-administrator/resource/js/module/htaccess.js", "after");
$smis->addResource("js", "smis-administrator/resource/js/module/settings-realtime.js", "after");
$response = $smis->init();
