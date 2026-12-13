<?php 

class PrinterListResponder extends DBResponder{
    public function command($command){
		// if($command=="category_exclude"){
        //     $this->category_exclude();
        //     $this->response_pack = ResponsePackage::getInstance();
		// 	$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
        //     return $this->response_pack->getPackage();
		// }else if($command=="category_include"){
        //     $this->category_include();
        //     $this->response_pack =  ResponsePackage::getInstance();
		// 	$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
        //     return $this->response_pack->getPackage();
		// }else if($command=="category_moveto"){
        //     $this->category_moveto();
        //     $this->response_pack =  ResponsePackage::getInstance();
		// 	$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
        //     return $this->response_pack->getPackage();
		// }else if($command=="category_moveit"){
        //     $this->category_moveit();
        //     $this->response_pack =  ResponsePackage::getInstance();
		// 	$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
        //     return $this->response_pack->getPackage();
		// }else 
        if($command=="all_item"){
			$content		 = $this->all_item();
            echo $content;
            //$this->response_pack =  ResponsePackage::getInstance();
			//$this->response_pack->setContent($content);
			//$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else{
            return parent::command($command);
		}
    }

    // private function category_moveit(){
    //     $mt_id = $_POST['mt_id'];
    //     $mt_name = $_POST['mt_name'];
    //     $mt_subdomain = $_POST['mt_subdomain'];
    //     $mt_all = $_POST['mt_all'];
    //     $mt_target = $_POST['mt_target'];

    //     $target = $this->getDBTable()->select($_POST['mt_target']);

    //     $query = "UPDATE mm_item SET category_id = '".$mt_target."', category_name='".$target->name."' WHERE category_id='$mt_id' ";
    //     if($mt_all=="0"){
    //         $query .= " AND subdomain = '$mt_subdomain' ";
    //     }
    //     $this->getDB()->query($query);
    // }

    // private function category_moveto(){
    //     $uitable = $this->getUITable();
    //     $cur = $this->getDBTable()->select($_POST['id']);
    //     $resto = new OptionBuilder();
    //     $resto->add("Only for ".strtoupper($_POST['subdomain']),"0",1);
    //     $resto->add("for All Restaurant","1");

    //     $this->getDBTable()->addCustomKriteria("id","!='".$_POST['id']."'");
    //     $this->getDBTable()->setShowAll(true);
    //     $cat = $this->getDBTable()->getData();
        
    //     $cato = new OptionBuilder();
    //     foreach($cat as $c){
    //         $cato->add($c->name,$c->id);
    //     }

    //     $uitable->clearContent();
    //     $uitable->addModal("mt_id","hidden","",$cur->id);
    //     $uitable->addModal("mt_name","text","Source",$cur->name,"y",null,true);
    //     $uitable->addModal("mt_subdomain","hidden","",$_POST['subdomain']);
    //     $uitable->addModal("mt_all","select","Restaurant",$resto->getContent());
    //     $uitable->addModal("mt_target","select","Destination",$cato->getContent());

    //     $b = ButtonGroup::generateButton("","","Move","category.move_it()","btn-special","","fa fa-exchange-alt");

    //     $r = ResponsePackage::getInstance();
    //     $r->setWarning(true,"Move All Item to Category","<div style='text-align:center;'>All Item in Category ".$cur->name." Will be move  </div> ".$uitable->getModal()->getForm()->getHtml());
    //     $r->addWarningButton($b);
    //     return null;
    // }

    // private function category_include(){
    //     global $db;
    //     $id = $_POST['id'];
    //     $bt = new DBTable($db,"mm_owner");
    //     $owner = $bt->select(array("subdomain"=>$_POST['subdomain']));
    //     $mod = array();
    //     if(trim($owner->category)!=""){
    //         $mod = explode(",",trim($owner->category));
    //     }
    //     if(!in_array($id,$mod)){
    //         $mod[] = $id;
    //         $bt->update(array("category"=>implode(",",$mod)),array("id"=>$owner->id));
    //     }
    // }

    // private function category_exclude(){
    //     global $db;
    //     $id = $_POST['id'];
    //     $bt = new DBTable($db,"mm_owner");
    //     $owner = $bt->select(array("subdomain"=>$_POST['subdomain']));
    //     $mod = array();
    //     if(trim($owner->category)!=""){
    //         $mod = explode(",",trim($owner->category));
    //     }
    //     if(in_array($id,$mod)){
    //         $mod = array_diff($mod, [$id]);
    //         $bt->update(array("category"=>implode(",",$mod)),array("id"=>$owner->id));
    //     }
    // }

    /* get the data detail */
    // public function detail(){
    //     $modx = $this->getDBTable()->select($_POST['id']);
    //     setSession("kr-current-printer",$_POST['id']);
    //     setSession("kr-current-printer-name",$modx->name);
    //     ob_start();
    //     unset($_POST['command']); 
    //     require_once "menuman/resource/php/printer/printer_owner.php";
    //     $result = ob_get_clean();
    //     return $result;
    // }

    // private function all_item(){
    //     $modx = $this->getDBTable()->select($_POST['id']);
    //     setSession("kr-current-printer",$_POST['id']);
    //     setSession("kr-current-printer-name",$modx->name);
    //     ob_start();
    //     unset($_POST['command']);
    //     $_POST['action']="all_item"; 
    //     require_once "menuman/resource/php/printer/printer_item.php";
    //     $result = ob_get_clean();
    //     return $result;
    // }
}