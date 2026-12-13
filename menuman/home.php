<?php 
global $db;
global $user;

if($user->getPatron()=="Restaurant Owner"){
    $dbtb = new DBTable($db,"mm_owner");
    $row = $dbtb->select(array("username"=>$user->getUsername()));


    setSession("kr-subdomain-login",$row->subdomain);    
    setSession("kr-subdomain-login-id",$row->id);
}else if($user->getPatron()=="Restaurant Employee"){
    $dbtb = new DBTable($db,"mm_employee");
    $employee = $dbtb->select(array("username"=>$user->getUsername()));
    
    $dbtb = new DBTable($db,"mm_owner");
    $row = $dbtb->select(array("subdomain"=>$employee->subdomain));
    

    setSession("kr-subdomain-login",$row->subdomain);    
    setSession("kr-subdomain-login-id",$row->id); 
}

if($user->getPatron()=="Restaurant Employee"){
    require_once "menuman/module/phone_order.php";
}else{
    require_once "menuman/module/order.php";
}
echo addJS("smis-base/js/smis-base-conectivity.js",false);
echo addJS("menuman/resource/js/switching.js",false);
echo addCSS("menuman/resource/css/home.css",false);
echo "<div id='no-connectivity'><h2>No Conectivity, We try to get the connection back <br> <i class='fa fa-spin fa-sync-alt'></i> </h2></div> ";

