<?php
global $db;
global $user;

if (isset($_POST["command"]) && ($_POST["command"] == "save_settings" || $_POST["command"] == "save_user_settings")) {
    $timeout = isset($_POST['timeout']) ? $_POST['timeout'] : "10";
    $st_mmode = isset($_POST['st_mmode']) ? $_POST['st_mmode'] : "multiple";
    $st_smode = isset($_POST['st_smode']) ? $_POST['st_smode'] : "0";
    $color_slider = isset($_POST['color_slider']) ? $_POST['color_slider'] : "";
    $color_invert = isset($_POST['color_invert']) ? $_POST['color_invert'] : "0";
    $color_grayscale = isset($_POST['color_grayscale']) ? $_POST['color_grayscale'] : "";
    $css = isset($_POST['css']) ? $_POST['css'] : "";

    $user->saveTimeOut($timeout)
        ->saveNavigatorMode($st_mmode)
        ->saveSliderMode($st_smode)
        ->saveColorSlide($color_slider)
        ->saveColorInvert($color_invert)
        ->saveColorGrayscale($color_grayscale)
        ->saveCSS($css);

    if (isset($_POST['language']) && trim((string)$_POST['language']) !== "") {
        $user->saveLanguage($_POST['language']);
        setSession("language", $_POST['language']);
    }

    $res = ResponsePackage::getInstance();
    $res->setStatus(ResponsePackage::$STATUS_OK)
        ->setContent(1)
        ->setAlert(true, "Settings Saved", "Pengaturan preferensi akun berhasil disimpan.", ResponsePackage::$TIPE_INFO)
        ->setReload(true, 1000);
    $res->echoJSON();
    return;
}

// Prepare options for rendering
$time = $user->getTimeOut();
$st_mmode = $user->getSettingsNavigatorMode();
$st_slider = $user->getSliderModel();
$color_slide = $user->getColorSlide();
$color_invert = $user->getColorInvert();
$color_grayscale = $user->getColorGrayscale();

$opsi_durasi = new OptionBuilder();
$opsi_durasi->add("5 Menit (Too Fast)", "5", $time == "5" ? "1" : "0")
    ->add("10 Menit (Standar)", "10", $time == "10" ? "1" : "0")
    ->add("20 Menit (Middle)", "20", $time == "20" ? "1" : "0")
    ->add("40 Menit (Long)", "40", $time == "40" ? "1" : "0")
    ->add("60 Menit (Too Long)", "60", $time == "60" ? "1" : "0")
    ->add("1 Hari (Dangerous)", "1440", $time == "1440" ? "1" : "0");
$timeout = new Select("user_login_timeout", "", $opsi_durasi->getContent());

$colorslide = new Text("user_color_slider", "Color", $color_slide);
$colorslide->setSlider();

$colorinvert = new CheckBox("user_color_invert", "Color", $color_invert);

$colorgray = new Text("user_color_grayscale", "Color", $color_grayscale);
$colorgray->setSlider(0, 100);

$opsi_mmode = new OptionBuilder();
$opsi_mmode->add("Multiple Menu", "multiple", $st_mmode == "multiple" ? "1" : "0")
    ->add("Single Menu", "single", $st_mmode == "single" ? "1" : "0")
    ->add("Single Menu > 5", "single_5", $st_mmode == "single_5" ? "1" : "0")
    ->add("Single Menu > 6", "single_6", $st_mmode == "single_6" ? "1" : "0")
    ->add("Single Menu > 7", "single_7", $st_mmode == "single_7" ? "1" : "0")
    ->add("Single Menu > 8", "single_8", $st_mmode == "single_8" ? "1" : "0")
    ->add("Sidebar Menu", "sidebar", $st_mmode == "sidebar" ? "1" : "0")
    ->add("Bottom Menu", "bottom", $st_mmode == "bottom" ? "1" : "0")
    ->add("Compact Menu", "compact", $st_mmode == "compact" ? "1" : "0")
    ->add("No Menu", "nomenu", $st_mmode == "nomenu" ? "1" : "0");
$mmode = new Select("user_st_mmode", "", $opsi_mmode->getContent());

$slider = new OptionBuilder();
$slider->add("Dynamic Model", "0", $st_slider == "0" ? "1" : "0")
    ->add("Force to Static", "1", $st_slider == "1" ? "1" : "0");
$smode = new Select("user_st_smode", "", $slider->getContent());

$current_css = $user->getCSS();
$list_bg = getAllFileInDir("smis-theme/");
$option_css = new OptionBuilder();
$option_css->add("Default Theme", "", ($current_css == "" ? 1 : 0));
foreach ($list_bg as $slug) {
    $option_css->add($slug, $slug, ($current_css == $slug ? 1 : 0), "Original");
}
$list = getListActivePlugins(false);
foreach ($list as $name => $link) {
    if (file_exists($link . "/styles.css")) {
        $option_css->add($name . "-styles", $link, $current_css == $link ? "1" : "0", "Module");
    }
    if (file_exists($link . "/resource/css/styles.css")) {
        $option_css->add($name . "-styles", $link, $current_css == $link ? "1" : "0", "Module");
    }
    $flist = getAllFileInDir($link . "/resource/css/");
    foreach ($flist as $f) {
        if ($f != "styles.css" && strpos($f, "styles-") !== false) {
            $nm = str_replace(array("styles-", ".css"), "", $f);
            $option_css->add($name . "/" . $nm . "-styles", $link . "/" . $nm, $current_css == $link . "/" . $nm ? "1" : "0", "Module");
        }
    }
}
$css = new Select("user_css", "", $option_css->getContent());

$languageSelect = null;
if (is_language_enable() == 1) {
    $country_code = issetSession('language') ? getSession('language') : "";
    $lang = new DBTable($db, "smis_adm_language");
    $lang->setShowAll(true);
    $lang->addCustomKriteria("is_active", "=1");
    $list = $lang->getData();

    $lng = new OptionBuilder();
    $lng->add("Default", "", $country_code == "" ? 1 : 0);
    foreach ($list as $l) {
        $lng->add($l->language, $l->code, $country_code == $l->code ? 1 : 0);
    }
    $languageSelect = new Select("user_code_language", "Language", $lng->getContent());
}

$settingsTable = new TablePrint("user_settings_table");
$settingsTable->addTableClass("table table-condensed table-hover")
    ->setMaxWidth(false);

$settingsTable->addColumn(getLanguage($db, "Login Duration"), 1, 1)
    ->addColumn($timeout->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "CSS Mode"), 1, 1)
    ->addColumn($css->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "Navigator Mode"), 1, 1)
    ->addColumn($mmode->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "Slider Mode"), 1, 1)
    ->addColumn($smode->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "Color Slider"), 1, 1)
    ->addColumn($colorslide->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "Color Grayscale"), 1, 1)
    ->addColumn($colorgray->getHtml(), 1, 1)
    ->commit("body");

$settingsTable->addColumn(getLanguage($db, "Color Invert"), 1, 1)
    ->addColumn($colorinvert->getHtml(), 1, 1)
    ->commit("body");

if ($languageSelect != null) {
    $settingsTable->addColumn(getLanguage($db, "Language"), 1, 1)
        ->addColumn($languageSelect->getHtml(), 1, 1)
        ->commit("body");
}

$saveSettingsBtn = new Button("", "", "Save Settings");
$saveSettingsBtn->setIsButton(Button::$ICONIC_TEXT)
    ->setIcon("fa fa-save")
    ->setClass("btn btn-primary")
    ->setAction("account_user_save_settings()");

$settingsTable->addColumn("", 1, 1)
    ->addColumn($saveSettingsBtn->getHtml(), 1, 1)
    ->commit("body");
?>
<div class="account-user-settings-panel">
    <div class="account-user-help">
        <i class="fa fa-sliders-h"></i> Pengaturan preferensi tampilan dan durasi sesi login akun Anda (<strong><?php echo htmlspecialchars($user->getUsername(), ENT_QUOTES, "UTF-8"); ?></strong>).
    </div>
    <div class="account-user-settings-table-wrapper" style="max-width: 650px;">
        <?php echo $settingsTable->getHtml(); ?>
    </div>
</div>

<script>
function account_user_save_settings() {
    var d = {
        page: "smis-administrator",
        action: "account_user",
        command: "save_settings",
        timeout: $("#user_login_timeout").val(),
        color_slider: $("#user_color_slider").val(),
        color_invert: $("#user_color_invert").is(":checked") ? "1" : "0",
        color_grayscale: $("#user_color_grayscale").val(),
        st_mmode: $("#user_st_mmode").val(),
        st_smode: $("#user_st_smode").val(),
        css: $("#user_css").val(),
        language: $("#user_code_language").length ? $("#user_code_language").val() : ""
    };
    showLoading();
    $.post("", d, function(res) {
        dismissLoading();
        getContent(res);
    });
}
</script>
