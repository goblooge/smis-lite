<?php

$tabs = new Tabulator("feednotif", "feednotif", Tabulator::$LANDSCAPE_RIGHT);
$tabs->add("feedback", "Feedback", "", Tabulator::$TYPE_HTML, " fa fa-envelope")
    ->add("admin_notification", "Notification", "", Tabulator::$TYPE_HTML, " fa fa-lightbulb")
    ->add("direct", "Direct Access", "", Tabulator::$TYPE_HTML, " fa fa-universal-access")
    ->add("event_broker_manager", "Event Broker Manager", "", Tabulator::$TYPE_HTML, "fa fa-calendar")
    ->add("upload", "Uploaded Files", "", Tabulator::$TYPE_HTML, "fa fa-upload")
    ->add("external_resource", "External Resource", "", Tabulator::$TYPE_HTML, "fa fa-external-link-alt")
    ->setPartialLoad(true, "smis-administrator", "feednotif", "feednotif", true);
echo  $tabs->getHtml();
