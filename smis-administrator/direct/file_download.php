<?php 
global $db;
$file = $_POST['filename'];
if(is_file_exist($file)){
    $quoted = file_name_upload($file);
    $size     = filesize("smis-upload/".$file);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=' . $quoted); 
    header('Content-Transfer-Encoding: binary');
    header('Connection: Keep-Alive');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . $size);
    readfile("smis-upload/".$file);
}else{
    echo "File Removed From Server";
}