<?php
global $db;
global $user;

require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/table/ProductTable.php";
require_once "menuman/class/table/OrderProgressTable.php";
require_once "menuman/class/adapter/OrderProgressAdapter.php";
require_once "menuman/class/responder/OrderProgressResponder.php";
require_once "menuman/function/get_current_restaurant.php";
require_once "menuman/function/order_status_helper.php";

menuman_ensure_default_statuses($db);

$current = get_current_restaurant();
if ($current == null || $current == "") {
    echo "Please Make Merchant First and Set it as Single Mode";
    return;
}

setSession("kr-subdomain-login", $current);

$template = new MasterTemplate($db, "mm_order", "menuman", "order_progress");
$uitable = new OrderProgressTable("Order Progress", 4, true);
$uitable->setName("order_progress");
$uitable->setProperty("Photo", "Name", "Price", null, "Description");
$uitable->setTitle("Order Progress");
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setEditButtonEnable(false);
$uitable->setDelButtonEnable(false);
$uitable->setFooterVisible(false);
$template->setUITable($uitable);

$statusRows = menuman_get_status_rows($db);
$adapter = new OrderProgressAdapter();
$adapter->setStatusRows($statusRows);
$template->setAdapter($adapter);

$detailButton = Button::generateButton("id", "", "Detail", "", "btn btn-primary", "", "fa fa-list");
$detailButton->setIsButton(Button::$ICONIC_TEXT);
$uitable->addContentButton("detail", $detailButton);

$responder = new OrderProgressResponder($template->getDBTable(), $template->getUITable(), $template->getAdapter());
$template->setDBResponder($responder);

if ($template->getDBResponder()->isView()) {
    $cutoff = date("Y-m-d H:i:s", strtotime("-24 hours"));
    $template->getDBTable()->addCustomKriteria(
        "id",
        " NOT IN (
            SELECT mo.id
            FROM mm_order mo
            INNER JOIN mm_status ms ON ms.id = mo.status_id
            WHERE mo.prop!='del'
            AND ms.prop!='del'
            AND ms.is_finish='1'
            AND mo.last_status_updated_time IS NOT NULL
            AND mo.last_status_updated_time <= '" . $cutoff . "'
        ) "
    );

    if ($user->getPatron() == "Restaurant Owner") {
        $template->getDBTable()->addCustomKriteria("subdomain", "='" . getSession("kr-subdomain-login") . "' ");
    } else if ($user->isAdministrator() && isset($_POST['s_subdomain']) && trim($_POST['s_subdomain']) != "") {
        $template->getDBTable()->addCustomKriteria("subdomain", "='" . $_POST['s_subdomain'] . "' ");
    }

    $template->getDBTable()->setShowAll(true);
    $template->getDBTable()->setOrder("last_status_updated_time DESC, id DESC", true);
}

$template->addModuleResource("css", "menuman", "product-table.css");
$template->addModuleResource("css", "menuman", "order_progress.css");
$template->addModuleResource("js", "menuman", "order_progress.js");
$template->setAutoReload(false);
$template->initialize();
