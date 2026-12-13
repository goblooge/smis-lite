<?php 

if ($_FILES['file']['name']) {
	if (!$_FILES['file']['error']) {
		$name = md5(rand(100, 200));
		$filename = $_FILES['file']['name'];
		$random_name=md5(date("mdyhisu"));		
		$destination = 'smis-upload/'.$random_name."_".$filename; //change this directory
		$location = $_FILES["file"]["tmp_name"];
		move_uploaded_file($location, $destination);
		$data=array();
		$data['type']=is_file_image($filename)?"image":"file";
		if($data['type']=="image"){
			$cururl=str_replace("index.php", "", curPageURL());
			$data['result']="smis-upload/".$random_name."_".$filename;//change this URL
		}else{
			$data['result']=get_file_link_dv($random_name."_".$filename);
		}
		
		global $db;
		global $user;
		$dupload['namefile']=$_FILES['file']['name'];
		$dupload['linkfile']=$random_name."_".$dupload['namefile'];
		$dupload['size']=$_FILES['file']['size'];
		$dupload['ip']=$user->get_client_ip();
		$dupload['user']=$user->getName();
		$dupload['filetype']=$filetype;
		$dbtable=new DBTable($db, "smis_adm_upload");
		$suk=$dbtable->insert($dupload);
		
		echo json_encode($data);
	}else{
		$message = 'Ooops!  Your upload triggered the following error :  '.$_FILES['file']['error'];
		$data['result']=$message;
		$data['type']="error";
		echo json_encode($data);
	}
}

?>