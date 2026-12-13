<?php 

$tab = new Tabulator("printer", "Printer");
$tab ->add("printer_management", "Management", "", Tabulator::$TYPE_HTML , "fa fa-print")
	 ->add("printer_settings", "Settings", "", Tabulator::$TYPE_HTML , "fa fa-cogs");
$tab ->setPartialLoad(true, "smis-administrator", "printer", "printer",true);
echo $tab->getHtml();
?>