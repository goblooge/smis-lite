<?php 
global $db;
require_once "smis-base/class/PrintSpooler.php";
require_once "smis-base/class/MasterTemplate.php";
$master     = new MasterTemplate($db,"smis_adm_print_settings","smis-administrator","printer_settings");
$category = new OptionBuilder();
$head 	    = array ('No.',"Slug","Printer","Methode");
$uitable = $master ->getUItable();
$uitable ->setHeader($head);

$mth = new OptionBuilder();
$mth->add("Binary",PrintSpooler::$METHODE_BINARY);
$mth->add("Binary Cut",PrintSpooler::$METHODE_BINARY_CUT);
$mth->add("Rasterize",PrintSpooler::$METHODE_RASTERIZE);
$mth->add("Bitmap",PrintSpooler::$METHODE_BITMAP);
$mth->add("Ms Paint",PrintSpooler::$METHODE_MS_PAINT);

$orien = new OptionBuilder();
$orien->add("Landscape",PrintSpooler::$ORIENTATION_LANDSCAPE);
$orien->add("Potrait",PrintSpooler::$ORIENTATION_POTRAIT);
$orien->add("Reverse Landscape",PrintSpooler::$ORIENTATION_REVERSE_LANDSCAPE);

$adapter = $master ->getAdapter();
$adapter ->setUseNumber(true,"No.","back.");
$uitable ->addModal("id","hidden","","");
$uitable ->addModal("slug","text","Slug","");
$uitable ->addModal("printer","text","Printer","");
$uitable ->addModal("methode","select","Methode",$mth->getContent());
$uitable ->addModal("width","text","width (cm)","");
$uitable ->addModal("height","text","height (cm)","");
$uitable ->addModal("orientation","select","Orientation",$orien->getContent());
$uitable ->addModal("char_per_line","text","Char Per Line","");
$uitable ->addModal("font_size","text","Font Size","");
$uitable ->addModal("line_height","text","Line Height","");
$uitable ->addModal("","label","Margin (cm)");
$uitable ->addModal("margin_top","text","Top","");
$uitable ->addModal("margin_bottom","text","Bottom","");
$uitable ->addModal("margin_left","text","Left","");
$uitable ->addModal("margin_right","text","Right","");
$uitable ->addModal("","label","Image Setup");
$uitable ->addModal("rotate_90","checkbox","Rotate 90°","");

$adapter ->add("Slug", "slug" )
         ->add("Printer", "printer" )
         ->add("Methode", "methode" );
$master  ->setModalTitle("Printer");
$master  ->setWssEnabled(true);
$master  ->initialize();