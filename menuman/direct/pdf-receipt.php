<?php

global $db;

require_once "menuman/function/order_status_helper.php";

function menuman_direct_receipt_base_url()
{
    $base = get_base_url();
    if (substr($base, -1) !== "/") {
        $base .= "/";
    }
    return $base;
}

function menuman_direct_receipt_money($amount)
{
    return ArrayAdapter::format("money", doubleval($amount));
}

function menuman_direct_receipt_fetch_order($db, $id_order)
{
    $id_order = trim((string)$id_order);
    if ($id_order === "") {
        return null;
    }

    $safe = addslashes($id_order);
    return $db->get_row(
        "SELECT mo.*, ms.status_name, ms.is_finish
         FROM mm_order mo
         LEFT JOIN mm_status ms ON ms.id = mo.status_id AND ms.prop!='del'
         WHERE mo.prop!='del'
           AND (mo.id='" . $safe . "' OR mo.number='" . $safe . "')
         ORDER BY mo.id DESC
         LIMIT 1"
    );
}

function menuman_direct_receipt_fetch_items($db, $orderId)
{
    return $db->get_result(
        "SELECT * FROM mm_order_detail
         WHERE order_id='" . intval($orderId) . "' AND prop!='del'
         ORDER BY id ASC"
    );
}

function menuman_direct_receipt_payment_label($order)
{
    $paywith = strtolower(trim((string)$order->paywith));
    $map = array(
        "bill acceptor" => "Kiosk Machine",
        "credit card" => "Clover / Credit Card",
        "clover" => "Clover / Credit Card",
        "stripe" => "Kiosk Stripe",
        "qr code" => "QR Code",
        "pay at cashier" => "Pay at Cashier",
        "sms" => "SMS Payment Link",
    );
    if (isset($map[$paywith])) {
        return $map[$paywith];
    }
    if ($paywith === "") {
        return "Unknown";
    }
    return ucwords($paywith);
}

function menuman_direct_receipt_status_name($db, $order)
{
    $status = menuman_resolve_order_status($db, intval($order->status_id), isset($order->status_name) ? $order->status_name : $order->status);
    if ($status != null) {
        return $status->status_name;
    }
    return menuman_get_order_status_name($order);
}

function menuman_direct_receipt_html($db, $order, $items)
{
    $statusName = menuman_direct_receipt_status_name($db, $order);
    $paymentLabel = menuman_direct_receipt_payment_label($order);
    $serviceLabel = trim((string)$order->service) !== "" ? ucwords(trim((string)$order->service)) : "Collection";

    $html = "<div class='mr-card'>";
    $html .= "<div class='mr-hero'>";
    $html .= "<div><div class='mr-label'>Order ID</div><div class='mr-value-big'>#" . intval($order->id) . "</div></div>";
    $html .= "<div><div class='mr-label'>Receipt No.</div><div class='mr-value-big'>#" . intval($order->number) . "</div></div>";
    $html .= "</div>";

    $html .= "<div class='mr-grid'>";
    $html .= "<div class='mr-box'><div class='mr-label'>Status</div><div class='mr-value'>" . htmlspecialchars($statusName) . "</div></div>";
    $html .= "<div class='mr-box'><div class='mr-label'>Payment</div><div class='mr-value'>" . htmlspecialchars($paymentLabel) . "</div></div>";
    $html .= "<div class='mr-box'><div class='mr-label'>Type</div><div class='mr-value'>" . htmlspecialchars($serviceLabel) . "</div></div>";
    $html .= "<div class='mr-box'><div class='mr-label'>Ordered At</div><div class='mr-value'>" . ArrayAdapter::format("date d F Y H:i", $order->ctime) . "</div></div>";
    $html .= "<div class='mr-box'><div class='mr-label'>Customer</div><div class='mr-value'>" . htmlspecialchars(trim((string)$order->name) !== "" ? $order->name : "No Name") . "</div></div>";
    $html .= "<div class='mr-box'><div class='mr-label'>Phone</div><div class='mr-value'>" . htmlspecialchars(trim((string)$order->phone) !== "" ? $order->phone : "-") . "</div></div>";
    if (trim((string)$order->desk) !== "") {
        $html .= "<div class='mr-box'><div class='mr-label'>Desk</div><div class='mr-value'>" . htmlspecialchars($order->desk) . "</div></div>";
    }
    if (trim((string)$order->delivery) !== "") {
        $html .= "<div class='mr-box'><div class='mr-label'>Schedule</div><div class='mr-value'>" . htmlspecialchars($order->delivery) . "</div></div>";
    }
    $html .= "</div>";

    $html .= "<div class='mr-items'><div class='mr-section-title'>Items</div>";
    foreach ($items as $item) {
        $html .= "<div class='mr-item'>";
        $html .= "<div class='mr-item-top'><div class='mr-item-name'>" . htmlspecialchars(trim((string)$item->item_base_name) !== "" ? $item->item_base_name : $item->item_name) . "</div><div class='mr-item-total'>" . menuman_direct_receipt_money($item->item_total) . "</div></div>";
        $html .= "<div class='mr-item-meta'>Qty: " . intval($item->item_qty) . " &nbsp;•&nbsp; Price: " . menuman_direct_receipt_money($item->item_price) . "</div>";
        if (trim((string)$item->item_variant) !== "") {
            $html .= "<div class='mr-item-note'><span>Variant</span>" . htmlspecialchars($item->item_variant) . "</div>";
        }
        if (trim((string)$item->item_modifier) !== "") {
            $modifierText = "";
            $decoded = json_decode($item->item_modifier, true);
            if (is_array($decoded) && !empty($decoded)) {
                $mods = array();
                foreach ($decoded as $mod) {
                    if (!isset($mod["name"])) {
                        continue;
                    }
                    $mods[] = htmlspecialchars($mod["name"]) . (isset($mod["modqty"]) ? " x" . intval($mod["modqty"]) : "");
                }
                $modifierText = implode(", ", $mods);
            } else {
                $modifierText = htmlspecialchars($item->item_modifier);
            }
            if ($modifierText !== "") {
                $html .= "<div class='mr-item-note'><span>Modifier</span>" . $modifierText . "</div>";
            }
        }
        if (trim((string)$item->note) !== "") {
            $html .= "<div class='mr-item-note'><span>Note</span>" . nl2br(htmlspecialchars($item->note)) . "</div>";
        }
        $html .= "</div>";
    }
    $html .= "</div>";

    $grandTotal = doubleval($order->total) + doubleval($order->additional_cost);
    $html .= "<div class='mr-total-row'><span>Total</span><strong>" . menuman_direct_receipt_money($grandTotal) . "</strong></div>";
    $html .= "</div>";

    return $html;
}

function menuman_direct_receipt_pdf_html($db, $order, $items)
{
    $statusName = menuman_direct_receipt_status_name($db, $order);
    $paymentLabel = menuman_direct_receipt_payment_label($order);
    $serviceLabel = trim((string)$order->service) !== "" ? ucwords(trim((string)$order->service)) : "Collection";
    $grandTotal = doubleval($order->total) + doubleval($order->additional_cost);

    $html = "<div id='receipt_print'>";
    $html .= "<h2 style='text-align:center;margin:0;'>Receipt</h2>";
    $html .= "<h4 style='text-align:center;margin:0 0 10px 0;'>Order #" . intval($order->id) . " / #" . intval($order->number) . "</h4>";
    $html .= "<table width='100%' cellpadding='2' cellspacing='0'>";
    $html .= "<tr><td>Status</td><td align='right'>" . htmlspecialchars($statusName) . "</td></tr>";
    $html .= "<tr><td>Payment</td><td align='right'>" . htmlspecialchars($paymentLabel) . "</td></tr>";
    $html .= "<tr><td>Type</td><td align='right'>" . htmlspecialchars($serviceLabel) . "</td></tr>";
    $html .= "<tr><td>Time</td><td align='right'>" . ArrayAdapter::format("date d/m/Y H:i", $order->ctime) . "</td></tr>";
    $html .= "<tr><td>Name</td><td align='right'>" . htmlspecialchars(trim((string)$order->name) !== "" ? $order->name : "No Name") . "</td></tr>";
    if (trim((string)$order->desk) !== "") {
        $html .= "<tr><td>Desk</td><td align='right'>" . htmlspecialchars($order->desk) . "</td></tr>";
    }
    $html .= "</table>";
    $html .= "<hr>";
    foreach ($items as $item) {
        $html .= "<div style='margin-bottom:8px;'>";
        $html .= "<div><strong>" . htmlspecialchars(trim((string)$item->item_base_name) !== "" ? $item->item_base_name : $item->item_name) . "</strong></div>";
        $html .= "<div>Qty: " . intval($item->item_qty) . " &nbsp;&nbsp; Price: " . menuman_direct_receipt_money($item->item_price) . "</div>";
        $html .= "<div align='right'><strong>" . menuman_direct_receipt_money($item->item_total) . "</strong></div>";
        if (trim((string)$item->item_variant) !== "") {
            $html .= "<div><em>Variant: " . htmlspecialchars($item->item_variant) . "</em></div>";
        }
        if (trim((string)$item->note) !== "") {
            $html .= "<div>Note: " . htmlspecialchars($item->note) . "</div>";
        }
        $html .= "</div>";
    }
    $html .= "<hr>";
    $html .= "<table width='100%'><tr><td><strong>Total</strong></td><td align='right'><strong>" . menuman_direct_receipt_money($grandTotal) . "</strong></td></tr></table>";
    $html .= "</div>";

    return $html;
}

function menuman_direct_receipt_download_pdf($db, $order, $items)
{
    require_once "smis-libs-out/mpdf-7.1.0/vendor/autoload.php";
    $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => [80, 220]]);
    $stylesheet = file_get_contents("menuman/resource/css/success-test.css");
    $mpdf->WriteHTML($stylesheet, 1);
    $mpdf->WriteHTML("<html><body>" . menuman_direct_receipt_pdf_html($db, $order, $items) . "</body></html>");
    $filename = "order-receipt-" . intval($order->id) . ".pdf";
    $mpdf->Output($filename, "D");
    exit;
}

function menuman_direct_receipt_page($db, $order = null, $items = array(), $message = "")
{
    $baseUrl = menuman_direct_receipt_base_url();
    $safeId = isset($_GET["id_order"]) ? htmlspecialchars($_GET["id_order"]) : "";
    $trackUrl = $baseUrl . "index.php?smis_direct=track_order&sdp=goldtrack&sda=order_status";
    $landingUrl = $baseUrl . "index.php?smis_direct=landing_page&sdp=goldlanding&sda=landing_page";

    echo "<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Order Receipt</title>
    <style>
        :root{--mr-black:#0e0c09;--mr-panel:#17130f;--mr-panel-2:#221b13;--mr-gold:#e0b64a;--mr-gold-bright:#f8de81;--mr-text:#fbf3df;--mr-muted:#cdb98c;--mr-line:rgba(248,222,129,.24);}
        *{box-sizing:border-box}
        body{margin:0;font-family:Arial,Helvetica,sans-serif;background:radial-gradient(circle at top right, rgba(224,182,74,.16), transparent 28%),linear-gradient(180deg,#120f0b 0%,#080706 100%);color:var(--mr-text);min-height:100vh;}
        .mr-shell{width:min(980px,calc(100vw - 32px));margin:26px auto;padding:24px;background:linear-gradient(180deg,rgba(23,19,15,.96),rgba(14,12,9,.99));border:1px solid var(--mr-line);border-radius:26px;box-shadow:0 24px 70px rgba(0,0,0,.46);}
        .mr-top{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:24px;border-bottom:1px solid var(--mr-line);padding-bottom:18px;}
        .mr-brand{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:var(--mr-gold-bright);margin-bottom:8px}
        .mr-title{font-size:38px;line-height:1.05;margin:0;color:#fff7e5}
        .mr-sub{margin-top:10px;color:var(--mr-muted);font-size:15px}
        .mr-search{display:grid;grid-template-columns:1fr auto;gap:12px;margin-bottom:22px}
        .mr-search input{height:56px;border:none;border-radius:16px;padding:0 18px;background:linear-gradient(180deg,var(--mr-gold-bright),var(--mr-gold));color:#17130d;font-size:18px;font-weight:bold}
        .mr-button{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-height:56px;padding:0 22px;border:none;border-radius:16px;background:linear-gradient(180deg,var(--mr-gold-bright),var(--mr-gold));color:#18130c;text-decoration:none;font-weight:bold;cursor:pointer;box-shadow:0 10px 24px rgba(224,182,74,.22)}
        .mr-card{display:flex;flex-direction:column;gap:18px}
        .mr-hero{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .mr-box,.mr-hero > div,.mr-items{background:linear-gradient(180deg,rgba(34,27,19,.96),rgba(18,15,10,.98));border:1px solid var(--mr-line);border-radius:20px;padding:18px;box-shadow:0 14px 28px rgba(0,0,0,.22)}
        .mr-label{font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:var(--mr-muted);margin-bottom:8px}
        .mr-value-big{font-size:34px;font-weight:bold;color:var(--mr-gold-bright)}
        .mr-value{font-size:18px;color:#fff7e5}
        .mr-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .mr-section-title{font-size:24px;color:#fff6df;margin-bottom:12px}
        .mr-item{padding:14px 0;border-top:1px solid rgba(248,222,129,.12)}
        .mr-item:first-child{border-top:none;padding-top:0}
        .mr-item-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
        .mr-item-name{font-size:20px;font-weight:bold;color:#fff8e8}
        .mr-item-total{font-size:20px;font-weight:bold;color:var(--mr-gold-bright)}
        .mr-item-meta{margin-top:6px;color:var(--mr-muted);font-size:14px}
        .mr-item-note{margin-top:8px;color:#f4ead0;line-height:1.5}
        .mr-item-note span{display:block;color:var(--mr-gold-bright);font-size:12px;letter-spacing:1px;text-transform:uppercase;margin-bottom:2px}
        .mr-total-row{display:flex;justify-content:space-between;align-items:center;padding:18px 4px 0;font-size:22px;border-top:1px solid var(--mr-line)}
        .mr-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:8px}
        .mr-note{margin-bottom:18px;padding:16px 18px;border-radius:18px;background:rgba(224,182,74,.1);border:1px solid rgba(224,182,74,.18);color:#f8eed4}
        @media screen and (max-width: 760px){
            .mr-shell{width:min(100vw - 18px, 100%);padding:18px}
            .mr-top,.mr-hero,.mr-grid{grid-template-columns:1fr;display:grid}
            .mr-title{font-size:30px}
            .mr-search{grid-template-columns:1fr}
            .mr-actions{flex-direction:column}
            .mr-button{width:100%}
        }
    </style>
</head>
<body>
    <div class='mr-shell'>
        <div class='mr-top'>
            <div>
                <div class='mr-brand'>Order Receipt</div>
                <h1 class='mr-title'>Receipt & Status</h1>
                <div class='mr-sub'>View your order detail, receipt summary, and current order progress.</div>
            </div>
        </div>";

    if ($message !== "") {
        echo "<div class='mr-note'>" . htmlspecialchars($message) . "</div>";
    }

    echo "<form method='get' action='index.php' class='mr-search'>
        <input type='hidden' name='smis_direct' value='pdf_receipt'>
        <input type='hidden' name='sdp' value='goldreceipt'>
        <input type='hidden' name='sda' value='pdf_receipt'>
        <input type='text' name='id_order' value='" . $safeId . "' placeholder='Enter order id or receipt number'>
        <button type='submit' class='mr-button'>Find Receipt</button>
    </form>";

    if ($order == null) {
        echo "<div class='mr-box'><div class='mr-value'>Enter your order id above to view your receipt and order status.</div></div>";
    } else {
        $downloadUrl = "index.php?smis_direct=pdf_receipt&sdp=goldreceipt&sda=pdf_receipt&id_order=" . urlencode($order->id) . "&download=1";
        echo menuman_direct_receipt_html($db, $order, $items);
        echo "<div class='mr-actions'>
            <a class='mr-button' href='" . htmlspecialchars($downloadUrl) . "'>Download PDF</a>
            <a class='mr-button' href='" . htmlspecialchars($trackUrl . "&id_order=" . urlencode($order->id)) . "'>Track Progress</a>
            <a class='mr-button' href='" . htmlspecialchars($landingUrl) . "'>Customer Home</a>
        </div>";
    }

    echo "</div></body></html>";
}

$id_order = "";
if (isset($_GET["id_order"])) {
    $id_order = trim((string)$_GET["id_order"]);
} else if (isset($_GET["order_id"])) {
    $id_order = trim((string)$_GET["order_id"]);
} else if (isset($_GET["order-id"])) {
    $id_order = trim((string)$_GET["order-id"]);
}
$download = isset($_GET["download"]) ? intval($_GET["download"]) : 0;
$order = null;
$items = array();
$message = "";

if ($id_order !== "") {
    $order = menuman_direct_receipt_fetch_order($db, $id_order);
    if ($order != null) {
        $items = menuman_direct_receipt_fetch_items($db, intval($order->id));
        if ($download === 1) {
            menuman_direct_receipt_download_pdf($db, $order, $items);
        }
    } else {
        $message = "Order not found. Please check the order id and try again.";
    }
}

menuman_direct_receipt_page($db, $order, $items, $message);
