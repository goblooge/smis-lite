<?php

class OrderProgressAdapter extends ArrayAdapter
{
    private $status_rows = array();

    public function setStatusRows($rows)
    {
        $this->status_rows = is_array($rows) ? $rows : array();
        return $this;
    }

    private function getCurrentStatusName($onerow)
    {
        if (isset($onerow->status_name) && trim($onerow->status_name) !== "") {
            return trim($onerow->status_name);
        }
        if (isset($onerow->status) && trim($onerow->status) !== "") {
            return trim($onerow->status);
        }
        return "New";
    }

    private function buildStatusOptions($selected_id)
    {
        $html = "<option value=''>Select status</option>";
        foreach ($this->status_rows as $row) {
            $selected = intval($selected_id) === intval($row->id) ? " selected" : "";
            $html .= "<option value='" . intval($row->id) . "'" . $selected . ">" . htmlspecialchars($row->status_name) . "</option>";
        }
        return $html;
    }

    public function adapt($onerow)
    {
        $id = intval($onerow->id);
        $currentStatus = $this->getCurrentStatusName($onerow);
        $selectedStatusId = isset($onerow->status_id) ? intval($onerow->status_id) : 0;
        $service = trim((string)$onerow->service) !== "" ? $onerow->service : "shop";
        $desk = trim((string)$onerow->desk) !== "" ? "<span class='order-progress-tag'>Desk " . htmlspecialchars($onerow->desk) . "</span>" : "";
        $paid = trim((string)$onerow->is_paid) === "1" ? "Paid" : "Pending";
        $time = ArrayAdapter::format("date d M Y H:i", $onerow->ctime);

        return array(
            "id" => $id,
            "Name" => "Order #" . htmlspecialchars($onerow->number) . "<div class='order-progress-customer'>" . htmlspecialchars(trim((string)$onerow->name) !== "" ? $onerow->name : "No Name") . "</div>",
            "Price" => ArrayAdapter::format("only-money", $onerow->total),
            "Description" =>
                "<div class='order-progress-meta'>"
                . "<span class='order-progress-tag'>" . htmlspecialchars(ucwords($service)) . "</span>"
                . $desk
                . "<span class='order-progress-tag order-progress-paid-" . strtolower($paid) . "'>" . $paid . "</span>"
                . "</div>"
                . "<div class='order-progress-time'>" . htmlspecialchars($time) . "</div>"
                . "<div class='order-progress-current'>Current: <strong>" . htmlspecialchars($currentStatus) . "</strong></div>"
                . "<div class='order-progress-status-form'>"
                . "<select class='order-progress-status-select' data-id='" . $id . "'>"
                . $this->buildStatusOptions($selectedStatusId)
                . "</select>"
                . "<a href='#' class='btn btn-warning btn-small' onclick=\"order_progress.change_status('" . $id . "', this); return false;\"><i class='fa fa-check'></i></a>"
                . "</div>",
            "Photo" =>
                "<div class='order-progress-status-badge'>" . htmlspecialchars($currentStatus) . "</div>"
                . "<div class='order-progress-number'>#" . htmlspecialchars($onerow->number) . "</div>",
        );
    }
}
