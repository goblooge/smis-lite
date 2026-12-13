<?php 
global $db;
//require_once "smis-config.php";
$query = " SELECT * FROM smis_adm_print WHERE is_taken = 0 LIMIT 0,1 ";
$row = $db->get_row($query);

if($row==null){
    $data                   = array();
    $data['print']          = "";
    $data['code']           = "0";
    echo json_encode( $data);
    return;
}
require_once "smis-base/class/PrintSpooler.php";
$printer = PrintSpooler::getInstance($db);
$p = $printer->getPrinterPackage($row->slug,$row->print);
/**update printed done */
$query = " UPDATE smis_adm_print SET is_taken = 1 WHERE id = '".$row->id."' ;";
$row = $db->query($query);
echo json_encode($p);

