<?php 

class SessionResponder extends DBResponder{

    public $sessionname  = "";
    public $parent_id_column = "";
    public $price_column = "";
    public $parent_id = ""; 



    public function __construct($sessionname, $price_column, $parent_id_column, MySQLTable $dbtable, ?Table $uitable = null, ?ArrayAdapter $adapter = null){
        parent::__construct($dbtable,$uitable,$adapter);
        $this->sessionname  = $sessionname ;
        $this->parent_id_column = $parent_id_column;
        $this->price_column = $price_column;
    }

	public function command($command){
        if($command=="summary"){
            $this->response_pack = ResponsePackage::getInstance();
            $this->response_pack->setContent($this->getTotal());
			return $this->response_pack->getPackage();
        }else {
            return parent::command($command);
        }
    }

    public function setParentID($id){
        $this->parent_id = $id;
        return $this;
    }

	public function view(){
		global $querylog;
		$kriteria			 = isset($_POST['kriteria'])?$_POST['kriteria']:""; 
		$kriteria			 = $this->dbtable->escaped_string($kriteria);
		$number				 = (isset($_POST['number']) && $_POST['number']!="")?$_POST['number']:0;
		$max				 = isset($_POST['max'])?$_POST['max']:"10";		
		$page				 = 0;
		$data = array();
		if( !issetSession($this->sessionname) ){
			$this->dbtable->setShowAll(true);
            $this->dbtable->addCustomKriteria(" ".$this->parent_id_column." "," = '".$this->parent_id."' ");
			$d	= $this->dbtable->view("",0);
			$page				 = $d['page'];
			$dtx				 = $d['data'];
			foreach($dtx as $x){
				$onearray = (array) $x;
				$iditem = $onearray['id'];
				$data[$iditem] = $onearray; 
			}
			$max_page			 = $d['max_page'];
			setSession($this->sessionname,$data);
			$querylog->addMessage("LOAD FORM DB ".$this->sessionname);
		}else{
			$data				 = getSession($this->sessionname);
			$querylog->addMessage("LOAD FORM SESSION ".$this->sessionname);
		}

		if($this->isSession()){
			global $querylog;
			$querylog->addMessage("THIS IS SESSION DATA");
			$querylog->addMessage(json_encode($data));
		}

		$max_page			 = 1;
		$this->adapter->setNumber($page*$max);
		$uidata				 = $this->adapter->getContent($data);
		$this->uitable->setContent($uidata);
		$list				 = $this->uitable->getBodyContent();
		$pagination			 = $this->uitable->getPagination($page,3,$max_page);		
		$json['list']		 = $list;

		$json['debug']		 = $this->debug;
		$json['dbtable']	 = $data;
		$json['pagination']	 = $pagination->getHtml();
		$json['number']		 = $page;
		$json['number_p']	 = $number;
		return $json;
	}

    public function save(){
		$data					= $this->postToArray();
		$id['id']				= $this->getPost("id", 0);
		if($id['id']==0 || $id['id']==""){
            if(!issetSession($this->sessionname)){
				setSession($this->sessionname,array());
            }
            $newid = md5($this->sessionname ." ".date("Y-m-d H:i:s"));
            $data['id'] = $newid;
			setSessionContent($this->sessionname,$newid,$data);			
            $id['id']			= $newid;
			$success['type']	= 'insert';
		}else {
            $newid= $id['id'];
			setSessionContent($this->sessionname,$newid,$data);
			$success['type']	= 'update';
		}
		$success['id']			= $id['id'];
		$success['success']		= 1;
		return $success;
	}

    public function edit(){
		$id		= $_POST['id'];
		$row	=  getSessionContent($this->sessionname,$id);
        $row['id'] = $id;
		return $row;
	}
	

    public function delete(){
		$newid				= $_POST['id'];
		unsetSessionContent($this->sessionname,$newid);
		$success['success']		= 1;
		return $success;
	}


    public function getData(){
        return getSession($this->sessionname);
    }

	public function setData($data){
		setSession($this->sessionname,$data);
		return $this;
	}

    public function getTotal(){
		if(!$this->isSession()){
			$this->view("","");
		}
        $total = 0;
        $array = getSession($this->sessionname);
        foreach($array as $x){
            $total += $x[$this->price_column];
        }            
        return $total;
    }

	public function count(){
		return count(getSession($this->sessionname));
	}

	public function isSession(){
		return issetSession($this->sessionname);
	}

	public function commit($idpaket){
		global $db;
		if(!$this->isSession()){
			return;
		}
		$array = getSession($this->sessionname);
		$current_post = $_POST;
		$query = "SELECT id FROM ".$this->dbtable->getName()." WHERE ".$this->parent_id_column." = ".$idpaket." ".$this->getDBTable()->getCustomKriteria();
		$list = $db ->get_result($query);

		
		$query = "UPDATE  ".$this->dbtable->getName()." SET prop='del' WHERE ".$this->parent_id_column." = ".$idpaket." ".$this->getDBTable()->getCustomKriteria();
		$db ->query($query);

		$oldid = array();
		$total_item = 0;
		foreach($list as $theid){
			$total_item++;
			$oldid[$total_item] = $theid->id;
		}

		$current_item = 0;
		$this->setExistIncludeDel(true);
        foreach($array as $x){
			$current_item++;
            $x[$this->parent_id_column] = $idpaket;
			$x['prop'] = "";
			unset($x['id']);
			
			if(isset($oldid[$current_item])){
				$x['id'] = $oldid[$current_item];
			}
			$_POST=$x;
			parent::save();
        }
		$_POST = $current_post;
		unsetSession($this->sessionname);
	}

	public function clearSession() {
		unsetSession($this->sessionname);
	}

	public function emptySession() {
		setSession($this->sessionname,array());
	}
	
}

?>
