<?php 
require_once "smis-base/class/SessionResponder.php";
class ModifierResponder extends SessionResponder{
    private static $object;
    public function command($command){
		if($command=="sorting"){
            $this->response_pack = new ResponsePackage();	
			$this->sorting();
            $this->response_pack->setContent(1);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
            return $this->response_pack->getPackage();
		}else{
            return parent::command($command);
		}
    }

    public static function getInstance($dbtable,$uitable,$adapter){
        if(self::$object==null){
            self::$object = new ModifierResponder("tbl-modifier-responder",null,"group_id",$dbtable,$uitable,$adapter);
        }
        return self::$object;
    }

    public function sorting(){
        global $querylog;
        $itemlist = getSession($this->sessionname);
        $list = $_POST['list'];
        $order = array();
        foreach($list as $x){
            $id_item = $x['id'];
            $order_number = $x['order_number']*1;
            $itemlist[$id_item]['order_number'] = $order_number+1;
            $order[$id_item] = $itemlist[$id_item];
        }
        $querylog->addMessage(json_encode($order));
        $this->setData($order);
    }

    public function commit($idpaket){
        parent::commit($idpaket);
        global $db;
        require_once "menuman/function/clean_modifier.php";
        clean_modifier($db);
    }
}