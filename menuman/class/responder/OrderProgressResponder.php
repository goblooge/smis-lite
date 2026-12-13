<?php

require_once "menuman/class/responder/OrderHistoryResponder.php";
require_once "menuman/function/order_status_helper.php";
require_once "menuman/function/order_status_notice.php";

class OrderProgressResponder extends OrderHistoryResponder
{
    public function detail()
    {
        global $db;

        $orderId = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($orderId <= 0) {
            return "<div class='opd-empty'>Order not found.</div>";
        }

        $order = $db->get_row(
            "SELECT mo.*, ms.status_name
             FROM mm_order mo
             LEFT JOIN mm_status ms ON ms.id = mo.status_id AND ms.prop!='del'
             WHERE mo.id='" . $orderId . "' AND mo.prop!='del'"
        );
        if ($order == null) {
            return "<div class='opd-empty'>Order not found.</div>";
        }

        $details = $db->get_result("SELECT * FROM mm_order_detail WHERE order_id='" . $orderId . "' AND prop!='del'");
        $payment = $this->resolvePaymentDetail($order);

        $html = "<div class='opd-detail'>";
        $html .= $this->getDetailStyleBlock();
        $html .= $this->renderDetailHero($order);
        $html .= "<div class='opd-grid'>";
        $html .= $this->renderDetailCard("Order Overview", $this->renderOverviewTable($order));
        $html .= $this->renderDetailCard("Payment Detail", $this->renderPaymentTable($payment));
        $html .= "</div>";
        $html .= $this->renderDetailCard("Items", $this->renderItemsTable($details));
        if (trim((string)$order->note) !== "") {
            $html .= $this->renderDetailCard("Order Note", "<div class='opd-note'>" . nl2br(htmlspecialchars($order->note)) . "</div>");
        }

        $retryReceipt = new Button("retry_receipt_order_progress", "", "Retry Receipt");
        $retryReceipt->setIsButton(Button::$ICONIC_TEXT);
        $retryReceipt->setClass("btn btn-warning btn-left big-button");
        $retryReceipt->setAction("order_progress_retry_receipt('" . $orderId . "')");
        $retryReceipt->setIcon("fa fa-print");
        $html .= "<div class='opd-actions'>" . $retryReceipt->getHtml() . "</div>";
        $html .= "</div>";

        return $html;
    }

    public function view()
    {
        global $db;

        $number = (isset($_POST['number']) && $_POST['number'] != "") ? $_POST['number'] : 0;
        $max = isset($_POST['max']) ? $_POST['max'] : "10";

        if (!$this->dbtable->isOrder() && isset($_POST['sorter']) && count($_POST['sorter']) > 0) {
            $this->dbtable->setOrder(implode(" , ", $_POST['sorter']), true);
        }

        $kriteria = "";
        if (isset($_POST['filter']) && count($_POST['filter']) > 0) {
            foreach ($_POST['filter'] as $f) {
                $col = $f['column'];
                $template = $f['template'];
                $value = $f['value'];
                $template = str_replace("#", $value, $template);
                $this->dbtable->addCustomKriteria(null, " $col $template ");
            }
        } else {
            $kriteria = isset($_POST['kriteria']) ? $_POST['kriteria'] : "";
            $kriteria = $this->dbtable->escaped_string($kriteria);
        }

        $this->dbtable->setMaximum($max);
        $d = $this->dbtable->view($kriteria, $number);
        $page = $d['page'];
        $data = $d['data'];

        $json = array();
        $json['list'] = $this->buildBoard($data);
        if (!$this->debug) {
            unset($d['custom_kriteria']);
            unset($d['query']);
        }
        $json['debug'] = $this->debug;
        $json['dbtable'] = $d;
        $json['pagination'] = "";
        $json['number'] = $page;
        $json['number_p'] = $number;
        $this->afterView();
        return $json;
    }

    public function command($command)
    {
        if ($command == "detail") {
            $this->response_pack = ResponsePackage::getInstance();
            $content = $this->detail();
            $title = "Order Detail";
            if (isset($_POST['id']) && intval($_POST['id']) > 0) {
                $title = "Order #" . intval($_POST['id']);
            }
            $this->response_pack->setWarning(true, $title, $content, ResponsePackage::$WARNING_NORMAL_MODEL, false);
            return $this->response_pack->getPackage();
        }
        if ($command == "change_status") {
            $this->response_pack = ResponsePackage::getInstance();
            $content = $this->changeStatus();
            $this->response_pack->setContent($content);
            $this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
        }
        return parent::command($command);
    }

    private function buildBoard($orders)
    {
        global $db;

        $statusRows = menuman_get_status_rows($db);
        $grouped = array();
        foreach ($statusRows as $statusRow) {
            $grouped[intval($statusRow->id)] = array();
        }

        foreach ($orders as $order) {
            $statusId = isset($order->status_id) ? intval($order->status_id) : 0;
            if ($statusId <= 0) {
                $fallback = menuman_resolve_order_status($db, 0, isset($order->status) ? $order->status : "");
                if ($fallback != null) {
                    $statusId = intval($fallback->id);
                }
            }

            if ($statusId > 0 && isset($grouped[$statusId])) {
                $grouped[$statusId][] = $order;
            } else {
                $firstStatusId = count($statusRows) > 0 ? intval($statusRows[0]->id) : 0;
                if ($firstStatusId > 0) {
                    $grouped[$firstStatusId][] = $order;
                }
            }
        }

        $html = "<div class='order-progress-board'>";
        foreach ($statusRows as $statusRow) {
            $statusId = intval($statusRow->id);
            $html .= "<div class='order-progress-column'>";
            $html .= "<div class='order-progress-column-header'>";
            $html .= "<div class='order-progress-column-title'>" . htmlspecialchars($statusRow->status_name) . "</div>";
            $html .= "<div class='order-progress-column-count'>" . count($grouped[$statusId]) . "</div>";
            $html .= "</div>";
            $html .= "<div class='order-progress-column-body'>";

            if (count($grouped[$statusId]) == 0) {
                $html .= "<div class='order-progress-empty'>No order</div>";
            } else {
                foreach ($grouped[$statusId] as $order) {
                    $html .= $this->buildOrderCard($order, $statusRows);
                }
            }

            $html .= "</div>";
            $html .= "</div>";
        }
        $html .= "</div>";
        return $html;
    }

    private function buildOrderCard($order, $statusRows)
    {
        $id = intval($order->id);
        $number = htmlspecialchars($order->number);
        $name = htmlspecialchars(trim((string)$order->name) !== "" ? $order->name : "No Name");
        $service = htmlspecialchars(ucwords(trim((string)$order->service) !== "" ? $order->service : "Shop"));
        $desk = trim((string)$order->desk) !== "" ? "Desk " . htmlspecialchars($order->desk) : "";
        $paid = trim((string)$order->is_paid) === "1" ? "Paid" : "Pending";
        $paidClass = strtolower($paid);
        $timeValue = trim((string)$order->last_status_updated_time) !== "" ? $order->last_status_updated_time : $order->ctime;
        $time = htmlspecialchars(ArrayAdapter::format("date d M Y H:i", $timeValue));
        $selectedStatusId = isset($order->status_id) ? intval($order->status_id) : 0;

        $options = "<option value=''>Select status</option>";
        foreach ($statusRows as $statusRow) {
            $selected = $selectedStatusId === intval($statusRow->id) ? " selected" : "";
            $options .= "<option value='" . intval($statusRow->id) . "'" . $selected . ">" . htmlspecialchars($statusRow->status_name) . "</option>";
        }

        $html = "<div class='order-progress-card'>";
        $html .= "<div class='order-progress-card-top'>";
        $html .= "<div class='order-progress-card-order'>Order #" . $number . "</div>";
        $html .= "<div class='order-progress-card-customer'>" . $name . "</div>";
        $html .= "</div>";
        $html .= "<div class='order-progress-card-tags'>";
        $html .= "<span class='order-progress-tag'>" . $service . "</span>";
        if ($desk !== "") {
            $html .= "<span class='order-progress-tag'>" . $desk . "</span>";
        }
        $html .= "<span class='order-progress-tag order-progress-paid-" . $paidClass . "'>" . $paid . "</span>";
        $html .= "</div>";
        $html .= "<div class='order-progress-card-time'>" . $time . "</div>";
        $html .= "<div class='order-progress-card-total'>" . ArrayAdapter::format("only-money", $order->total) . "</div>";
        $html .= "<div class='order-progress-status-form'>";
        $html .= "<select class='order-progress-status-select' data-id='" . $id . "'>" . $options . "</select>";
        $html .= "<a href='#' class='btn btn-warning btn-small' onclick=\"order_progress.change_status('" . $id . "', this); return false;\"><i class='fa fa-check'></i></a>";
        $html .= "</div>";
        $html .= "<div class='order-progress-card-actions'>";
        $html .= "<a href='#' class='btn btn-primary' onclick=\"order_progress.detail('" . $id . "'); return false;\"><i class='fa fa-list'></i> Detail</a>";
        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    private function changeStatus()
    {
        global $db;
        $orderId = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $statusId = isset($_POST['status_id']) ? intval($_POST['status_id']) : 0;

        if ($orderId <= 0 || $statusId <= 0) {
            $this->response_pack->setAlert(true, "Failed", "Order or status is invalid.", "alert-error");
            return array("status" => 0);
        }

        $status = menuman_get_status_by_id($db, $statusId);
        if ($status == null) {
            $this->response_pack->setAlert(true, "Failed", "Status not found.", "alert-error");
            return array("status" => 0);
        }

        $order = new DBTable($db, "mm_order");
        $order->update(
            array(
                "status_id" => $status->id,
                "status" => $status->status_name,
                "last_status_updated_time" => date("Y-m-d H:i:s"),
            ),
            array("id" => $orderId)
        );

        $notice = menuman_send_order_status_notices($db, $orderId, $status);
        $message = "Order status updated to " . $status->status_name . ".";
        if ($notice["customer_sent"] || $notice["admin_sent"]) {
            $message .= " Email notice sent.";
        }

        $this->response_pack->setAlert(true, "Status Updated", $message, "alert-info");
        return array("status" => 1, "id" => $orderId, "status_name" => $status->status_name);
    }

    private function resolvePaymentDetail($order)
    {
        global $db;

        $source = trim((string)$order->paywith);
        $detail = array(
            "Source" => $source !== "" ? ucwords($source) : "Unknown",
            "Payment Status" => trim((string)$order->is_paid) === "1" ? "Paid" : "Pending",
            "Order Total" => ArrayAdapter::format("money", $order->total),
        );

        $normalized = strtolower($source);

        if ($normalized === "stripe") {
            $row = $db->get_row(
                "SELECT * FROM mm_stripe_payment
                 WHERE (id_order='" . intval($order->id) . "'
                    OR random_id='" . addslashes(trim((string)$order->card)) . "')
                 AND prop!='del'
                 ORDER BY id DESC LIMIT 1"
            );
            if ($row != null) {
                $detail["Gateway"] = "kiosk-stripe";
                $detail["Session ID"] = $row->session_id;
                $detail["Charge ID"] = $row->charge_id;
                $detail["Stripe Fee"] = $row->stripe_fee;
                $detail["Original Price"] = ArrayAdapter::format("money", $row->orginal_price);
                $detail["Additional Price"] = ArrayAdapter::format("money", $row->additional_price);
                $detail["Total Captured"] = ArrayAdapter::format("money", $row->total_price);
                return $detail;
            }
        }

        if ($normalized === "credit card" || $normalized === "clover") {
            $request = $db->get_row(
                "SELECT * FROM boba_clover_request
                 WHERE (clover_ext_id='" . addslashes(trim((string)$order->card)) . "'
                    OR clover_session_number='" . addslashes(trim((string)$order->pay_id)) . "')
                 AND prop!='del'
                 ORDER BY id DESC LIMIT 1"
            );
            if ($request != null) {
                $detail["Gateway"] = "clover";
                $detail["Clover Session"] = $request->clover_session_number;
                $detail["Clover Ext ID"] = $request->clover_ext_id;
                $detail["Clover ID"] = $request->clover_id;
                $detail["Requested Amount"] = ArrayAdapter::format("money", $request->clover_charge_amount);
                $detail["Paid Amount"] = ArrayAdapter::format("money", $request->clover_charge_paid);
                if (trim((string)$request->clover_id) !== "") {
                    $clover = $db->get_row(
                        "SELECT * FROM boba_clover
                         WHERE clover_id='" . addslashes(trim((string)$request->clover_id)) . "'
                         AND prop!='del'
                         ORDER BY id DESC LIMIT 1"
                    );
                    if ($clover != null) {
                        $detail["Card Type"] = $clover->card_type;
                        $detail["Card Number"] = $clover->card_num;
                        $detail["Auth Code"] = $clover->authcode;
                    }
                }
                return $detail;
            }
        }

        if ($normalized === "bill acceptor" || $normalized === "cash") {
            $detail["Gateway"] = "kiosk-machine";
            $detail["Collection"] = "Cash via bill acceptor";
            return $detail;
        }

        if ($normalized === "pay at cashier" || $normalized === "cashier") {
            $detail["Gateway"] = "Cashier";
            $detail["Collection"] = "Customer will pay at cashier";
            return $detail;
        }

        if ($normalized === "qr code") {
            $detail["Gateway"] = "QR Payment";
            $detail["Reference"] = trim((string)$order->card) !== "" ? $order->card : "-";
            return $detail;
        }

        if ($normalized === "sms") {
            $detail["Gateway"] = "SMS";
            $detail["Phone"] = trim((string)$order->phone) !== "" ? $order->phone : "-";
            return $detail;
        }

        $detail["Reference"] = trim((string)$order->card) !== "" ? $order->card : "-";
        return $detail;
    }

    private function renderDetailHero($order)
    {
        $status = htmlspecialchars(menuman_get_order_status_name($order));
        $service = htmlspecialchars(ucwords(trim((string)$order->service) !== "" ? $order->service : "Shop"));
        $paid = trim((string)$order->is_paid) === "1" ? "Paid" : "Pending";

        $html = "<div class='opd-hero'>";
        $html .= "<div class='opd-hero-left'>";
        $html .= "<h2>Order #" . htmlspecialchars($order->number) . "</h2>";
        $html .= "<p>" . htmlspecialchars(trim((string)$order->name) !== "" ? $order->name : "No Name") . "</p>";
        $html .= "<div class='opd-badges'>";
        $html .= "<span class='opd-badge'>" . $status . "</span>";
        $html .= "<span class='opd-badge'>" . $service . "</span>";
        $html .= "<span class='opd-badge opd-badge-" . strtolower($paid) . "'>" . $paid . "</span>";
        $html .= "</div>";
        $html .= "</div>";
        $html .= "<div class='opd-hero-right'>";
        $html .= "<div class='opd-paywith'>" . htmlspecialchars(trim((string)$order->paywith) !== "" ? $order->paywith : "-") . "</div>";
        $html .= "<div class='opd-total'>" . ArrayAdapter::format("money", $order->total) . "</div>";
        $html .= "</div>";
        $html .= "</div>";
        return $html;
    }

    private function renderOverviewTable($order)
    {
        $desk = trim((string)$order->desk) !== "" ? $order->desk : "-";
        $delivery = trim((string)$order->delivery) !== "" ? $order->delivery : "-";
        $pickup = trim((string)$order->pickup) !== "" ? $order->pickup : "-";

        $rows = array(
            "Ordered At" => ArrayAdapter::format("date d M Y H:i:s", $order->ctime),
            "Customer Name" => trim((string)$order->name) !== "" ? $order->name : "No Name",
            "Phone" => trim((string)$order->phone) !== "" ? $order->phone : "-",
            "Service" => ucwords(trim((string)$order->service) !== "" ? $order->service : "Shop"),
            "Desk" => $desk,
            "Schedule" => $delivery,
            "Pickup / Address" => $pickup,
        );

        return $this->renderKeyValueTable($rows);
    }

    private function renderPaymentTable($rows)
    {
        return $this->renderKeyValueTable($rows);
    }

    private function renderItemsTable($details)
    {
        if (empty($details)) {
            return "<div class='opd-empty'>No order item.</div>";
        }

        $html = "<table class='opd-table'>";
        $html .= "<thead><tr><th>No.</th><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead><tbody>";
        $no = 1;
        foreach ($details as $detail) {
            $itemName = trim((string)$detail->item_variant) !== "" ? $detail->item_variant : $detail->item_base_name;
            $subName = trim((string)$detail->item_base_name) !== "" ? $detail->item_base_name : "";

            $html .= "<tr>";
            $html .= "<td>" . $no++ . "</td>";
            $html .= "<td><strong>" . htmlspecialchars($itemName) . "</strong>";
            if ($subName !== "" && $subName !== $itemName) {
                $html .= "<div class='opd-subtext'>" . htmlspecialchars($subName) . "</div>";
            }

            $mods = json_decode($detail->item_modifier);
            if (is_array($mods) && count($mods) > 0) {
                foreach ($mods as $mod) {
                    $modName = isset($mod->name) ? $mod->name : (isset($mod['name']) ? $mod['name'] : '');
                    $modQty = isset($mod->modqty) ? $mod->modqty : (isset($mod['modqty']) ? $mod['modqty'] : 1);
                    $html .= "<div class='opd-modifier'>+ " . htmlspecialchars($modName) . " x" . intval($modQty) . "</div>";
                }
            }

            if (trim((string)$detail->note) !== "") {
                $html .= "<div class='opd-subnote'>Note: " . htmlspecialchars($detail->note) . "</div>";
            }
            $html .= "</td>";
            $html .= "<td>" . ArrayAdapter::format("money", $detail->item_price) . "</td>";
            $html .= "<td>" . intval($detail->item_qty) . "</td>";
            $html .= "<td>" . ArrayAdapter::format("money", $detail->item_total) . "</td>";
            $html .= "</tr>";
        }
        $html .= "</tbody></table>";
        return $html;
    }

    private function renderDetailCard($title, $body)
    {
        return "<section class='opd-card'><div class='opd-card-head'>" . htmlspecialchars($title) . "</div><div class='opd-card-body'>" . $body . "</div></section>";
    }

    private function renderKeyValueTable($rows)
    {
        $html = "<table class='opd-kv'>";
        foreach ($rows as $label => $value) {
            $html .= "<tr><td>" . htmlspecialchars($label) . "</td><td>" . $this->displayValue($value) . "</td></tr>";
        }
        $html .= "</table>";
        return $html;
    }

    private function displayValue($value)
    {
        return $value === null || $value === "" ? "-" : $value;
    }

    private function getDetailStyleBlock()
    {
        return "<style>
            .opd-detail{font-family:Arial,sans-serif;color:#1d1d1f}
            .opd-hero{display:flex;justify-content:space-between;gap:18px;padding:18px 20px;border-radius:20px;background:linear-gradient(135deg,#fff7e8 0%,#fff 52%,#f3f4f7 100%);margin-bottom:18px}
            .opd-hero h2{margin:0 0 6px;font-size:30px;line-height:1.1}
            .opd-hero p{margin:0;color:#666;font-size:15px}
            .opd-badges{margin-top:12px;display:flex;gap:8px;flex-wrap:wrap}
            .opd-badge{display:inline-block;padding:6px 12px;border-radius:999px;background:#242529;color:#f0d27a;font-weight:700;font-size:12px}
            .opd-badge-paid{background:#dff2df;color:#2f6b2f}
            .opd-badge-pending{background:#fff0d6;color:#8a5b00}
            .opd-hero-right{text-align:right;min-width:220px}
            .opd-paywith{font-size:15px;color:#555;text-transform:capitalize}
            .opd-total{font-size:36px;font-weight:800;color:#ff5d33;line-height:1.1;margin-top:8px}
            .opd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-bottom:16px}
            .opd-card{background:#fff;border-radius:18px;box-shadow:0 10px 24px rgba(0,0,0,.08);overflow:hidden;margin-bottom:16px}
            .opd-card-head{padding:14px 18px;border-bottom:1px solid #ececec;font-size:17px;font-weight:700}
            .opd-card-body{padding:16px 18px}
            .opd-kv{width:100%;border-collapse:collapse}
            .opd-kv td{padding:10px 0;border-bottom:1px solid #f0f0f0;vertical-align:top}
            .opd-kv td:first-child{width:38%;color:#666;font-weight:700;padding-right:14px}
            .opd-table{width:100%;border-collapse:collapse}
            .opd-table th,.opd-table td{padding:10px 8px;border-bottom:1px solid #efefef;vertical-align:top;text-align:left}
            .opd-table th{font-size:13px;color:#777}
            .opd-subtext{margin-top:4px;color:#ff7a4f;font-size:13px}
            .opd-modifier{margin-top:4px;color:#666;font-size:12px}
            .opd-subnote{margin-top:6px;color:#333;font-size:12px}
            .opd-note{white-space:pre-wrap;line-height:1.6;color:#444}
            .opd-empty{text-align:center;padding:22px;color:#888;border:2px dashed #ddd;border-radius:14px}
            .opd-actions{margin-top:10px}
            @media screen and (max-width: 900px){
                .opd-hero{flex-direction:column}
                .opd-hero-right{text-align:left;min-width:0}
                .opd-grid{grid-template-columns:1fr}
            }
        </style>";
    }
}
