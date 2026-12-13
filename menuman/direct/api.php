<?php 
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
//api start and go here, so put it here instead on api-fetch
if($_GET['command']=="version"){
    require_once "menuman/direct/api-version.php"; // is the data need to be updated
}else if($_GET['command']=="fetch"){
    require_once "menuman/direct/api-data.php"; // check is the fetch 
}else if($_GET['command']=="data"){
    require_once "menuman/direct/api-data.php"; // check is the fetch 
}else if($_GET['command']=="order"){ 
    require_once "menuman/direct/api-order.php"; // make order
}else if($_GET['command']=="check"){
    require_once "menuman/direct/api-check.php"; // check payment for qrcode only
}else if($_GET['command']=="android"){
    require_once "menuman/direct/api-android.php"; // check payment for qrcode only
}else if($_GET['command']=="test"){
    require_once "menuman/direct/api-test.php"; // check payment for qrcode only
}