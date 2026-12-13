<?php global $db; ?>
<html>
      <head>
            <title><?php  echo getSettings($db,"smis_autonomous_name",""); ?></title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <link rel="icon" type="image/png" href="menuman/resource/image/favicon.ico" />
            <?php echo addCSS("menuman/resource/css/frontpage-full.css",false); ?>
            <script type="text/javascript" src="smis-framework/jquery/jquery-2.1.1.min.js"></script>
            <script type="text/javascript" src="smis-framework/jquery/jquery.touchSwipe.min.js"></script>
            <!-- <script type="text/javascript" src="smis-base/js/smis-base-jquery-cache-buster.js"></script>-->
            <script type="text/javascript" src="smis-base/js/smis-base-android.js"></script>
            <script type="text/javascript" src="smis-framework/bootstrap/js/bootstrap.min.js"></script>
            <script type="text/javascript" src="smis-base/js/smis-base.js"></script>
            <script type="text/javascript" src="smis-base/js/smis-base-ui.js"></script>
            <script type="text/javascript" src="smis-base/js/smis-base-table.js"></script>
            <script type="text/javascript" src="smis-base/js/smis-base-smodal.js"></script>
            <script type="text/javascript" src="smis-framework/bootstrap/js/jquery.visible.min.js"></script>
            <script type="text/javascript" src="smis-framework/smis/js/table_action.js"></script>
            <script type="text/javascript" src="smis-framework/smis/js/template_engine.js"></script>
      </head>
<body class="<?php
    $is_phone_device = function_exists("getUserDevice") && getUserDevice() == "phone";
    $frontpage_layout = $is_phone_device
        ? "frontpage-layout-portrait"
        : (getSettings($db, "mm-front-orientation", "0") == "1" ? "frontpage-layout-portrait" : "frontpage-layout-landscape");
    $GLOBALS["ks_frontpage_layout"] = $frontpage_layout;
    $body_classes = array($frontpage_layout);
    if($is_phone_device){
        $body_classes[] = "mobile-device";
    }
    echo implode(" ", $body_classes);
?>">
<?php 
$warning = new Modal("warning","Warning","Warning");
echo $warning->getHtml();

echo "<div  id='restaurant_page'>";
require_once "menuman/resource/php/frontpage/restaurant.php";
echo "</div>";

$base = get_base_url();
$pupload = $base."/smis-upload/";
$krbase = $base."/menuman/resource/sound/";

echo "<div  id='audio-list' class='hide'>";
      echo '<audio preload="auto" id="bt-click"><source src="'.$krbase.'button.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-payment"><source src="'.$krbase.'payment.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-qrcode"><source src="'.$krbase.'qrcode.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-timeframe"><source src="'.$krbase.'timeframe.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-done"><source src="'.$krbase.'orderdone.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-addotcart"><source src="'.$krbase.'add-to-cart.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-category"><source src="'.$krbase.'category-note.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-note"><source src="'.$krbase.'last-pages-coive-note.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-nocard"><source src="'.$krbase.'no-card-mode.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-description"><source src="'.$krbase.'description.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-proceed"><source src="'.$krbase.'proceed.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-proceed-no-card"><source src="'.$krbase.'proceed-no-card.ogg" type="audio/ogg"></audio>';
      echo '<audio preload="auto" id="bt-oops"><source src="'.$krbase.'oops.ogg" type="audio/ogg"></audio>';
echo "</div>";

//TODO MUST CHECK SUBDOMAIN
echo "<div  id='fp-list-audio' class='hide'>";
      require_once "menuman/resource/php/frontpage/fp-list-audio.php";
echo "</div>";

$currency	= new Hidden("smis_currency", "", get_currency());
echo $currency->getHtml();

$alert_enabled	 = getSettings($db, "smis-alert-enabled",1)*1;
$alert = new Hidden("smis_alert_enabled","smis_alert_enabled",$alert_enabled);
echo $alert	->getHtml();
echo "<div class='noprint smis-alert-modal' id='alert'></div>";
?>
</body>
<html>
