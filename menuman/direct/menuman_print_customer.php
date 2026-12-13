<?php
global $db;

$id_order = isset($_REQUEST['id_order']) ? intval($_REQUEST['id_order']) : 0;
$restaurant = isset($_REQUEST['restaurant']) ? trim($_REQUEST['restaurant']) : "";
$subdomain = isset($_REQUEST['subdomain']) ? trim($_REQUEST['subdomain']) : "";
$scope_subdomain = $restaurant != "" ? $restaurant : $subdomain;
if ($scope_subdomain == "" && isset($_REQUEST['s_subdomain'])) {
    $scope_subdomain = trim($_REQUEST['s_subdomain']);
}

if ($scope_subdomain == "") {
    $query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' LIMIT 0,1";
    $owner = $db->get_row($query);
    if ($owner != null) {
        $scope_subdomain = trim($owner->subdomain);
    }
}

$result = array(
    "print" => array(),
    "code" => "0"
);

if ($id_order > 0) {
    $query = "SELECT * FROM mm_order WHERE id='" . $id_order . "' AND prop!='del'";
    if ($scope_subdomain != "") {
        $query .= " AND subdomain='" . $scope_subdomain . "'";
    }
    $query .= " LIMIT 0,1";
    $order = $db->get_row($query);
} else {
    $query = "SELECT * FROM mm_order 
                WHERE (printed=0 OR printed IS NULL OR printed='')
                    AND DATE(ctime)='" . date("Y-m-d") . "'
                    AND prop!='del'";
    if ($scope_subdomain != "") {
        $query .= " AND subdomain='" . $scope_subdomain . "'";
    }
    $query .= " ORDER BY ctime ASC LIMIT 0,1";
    $order = $db->get_row($query);
}

if ($order == null) {
    echo json_encode($result);
    return;
}

require_once "smis-base/class/TableText.php";

$title = getSettings($db, "smis_autonomous_title", strtoupper($order->subdomain));
$address = trim(preg_replace('/\s+/', ' ', getSettings($db, "smis_autonomous_address", "")));
$contact = trim(getSettings($db, "smis_autonomous_contact", ""));
$website = strtolower(trim(getSettings($db, "smis_autonomous_website", "")));

$tp = new TableText(43, 2);
$tp->setColumnLength(0, 12 - 1)
    ->setColumnLength(1, 31 - 1)
    ->setUseBodySpace(false);

$tp->addColumn($title, 2, "center")->commit("header");
if ($address != "") {
    $tp->addColumn($address, 2, "center")->commit("header");
}
if ($contact != "") {
    $tp->addColumn($contact, 2, "center")->commit("header");
}
if ($website != "") {
    $tp->addColumn($website, 2, "center")->commit("header");
}
$tp->addLine("header");

$service = trim($order->service) != "" ? ucwords($order->service) : "Order";
$tp->addColumn("Order Type", 1, "left")
    ->addColumn($service, 1, "left")
    ->commit("header");
$tp->addColumn("Number", 1, "left")
    ->addColumn("#" . $order->number, 1, "left")
    ->commit("header");
$tp->addColumn("Date Time", 1, "left")
    ->addColumn(ArrayAdapter::format("date m/d/Y g:i A", $order->ctime), 1, "left")
    ->commit("header");

if (trim($order->name) != "") {
    $tp->addColumn("Name", 1, "left")
        ->addColumn($order->name, 1, "left")
        ->commit("header");
}
if (trim($order->phone) != "") {
    $tp->addColumn("Phone", 1, "left")
        ->addColumn($order->phone, 1, "left")
        ->commit("header");
}
if (trim($order->desk) != "") {
    $tp->addColumn("Desk", 1, "left")
        ->addColumn($order->desk, 1, "left")
        ->commit("header");
}
if (trim($order->pickup) != "") {
    $tp->addColumn("Pickup", 1, "left")
        ->addColumn($order->pickup, 1, "left")
        ->commit("header");
}
if (trim($order->delivery) != "") {
    $tp->addColumn("Schedule", 1, "left")
        ->addColumn(ArrayAdapter::format("date m/d/Y g:i A", $order->delivery), 1, "left")
        ->commit("header");
}

$tp->addColumn("Payment", 1, "left")
    ->addColumn(trim($order->paywith) != "" ? ucwords($order->paywith) : ($order->is_paid == "1" ? "Paid" : "Pending"), 1, "left")
    ->commit("header");

$base_total = doubleval($order->total) - doubleval($order->additional_cost);
$tp->addColumn("Subtotal", 1, "left")
    ->addColumn(ArrayAdapter::format("only-money", $base_total), 1, "right")
    ->commit("header");
if (doubleval($order->additional_cost) > 0) {
    $tp->addColumn("Service", 1, "left")
        ->addColumn(ArrayAdapter::format("only-money", $order->additional_cost), 1, "right")
        ->commit("header");
}
$tp->addColumn("Total", 1, "left")
    ->addColumn(ArrayAdapter::format("only-money", $order->total), 1, "right")
    ->commit("header");

if (trim($order->note) != "") {
    $tp->addColumn("Order Note", 1, "left")
        ->addColumn($order->note, 1, "left")
        ->commit("header");
}

$tp->addLine("header");
$tp->addColumn("ITEMS", 2, "center")->commit("body");
$tp->addLine("body");

$detail = new DBTable($db, "mm_order_detail");
$detail->setShowAll(true);
$detail->setFetchMethode(DBTable::$ARRAY_FETCH);
$detail->addCustomKriteria("order_id", "='" . intval($order->id) . "'");
$detail_rows = $detail->getData();

$tp->initColumnBase(43, 3);
$tp->setColumnLength(0, 4 - 1)
    ->setColumnLength(1, 28 - 1)
    ->setColumnLength(2, 11 - 1);
$tp->setUseBodySpace(true);

$line_no = 0;
foreach ($detail_rows as $row) {
    $qty = intval($row['item_qty']);
    if ($qty <= 0) {
        $qty = 1;
    }

    $variant_name = trim($row['item_variant']);
    $item_name = trim($row['item_base_name']) != "" ? trim($row['item_base_name']) : trim($row['item_name']);
    $title_name = $item_name;
    if ($variant_name != "") {
        $title_name .= " - " . $variant_name;
    }

    $tp->addColumn(++$line_no . ".", 1, "left")
        ->addColumn($qty . "x " . $title_name, 1, "left")
        ->addColumn(ArrayAdapter::format("only-money", $row['item_total']), 1, "right")
        ->commit("body");

    $modifiers = json_decode($row['item_modifier'], true);
    if (is_array($modifiers)) {
        foreach ($modifiers as $modifier) {
            $modifier_name = isset($modifier['name']) ? trim($modifier['name']) : "";
            if ($modifier_name == "") {
                continue;
            }
            $modifier_qty = isset($modifier['modqty']) ? intval($modifier['modqty']) : 1;
            if ($modifier_qty > 1) {
                $modifier_name .= " x" . $modifier_qty;
            }
            $modifier_price = isset($modifier['price']) ? doubleval($modifier['price']) : 0;
            $tp->addColumn("", 1, "left")
                ->addColumn($modifier_name, 1, "left")
                ->addColumn($modifier_price > 0 ? ArrayAdapter::format("only-money", $modifier_price) : "", 1, "right")
                ->commit("body");
        }
    }

    if (trim($row['note']) != "") {
        $tp->addColumn("", 1, "left")
            ->addColumn("Note: " . trim($row['note']), 2, "left")
            ->commit("body");
    }
}

$tp->setUseBodySpace(false);
$tp->addLine("footer");
$tp->addColumn("Thank You", 3, "center")->commit("footer");

$order_table = new DBTable($db, "mm_order");
$order_table->update(array("printed" => "1"), array("id" => $order->id));

$result["print"][] = $tp->getText();
$result["code"] = "1";

echo json_encode($result);
