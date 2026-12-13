<?php 

$row = new RowSpan();
$row->addSpan("",6,RowSpan::$TYPE_HTML,"variant-loader");
$row->addSpan("",6,RowSpan::$TYPE_HTML,"price-modifier-loader");
echo $row->getHtml();