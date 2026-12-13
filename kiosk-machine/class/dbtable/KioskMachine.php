<?php
class KioskMachine extends DBTable{
	/**@var KioskMachine **/
	private static $instance;
	private $__id;
	private $__prop;
	private $__type;
	private $__name;
	private $__description;
	private $__revenue;
	private $__logo;
	private $__ip;
	private $__code;
	private $__second_delay;
	private $__off_start;
	private $__off_end;
	private $__status;
	private $__activate_trigger_command;
	private $__last_money_inserted;
	private $__last_synch;
	private $__last_message;
	private $__last_clear;
	private $__owner;
	private $__email;
	private $__cur_day;
	private $__cur_week;
	private $__cur_month;
	private $__cur_year;
	private $__this_yesterday;
	private $__this_day;
	private $__this_week;
	private $__this_month;
	private $__this_year;
	private $__cash_box;
	private $__machine_settings;
	private $__machine_currency;
	private $__refill;
	private $__refill_by;
	private $__is_dead;
	private $__qrcode;
	private $__channel_telegram;
	private $__channel_email;
	private $__autonomous;
	private $__duplicate;
	private $__origin;
	private $__origin_id;
	private $__time_updated;
	private $__origin_updated;

	public static function getInstance(Database $db){
		if(self::$instance==null){ 
			self::$instance=new KioskMachine($db); 
		}
		return self::$instance;
	}

	private function __construct(Database $db){
		parent::__construct($db,"kiosk_machine"); 
	}

	public function _getId(){ 
		return $this->__id;
	}

	public function _getProp(){ 
		return $this->__prop;
	}

	public function _getType(){ 
		return $this->__type;
	}

	public function _getName(){ 
		return $this->__name;
	}

	public function _getDescription(){ 
		return $this->__description;
	}

	public function _getRevenue(){ 
		return $this->__revenue;
	}

	public function _getLogo(){ 
		return $this->__logo;
	}

	public function _getIp(){ 
		return $this->__ip;
	}

	public function _getCode(){ 
		return $this->__code;
	}

	public function _getSecondDelay(){ 
		return $this->__second_delay;
	}

	public function _getOffStart(){ 
		return $this->__off_start;
	}

	public function _getOffEnd(){ 
		return $this->__off_end;
	}

	public function _getStatus(){ 
		return $this->__status;
	}

	public function _getActivateTriggerCommand(){ 
		return $this->__activate_trigger_command;
	}

	public function _getLastMoneyInserted(){ 
		return $this->__last_money_inserted;
	}

	public function _getLastSynch(){ 
		return $this->__last_synch;
	}

	public function _getLastMessage(){ 
		return $this->__last_message;
	}

	public function _getLastClear(){ 
		return $this->__last_clear;
	}

	public function _getOwner(){ 
		return $this->__owner;
	}

	public function _getEmail(){ 
		return $this->__email;
	}

	public function _getCurDay(){ 
		return $this->__cur_day;
	}

	public function _getCurWeek(){ 
		return $this->__cur_week;
	}

	public function _getCurMonth(){ 
		return $this->__cur_month;
	}

	public function _getCurYear(){ 
		return $this->__cur_year;
	}

	public function _getThisYesterday(){ 
		return $this->__this_yesterday;
	}

	public function _getThisDay(){ 
		return $this->__this_day;
	}

	public function _getThisWeek(){ 
		return $this->__this_week;
	}

	public function _getThisMonth(){ 
		return $this->__this_month;
	}

	public function _getThisYear(){ 
		return $this->__this_year;
	}

	public function _getCashBox(){ 
		return $this->__cash_box;
	}

	public function _getMachineSettings(){ 
		return $this->__machine_settings;
	}

	public function _getMachineCurrency(){ 
		return $this->__machine_currency;
	}

	public function _getRefill(){ 
		return $this->__refill;
	}

	public function _getRefillBy(){ 
		return $this->__refill_by;
	}

	public function _getIsDead(){ 
		return $this->__is_dead;
	}

	public function _getQrcode(){ 
		return $this->__qrcode;
	}

	public function _getChannelTelegram(){ 
		return $this->__channel_telegram;
	}

	public function _getChannelEmail(){ 
		return $this->__channel_email;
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

	public function _setType($val){ 
		$this->__type=$val;
		return $this;
	}

	public function _setName($val){ 
		$this->__name=$val;
		return $this;
	}

	public function _setDescription($val){ 
		$this->__description=$val;
		return $this;
	}

	public function _setRevenue($val){ 
		$this->__revenue=$val;
		return $this;
	}

	public function _setLogo($val){ 
		$this->__logo=$val;
		return $this;
	}

	public function _setIp($val){ 
		$this->__ip=$val;
		return $this;
	}

	public function _setCode($val){ 
		$this->__code=$val;
		return $this;
	}

	public function _setSecondDelay($val){ 
		$this->__second_delay=$val;
		return $this;
	}

	public function _setOffStart($val){ 
		$this->__off_start=$val;
		return $this;
	}

	public function _setOffEnd($val){ 
		$this->__off_end=$val;
		return $this;
	}

	public function _setStatus($val){ 
		$this->__status=$val;
		return $this;
	}

	public function _setActivateTriggerCommand($val){ 
		$this->__activate_trigger_command=$val;
		return $this;
	}

	public function _setLastMoneyInserted($val){ 
		$this->__last_money_inserted=$val;
		return $this;
	}

	public function _setLastSynch($val){ 
		$this->__last_synch=$val;
		return $this;
	}

	public function _setLastMessage($val){ 
		$this->__last_message=$val;
		return $this;
	}

	public function _setLastClear($val){ 
		$this->__last_clear=$val;
		return $this;
	}

	public function _setOwner($val){ 
		$this->__owner=$val;
		return $this;
	}

	public function _setEmail($val){ 
		$this->__email=$val;
		return $this;
	}

	public function _setCurDay($val){ 
		$this->__cur_day=$val;
		return $this;
	}

	public function _setCurWeek($val){ 
		$this->__cur_week=$val;
		return $this;
	}

	public function _setCurMonth($val){ 
		$this->__cur_month=$val;
		return $this;
	}

	public function _setCurYear($val){ 
		$this->__cur_year=$val;
		return $this;
	}

	public function _setThisYesterday($val){ 
		$this->__this_yesterday=$val;
		return $this;
	}

	public function _setThisDay($val){ 
		$this->__this_day=$val;
		return $this;
	}

	public function _setThisWeek($val){ 
		$this->__this_week=$val;
		return $this;
	}

	public function _setThisMonth($val){ 
		$this->__this_month=$val;
		return $this;
	}

	public function _setThisYear($val){ 
		$this->__this_year=$val;
		return $this;
	}

	public function _setCashBox($val){ 
		$this->__cash_box=$val;
		return $this;
	}

	public function _setMachineSettings($val){ 
		$this->__machine_settings=$val;
		return $this;
	}

	public function _setMachineCurrency($val){ 
		$this->__machine_currency=$val;
		return $this;
	}

	public function _setRefill($val){ 
		$this->__refill=$val;
		return $this;
	}

	public function _setRefillBy($val){ 
		$this->__refill_by=$val;
		return $this;
	}

	public function _setIsDead($val){ 
		$this->__is_dead=$val;
		return $this;
	}

	public function _setQrcode($val){ 
		$this->__qrcode=$val;
		return $this;
	}

	public function _setChannelTelegram($val){ 
		$this->__channel_telegram=$val;
		return $this;
	}

	public function _setChannelEmail($val){ 
		$this->__channel_email=$val;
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
		$this->__type = $row->type;
		$this->__name = $row->name;
		$this->__description = $row->description;
		$this->__revenue = $row->revenue;
		$this->__logo = $row->logo;
		$this->__ip = $row->ip;
		$this->__code = $row->code;
		$this->__second_delay = $row->second_delay;
		$this->__off_start = $row->off_start;
		$this->__off_end = $row->off_end;
		$this->__status = $row->status;
		$this->__activate_trigger_command = $row->activate_trigger_command;
		$this->__last_money_inserted = $row->last_money_inserted;
		$this->__last_synch = $row->last_synch;
		$this->__last_message = $row->last_message;
		$this->__last_clear = $row->last_clear;
		$this->__owner = $row->owner;
		$this->__email = $row->email;
		$this->__cur_day = $row->cur_day;
		$this->__cur_week = $row->cur_week;
		$this->__cur_month = $row->cur_month;
		$this->__cur_year = $row->cur_year;
		$this->__this_yesterday = $row->this_yesterday;
		$this->__this_day = $row->this_day;
		$this->__this_week = $row->this_week;
		$this->__this_month = $row->this_month;
		$this->__this_year = $row->this_year;
		$this->__cash_box = $row->cash_box;
		$this->__machine_settings = $row->machine_settings;
		$this->__machine_currency = $row->machine_currency;
		$this->__refill = $row->refill;
		$this->__refill_by = $row->refill_by;
		$this->__is_dead = $row->is_dead;
		$this->__qrcode = $row->qrcode;
		$this->__channel_telegram = $row->channel_telegram;
		$this->__channel_email = $row->channel_email;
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
		$this->__type = $array["type"];
		$this->__name = $array["name"];
		$this->__description = $array["description"];
		$this->__revenue = $array["revenue"];
		$this->__logo = $array["logo"];
		$this->__ip = $array["ip"];
		$this->__code = $array["code"];
		$this->__second_delay = $array["second_delay"];
		$this->__off_start = $array["off_start"];
		$this->__off_end = $array["off_end"];
		$this->__status = $array["status"];
		$this->__activate_trigger_command = $array["activate_trigger_command"];
		$this->__last_money_inserted = $array["last_money_inserted"];
		$this->__last_synch = $array["last_synch"];
		$this->__last_message = $array["last_message"];
		$this->__last_clear = $array["last_clear"];
		$this->__owner = $array["owner"];
		$this->__email = $array["email"];
		$this->__cur_day = $array["cur_day"];
		$this->__cur_week = $array["cur_week"];
		$this->__cur_month = $array["cur_month"];
		$this->__cur_year = $array["cur_year"];
		$this->__this_yesterday = $array["this_yesterday"];
		$this->__this_day = $array["this_day"];
		$this->__this_week = $array["this_week"];
		$this->__this_month = $array["this_month"];
		$this->__this_year = $array["this_year"];
		$this->__cash_box = $array["cash_box"];
		$this->__machine_settings = $array["machine_settings"];
		$this->__machine_currency = $array["machine_currency"];
		$this->__refill = $array["refill"];
		$this->__refill_by = $array["refill_by"];
		$this->__is_dead = $array["is_dead"];
		$this->__qrcode = $array["qrcode"];
		$this->__channel_telegram = $array["channel_telegram"];
		$this->__channel_email = $array["channel_email"];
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
		$row["type"] = $this->__type;
		$row["name"] = $this->__name;
		$row["description"] = $this->__description;
		$row["revenue"] = $this->__revenue;
		$row["logo"] = $this->__logo;
		$row["ip"] = $this->__ip;
		$row["code"] = $this->__code;
		$row["second_delay"] = $this->__second_delay;
		$row["off_start"] = $this->__off_start;
		$row["off_end"] = $this->__off_end;
		$row["status"] = $this->__status;
		$row["activate_trigger_command"] = $this->__activate_trigger_command;
		$row["last_money_inserted"] = $this->__last_money_inserted;
		$row["last_synch"] = $this->__last_synch;
		$row["last_message"] = $this->__last_message;
		$row["last_clear"] = $this->__last_clear;
		$row["owner"] = $this->__owner;
		$row["email"] = $this->__email;
		$row["cur_day"] = $this->__cur_day;
		$row["cur_week"] = $this->__cur_week;
		$row["cur_month"] = $this->__cur_month;
		$row["cur_year"] = $this->__cur_year;
		$row["this_yesterday"] = $this->__this_yesterday;
		$row["this_day"] = $this->__this_day;
		$row["this_week"] = $this->__this_week;
		$row["this_month"] = $this->__this_month;
		$row["this_year"] = $this->__this_year;
		$row["cash_box"] = $this->__cash_box;
		$row["machine_settings"] = $this->__machine_settings;
		$row["machine_currency"] = $this->__machine_currency;
		$row["refill"] = $this->__refill;
		$row["refill_by"] = $this->__refill_by;
		$row["is_dead"] = $this->__is_dead;
		$row["qrcode"] = $this->__qrcode;
		$row["channel_telegram"] = $this->__channel_telegram;
		$row["channel_email"] = $this->__channel_email;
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



	/**<<CUSTOM CODE HERE>>**/
	public function getQRCodeImagePath($id=null){
		if($id!=null){//if null then assume already loaded
			$this->_load($id);			
		}
		$str = $this->_getQrcode();
		if($str=="" || $str==null){
			$str = md5(date("Ymdhis".$this->_getId().$this->_getName()));
			$this->_setQrcode($str);
			$this->_commit();
		}

		$file = "smis-temp/".$str.".png";
		if(!file_exists($file)){
			require_once "smis-libs-out/phpqrcode/qrlib.php"; 
            QRcode::png($str,$file,QR_ECLEVEL_Q,10,3);
		}

		return $file;
	}

	public function loadKioskByName($name){
		$this->_load(array("name"=>$name));
		return $this;
	}
	/**<<END CUSTOM CODE HERE>>**/

} ?>
