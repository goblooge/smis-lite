<?php

global $db;
global $user;

require_once "smis-base/class/AppServiceTemplate.php";
require_once "menuman/class/responder/MenumanCategoryAppServiceResponder.php";
require_once "smis-framework/smis/database/DBTable.php";

$dbtable = new DBTable($db, "mm_category");
$dbtable->setOrder("order_number ASC", true);
$dbtable->addCustomKriteria("prop", "!='del'");

require_once "smis-base/class/HelperData.php";
$modifier = HelperData::getSelector($db,"mm_modifier_group","group_name","id");      

$service = new AppServiceTemplate($db, $dbtable, "menuman", "category");
$service
    ->setTitle("Menu Category")
    ->setDescription("Manage Menuman categories using mobile service scaffold.")
    ->setViewType(AppServiceTemplate::VIEW_CARD)
    ->setServiceMeta("mm-category", "menuman", "mm-api/category")
    ->setIncludeRawData(true)
    ->setIncludeAdaptedData(false)
    ->setListRowTransformer(function ($row) {
        return array(
            "id" => isset($row->id) ? $row->id : "",
            "name" => isset($row->name) ? $row->name : "",
            "photo" => isset($row->photo) && trim((string) $row->photo) != "" ? get_fileurl($row->photo) : "",
            "order_number" => isset($row->order_number) ? intval($row->order_number) : 0,
            "show_desc" => isset($row->show_desc) ? intval($row->show_desc) : 0,
            "subdomain" => isset($row->subdomain) ? $row->subdomain : ""
        );
    })
    ->setDetailRowTransformer(function ($row) {
        return array(
            "id" => isset($row->id) ? $row->id : "",
            "name" => isset($row->name) ? $row->name : "",
            "photo" => isset($row->photo) && trim((string) $row->photo) != "" ? get_fileurl($row->photo) : "",
            "order_number" => isset($row->order_number) ? intval($row->order_number) : 0,
            "modifier_used" => isset($row->modifier_used) ? $row->modifier_used : "",
            "show_desc" => isset($row->show_desc) ? intval($row->show_desc) : 0,
            "subdomain" => isset($row->subdomain) ? $row->subdomain : "",
            "last_edit" => isset($row->last_edit) ? $row->last_edit : "",
            "last_operator" => isset($row->last_operator) ? $row->last_operator : "",
            "last_ip" => isset($row->last_ip) ? $row->last_ip : ""
        );
    })
    ->addMeta("entity", "mm_category")
    ->addMeta("supports", array("list", "detail", "insert", "update", "delete", "print"))
    ->addHeader("Name", "name")
    ->addHeader("Photo", "photo", "image")
    ->addHeader("Order", "order_number", "number")
    ->addHeader("Subdomain", "subdomain")
    ->addHeader("Show Description", "show_desc")
    ->addField("id", "ID", "hidden", "text", false, false)
    ->addField("name", "Name", "text", "text", true, true, true)
    ->addField("photo", "Photo", "file-single-image", "image", true, true, false)
    ->addField("order_number", "Order Number", "number", "number", true, true, false)
    ->addField("modifier_used", "Modifier Used", "multiple-checkbox", "text", true, true,false,$modifier)
    ->addField("show_desc", "Show Description", "checkbox", "text", true, true, false)
    ->addField("subdomain", "Subdomain", "text", "text", true, true, false)
    ->addFilter("kriteria", "Search", "text", null, AppServiceTemplate::FILTER_OPERATOR_LIKE)
    ->addFilter("name", "Name", "text", null, AppServiceTemplate::FILTER_OPERATOR_LIKE)
    ->addFilter("subdomain", "Subdomain", "text", null, AppServiceTemplate::FILTER_OPERATOR_EQUAL)
    ->addStandardActions(true);

$responder = new MenumanCategoryAppServiceResponder($db, $service, $user);
$responder
    ->setRequireLogin(true)
    ->setDefaultLimit(20)
    ->setMaxLimit(100)
    ->handle();

?>
