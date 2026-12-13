<?php
class KioskMachineMessage extends DBTable{
	/**@var KioskMachineMessage **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__c_time;
	private $__priority;
	private $__message;
	private $__title;
	private $__kiosk;
	private $__is_clear;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskMachineMessage($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_machine_message"); 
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

	public function _getPriority(){ 
		return $this->__priority;
	}

	public function _getMessage(){ 
		return $this->__message;
	}

	public function _getTitle(){ 
		return $this->__title;
	}

	public function _getKiosk(){ 
		return $this->__kiosk;
	}

	public function _getIsClear(){ 
		return $this->__is_clear;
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

	public function _setPriority($val){ 
		$this->__priority=$val;
		return $this;
	}

	public function _setMessage($val){ 
		$this->__message=$val;
		return $this;
	}

	public function _setTitle($val){ 
		$this->__title=$val;
		return $this;
	}

	public function _setKiosk($val){ 
		$this->__kiosk=$val;
		return $this;
	}

	public function _setIsClear($val){ 
		$this->__is_clear=$val;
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
		$this->__priority = $row->priority;
		$this->__message = $row->message;
		$this->__title = $row->title;
		$this->__kiosk = $row->kiosk;
		$this->__is_clear = $row->is_clear;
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
		$this->__priority = $array["priority"];
		$this->__message = $array["message"];
		$this->__title = $array["title"];
		$this->__kiosk = $array["kiosk"];
		$this->__is_clear = $array["is_clear"];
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
		$row["priority"] = $this->__priority;
		$row["message"] = $this->__message;
		$row["title"] = $this->__title;
		$row["kiosk"] = $this->__kiosk;
		$row["is_clear"] = $this->__is_clear;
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