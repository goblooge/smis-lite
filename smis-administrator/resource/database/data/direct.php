<?php 

global $db;
require_once "smis-base/class/DirectAccessManager.php";
$dam = DirectAccessManager::getInstance($db);
//$dam->addDirectAccessSettings(0,"boba/direct/boba_cash.php","boba_cash","pwd1","cash","boba");
$dam->addDirectAccessSettings(0,"smis-administrator/direct/synch_dbname.php","dbsynch",md5("smis-001"),"smis-001","smis-administrator","",0);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/pin_log.php","pinlog",md5("smis-002"),"smis-002","smis-administrator","",0);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/directest.php","dtest",md5("smis-003"),"smis-003","smis-administrator","sapi/directest",0);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/user_login.php","ulogin",md5("smis-004"),"smis-004","smis-administrator","sapi/user/login",0);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/user_detail.php","udetail",md5("smis-005"),"smis-005","smis-administrator","sapi/user/detail",1);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/fast_login.php","ufastlogin",md5("smis-006"),"smis-006","smis-administrator","sapi/fast-login",0);
$dam->addDirectAccessSettings(0,"smis-administrator/direct/mobile_upload.php","umobileupload",md5("smis-010"),"smis-010","smis-administrator","sapi/mobile-upload",1,"json",0,array(),"smis-administrator","upload","fa fa-upload","Mobile Upload","Bearer-protected upload bridge for mobile clients.");
$dam->addDirectAccessSettings(0,"smis-administrator/direct/fetch_service_api.php","ufetchserviceapi",md5("smis-007"),"smis-007","smis-administrator","sapi/fetch-service-api",1,"json",0,array(),"smis-administrator","direct","fa fa-cloud","Fetch Service API","List available app/API services for the authenticated user.");
$dam->addDirectAccessSettings(0,"smis-administrator/direct/user_management.php","uusermanagement",md5("smis-008"),"smis-008","smis-administrator","sapi/user-management",1,"api",1,array(),"smis-administrator","user","fa fa-users","User Management","Manage SMIS administrator users from app service scaffold.");
$dam->addDirectAccessSettings(0,"smis-administrator/direct/direct-api-test.php","uapitest",md5("smis-009"),"smis-009","smis-administrator","sapi/direct-api-test",1,"api",0,array(),"smis-administrator","direct","fa fa-flask","API Test","Dummy AppService response for actuator UI testing.");
$dam->addDirectAccessSettings(0,"smis-administrator/direct/device_bind.php","ubinddevice",md5("smis-011"),"smis-011","smis-administrator","smis-bind-device",0);
