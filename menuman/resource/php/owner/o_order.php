<?php 

$row = new RowSpan();
$row->addSpan("menuman/resource/php/owner/o_order_history.php",4,RowSpan::$TYPE_INCLUDE,"panel-loader");
$row->addSpan("",8,RowSpan::$TYPE_HTML,"detail-loader");
echo $row->getHtml();