<?php 

class ModifierListResponder extends DBResponder{
    public function command($command){
		if($command=="modifier_exclude"){
            $this->modifier_exclude();
            $this->response_pack = new ResponsePackage();
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
		}else if($command=="modifier_include"){
            $this->modifier_include();
            $this->response_pack = new ResponsePackage();
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
		}else{
            return parent::command($command);
		}
    }

    private function modifier_include(){
        global $db;
        $id = $_POST['id'];
        $bt = new DBTable($db,"mm_owner");
        $owner = $bt->select(array("subdomain"=>$_POST['subdomain']));
        $mod = array();
        if(trim($owner->modifier)!=""){
            $mod = explode(",",trim($owner->modifier));
        }
        if(!in_array($id,$mod)){
            $mod[] = $id;
            $bt->update(array("modifier"=>implode(",",$mod)),array("id"=>$owner->id));
        }
        
        
    }

    private function modifier_exclude(){
        global $db;
        $id = $_POST['id'];
        $bt = new DBTable($db,"mm_owner");
        $owner = $bt->select(array("subdomain"=>$_POST['subdomain']));
        $mod = array();
        if(trim($owner->modifier)!=""){
            $mod = explode(",",trim($owner->modifier));
        }
        if(in_array($id,$mod)){
            $mod = array_diff($mod, [$id]);
            $bt->update(array("modifier"=>implode(",",$mod)),array("id"=>$owner->id));
        }
    }

    public function delete(){
		$id['id']				= $_POST['id'];
		if($this->dbtable->isRealDelete()){
			$result				= $this->dbtable->delete($id['id']);
		}else{
            $data['prop']		= "del";
            foreach($this->column_on_del as $col){
                if(isset($_POST[$col])){
                    $data[$col] =  $_POST[$col];
                }
            }
			$result				= $this->dbtable->update($data,$id);
		}
		$success['success']		= 1;
		if($result==='false') {
			$success['success']	= 0;
		}

        /**adding to delete the child on mm_modifier */
        $query = "UPDATE mm_modifier set prop='del' WHERE group_id  = '".$_POST['id']."' ";
        $this->getDB()->query($query);

		return $success;
    }

    /* get the data detail */
    public function detail(){
        $modx = $this->getDBTable()->select($_POST['id']);
        setSession("kr-current-modifier",$_POST['id']);
        setSession("kr-current-modifier-name",$modx->group_name);
        ob_start();
        unset($_POST['command']); 
        require_once "menuman/resource/php/modifier/modifier_owner.php";
        $result = ob_get_clean();
        return $result;
    }
}