<?php

function menuman_ensure_default_statuses($db)
{
    $count = intval($db->get_var("SELECT COUNT(*) FROM mm_status WHERE prop!='del'"));
    if ($count > 0) {
        return;
    }

    $defaults = array(
        array("status_name" => "New", "is_notice_customer" => 0, "is_notice_admin" => 0, "is_finish" => 0, "order_number" => 1),
        array("status_name" => "Accepted", "is_notice_customer" => 0, "is_notice_admin" => 0, "is_finish" => 0, "order_number" => 2),
        array("status_name" => "Preparing", "is_notice_customer" => 0, "is_notice_admin" => 0, "is_finish" => 0, "order_number" => 3),
        array("status_name" => "Ready", "is_notice_customer" => 1, "is_notice_admin" => 0, "is_finish" => 0, "order_number" => 4),
        array("status_name" => "Delivered", "is_notice_customer" => 1, "is_notice_admin" => 0, "is_finish" => 1, "order_number" => 5),
        array("status_name" => "Disposed", "is_notice_customer" => 0, "is_notice_admin" => 1, "is_finish" => 1, "order_number" => 6),
        array("status_name" => "Cancelled", "is_notice_customer" => 1, "is_notice_admin" => 1, "is_finish" => 1, "order_number" => 7),
        array("status_name" => "Rejected", "is_notice_customer" => 1, "is_notice_admin" => 1, "is_finish" => 1, "order_number" => 8),
    );

    $table = new DBTable($db, "mm_status");
    foreach ($defaults as $row) {
        $table->insert($row);
    }
}

function menuman_get_status_rows($db)
{
    menuman_ensure_default_statuses($db);
    return $db->get_result("SELECT * FROM mm_status WHERE prop!='del' ORDER BY order_number ASC, id ASC");
}

function menuman_get_status_options($db, $selected_id = 0, $include_blank = true)
{
    $rows = menuman_get_status_rows($db);
    $html = "";
    if ($include_blank) {
        $html .= "<option value=''>Select status</option>";
    }
    foreach ($rows as $row) {
        $selected = intval($selected_id) === intval($row->id) ? " selected" : "";
        $html .= "<option value='" . intval($row->id) . "'" . $selected . ">" . htmlspecialchars($row->status_name) . "</option>";
    }
    return $html;
}

function menuman_get_status_by_id($db, $status_id)
{
    $status_id = intval($status_id);
    if ($status_id <= 0) {
        return null;
    }
    return $db->get_row("SELECT * FROM mm_status WHERE id='" . $status_id . "' AND prop!='del'");
}

function menuman_get_status_by_name($db, $status_name)
{
    $status_name = trim((string)$status_name);
    if ($status_name === "") {
        return null;
    }
    return $db->get_row("SELECT * FROM mm_status WHERE status_name='" . addslashes($status_name) . "' AND prop!='del'");
}

function menuman_get_default_status($db)
{
    menuman_ensure_default_statuses($db);
    $status = menuman_get_status_by_name($db, "New");
    if ($status != null) {
        return $status;
    }
    $rows = menuman_get_status_rows($db);
    return count($rows) > 0 ? $rows[0] : null;
}

function menuman_resolve_order_status($db, $status_id = 0, $status_name = "")
{
    $status = null;
    if (intval($status_id) > 0) {
        $status = menuman_get_status_by_id($db, $status_id);
    }
    if ($status == null && trim((string)$status_name) !== "") {
        $normalized = trim((string)$status_name);
        if ($normalized === "Accept") {
            $normalized = "Accepted";
        } else if ($normalized === "Done") {
            $normalized = "Delivered";
        } else if ($normalized === "Reject") {
            $normalized = "Rejected";
        }
        $status = menuman_get_status_by_name($db, $normalized);
    }
    return $status;
}

function menuman_get_order_status_name($order)
{
    if (isset($order->status_name) && trim($order->status_name) !== "") {
        return trim($order->status_name);
    }
    if (isset($order->status) && trim($order->status) !== "") {
        return trim($order->status);
    }
    return "New";
}

