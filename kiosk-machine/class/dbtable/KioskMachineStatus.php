<?php
class KioskMachineStatus extends DBTable{
	/**@var KioskMachineStatus **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__money;
	private $__payout;
	private $__cashbox;
	private $__is_inhibited;
	private $__route;
	private $__min;
	private $__max;
	private $__kiosk;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskMachineStatus($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_machine_status"); 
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

	public function _getPayout(){ 
		return $this->__payout;
	}

	public function _getCashbox(){ 
		return $this->__cashbox;
	}

	public function _getIsInhibited(){ 
		return $this->__is_inhibited;
	}

	public function _getRoute(){ 
		return $this->__route;
	}

	public function _getMin(){ 
		return $this->__min;
	}

	public function _getMax(){ 
		return $this->__max;
	}

	public function _getKiosk(){ 
		return $this->__kiosk;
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

	public function _setPayout($val){ 
		$this->__payout=$val;
		return $this;
	}

	public function _setCashbox($val){ 
		$this->__cashbox=$val;
		return $this;
	}

	public function _setIsInhibited($val){ 
		$this->__is_inhibited=$val;
		return $this;
	}

	public function _setRoute($val){ 
		$this->__route=$val;
		return $this;
	}

	public function _setMin($val){ 
		$this->__min=$val;
		return $this;
	}

	public function _setMax($val){ 
		$this->__max=$val;
		return $this;
	}

	public function _setKiosk($val){ 
		$this->__kiosk=$val;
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
		$this->__payout = $row->payout;
		$this->__cashbox = $row->cashbox;
		$this->__is_inhibited = $row->is_inhibited;
		$this->__route = $row->route;
		$this->__min = $row->min;
		$this->__max = $row->max;
		$this->__kiosk = $row->kiosk;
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
		$this->__payout = $array["payout"];
		$this->__cashbox = $array["cashbox"];
		$this->__is_inhibited = $array["is_inhibited"];
		$this->__route = $array["route"];
		$this->__min = $array["min"];
		$this->__max = $array["max"];
		$this->__kiosk = $array["kiosk"];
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
		$row["payout"] = $this->__payout;
		$row["cashbox"] = $this->__cashbox;
		$row["is_inhibited"] = $this->__is_inhibited;
		$row["route"] = $this->__route;
		$row["min"] = $this->__min;
		$row["max"] = $this->__max;
		$row["kiosk"] = $this->__kiosk;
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