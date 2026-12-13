<?php 

$row = new RowSpan();
$row->addSpan("menuman/resource/php/owner/o_modifier2depth.php",5,RowSpan::$TYPE_INCLUDE,"panel-loader");
$row->addSpan("",7,RowSpan::$TYPE_HTML,"html-loader");
echo $row->getHtml();