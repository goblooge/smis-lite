<?php

function fp2_cart_note_summary($note)
{
    $note = trim((string)$note);
    if ($note === "") {
        return "";
    }

    $decoded = json_decode($note, true);
    if (!is_array($decoded)) {
        return $note;
    }

    $parts = array();

    if (isset($decoded["color"]) && trim((string)$decoded["color"]) !== "") {
        $parts[] = "color: " . trim((string)$decoded["color"]);
    }

    if (isset($decoded["teeth"]) && is_array($decoded["teeth"]) && count($decoded["teeth"]) > 0) {
        $parts[] = "teeth: " . implode(", ", $decoded["teeth"]);
    }

    return implode(" | ", $parts);
}

function fp2_get_cart_state_data()
{
    $detail = getSessionContent("cart", "detail");
    if (!is_array($detail)) {
        $detail = array();
    }

    $items = array();
    $total = 0;
    $count = 0;

    foreach ($detail as $row) {
        $qty = isset($row["qty"]) ? intval($row["qty"]) : 0;
        $itemTotal = isset($row["total"]) ? doubleval($row["total"]) : 0;
        $total += $itemTotal;
        $count += $qty;

        $items[] = array(
            "id_cart" => isset($row["id_cart"]) ? (string)$row["id_cart"] : "",
            "name" => isset($row["name"]) ? (string)$row["name"] : "",
            "variant_name" => isset($row["name_variant"]) ? (string)$row["name_variant"] : "",
            "description" => fp2_cart_note_summary(isset($row["note"]) ? $row["note"] : ""),
            "qty" => $qty,
            "total" => ArrayAdapter::format("only-money", $itemTotal),
            "photo" => isset($row["photo"]) ? (string)$row["photo"] : "",
        );
    }

    return array(
        "count" => $count,
        "total" => ArrayAdapter::format("only-money", $total),
        "checkout_url" => rtrim(get_base_url(), "/") . "/index.php?smis-frontpage=0",
        "items" => $items,
    );
}
