<?php 
global $db;

$dbtable = new DBTable($db,"mm_customer");
$success = "0";
$response = ResponsePackage::getInstance();
$response ->setStatus(ResponsePackage::$STATUS_OK);
if($_POST['name']=="" || ($_POST['phone']=="" && $_POST['email']=="") ){
    $response ->setWarning(true,getLanguage($db,"Empty Field"),getLanguage($db,"Name cannot be empty and Phone Number or Email must be filled"));
}else if($_POST['password']==""){
    $response ->setWarning(true,getLanguage($db,"Password Empty"),getLanguage($db,"Password cannot be empty"));
}else if($_POST['password']!=$_POST['re_password']){
    $response ->setWarning(true,getLanguage($db,"Password Wrong"),getLanguage($db,"Password and Re Type must be same"));
}else if(strlen($_POST['password'])<8){
    $response ->setWarning(true,getLanguage($db,"Minimal Password Too Short"),getLanguage($db,"Minimum Passsword Length is 8 Character"));
}else{

    require_once "menuman/function/create_guid.php";
    $uid = "";
    $dbtable = new DBTable($db,"mm_customer");
    do{
        $uid = create_guid();
        $row = $dbtable->select(array("card"=>$uid),false,false);
        if($row!=null){
            $uid = "";
        }
    }while($uid=="");

    $save = array(
        "name"=>$_POST['name'],
        "email"=>$_POST['email'],
        "phone"=>$_POST['phone'],
        "password"=>md5($_POST['password']),
        "card"=>$uid
    );
    $is_exist = false;
    if($_POST['email']!="" && $dbtable->is_exist(array("email"=>$_POST['email'])) ){
        $response ->setWarning(true,getLanguage($db,"E-Mail Already Registered"),getLanguage($db,"the current email already registered in our system"));
        $is_exist = true;
    }
    if($_POST['phone']!="" && $dbtable->is_exist(array("phone"=>$_POST['phone'])) ){
        $response ->setWarning(true,getLanguage($db,"Phone Already Registered"),getLanguage($db,"phone already registered in our system"));
        $is_exist = true;
    }

    if(!$is_exist){
        $res = $dbtable->insert($save);
        if($res){
            $success = "1";
            $response ->setWarning(true,getLanguage($db,"Registering Success"),getLanguage($db,"The membership registration have been succecss"));
        }else{
            $response ->setWarning(true,getLanguage($db,"Registering Failed"),getLanguage($db,"The membership registration have been failed, go to our office and register manually, our staff will gladly help"));   
        }    
    }        
}
$response ->setContent($success);
echo $response->getJSON();
return;