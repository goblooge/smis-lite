<?php
global $db;
global $user;

$current_day = date("Y-m-d");
$current_hour = date("H");
if(intval($current_hour)<7){
    $current_day = date('Y-m-d',strtotime("-1 days"));
}

$query = "SELECT * FROM mm_order WHERE ctime >= '".$current_day." 07:00:00'    ";
if($user->isAdministrator() && isset($_POST['s_subdomain'])){
    $query .= "AND subdomain ='".$_POST['s_subdomain']."' ";
}else if($user->getPatron()=="Restaurant Owner"){            
    $query .= "AND subdomain ='".getSession("kr-subdomain-login")."' "; 
}
$query .=" AND status = '' ORDER BY id ASC";
$list = $db->get_result($query);
$total = count($list);
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);

$result = array("total"=>$total,"vers"=>$cs->vers);

$res = ResponsePackage::getInstance();
$res->setContent($result);
echo $res->echoJSON();