<?php
global $db;
require_once "smis-base/class/MasterTemplate.php";

$header = array("No.", "Module", "Event Name", "Description", "Access Page", "Access Action", "Event JS Path", "Event Function", "Status", "Public", "Confirm Mode");
$master = new MasterTemplate($db, "smis_base_broker_event", "smis-administrator", "event_broker_manager");

$optConfirm = new OptionBuilder();
$optConfirm->add("0 - Notice Only (No Confirm)", "0", "1");
$optConfirm->add("1 - Single Responder (Cukup 1 Orang)", "1", "0");
$optConfirm->add("2 - Multi Responder (Setiap Orang)", "2", "0");

$master->getUItable()
    ->setHeader($header)
    ->setHelpButtonEnabled(false, "smis-administrator", "smis-administrator/help/user/wss")
    ->setPrintButtonEnable(false)
    ->setReloadButtonEnable(true)
    ->setDetailButtonEnable(true)
    ->setAddButtonEnable(true)
    ->setEditButtonEnable(true)
    ->setDelButtonEnable(true)
    ->addModal("id", "hidden", "", "")
    ->addModal("module", "text", "Module", "")
    ->addModal("event_name", "text", "Event Name", "")
    ->addModal("event_description", "text", "Description", "")
    ->addModal("access_page", "text", "Access Page", "")
    ->addModal("access_action", "text", "Access Action", "")
    ->addModal("event_js_path", "text", "Event JS Path", "")
    ->addModal("event_function", "text", "Event Function", "")
    ->addModal("need_confirm", "select", "Confirm Mode", $optConfirm->getContent())
    ->addModal("is_enabled", "checkbox", "Is Enabled", "1")
    ->addModal("is_public", "checkbox", "Public", "0");

$master->getAdapter()
    ->add("Module", "module")
    ->add("Event Name", "event_name")
    ->add("Description", "event_description")
    ->add("Access Page", "access_page")
    ->add("Access Action", "access_action")
    ->add("Event JS Path", "event_js_path")
    ->add("Event Function", "event_function")
    ->add("Status", "is_enabled", "trivial_1_<span class='badge badge-success'>Enabled</span>_<span class='badge badge-important'>Disabled</span>")
    ->add("Public", "is_public", "trivial_1_<span class='badge badge-info'>Public</span>_<span class='badge'>Private</span>")
    ->add("Confirm Mode", "need_confirm", "trivial_0_<span class='badge'>Notice</span>_1_<span class='badge badge-warning'>Single (1 Org)</span>_2_<span class='badge badge-info'>Multi (Per Org)</span>")
    ->setUseNumber(true, "No.", "back.");

$master->setModalTitle("Event Broker Manager");
$master->setWssEnabled(true);
$master->initialize();
