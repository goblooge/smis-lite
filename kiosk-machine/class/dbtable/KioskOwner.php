<?php
class KioskOwner extends DBTable{
	/**@var KioskOwner **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__name;
	private $__username;
	private $__phone;
	private $__password;
	private $__email;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskOwner($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_owner"); 
	}

	public function _getId(){ 
		return $this->__id;
	}

	public function _getProp(){ 
		return $this->__prop;
	}

	public function _getName(){ 
		return $this->__name;
	}

	public function _getUsername(){ 
		return $this->__username;
	}

	public function _getPhone(){ 
		return $this->__phone;
	}

	public function _getPassword(){ 
		return $this->__password;
	}

	public function _getEmail(){ 
		return $this->__email;
	}

	public function _setId($val){ 
		$this->__id=$val;
		return $this;
	}

	public function _setProp($val){ 
		$this->__prop=$val;
		return $this;
	}

	public function _setName($val){ 
		$this->__name=$val;
		return $this;
	}

	public function _setUsername($val){ 
		$this->__username=$val;
		return $this;
	}

	public function _setPhone($val){ 
		$this->__phone=$val;
		return $this;
	}

	public function _setPassword($val){ 
		$this->__password=$val;
		return $this;
	}

	public function _setEmail($val){ 
		$this->__email=$val;
		return $this;
	}

	public function _load($id){ 
		$row = $this->select($id);
		$this->_loadObject($row);
		return $this;
	}

	public function _reLoad($id){ 
		if($this->_getId()!=$id){
			$this->_load($id);
		}
		return $this;
	}

	public function _loadObject($row){ 
		$this->__id = $row->id;
		$this->__prop = $row->prop;
		$this->__name = $row->name;
		$this->__username = $row->username;
		$this->__phone = $row->phone;
		$this->__password = $row->password;
		$this->__email = $row->email;
		return $this;
	}

	public function _loadArray($array){ 
		$this->__id = $array["id"];
		$this->__prop = $array["prop"];
		$this->__name = $array["name"];
		$this->__username = $array["username"];
		$this->__phone = $array["phone"];
		$this->__password = $array["password"];
		$this->__email = $array["email"];
		return $this;
	}

	public function _commit(){ 
		$row = array();
		$row["prop"] = $this->__prop;
		$row["name"] = $this->__name;
		$row["username"] = $this->__username;
		$row["phone"] = $this->__phone;
		$row["password"] = $this->__password;
		$row["email"] = $this->__email;
		if($this->__id==null){
			$this->insert($row);
			return $this->get_inserted_id();
		}else{
			$this->insertOrUpdate($row,array("id"=>$this->__id));
			return $this->__id;
		}
		return $this;
	}



	/**<<CUSTOM CODE HERE>>**//**<<END CUSTOM CODE HERE>>**/

} ?>