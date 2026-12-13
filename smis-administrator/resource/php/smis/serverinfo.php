<?php 

ob_start();
phpinfo();
$hasil=ob_get_clean();
$dom = new DOMDocument;
$dom->loadHTML($hasil);
$node = $dom->getElementsByTagName("table");
$string="";
for($c = 0; $c<$node->length; $c++){
	$text[$c] =$dom->saveXML($node->item($c));
	$string.=$text[$c];
}

$result=str_replace("<table border=\"0\" cellpadding=\"3\" width=\"600\">", "<table class=\"table table-condensed \">", $string);
echo "<div class='table_info'>";
echo $result;
echo "</div>";
?>

<style type="text/css">

	.table_info table tr:nth-child(odd){background:#e7e7e7;}
	.table_info table {margin-bottom:10px;}
	.table_info table tr td:first-child {min-width:300px;}
	.table_info > table:nth-child(3) > tbody > tr > td > a > img { display:none;}
	.table_info > table:nth-child(1) > tbody > tr > td > a > img { display:none;}
</style>