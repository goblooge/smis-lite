<?php
class KioskMoneyBox extends DBTable{
	/**@var KioskMoneyBox **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__money;
	private $__stored_box;
	private $__inhibited;
	private $__route;
	private $__currency;
	private $__machine;
	private $__type;
	private $__max_item;
	private $__min_item;
	private $__ctime;
	private $__last_warning;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskMoneyBox($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_money_box"); 
	}

	public function _getId(){ 
		return $this->__id;
	}

	public function _getProp(){ 
		return $this->__prop;
	}

	public function _getMoney(){ 
		return $this->__money;
	}

	public function _getStoredBox(){ 
		return $this->__stored_box;
	}

	public function _getInhibited(){ 
		return $this->__inhibited;
	}

	public function _getRoute(){ 
		return $this->__route;
	}

	public function _getCurrency(){ 
		return $this->__currency;
	}

	public function _getMachine(){ 
		return $this->__machine;
	}

	public function _getType(){ 
		return $this->__type;
	}

	public function _getMaxItem(){ 
		return $this->__max_item;
	}

	public function _getMinItem(){ 
		return $this->__min_item;
	}

	public function _getCtime(){ 
		return $this->__ctime;
	}

	public function _getLastWarning(){ 
		return $this->__last_warning;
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

	public function _setMoney($val){ 
		$this->__money=$val;
		return $this;
	}

	public function _setStoredBox($val){ 
		$this->__stored_box=$val;
		return $this;
	}

	public function _setInhibited($val){ 
		$this->__inhibited=$val;
		return $this;
	}

	public function _setRoute($val){ 
		$this->__route=$val;
		return $this;
	}

	public function _setCurrency($val){ 
		$this->__currency=$val;
		return $this;
	}

	public function _setMachine($val){ 
		$this->__machine=$val;
		return $this;
	}

	public function _setType($val){ 
		$this->__type=$val;
		return $this;
	}

	public function _setMaxItem($val){ 
		$this->__max_item=$val;
		return $this;
	}

	public function _setMinItem($val){ 
		$this->__min_item=$val;
		return $this;
	}

	public function _setCtime($val){ 
		$this->__ctime=$val;
		return $this;
	}

	public function _setLastWarning($val){ 
		$this->__last_warning=$val;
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
		$this->__money = $row->money;
		$this->__stored_box = $row->stored_box;
		$this->__inhibited = $row->inhibited;
		$this->__route = $row->route;
		$this->__currency = $row->currency;
		$this->__machine = $row->machine;
		$this->__type = $row->type;
		$this->__max_item = $row->max_item;
		$this->__min_item = $row->min_item;
		$this->__ctime = $row->ctime;
		$this->__last_warning = $row->last_warning;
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
		$this->__money = $array["money"];
		$this->__stored_box = $array["stored_box"];
		$this->__inhibited = $array["inhibited"];
		$this->__route = $array["route"];
		$this->__currency = $array["currency"];
		$this->__machine = $array["machine"];
		$this->__type = $array["type"];
		$this->__max_item = $array["max_item"];
		$this->__min_item = $array["min_item"];
		$this->__ctime = $array["ctime"];
		$this->__last_warning = $array["last_warning"];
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
		$row["money"] = $this->__money;
		$row["stored_box"] = $this->__stored_box;
		$row["inhibited"] = $this->__inhibited;
		$row["route"] = $this->__route;
		$row["currency"] = $this->__currency;
		$row["machine"] = $this->__machine;
		$row["type"] = $this->__type;
		$row["max_item"] = $this->__max_item;
		$row["min_item"] = $this->__min_item;
		$row["ctime"] = $this->__ctime;
		$row["last_warning"] = $this->__last_warning;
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