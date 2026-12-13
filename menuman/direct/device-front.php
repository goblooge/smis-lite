<?php 
global $db;
$np = $_GET['serial'];
$serial = str_replace("device","",$np);
$v_apk = isset($_GET['v_apk'])?$_GET['v_apk']:"0";
if(trim($serial)==""){
    echo "<div style='text-align:center;'><img style='margin:0 auto; max-width:100px; height:auto;' src='".get_base_url()."/menuman/resource/image/icon-192x192.png' /></div>";
    //silent is golden
    return;
}


$mm_device = new DBTable($db,"mm_device");
$resto = $mm_device->select(array("serial"=>$db->escaped_string($serial)));
if($resto==null || $resto->restaurant==""){
    if($resto==null){
        $new = array("serial"=>$serial);
        $mm_device->insert($new);    
    }
    echo "<h1 style='text-align:center;'>Megapos</h1>";
    echo "<div onclick='reload_this()' style='text-align:center;'><img style='margin:0 auto; max-width:100px; height:auto;' src='".get_base_url()."/menuman/resource/image/icon-192x192.png' /></div>";
    echo "<h5  style='text-align:center;'>This device was not registered yet, please contact us to register with your restaurant.</h5>";
    echo "<h5 style='text-align:center;'>Device Serial is </h5>";
    echo "<h3 style='text-align:center;'>".$serial."</h3>";
    echo "<h3 style='text-align:center;' >Device dimension : <span id='dimens'></span></h3>";
    echo addJS("smis-base/js/smis-base-android.js",false);
    echo addJS("menuman/resource/js/dimens.js",false);
    return;
}

if($resto->frontend==1){
    setSession("kr-subdomain",$resto->restaurant);
    setSession("kr-device-serial",$serial);
    unset($_GET);
    $_GET["smis-frontpage"]=1;
    require "index.php";
}else{
    unset($_GET);
    $_GET["smis-frontpage"]=0;
    setSession("kr-device-serial",$serial);
    
    $dbowenr = new DBTable($db,"mm_owner");
    $owner = $dbowenr->select(array("subdomain"=>$resto->restaurant));

    $dbuser = new DBTable($db,"smis_adm_user");
    $user_row = $dbuser->select(array("username"=>$owner->username));

    global $user;
    $user = new User();
	$user->loadUser($user_row->id);
	$user->login(1);
    setSession("kr-subdomain-login",$resto->restaurant);
    setSession("kr-printer-name",$resto->printername);
    setSession("kr-printer-size",$resto->printsize);
    setSession("kr-apk-version",$v_apk);
    require "index.php";
}