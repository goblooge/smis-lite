<?php
global $db;

require_once "smis-base/class/MasterTemplate.php";
require_once "menuman/class/adapter/StatusAdapter.php";
require_once "menuman/function/order_status_helper.php";

menuman_ensure_default_statuses($db);

$master = new MasterTemplate($db, "mm_status", "menuman", "m_status");
$uitable = $master->getUITable();
$uitable->setTitle("Master Status");
$uitable->setHeader(array("No.", "Status Name", "Notice Customer", "Notice Admin", "Final"));
$uitable->setPrintButtonEnable(false);
$uitable->setReloadButtonEnable(false);
$uitable->setFooterVisible(false);

$adapter = new StatusAdapter();
$adapter->setUseNumber(true, "No.", "back.");
$adapter->add("Status Name", "status_name");
$adapter->add("Notice Customer", "is_notice_customer");
$adapter->add("Notice Admin", "is_notice_admin");
$adapter->add("Final", "is_finish");
$master->setAdapter($adapter);

$uitable->addModal("id", "hidden", "", "")
         ->addModal("order_number", "hidden", "", "")
         ->addModal("status_name", "text", "Status Name", "", "n")
         ->addModal("is_notice_customer", "checkbox", "Notice Customer", "")
         ->addModal("is_notice_admin", "checkbox", "Notice Admin", "")
         ->addModal("is_finish", "checkbox", "Final Status", "");

$master->setModalTitle("Master Status");
$master->getDBTable()->setOrder("order_number ASC, id ASC", true);
$master->getDBTable()->setShowAll(true);

if ($master->getDBResponder()->isSave()) {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    if ($id <= 0) {
        $lastOrder = intval($db->get_var("SELECT MAX(order_number) FROM mm_status WHERE prop!='del'"));
        $master->getDBResponder()->addColumnFixValue("order_number", $lastOrder + 1);
    }
}

$master->initialize();
