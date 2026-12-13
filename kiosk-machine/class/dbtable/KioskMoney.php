<?php
class KioskMoney extends DBTable{
	/**@var KioskMoney **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__money;
	private $__currency;
	private $__code;
	private $__gen_datetime;
	private $__gen_hash;
	private $__second_delay;
	private $__machine;
	private $__dtime;
	private $__status;
	private $__tax_bind;
	private $__id_access_log;
	private $__menu;
	private $__guid;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskMoney($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_money"); 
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

	public function _getCurrency(){ 
		return $this->__currency;
	}

	public function _getCode(){ 
		return $this->__code;
	}

	public function _getGenDatetime(){ 
		return $this->__gen_datetime;
	}

	public function _getGenHash(){ 
		return $this->__gen_hash;
	}

	public function _getSecondDelay(){ 
		return $this->__second_delay;
	}

	public function _getMachine(){ 
		return $this->__machine;
	}

	public function _getDtime(){ 
		return $this->__dtime;
	}

	public function _getStatus(){ 
		return $this->__status;
	}

	public function _getTaxBind(){ 
		return $this->__tax_bind;
	}

	public function _getIdAccessLog(){ 
		return $this->__id_access_log;
	}

	public function _getMenu(){ 
		return $this->__menu;
	}

	public function _getGuid(){ 
		return $this->__guid;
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

	public function _setCurrency($val){ 
		$this->__currency=$val;
		return $this;
	}

	public function _setCode($val){ 
		$this->__code=$val;
		return $this;
	}

	public function _setGenDatetime($val){ 
		$this->__gen_datetime=$val;
		return $this;
	}

	public function _setGenHash($val){ 
		$this->__gen_hash=$val;
		return $this;
	}

	public function _setSecondDelay($val){ 
		$this->__second_delay=$val;
		return $this;
	}

	public function _setMachine($val){ 
		$this->__machine=$val;
		return $this;
	}

	public function _setDtime($val){ 
		$this->__dtime=$val;
		return $this;
	}

	public function _setStatus($val){ 
		$this->__status=$val;
		return $this;
	}

	public function _setTaxBind($val){ 
		$this->__tax_bind=$val;
		return $this;
	}

	public function _setIdAccessLog($val){ 
		$this->__id_access_log=$val;
		return $this;
	}

	public function _setMenu($val){ 
		$this->__menu=$val;
		return $this;
	}

	public function _setGuid($val){ 
		$this->__guid=$val;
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
		$this->__currency = $row->currency;
		$this->__code = $row->code;
		$this->__gen_datetime = $row->gen_datetime;
		$this->__gen_hash = $row->gen_hash;
		$this->__second_delay = $row->second_delay;
		$this->__machine = $row->machine;
		$this->__dtime = $row->dtime;
		$this->__status = $row->status;
		$this->__tax_bind = $row->tax_bind;
		$this->__id_access_log = $row->id_access_log;
		$this->__menu = $row->menu;
		$this->__guid = $row->guid;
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
		$this->__currency = $array["currency"];
		$this->__code = $array["code"];
		$this->__gen_datetime = $array["gen_datetime"];
		$this->__gen_hash = $array["gen_hash"];
		$this->__second_delay = $array["second_delay"];
		$this->__machine = $array["machine"];
		$this->__dtime = $array["dtime"];
		$this->__status = $array["status"];
		$this->__tax_bind = $array["tax_bind"];
		$this->__id_access_log = $array["id_access_log"];
		$this->__menu = $array["menu"];
		$this->__guid = $array["guid"];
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
		$row["currency"] = $this->__currency;
		$row["code"] = $this->__code;
		$row["gen_datetime"] = $this->__gen_datetime;
		$row["gen_hash"] = $this->__gen_hash;
		$row["second_delay"] = $this->__second_delay;
		$row["machine"] = $this->__machine;
		$row["dtime"] = $this->__dtime;
		$row["status"] = $this->__status;
		$row["tax_bind"] = $this->__tax_bind;
		$row["id_access_log"] = $this->__id_access_log;
		$row["menu"] = $this->__menu;
		$row["guid"] = $this->__guid;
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