<?php 

global $db;
$dbtabel = new DBTable($db,"mm_android");
$dbtabel->setOrder("id DESC");
$dbtabel->setMaximum("10");
$data = $dbtabel->getData("");

$s = new SimpleAdapter();
$s->add("Uploaded","last_upload","date d M Y H:i");
$s->add("Description","description");
$s->add("Download","android","file-name-link");

$uitable =  new Table(array("Uploaded","Description","Download"),"Android APK",$s->getContent($data));
$uitable->setAction(false);
$uitable->setFooterVisible(false);
echo $uitable->getHtml();
