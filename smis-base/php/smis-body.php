<?php 
global $installed;
global $authorize;
global $db;
echo addJS("base/js/smis-base-invoker.js");
echo addCSS("base/css/smis-event-sidebar.css");
echo addJS("base/js/smis-base-event-pooler.js");
echo addJS("base/js/smis-base-ws.js");
echo addJS("base/js/smis-websocket.js");
echo addJS("base/js/smis-base.js");
echo addJS("base/js/smis-base-neutralino.js");
echo addJS("base/js/smis-load-dispatcher.js");
require_once 'smis-base/php/smis-loading.php';
echo "<div id='printing_area' class='row-fluid'></div>";
echo '<div id="non_printing_area" class="smis"   >';
    $is_force_lp = function_exists("is_force_loginpage") ? is_force_loginpage() : false;
    $is_frontpage_view = (!$authorize && function_exists("getSettings") && !$is_force_lp && !isset($_GET['pass-reset']) && getSettings($db, "smis-frontpage-enabled", "0") == "1");
    $hidden_auth = new Hidden("smis-is-authorized", "", $authorize ? "1" : "0");
    $hidden_fp = new Hidden("smis-is-frontpage", "", $is_frontpage_view ? "1" : "0");
    echo $hidden_auth->getHtml();
    echo $hidden_fp->getHtml();

    if(!$installed){
        /** var $installed defined in index.php if not install then prepare instalation */
        require_once 'smis-base/php/smis-install-prepare.php';
    }else if(!$authorize){
        if(isset($_GET['pass-reset'])){
            /** var $authorize defined in index.php if not authorized then going to login-page*/
            /**if smis-frontpage=1 and this active then login page will be hidden */
            require_once 'smis-base/php/smis-password-resetor.php';        
        }else if(getSettings($db,"smis-frontpage-hide-loginpage","0")=="1" && getSettings($db,"smis-frontpage-enabled","0")=="1" && (!isset($_GET['smis-frontpage']) || $_GET['smis-frontpage']==1) ){
            /**do empty */
        }else if(!isset($_GET['smis-frontpage']) || $_GET['smis-frontpage']==0 || getSettings($db,"smis-frontpage-hide-loginpage","0")=="0"){
            /** var $authorize defined in index.php if not authorized then going to login-page*/
            /**if smis-frontpage=1 and this active then login page will be hidden */
            require_once 'smis-base/php/smis-login-page.php';        
        }
        $dbtable = new DBTable($db,"smis_adm_external_resource");
        $dbtable ->addCustomKriteria(" on_user "," LIKE '%logout%' ");
        $dbtable ->addCustomKriteria(" active "," = 1 ");
        $dbtable ->setOrder("position ASC ",true);
        $dbtable ->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable ->setShowAll(true);
        $logout =  $dbtable ->view("","0");
        $list   = $logout['data'];
        foreach($list as $x){
            if($x['type']=="css"){
                echo addCSSExternal($x['resource'],false);
            }else if($x['type']=="js"){
                echo addJSExternal($x['resource'],false);
            }else{
                echo $x['scripted'];
            }
        }
    }else if($authorize && getSettings($db, "smis_maintenance_mode", "0")=="1" && !$user->isAdministrator() ){
        /** if this is maintenance state and not admin that login then state to maintenance server */
        require_once 'smis-base/php/smis-maintenance.php';
    }else{
        $dbtable = new DBTable($db,"smis_adm_external_resource");
        $dbtable ->addCustomKriteria(" on_user "," LIKE '%login%' ");
        $dbtable ->addCustomKriteria(" active "," = 1 ");
        $dbtable ->setOrder("position ASC ",true);
        $dbtable ->setFetchMethode(DBTable::$ARRAY_FETCH);
        $dbtable ->setShowAll(true);
        $logout =  $dbtable ->view("","0");
        $list   = $logout['data'];
        foreach($list as $x){
            if($x['type']=="css"){
                echo addCSSExternal($x['resource'],false);
            }else if($x['type']=="js"){
                echo addJSExternal($x['resource'],false);
            }else{
                echo $x['scripted'];
            }
        }

        /**normal condition */
        if(getSettings($db, "smis-enable-realtime", "0")=="1"){
            $timeout_realtime	= getSettings($db, "smis-realtime", "30000");
            $wss_enabled = getSettings($db, "smis-web-ws-enable", "0") == "1" && trim((string) getSettings($db, "smis-web-ws-url", "")) != "";
            if($timeout_realtime == "1000" && !$wss_enabled){
                $timeout_realtime = "30000"; // Minimum non-WSS interval is 30 seconds
            }
            $code				= new Hidden("realtime_init_time", "", $timeout_realtime);
            echo $code->getHtml();
            echo addJS("base/js/smis-base-realtime.js");
        }
        
        $slack	= new Hidden("slack_enable_mode", "", getSettings($db, "slack_enable", "0"));
        echo $slack->getHtml();

        
        $max_timeout	 = getSettings($db, "smis-max-timout-ajax-request", -1)*1;
        if($max_timeout<5000 && $max_timeout!=-1){
            $max_timeout = -1;
        }
        $max_time		= new Hidden("smis_post_max_timeout","smis_post_max_timeout",$max_timeout);
        echo $max_time	->getHtml();
        
        $alert_enabled	 = getSettings($db, "smis-alert-enabled",1)*1;
        
        $alert		= new Hidden("smis_alert_enabled","smis_alert_enabled",$alert_enabled);
        echo $alert	->getHtml();
        
        $debug_enabled	 = getSettings($db, "smis-debuggable-mode",1)*1;
        $debug		= new Hidden("smis_debug_enabled","smis_debug_enabled",$debug_enabled);
        echo $debug	->getHtml();
        
        echo '<div id="navigator" class="noprint">';
            require_once 'smis-base/php/smis-index-navigator.php';
        echo '</div>';
        echo '<div id="smis_window" >';
            echo '<div class="i_container">';		
                if($user!=null && $user->getSettingsNavigatorMode()!="nomenu" && (getUserDevice()=="phone" || $user->getSettingsNavigatorMode()=="sidebar" || $user->getSettingsNavigatorMode()=="compact") ){ 
                    echo '<div id="smis-menu" class="smis_sidebar '.getUserDevice().' xxx  ">';
                        require_once 'smis-base/php/smis-sidebar.php';
                    echo '</div>';
                    if($user->getSettingsNavigatorMode()=="compact"){
                        echo addCSS("base/css/smis-base-menu-compact.css");
                        echo addJS("base/js/smis-base-menu-compact.js");
                        //echo $user->getSettingsNavigatorMode();
                        
                    }    
                }else if($user!=null && $user->getSettingsNavigatorMode()=="bottom"){
                    echo '<div id="smis-menu" class="smis_bottom smis_sidebar" style="display: none;">';
                        require_once 'smis-base/php/smis-sidebar.php';
                    echo '</div>';
                }else if($user!=null && $user->getSettingsNavigatorMode()=="nomenu"){
                    
                }
                echo '<div class="smis_content">';
                    require_once 'smis-base/php/smis-window-wrapper.php';
                echo '</div>'; 
            echo '</div>';
        echo '</div>';
    
        /**mobile exceptional button */
        if(getUserDevice()=="phone"){
            echo "<div id='float-menu' onClick='sidebar()'><i class='fa fa-bars'></i></div>";
            echo '<div id="minibutton-container">
                    <a class="close" onclick="$(this).parent().removeClass(\'show\');" ><i class="fa fa-times-circle fa-lg"></i></a>
                    <div id="minibutton"></div>
                </div>';
        }

    }
echo "</div>";

if($installed){
    if(getSettings($db, "smis_autonomous_sound", "0")=="1"){
        echo "<audio id='smis_sound_source' src='".getSound()."' preload='auto'></audio>";
    }
    $wsurl = "";
    if(getSettings($db,"smis-local-ws-enable","0")=="1"){
        $wsurl = getSettings($db,"smis-local-ws-url","");
    }
    //TODO adding local ws system
    echo "<input  type='hidden' id='smis-local-ws-url' value='".$wsurl."'>";

    $webwsurl = "";
    if(getSettings($db,"smis-web-ws-enable","0")=="1"){
        $webwsurl = getSettings($db,"smis-web-ws-url","");
    }
    echo "<input  type='hidden' id='smis-web-ws-url' value='".$webwsurl."'>";
    $ws_session_id = session_id();
    $ws_username = ($user != null && method_exists($user, 'getUsername')) ? $user->getUsername() : '';
    echo "<input  type='hidden' id='smis-ws-session-id' value='".htmlspecialchars($ws_session_id, ENT_QUOTES, "UTF-8")."'>";
    echo "<input  type='hidden' id='smis-ws-username' value='".htmlspecialchars($ws_username, ENT_QUOTES, "UTF-8")."'>";
}
echo "<div id	='smis_index_modal'>";
    require_once 'smis-base/php/smis-index-modal.php';
echo "</div>";
$base_url = "";
if(defined('SMIS_BASE_URL')){
    $base_url = SMIS_BASE_URL;
}
$hidden = new Hidden("smis-base-url","",$base_url);
echo $hidden->getHtml();

echo "<div class='noprint smis-alert-modal' id='alert'></div>";

if(!$authorize && function_exists("getSettings") && !is_force_loginpage() && !isset($_GET['pass-reset'])){
    $enable_frnt = getSettings($db,"smis-frontpage-enabled","0");
    $landpage	= getSettings($db,"smis-frontpage-landing","");
    if($enable_frnt=="1" && $landpage!="" && file_exists($landpage."/frontpage.php")){
        echo "<div id='frontpage' class='frontpage noprint'>";
            if(!isset($_GET['smis-land'])){
                require_once $landpage."/frontpage.php";
            }else{
                require_once $_GET['smis-land']."/frontpage.php";
            }
        echo "<div>";
    }	
}
$cls = new Button("","","Clear Pad");
$cls ->addClass("btn-primary");
$cls ->setIcon("fa fa-broom");
$cls ->setIsButton(BUtton::$ICONIC_TEXT);
$cls ->setAction("clear_log_pad();");

$clsd = new Button("","","Close Pad");
$clsd ->addClass("btn-danger");
$clsd ->setIcon("fa fa-eye-slash");
$clsd ->setIsButton(BUtton::$ICONIC_TEXT);
$clsd ->setAction("log_area_switch();");

echo "<div id='log_area' >".$cls->getHtml()." ".$clsd->getHtml()."</br>
            <div class='row-fluid'>
                <div class='span6'> <h3>Error Log</h3>   <pre class='well' id='error_pad'></pre> </div>
                <div class='span6'> <h3>Console Log</h3> <pre class='well' id='log_pad'></pre> </div>
            </div>
        </div>";