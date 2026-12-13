<?php
global $db;
require_once "menuman/function/format_desk_code.php";
require_once "smis-libs-out/phpqrcode/qrlib.php";

$desk = new DBTable($db,"mm_desk");
$row = $desk->select($_POST['id']);
if($row==null){
    $response = ResponsePackage::getInstance();
    $response->setWarning(true,"Desk Not Found","The selected desk could not be found.");
    echo $response->getJSON();
    return;
}

$desk_code = format_desk_code($row->desk_number);
$frontpage_url = get_base_url()."index.php?smis-frontpage=0&&desk=".urlencode($desk_code);
$filename = "smis-temp/desk-".$row->subdomain."-".$desk_code.".png";
QRcode::png($frontpage_url, $filename, QR_ECLEVEL_Q, 6, 4);
$image_url = get_base_url().$filename."?v=".time();

$desk_html = "<div style='text-align:center;padding:20px;'>"
            ."<h2 style='margin-bottom:10px;'>".$desk_code."</h2>"
            ."<div style='margin-bottom:15px;'><img src='".$image_url."' style='max-width:320px;width:100%;height:auto;' /></div>"
            ."<div style='margin-bottom:15px;'>".$frontpage_url."</div>"
            ."<div class='btn btn-primary' onclick=\"print_desk_qr('".$image_url."','".$desk_code."')\"><i class='fa fa-print'></i> Print QR</div>"
            ."</div>";

$response = ResponsePackage::getInstance();
$response->setWarning(true,"Desk QR Code",$desk_html,ResponsePackage::$WARNING_NORMAL_MODEL);
echo $response->getJSON();
