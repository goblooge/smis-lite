<?php 
global $db;
if($VIRTUAL_PATH!="" && $VIRTUAL_PATH!="index.php"){
    header("location:".get_base_url());
    return;
}



if (! $authorize || is_direct()) {
    if(is_direct()){
        require_once 'smis-base/php/smis-function.php';
        require_once 'smis-base/php/smis-init-variable.php';
        require_once "smis-base/php/smis-php-ini.php";
        
        $cache_version 					= getSettings($db, "smis-cache-version", "");
        if($cache_version=="-1"){
            $cache_version = date("Ymdhisu");
        }
        $cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
        setSession('smis-cache-version',$cache_version);          
        date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
        require_once "smis-base/php/smis-direct.php";
    }else{
        require_once 'smis-base/php/smis-function.php';
        require_once 'smis-base/php/smis-init-variable.php';
        require_once "smis-base/php/smis-php-ini.php";
        //$dbconnector = new DBConnector ( SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD );
        //$result 	 = $dbconnector->connect ();
        $enable_frnt = getSettings($db,"smis-frontpage-enabled","0");
        $override = getSettings($db,"smis-frontpage-override","0");
        $landpage 	 = getSettings($db,"smis-frontpage-landing","0");
        date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
        
        if($enable_frnt=="1" && $landpage!=""){
            /**front page enabled */
            $cache_version 					= getSettings($db, "smis-cache-version", "");
            if($cache_version=="-1"){
                $cache_version = date("Ymdhisu");
            }
            $cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
            setSession("smis-cache-version",$cache_version);
            if($ajax) {
                if(isset($_POST['body-loader'])){
                    require_once 'smis-base/php/smis-body.php';
                }else{
                    require_once $landpage.'/index.php';
                }					
            } else {
                if($override=="1" && !is_force_loginpage()){
                    $landpage	= getSettings($db,"smis-frontpage-landing","0");
                    require_once $landpage."/frontpage.php";
                }else{
                    /**this function used to determine weather need to update all resource */
                    require_once 'smis-base/php/smis-index.php';
                }
            }
        }else{
            /**front page disabled */
            if($ajax) {
                if(isset($_POST['body-loader']) || $enable_frnt=="2"){
                    require_once 'smis-base/php/smis-body.php';
                }else{
                    require_once 'smis-base/php/smis-login-out.php';
                }
            } else {
                require_once 'smis-base/php/smis-login-out-reload.php';
                require_once 'smis-base/php/smis-function.php';
                require_once 'smis-base/php/smis-index.php';
            }
        }
    }
    require_once 'smis-base/php/smis-end-process.php';
} else {
    //$dbconnector = new DBConnector ( SMIS_SERVER, SMIS_DATABASE, SMIS_USERNAME, SMIS_PASSWORD );
    //$result 	 = $dbconnector->connect ();
    require_once 'smis-base/php/smis-function.php';
    require_once 'smis-base/php/smis-init-variable.php';
    require_once "smis-base/php/smis-php-ini.php";

    /**this function used to determine weather need to update all resource */
    $cache_version 					= getSettings($db, "smis-cache-version", "");
    if($cache_version=="-1"){
        $cache_version = date("Ymdhisu");
    }
    $cache_version 					= $cache_version==""?"":"?no-cache=".$cache_version;
    setSession('smis-cache-version',$cache_version);
    date_default_timezone_set (getSettings ( $db, "smis_autonomous_timezone", "Asia/Jakarta") );
         
    if (! isset ( $_POST ['page'] )){
        /* then ready show the default home page*/
        require_once 'smis-base/php/smis-base.php';               
    }
    if(isset($_POST['body-loader'])){
        require_once 'smis-base/php/smis-body.php';
    }else if (isset ( $_POST ['download_token'] ) || $ajax) {
        ob_start ();
        if(getSettings($db, "smis-debuggable-mode","0")=="1"){
            show_error();
        }
        require_once (loadPage ());
        $result = ob_get_clean ();
        if ($CHANGE_COOKIE && ! isset ( $_POST ['smis_help'] )) {
            changeCookie ();
        }
        echo $result;
    } else{
        require_once 'smis-base/php/smis-index.php';
    }
    require_once 'smis-base/php/smis-end-process.php';
}