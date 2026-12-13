<?php 

global $db;
require_once "smis-base/class/DirectAccessManager.php";
$dam = DirectAccessManager::getInstance($db);
$dam->addDirectAccessSettings(0,"menuman/direct/onboarding.php","ob","ob","onboarding","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/success_url.php","kstripe","kstripe","kstripe","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/success-test.php","ptest","ptest","ptest","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/device-front.php","device","front","catcher","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/onboardlink.php","o","n","b","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/desk-order.php","o","d","o","menuman");
// Legacy htaccess API routes now funnel through this single direct endpoint:
// api/version -> command=version
// api/fetch, api/data -> command=fetch|data
// api/check -> command=check
// api/order -> command=order
// api/android -> command=android
// api/test -> command=test
// Direct access form: index.php?smis_direct=a&sdp=p&sda=i&command=...
$dam->addDirectAccessSettings(0,"menuman/direct/api.php","a","p","i","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/menuman_print_customer.php","menuman_print_customer","pwd8m","print_customer","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/order_status.php","track_order","goldtrack","order_status","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/pdf-receipt.php","pdf_receipt","goldreceipt","pdf_receipt","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/landing-page.php","landing_page","goldlanding","landing_page","menuman");
$dam->addDirectAccessSettings(0,"menuman/direct/mm-api-category.php","mmcategoryapi",md5("menuman-mm-category-api"),"menuman-mm-category-api","menuman","mm-api/category",0,"api",0,null,"menuman","category","fa fa-folder","Menu Category","Manage Menuman categories from app service scaffold.");



$dam->addDirectAccessSettings(0,"menuman/direct/api-version.php","a","p","iv","menuman","mm-api/version",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-data.php","a","p","iv","menuman","mm-api/fetch",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-fetch.php","a","p","iv","menuman","mm-api/fetch",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-check.php","a","p","iv","menuman","mm-api/check",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-order.php","a","p","iv","menuman","mm-api/order",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-android.php","a","p","iv","menuman","mm-api/android",0,"json");
$dam->addDirectAccessSettings(0,"menuman/direct/api-test.php","a","p","iv","menuman","mm-api/test",0,"json");
