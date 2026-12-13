<?php 
$result = "<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{REQUEST_URI} !\.(?:css|js|jpe?g|gif|png|pdf|xls|xlsx|zip|rar|txt|doc|docx)$ [NC]
RewriteBase ".$_SERVER['REQUEST_URI']."
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . ".$_SERVER['REQUEST_URI']." [L]
</IfModule>";

if($_POST['deploy_mode'] && $_POST['deploy_mode']==1){
$result = "
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule (.*) https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]

".$result;
}else if($_POST['deploy_mode'] && $_POST['deploy_mode']==-1){
$result = "
RewriteEngine On
RewriteCond %{HTTPS} on
RewriteRule ^ http://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

".$result;
}

$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);

if(file_put_contents(".htaccess",$result)){
    $response ->setAlertVisible(true);
    $response ->setAlertContent("Success","htacces file created at ".getcwd()."/.htaccess");
}else{
    $response ->setWarning(true,"Failed","htaccess file failed to created, please create manually at ".getcwd()."/.htaccess and fill with this content <pre>".$result."</pre>" );
}
echo $response->getJSON();