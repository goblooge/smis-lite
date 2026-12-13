<?php

global $db;

require_once "menuman/function/order_status_helper.php";

function menuman_direct_order_status_money($amount)
{
    return ArrayAdapter::format("money", doubleval($amount));
}

function menuman_direct_order_status_fetch($db, $id_order)
{
    $id_order = trim((string)$id_order);
    if ($id_order === "") {
        return null;
    }

    $safe = addslashes($id_order);
    return $db->get_row(
        "SELECT mo.*, ms.status_name, ms.is_finish, ms.order_number AS status_order_number
         FROM mm_order mo
         LEFT JOIN mm_status ms ON ms.id = mo.status_id AND ms.prop!='del'
         WHERE mo.prop!='del'
           AND (mo.id='" . $safe . "' OR mo.number='" . $safe . "')
         ORDER BY mo.id DESC
         LIMIT 1"
    );
}

function menuman_direct_order_status_direct_params()
{
    $smisDirect = isset($_GET["smis_direct"]) ? trim((string)$_GET["smis_direct"]) : "track_order";
    $sdp = isset($_GET["sdp"]) ? trim((string)$_GET["sdp"]) : "goldtrack";
    $sda = isset($_GET["sda"]) ? trim((string)$_GET["sda"]) : "order_status";

    if ($smisDirect === "") {
        $smisDirect = "track_order";
    }
    if ($sdp === "") {
        $sdp = "goldtrack";
    }
    if ($sda === "") {
        $sda = "order_status";
    }

    return array(
        "smis_direct" => $smisDirect,
        "sdp" => $sdp,
        "sda" => $sda,
    );
}

function menuman_direct_order_status_payment_label($order)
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

function menuman_direct_order_status_timeline($db, $order)
{
    $rows = menuman_get_status_rows($db);
    $currentStatus = menuman_resolve_order_status($db, intval($order->status_id), isset($order->status_name) ? $order->status_name : $order->status);
    $currentOrder = $currentStatus != null ? intval($currentStatus->order_number) : 0;
    $currentId = $currentStatus != null ? intval($currentStatus->id) : 0;

    $html = "<div class='mos-track'>";
    foreach ($rows as $row) {
        $state = "pending";
        if ($currentOrder > 0 && intval($row->order_number) < $currentOrder) {
            $state = "done";
        }
        if ($currentId > 0 && intval($row->id) === $currentId) {
            $state = "current";
        }
        if ($currentOrder > 0 && intval($row->order_number) === $currentOrder && intval($row->id) !== $currentId) {
            $state = "pending";
        }

        $html .= "<div class='mos-step mos-step-" . $state . "'>";
        $html .= "<div class='mos-step-dot'></div>";
        $html .= "<div class='mos-step-text'>";
        $html .= "<div class='mos-step-name'>" . htmlspecialchars($row->status_name) . "</div>";
        if (intval($row->is_finish) === 1) {
            $html .= "<div class='mos-step-note'>Final</div>";
        }
        $html .= "</div>";
        $html .= "</div>";
    }
    $html .= "</div>";

    return $html;
}

function menuman_direct_order_status_items($db, $orderId)
{
    $items = $db->get_result(
        "SELECT * FROM mm_order_detail
         WHERE order_id='" . intval($orderId) . "' AND prop!='del'
         ORDER BY id ASC"
    );

    if (empty($items)) {
        return "<div class='mos-empty'>No items found for this order.</div>";
    }

    $html = "<div class='mos-items'>";
    foreach ($items as $index => $item) {
        $html .= "<div class='mos-item'>";
        $html .= "<div class='mos-item-top'>";
        $html .= "<div class='mos-item-name'>" . htmlspecialchars(trim((string)$item->item_base_name) !== "" ? $item->item_base_name : $item->item_name) . "</div>";
        $html .= "<div class='mos-item-total'>" . menuman_direct_order_status_money($item->item_total) . "</div>";
        $html .= "</div>";

        $meta = array();
        if (trim((string)$item->item_variant) !== "") {
            $meta[] = "Variant: " . htmlspecialchars($item->item_variant);
        }
        $meta[] = "Qty: " . intval($item->item_qty);
        $meta[] = "Price: " . menuman_direct_order_status_money($item->item_price);
        $html .= "<div class='mos-item-meta'>" . implode(" &nbsp;•&nbsp; ", $meta) . "</div>";

        $modifierText = "";
        if (trim((string)$item->item_modifier) !== "") {
            $decoded = json_decode($item->item_modifier, true);
            if (is_array($decoded) && !empty($decoded)) {
                $mods = array();
                foreach ($decoded as $mod) {
                    if (!isset($mod["name"])) {
                        continue;
                    }
                    $mods[] = htmlspecialchars($mod["name"]) . (isset($mod["modqty"]) ? " x" . intval($mod["modqty"]) : "");
                }
                if (!empty($mods)) {
                    $modifierText = implode(", ", $mods);
                }
            } else {
                $modifierText = trim((string)$item->item_modifier);
            }
        }
        if ($modifierText !== "") {
            $html .= "<div class='mos-item-note'><span>Modifier</span>" . $modifierText . "</div>";
        }
        if (trim((string)$item->note) !== "") {
            $html .= "<div class='mos-item-note'><span>Note</span>" . nl2br(htmlspecialchars($item->note)) . "</div>";
        }
        $html .= "</div>";
    }
    $html .= "</div>";
    return $html;
}

function menuman_direct_order_status_page($db, $order = null, $message = "")
{
    $title = "Track Your Order";
    $ownerTitle = getSettings($db, "smis_autonomous_title", "Menu Manager");
    $safeId = isset($_GET["id_order"]) ? htmlspecialchars($_GET["id_order"]) : "";
    $directParams = menuman_direct_order_status_direct_params();
    $actionUrl = htmlspecialchars("index.php");

    echo "<!doctype html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>" . htmlspecialchars($title) . "</title>
    <style>
        :root{
            --mos-black:#222222;
            --mos-panel:#ffffff;
            --mos-panel-2:#f8f8f8;
            --mos-yellow:#ffff00;
            --mos-yellow-soft:#f3f3b0;
            --mos-yellow-deep:#d6d600;
            --mos-text:#222222;
            --mos-muted:#666666;
            --mos-line:rgba(34,34,34,.12);
        }
        *{box-sizing:border-box}
        body{
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:
                radial-gradient(circle at top right, rgba(255,255,0,.2), transparent 28%),
                radial-gradient(circle at bottom left, rgba(34,34,34,.06), transparent 24%),
                linear-gradient(180deg, #ffffff 0%, #f6f6f6 100%);
            color:var(--mos-text);
            min-height:100vh;
        }
        .mos-shell{
            width:min(980px, calc(100vw - 32px));
            margin:28px auto;
            padding:24px;
            background:linear-gradient(180deg, rgba(255,255,255,.98), rgba(248,248,248,.98));
            border:1px solid var(--mos-line);
            border-radius:24px;
            box-shadow:0 20px 60px rgba(0,0,0,.12), 0 0 40px rgba(255,255,0,.08);
        }
        .mos-header{
            display:flex;
            justify-content:space-between;
            gap:16px;
            align-items:flex-start;
            margin-bottom:24px;
            border-bottom:1px solid var(--mos-line);
            padding-bottom:18px;
        }
        .mos-brand{
            font-size:12px;
            letter-spacing:2px;
            text-transform:uppercase;
            color:var(--mos-black);
            margin-bottom:8px;
        }
        .mos-title{
            font-size:36px;
            line-height:1.05;
            margin:0;
            color:var(--mos-black);
        }
        .mos-subtitle{
            margin-top:8px;
            color:var(--mos-muted);
            font-size:15px;
        }
        .mos-chip{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            padding:10px 16px;
            min-width:160px;
            border-radius:999px;
            background:linear-gradient(135deg, var(--mos-yellow), var(--mos-yellow-deep));
            color:var(--mos-black);
            font-weight:bold;
            box-shadow:0 8px 20px rgba(0,0,0,.12);
        }
        .mos-search{
            display:grid;
            grid-template-columns:1fr auto;
            gap:12px;
            margin-bottom:20px;
        }
        .mos-search input{
            width:100%;
            height:56px;
            border:1px solid var(--mos-line);
            border-radius:16px;
            background:linear-gradient(180deg, #ffffff, #f8f8f8);
            color:var(--mos-black);
            font-size:18px;
            padding:0 18px;
            outline:none;
            box-shadow:inset 0 1px 0 rgba(255,255,255,.6), 0 10px 25px rgba(0,0,0,.08);
        }
        .mos-search input::placeholder{color:rgba(34,34,34,.5)}
        .mos-button{
            height:56px;
            border:none;
            border-radius:16px;
            padding:0 22px;
            background:linear-gradient(135deg, var(--mos-yellow), var(--mos-yellow-deep));
            color:var(--mos-black);
            font-size:18px;
            font-weight:bold;
            cursor:pointer;
            box-shadow:0 10px 24px rgba(0,0,0,.12);
        }
        .mos-message{
            margin:0 0 18px 0;
            padding:14px 16px;
            border-radius:14px;
            background:rgba(255,255,0,.24);
            color:var(--mos-black);
            border:1px solid var(--mos-line);
        }
        .mos-grid{
            display:grid;
            grid-template-columns:1.3fr .9fr;
            gap:18px;
            margin-bottom:18px;
        }
        .mos-card{
            background:linear-gradient(180deg, rgba(255,255,255,.96), rgba(248,248,248,.96));
            border:1px solid var(--mos-line);
            border-radius:20px;
            padding:18px;
            box-shadow:0 10px 30px rgba(0,0,0,.08);
        }
        .mos-card h3{
            margin:0 0 14px 0;
            font-size:18px;
            color:var(--mos-black);
        }
        .mos-meta{
            display:grid;
            grid-template-columns:repeat(2, minmax(0,1fr));
            gap:12px 18px;
        }
        .mos-field-label{
            color:var(--mos-muted);
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:1px;
            margin-bottom:4px;
        }
        .mos-field-value{
            font-size:18px;
            color:var(--mos-black);
        }
        .mos-track{
            display:grid;
            gap:10px;
        }
        .mos-step{
            display:grid;
            grid-template-columns:18px 1fr;
            gap:10px;
            align-items:flex-start;
        }
        .mos-step-dot{
            width:14px;
            height:14px;
            border-radius:50%;
            margin-top:3px;
            border:2px solid var(--mos-black);
            background:transparent;
            box-shadow:0 0 0 4px rgba(255,255,0,.12);
        }
        .mos-step-done .mos-step-dot{
            background:var(--mos-black);
        }
        .mos-step-current .mos-step-dot{
            background:var(--mos-yellow);
            border-color:var(--mos-black);
            box-shadow:0 0 0 6px rgba(255,255,0,.22);
        }
        .mos-step-name{font-size:16px}
        .mos-step-note{font-size:12px;color:var(--mos-muted);margin-top:2px}
        .mos-items{display:grid;gap:14px}
        .mos-item{
            border:1px solid var(--mos-line);
            border-radius:18px;
            padding:16px;
            background:linear-gradient(180deg, rgba(255,255,0,.14), rgba(255,255,255,.94));
        }
        .mos-item-top{
            display:flex;
            justify-content:space-between;
            gap:14px;
            align-items:flex-start;
            margin-bottom:8px;
        }
        .mos-item-name{font-size:19px;color:var(--mos-black)}
        .mos-item-total{font-size:20px;color:var(--mos-black);font-weight:bold}
        .mos-item-meta{font-size:14px;color:var(--mos-muted);margin-bottom:8px}
        .mos-item-note{
            font-size:14px;
            color:var(--mos-black);
            padding-top:8px;
            border-top:1px solid rgba(34,34,34,.08);
        }
        .mos-item-note span{
            display:block;
            color:var(--mos-black);
            font-size:11px;
            text-transform:uppercase;
            letter-spacing:1px;
            margin-bottom:3px;
        }
        .mos-empty{
            padding:18px;
            border-radius:16px;
            border:1px dashed var(--mos-line);
            color:var(--mos-muted);
        }
        .mos-footer{
            margin-top:18px;
            display:grid;
            grid-template-columns:repeat(4, minmax(0,1fr));
            gap:12px;
        }
        .mos-footer .mos-card{padding:16px}
        @media (max-width: 760px){
            .mos-shell{width:min(100vw - 20px, 980px);margin:12px auto;padding:18px}
            .mos-header{display:block}
            .mos-title{font-size:30px}
            .mos-chip{margin-top:12px}
            .mos-search{grid-template-columns:1fr}
            .mos-grid{grid-template-columns:1fr}
            .mos-meta{grid-template-columns:1fr}
            .mos-footer{grid-template-columns:repeat(2, minmax(0,1fr))}
        }
    </style>
</head>
<body>
    <div class='mos-shell'>
        <div class='mos-header'>
            <div>
                <div class='mos-brand'>" . htmlspecialchars($ownerTitle) . "</div>
                <h1 class='mos-title'>Track Your Order</h1>
                <div class='mos-subtitle'>Check your order receipt and current progress in real time.</div>
            </div>";

    if ($order != null) {
        $statusName = menuman_get_order_status_name($order);
        echo "<div class='mos-chip'>" . htmlspecialchars($statusName) . "</div>";
    }

    echo "</div>";

    if ($message !== "") {
        echo "<div class='mos-message'>" . htmlspecialchars($message) . "</div>";
    }

        echo "<form method='get' action='" . $actionUrl . "' class='mos-search'>
            <input type='hidden' name='smis_direct' value='" . htmlspecialchars($directParams["smis_direct"]) . "'>
            <input type='hidden' name='sdp' value='" . htmlspecialchars($directParams["sdp"]) . "'>
            <input type='hidden' name='sda' value='" . htmlspecialchars($directParams["sda"]) . "'>
            <input type='text' name='id_order' value='" . $safeId . "' placeholder='Enter order id or receipt number'>
            <button class='mos-button' type='submit'>Find Order</button>
        </form>";

    if ($order == null) {
        echo "<div class='mos-card'><h3>Order Status</h3><div class='mos-empty'>Enter your order id above to view order status, payment method, and receipt detail.</div></div>";
        echo "</div></body></html>";
        return;
    }

    $customerName = trim((string)$order->name) !== "" ? $order->name : "No Name";
    $service = trim((string)$order->service) !== "" ? ucwords($order->service) : "Collection";
    $paymentStatus = trim((string)$order->is_paid) === "1" ? "Paid" : "Pending";
    $statusUpdated = trim((string)$order->last_status_updated_time) !== "" ? $order->last_status_updated_time : $order->ctime;
    $deliveryText = trim((string)$order->delivery) !== "" ? ArrayAdapter::format("date d M Y H:i", $order->delivery) : "As soon as possible";
    $pickupText = trim((string)$order->pickup) !== "" ? $order->pickup : "-";
    $deskText = trim((string)$order->desk) !== "" ? $order->desk : "-";
    $noteText = trim((string)$order->note) !== "" ? $order->note : "-";

    echo "<div class='mos-grid'>
            <div class='mos-card'>
                <h3>Order Overview</h3>
                <div class='mos-meta'>
                    <div><div class='mos-field-label'>Order Number</div><div class='mos-field-value'>#" . htmlspecialchars($order->number) . "</div></div>
                    <div><div class='mos-field-label'>Customer</div><div class='mos-field-value'>" . htmlspecialchars($customerName) . "</div></div>
                    <div><div class='mos-field-label'>Phone</div><div class='mos-field-value'>" . htmlspecialchars(trim((string)$order->phone) !== "" ? $order->phone : "-") . "</div></div>
                    <div><div class='mos-field-label'>Ordered At</div><div class='mos-field-value'>" . htmlspecialchars(ArrayAdapter::format("date d M Y H:i", $order->ctime)) . "</div></div>
                    <div><div class='mos-field-label'>Service</div><div class='mos-field-value'>" . htmlspecialchars($service) . "</div></div>
                    <div><div class='mos-field-label'>Desk</div><div class='mos-field-value'>" . htmlspecialchars($deskText) . "</div></div>
                    <div><div class='mos-field-label'>Schedule</div><div class='mos-field-value'>" . htmlspecialchars($deliveryText) . "</div></div>
                    <div><div class='mos-field-label'>Pickup / Address</div><div class='mos-field-value'>" . htmlspecialchars($pickupText) . "</div></div>
                </div>
            </div>
            <div class='mos-card'>
                <h3>Order Progress</h3>" .
                menuman_direct_order_status_timeline($db, $order) .
            "</div>
        </div>";

    echo "<div class='mos-grid'>
            <div class='mos-card'>
                <h3>Payment & Summary</h3>
                <div class='mos-meta'>
                    <div><div class='mos-field-label'>Payment Method</div><div class='mos-field-value'>" . htmlspecialchars(menuman_direct_order_status_payment_label($order)) . "</div></div>
                    <div><div class='mos-field-label'>Payment Status</div><div class='mos-field-value'>" . htmlspecialchars($paymentStatus) . "</div></div>
                    <div><div class='mos-field-label'>Total</div><div class='mos-field-value'>" . menuman_direct_order_status_money($order->total) . "</div></div>
                    <div><div class='mos-field-label'>Last Status Update</div><div class='mos-field-value'>" . htmlspecialchars(ArrayAdapter::format("date d M Y H:i", $statusUpdated)) . "</div></div>
                </div>
            </div>
            <div class='mos-card'>
                <h3>Order Note</h3>
                <div class='mos-field-value'>" . nl2br(htmlspecialchars($noteText)) . "</div>
            </div>
        </div>";

    echo "<div class='mos-card'>
            <h3>Receipt Detail</h3>" .
            menuman_direct_order_status_items($db, $order->id) .
        "</div>";

    echo "</div></body></html>";
}

$id_order = isset($_GET["id_order"]) ? trim($_GET["id_order"]) : "";
$message = "";
$order = null;

if ($id_order !== "") {
    $order = menuman_direct_order_status_fetch($db, $id_order);
    if ($order == null) {
        $message = "Order not found. Please check your order id and try again.";
    }
}

menuman_direct_order_status_page($db, $order, $message);
