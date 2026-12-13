<?php
global $db;

$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
if ($cs != null) {
    setSession("kr-subdomain-login", $cs->subdomain);
    setSession("kr-subdomain-login-id", $cs->id);
} else {
    echo "Please Make Merchant First and Set it as Single Mode";
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (
    isset($_POST['command']) ||
    isset($_POST['number']) ||
    isset($_POST['max']) ||
    isset($_POST['kriteria']) ||
    isset($_POST['sorter']) ||
    isset($_POST['filter'])
)) {
    require_once "menuman/resource/php/order/order_progress.php";
    return;
}

if (getUserDevice() == "phone") {
    require_once "menuman/resource/php/order/order_progress.php";
} else {
    require_once "menuman/resource/php/order/order_progress.php";
}
