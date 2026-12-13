<?php
class KioskCommand extends DBTable{
	/**@var KioskCommand **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__c_time;
	private $__command;
	private $__params;
	private $__user;
	private $__machine;
	private $__is_taken;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskCommand($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_command"); 
	}

	public function _getId(){ 
		return $this->__id;
	}

	public function _getProp(){ 
		return $this->__prop;
	}

	public function _getCTime(){ 
		return $this->__c_time;
	}

	public function _getCommand(){ 
		return $this->__command;
	}

	public function _getParams(){ 
		return $this->__params;
	}

	public function _getUser(){ 
		return $this->__user;
	}

	public function _getMachine(){ 
		return $this->__machine;
	}

	public function _getIsTaken(){ 
		return $this->__is_taken;
	}

	public function _getAutonomous(){ 
		return $this->__autonomous;
	}

	public function _getDuplicate(){ 
		return $this->__duplicate;
	}

	public function _getOrigin(){ 
		return $this->__origin;
	}

	public function _getOriginId(){ 
		return $this->__origin_id;
	}

	public function _getTimeUpdated(){ 
		return $this->__time_updated;
	}

	public function _getOriginUpdated(){ 
		return $this->__origin_updated;
	}

	public function _setId($val){ 
		$this->__id=$val;
		return $this;
	}

	public function _setProp($val){ 
		$this->__prop=$val;
		return $this;
	}

	public function _setCTime($val){ 
		$this->__c_time=$val;
		return $this;
	}

	public function _setCommand($val){ 
		$this->__command=$val;
		return $this;
	}

	public function _setParams($val){ 
		$this->__params=$val;
		return $this;
	}

	public function _setUser($val){ 
		$this->__user=$val;
		return $this;
	}

	public function _setMachine($val){ 
		$this->__machine=$val;
		return $this;
	}

	public function _setIsTaken($val){ 
		$this->__is_taken=$val;
		return $this;
	}

	public function _setAutonomous($val){ 
		$this->__autonomous=$val;
		return $this;
	}

	public function _setDuplicate($val){ 
		$this->__duplicate=$val;
		return $this;
	}

	public function _setOrigin($val){ 
		$this->__origin=$val;
		return $this;
	}

	public function _setOriginId($val){ 
		$this->__origin_id=$val;
		return $this;
	}

	public function _setTimeUpdated($val){ 
		$this->__time_updated=$val;
		return $this;
	}

	public function _setOriginUpdated($val){ 
		$this->__origin_updated=$val;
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
		$this->__c_time = $row->c_time;
		$this->__command = $row->command;
		$this->__params = $row->params;
		$this->__user = $row->user;
		$this->__machine = $row->machine;
		$this->__is_taken = $row->is_taken;
		$this->__autonomous = $row->autonomous;
		$this->__duplicate = $row->duplicate;
		$this->__origin = $row->origin;
		$this->__origin_id = $row->origin_id;
		$this->__time_updated = $row->time_updated;
		$this->__origin_updated = $row->origin_updated;
		return $this;
	}

	public function _loadArray($array){ 
		$this->__id = $array["id"];
		$this->__prop = $array["prop"];
		$this->__c_time = $array["c_time"];
		$this->__command = $array["command"];
		$this->__params = $array["params"];
		$this->__user = $array["user"];
		$this->__machine = $array["machine"];
		$this->__is_taken = $array["is_taken"];
		$this->__autonomous = $array["autonomous"];
		$this->__duplicate = $array["duplicate"];
		$this->__origin = $array["origin"];
		$this->__origin_id = $array["origin_id"];
		$this->__time_updated = $array["time_updated"];
		$this->__origin_updated = $array["origin_updated"];
		return $this;
	}

	public function _commit(){ 
		$row = array();
		$row["prop"] = $this->__prop;
		$row["c_time"] = $this->__c_time;
		$row["command"] = $this->__command;
		$row["params"] = $this->__params;
		$row["user"] = $this->__user;
		$row["machine"] = $this->__machine;
		$row["is_taken"] = $this->__is_taken;
		$row["autonomous"] = $this->__autonomous;
		$row["duplicate"] = $this->__duplicate;
		$row["origin"] = $this->__origin;
		$row["origin_id"] = $this->__origin_id;
		$row["time_updated"] = $this->__time_updated;
		$row["origin_updated"] = $this->__origin_updated;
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