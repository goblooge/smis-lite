<?php 
global $VIRTUAL_PATH;



if(strpos($VIRTUAL_PATH,"payment/")!==false){
    if(strpos($VIRTUAL_PATH,"payment/success")!==false){
        require_once "menuman/direct/stripe-success.php";
    } 
    if(strpos($VIRTUAL_PATH,"payment/cancel")!==false){
        require_once "menuman/direct/stripe-cancel.php";
    } 
    return;
}

if(strpos($VIRTUAL_PATH,"api/")!==false){
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Headers: *");
    header("Access-Control-Allow-Methods: PUT, GET, POST, DELETE, OPTIONS");
    header('Content-Type: application/json; charset=utf-8');
    if(strpos($VIRTUAL_PATH,"api/version")!==false){
        require_once "menuman/direct/api-version.php";
    }else if(strpos($VIRTUAL_PATH,"api/fetch")!==false){
        require_once "menuman/direct/api-data.php";
    }else if(strpos($VIRTUAL_PATH,"api/data")!==false){
        require_once "menuman/direct/api-data.php";
    }else if(strpos($VIRTUAL_PATH,"api/check")!==false){
        require_once "menuman/direct/api-check.php";
    }else if(strpos($VIRTUAL_PATH,"api/order")!==false){
        require_once "menuman/direct/api-order.php";
    }else if(strpos($VIRTUAL_PATH,"api/android")!==false){
        require_once "menuman/direct/api-android.php";
    }else if(strpos($VIRTUAL_PATH,"api/test")!==false){
        require_once "menuman/direct/api-test.php";
    } 
    return;
}

if($VIRTUAL_PATH=="admin" || $VIRTUAL_PATH=="admin/"){
    $lastChar = substr(get_base_url(), -1);
    if($lastChar=="/"){
        header("location:".get_base_url()."index.php?smis-frontpage=0");
    }else{
        header("location:".get_base_url()."/index.php?smis-frontpage=0");
    }
    return;
}



if($VIRTUAL_PATH=="kitchen" || $VIRTUAL_PATH=="kitchen/"){
    $lastChar = substr(get_base_url(), -1);
    if($lastChar=="/"){
        header("location:".get_base_url()."index.php?smis-frontpage=0");
    }else{
        header("location:".get_base_url()."/index.php?smis-frontpage=0");
    }
    return;
}

if($VIRTUAL_PATH=="onboarding" || $VIRTUAL_PATH=="onboarding/"){
    require_once "menuman/resource/php/frontpage/onboarding.php";
    return;
}

if(strpos($VIRTUAL_PATH,"stripe-onboarding/")!==false){
    // echo "<script>alert('dsfd');</script>";
    $slug = str_replace("stripe-onboarding/","",$VIRTUAL_PATH);

    $dbtable = new DBTable($db,"mm_owner");
    $owner = $dbtable->select(array("subdomain"=>$slug));
    //username
    $dbtable = new DBTable($db,"smis_adm_user");
    $usr = $dbtable->select(array("username"=>$owner->username));

    

    if($usr==null || $owner==null){
        echo "Restaurant Not Found";
        return;
    }

    setSession("stripe-onboarding-user",$owner->subdomain);
    setSession("userid",$usr->id);

    require_once "menuman/direct/stripe_onboarding.php";
    return;
}
if(strpos($VIRTUAL_PATH,"onboard/")!==false){
    $slug = str_replace("onboard/","",$VIRTUAL_PATH);

    $dbtable = new DBTable($db,"mm_owner");
    $owner = $dbtable->select(array("subdomain"=>$slug));
    //username
    $dbtable = new DBTable($db,"smis_adm_user");
    $usr = $dbtable->select(array("username"=>$owner->username));

    

    if($usr==null || $owner==null){
        echo "Restaurant Not Found";
        return;
    }

    setSession("stripe-onboarding-user",$owner->subdomain);
    setSession("userid",$usr->id);

    require_once "menuman/direct/onboarding.php";

    return;
}

if(strpos($VIRTUAL_PATH,"device")!==false){
    $np = str_replace("device/","",$VIRTUAL_PATH);
    $serial = str_replace("device","",$np);
    if(trim($serial)==""){
        echo "<div style='text-align:center;'><img style='margin:0 auto; max-width:100px; height:auto;' src='".get_base_url()."/menuman/resource/image/icon-192x192.png' /></div>";
        //silent is golden
        return;
    }
    
    $mm_device = new DBTable($db,"mm_device");
    $resto = $mm_device->select(array("serial"=>$serial));
    if($resto==null || $resto->restaurant==""){
        if($resto==null){
            $new = array("serial"=>$serial);
            $mm_device->insert($new);    
        }
        echo "<h1 style='text-align:center;'>Megapos</h1>";
        echo "<div style='text-align:center;'><img style='margin:0 auto; max-width:100px; height:auto;' src='".get_base_url()."/menuman/resource/image/icon-192x192.png' /></div>";
        echo "<h5  style='text-align:center;'>This device was not registered yet, please contact us to register with your restaurant.</h5>";
        echo "<h5 style='text-align:center;'>Device Serial is </h5>";
        echo "<h3 style='text-align:center;'>".$serial."</h3>";
        return;
    }

    if($resto->frontend==1){
        setSession("kr-subdomain",$resto->restaurant);
        require_once "menuman/resource/php/frontpage/device-kiosk.php";
    }else{
        require_once "menuman/resource/php/frontpage/device-kitchen.php";
    }
    return;
}


$dbtabel = new DBTable($db,"mm_owner");
$lastChar = substr($VIRTUAL_PATH, -1);
if($lastChar=="/"){
    $VIRTUAL_PATH = str_replace("/","",$VIRTUAL_PATH);
}

$owner = $dbtabel->select(array("subdomain"=>$VIRTUAL_PATH));
if($owner!=null){

    setSession("kr-subdomain",$owner->subdomain);
}
require_once "smis-administrator/htaccess.php";