<?php

require_once "menuman/function/order_status_helper.php";

function menuman_get_order_for_notice($db, $order_id)
{
    $order_id = intval($order_id);
    if ($order_id <= 0) {
        return null;
    }

    return $db->get_row(
        "SELECT mo.*, ms.status_name, ms.is_notice_customer, ms.is_notice_admin, ms.is_finish
         FROM mm_order mo
         LEFT JOIN mm_status ms ON ms.id = mo.status_id AND ms.prop!='del'
         WHERE mo.id='" . $order_id . "' AND mo.prop!='del'"
    );
}

function menuman_resolve_customer_email($db, $order)
{
    if ($order == null) {
        return "";
    }

    $hasEmailColumn = $db->get_var("SHOW COLUMNS FROM mm_customer LIKE 'email'");
    if ($hasEmailColumn == null) {
        return "";
    }

    $email = "";
    if (isset($order->phone) && trim($order->phone) !== "") {
        $email = trim((string)$db->get_var(
            "SELECT email FROM mm_customer WHERE phone='" . addslashes(trim($order->phone)) . "' AND prop!='del' ORDER BY id DESC LIMIT 1"
        ));
    }

    if ($email === "" && isset($order->card) && trim($order->card) !== "") {
        $email = trim((string)$db->get_var(
            "SELECT email FROM mm_customer WHERE card='" . addslashes(trim($order->card)) . "' AND prop!='del' ORDER BY id DESC LIMIT 1"
        ));
    }

    return $email;
}

function menuman_resolve_admin_emails($db, $order)
{
    if ($order == null || !isset($order->subdomain) || trim($order->subdomain) === "") {
        return array();
    }

    $rows = $db->get_result(
        "SELECT email FROM mm_owner WHERE subdomain='" . addslashes(trim($order->subdomain)) . "' AND prop!='del'"
    );

    $emails = array();
    foreach ($rows as $row) {
        $email = trim((string)$row->email);
        if ($email !== "") {
            $emails[] = $email;
        }
    }

    return array_values(array_unique($emails));
}

function menuman_build_status_email_data($db, $order, $status)
{
    $status_name = $status != null ? $status->status_name : menuman_get_order_status_name($order);
    $service = isset($order->service) && trim($order->service) !== "" ? $order->service : "shop";
    $customer_name = isset($order->name) && trim($order->name) !== "" ? $order->name : "Customer";

    return array(
        "customer_name" => htmlspecialchars($customer_name),
        "status_name" => htmlspecialchars($status_name),
        "order_number" => htmlspecialchars($order->number),
        "order_time" => htmlspecialchars(ArrayAdapter::format("date d M Y H:i", $order->ctime)),
        "service" => htmlspecialchars(ucwords($service)),
        "desk" => htmlspecialchars(trim((string)$order->desk)),
        "phone" => htmlspecialchars(trim((string)$order->phone)),
        "paywith" => htmlspecialchars(trim((string)$order->paywith)),
        "total" => htmlspecialchars(ArrayAdapter::format("money", $order->total)),
        "restaurant" => htmlspecialchars(trim((string)$order->subdomain)),
    );
}

function menuman_send_order_status_notices($db, $order_id, $status)
{
    $order = menuman_get_order_for_notice($db, $order_id);
    if ($order == null || $status == null) {
        return array("customer_sent" => false, "admin_sent" => false);
    }

    require_once "smis-tools/function/send_mail.php";

    $data = menuman_build_status_email_data($db, $order, $status);
    $customerHtml = Table::apply(file_get_contents("menuman/resource/template/email_order_status_customer.html"), $data);
    $adminHtml = Table::apply(file_get_contents("menuman/resource/template/email_order_status_admin.html"), $data);

    $result = array("customer_sent" => false, "admin_sent" => false);

    if (intval($status->is_notice_customer) === 1) {
        $customerEmail = menuman_resolve_customer_email($db, $order);
        if ($customerEmail !== "") {
            send_mail(
                $customerEmail,
                "Order #" . $order->number . " status: " . $status->status_name,
                "-",
                $customerHtml,
                "",
                "",
                ""
            );
            $result["customer_sent"] = true;
        }
    }

    if (intval($status->is_notice_admin) === 1) {
        $adminEmails = menuman_resolve_admin_emails($db, $order);
        if (count($adminEmails) > 0) {
            send_mail(
                $adminEmails[0],
                "Admin notice: order #" . $order->number . " is now " . $status->status_name,
                "-",
                $adminHtml,
                "",
                count($adminEmails) > 1 ? json_encode(array_slice($adminEmails, 1)) : "",
                ""
            );
            $result["admin_sent"] = true;
        }
    }

    return $result;
}
