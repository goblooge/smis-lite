<?php

/**
 * 
 * this class represent of Controller in MVC of Safethree
 * most of this class using Facade and Bridge Design Pattern that combining 
 * several methode from DBTable, Adapter and Table.
 * this Class used with javascript TableAction in javascript
 * for handling Insert, View, Update, Delete from TableAction in javascript
 * all db responder response is a Package from ResponsePackage Class.
 * 
 * @see ResponsePackage
 * @see Table
 * @see Adapter
 * @see DBTable
 * @author goblooge
 * @since 12 Januari 2014
 * @copyright Nurul Huda <goblooge@gmail.com>
 * @version 3.4
 */

class DBResponder extends Responder{
    /*@var DBTable*/
	protected $dbtable;
	/*@var Table*/
	protected $uitable;
	/*@var ArrayAdapter*/
	protected $adapter;
	/*@var bool*/
	protected $debug;
	/*@var Array*/
	protected $column;
	/*@var Array*/
	protected $column_json;
	/*@var Array*/
	protected $column_comma;
	/*@var Array*/
	protected $column_fix_value;	
	/*@var bool*/
	protected $is_adapter_for_select;
	/*@var bool*/
	protected $include_adapter_data;
	/*@var bool*/
	protected $include_raw_data;
	/*@var bool*/
	protected $is_exist_include_del;
	/*@var ResponsePackage*/
	protected $response_pack;
	/*@var Array*/
	protected $upsave_condition;
	/*@var bool*/
	protected $is_add_enable;
	/*@var bool*/
	protected $is_edit_enable;
	/*@var bool*/
	protected $is_select_enabled;
	/*@var bool*/
	protected $is_del_enable;
	/*@var bool*/
	protected $is_print_enable;
    /*@var bool*/
	protected $is_use_prop;
	/**@var Array */
    protected $column_detail;
    /**@var Array */
    protected $column_on_del;
    /**@var Array */
    protected $base64_column;

    protected $detail_title;
	/**@var int */
    protected $is_auto_take_id;
	/**@var string */
    protected $auto_take_id_completed_column;
	
	protected $allow_truncate;
    /**@var Array */
    
	
	function __construct(MySQLTable $dbtable, ?Table $uitable = null, ?ArrayAdapter $adapter = null){
		$this->dbtable					= $dbtable;
		$this->uitable					= $uitable;
		$this->adapter					= $adapter;
		$this->debug					= false;
		$this->column					= $this->dbtable->getcolumn();
		$this->column_fix_value			= array();
		$this->is_adapter_for_select	= false;
		$this->column_json				= array();
		$this->column_comma				= array();
		$this->include_adapter_data		= false;
		$this->include_raw_data			= false;
		global $DEBUGGABLE;
		$this->setDebuggable($DEBUGGABLE=="1");
		$this->is_add_enable			= true;
		$this->is_edit_enable			= true;
		$this->is_auto_take_id			= false;
		$this->auto_take_id_completed_column			= null;
		$this->is_del_enable			= true;
		$this->is_print_enable			= true;
		$this->is_select_enabled		= true;
		$this->is_exist_include_del		= false;
        $this->upsave_condition			= null;
		$this->is_use_prop				= true;
        $this->column_detail			= null;
        $this->column_on_del            = array();
		$this->base64_column			= array();
		$this->detail_title				= "";
		$this->allow_truncate			= false;
    }

	public function setAutoTakeID($enabled=true,$column_marker="completed"){
		$this->is_auto_take_id = $enabled;
		$this->auto_take_id_completed_column = $column_marker;
	}

	
    public function saveImage($img,$name){
        $uid = $name."_".uniqid();
        $img = str_replace('data:image/png;base64,', '', $img);  
        $img = str_replace(' ', '+', $img);  
        $data = base64_decode($img);  
        $file = "smis-upload/". $uid . '.png';  
        file_put_contents($file, $data); 
        return $uid.".png";
    }

	public function addBase64Column($c){
		$this->base64_column[] = $c;
	}

	/**set truncate system enabled */
	public function setTruncate($enabled){
		$this->allow_truncate=$enabled;
		$this->uitable->setTruncateEnable($enabled);
	}

	public function saveToImage($img,$name){
		$uid = $name."_".uniqid();
        $img = str_replace('data:image/png;base64,', '', $img);  
        $img = str_replace(' ', '+', $img);  
        $data = base64_decode($img);  
        $file = "smis-upload/". $uid . '.png';  
        file_put_contents($file, $data); 
        return $uid.".png";
	}
    
    public function setColumn($column=null){
        if($column==null){
            $this->column					= $this->dbtable->getcolumn();
        }else{
            $this->column = $column;
        }
        return $this;
    }
	    
    public function setProUsability($use){
        $this->is_use_prop				= $use;
        return $this;
    }

    public function addColumnOnDel($column){
        $this->column_on_del [] = $column;
        return $this;
    }
    
    public function addUpSaveWarp($name,$value){
        if($this->upsave_condition==null){
			$this->upsave_condition		= array();
		}
        $this->upsave_condition[$name]	= $value;
        return $this;
    }
    
	public function setExistIncludeDel($include){
		$this->is_exist_include_del		= $include;
		return $this;
	}
	
	public function setAdapter($adapter){
		$this->adapter					= $adapter;
		return $this;
	}
	
	public function setAddEnable($enabled){
		$this->is_add_enable			= $enabled;
		return $this;
	}
	
	public function setDelEnable($enabled){
		$this->is_del_enable			= $enabled;
		return $this;
	}
	
	public function setEditEnable($enabled){
		$this->is_edit_enable			= $enabled;
		return $this;
	}
	
	public function setPrintEnable($enabled){
		$this->is_print_enable			= $enabled;
		return $this;
	}
	
	public function isDelEnable(){
		return $this->is_del_enable;
	}
	
	public function isEditEnable(){
		return $this->is_edit_enable;
	}
	
	public function isPrintEnable(){
		return $this->is_print_enable;
	}
	
	/**
	 * set your own value
	 * @param unknown $name
	 * @param unknown $value
	 */
	public function addColumnFixValue($name,$value){
		$this->column_fix_value[$name]	= $value;
		return $this;
	}

	public function setIncludeAdapterData($use){
		$this->include_adapter_data		= $use;
		return $this;
	}
	
	public function setIncludeRawData($use){
		$this->include_raw_data			= $use;
		return $this;
	}
	
	/**
	 * if there option that is json
	 * @param array $array
	 */
	public function setJsonColumn(Array $array){
		$this->column_json				= $array;
		return $this;
	}

	/**
	 * if there option that is comma separated
	 * @param array $array
	 */
	public function setCommaColumn(Array $array){
		$this->column_comma				= $array;
		return $this;
	}
	
	public function setUseAdapterForSelect($use){
		$this->is_adapter_for_select	= $use;
		return $this;
	}
	
	public function getUITable(){
		return $this->uitable;
	}
    
    /**
     * @brief set the ui table in responder
     * @param Table $uitable 
     * @return  this
     */
    public function setUITable($uitable){
		$this->uitable					= $uitable;
        return $this;
	}
	
	/**
	 * get DBTable Object
	 * @return DBTable
	 */
	public function getDBTable(){
		return $this->dbtable;
    }
    
    /**
     * set DBTable Object
     * @param DBTable $dbtable was DBTable Object
     * @return DBResponder
     */
    public function setDBTable(DBTable $dbtable){
        $this->dbtable = $dbtable;
        $this->setColumn();
        return $this;
    }

	/**
	 * get the Database Object
	 * @return Database
	 */
	public function getDB(){
		return $this->dbtable->get_db();
	}

	/**
	 * add column detail in system
	 * for viewing
	 * @param $key was the name of key
	 * @param $column_name was the column name in database
	 */
	public function addDetail($key,$column_name,$format="text"){
		if($this->column_detail==null){
			$this->column_detail = array();
		}
		$this->column_detail[$key] = array("column"=>$column_name,"format"=>$format);
		return $this;
	}

	/**
	 * @brief setting the detail title on system
	 * @param $title is the detail title
	 */
	public function setDetailTitle($title){
		$this->detail_title = $title;
		return $this;
	}
	
	/**
	 * this function is used for selecting the correct 
	 * response based on the command that it got.
	 * this methode is use for selecting the correct command.
	 * each command will have different respose.
	 * and this function will pack it as Package using ResponsePackage Class
	 * 
	 * @see ResponsePackage
	 * @param string $command
	 * @return ResponsePackage pakage
	 */
	public function command($command){	
		$this->response_pack = ResponsePackage::getInstance();	
		if($command=="list"){
			$content		 = $this->view();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=='save' && $this->getAddCapability()){
            $content		 = null;
            if(isset($_POST['id_clone']) && $_POST['id_clone']!="0"){
                $content		 = $this->cloning($_POST['id_clone']);
            }else{
                $content		 = $this->save();
            }
            
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			if($content['success']==0){
                $this->response_pack->setAlertVisible(true);
                $this->response_pack->setAlertContent("Saving Fail", "Data Saving Process Fail.. See Log to Trace Error", ResponsePackage::$TIPE_WARNING);
            }else{
                $this->response_pack->setAlertVisible(true);
                $this->response_pack->setAlertContent("Data Saved", "Your Data Had Been Saved", ResponsePackage::$TIPE_INFO);                
            }
		}else if($command=='autosave' && $this->getAddCapability()){
            $content		 = null;
            $content		 = $this->save();            
			$this->response_pack->setContent($content);
		}else if($command=="del" && $this->getDeleteCapability()){
			$content		 = $this->delete();
            if($content['success']==1){
                $this->response_pack->setAlertContent("Data Removed", "Your Data Had Been Removed", ResponsePackage::$TIPE_INFO);
            }else{
                $this->response_pack->setAlertContent("Data Not Removed", "Your Data Not Removed", ResponsePackage::$TIPE_INFO);    
            }
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			$this->response_pack->setAlertVisible(true);			
		}else if($command=="bulk_del" && $this->getDeleteCapability()){
            $total = count($_POST['id']);
			$content		 = $this->bulk_delete();
            if($content['success']>0){
                $this->response_pack->setAlertContent("Data Removed", "Your Data Had Been Removed ".$content['success']." of ".$total, ResponsePackage::$TIPE_INFO);
            }else{
                $this->response_pack->setAlertContent("Data Not Removed", "Your Data Not Removed", ResponsePackage::$TIPE_INFO);    
            }
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			$this->response_pack->setAlertVisible(true);			
		}else if($command=="save_bulk"){
            $c = ResponsePackage::getInstance();
            $c->setContent("");
            $c->setAlert(true,"Save Success","Success Save");
			$this->save_bulk();
            return $c->getPackage();
        }else if($command=="truncate" && $this->allow_truncate){
			$content		 = $this->truncate();
            $this->response_pack->setAlertContent("Data Empty", "Table has been cleared", ResponsePackage::$TIPE_DANGER);
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			$this->response_pack->setAlertVisible(true);			
		}else if($command=="edit" && $this->getEditCapability()){
			$content		 = $this->edit();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="take_id"){
			$content		 = $this->take_id();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="select" && $this->getSelectCapability()){
			$content		 = $this->select();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="reload" ){
			$content		 = $this->reload();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="print-element"){
			$content		 = $this->printing("print-element");
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="printing"){
			$content		 = $this->printing();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="print-selected"){
			$content		 = $this->printSelected();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="mail-element"){
			$content		 = $this->mail_element();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="mail"){
			$content		 = $this->mail();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="excel"){
			$this->excel();
			return NULL;
		}else if($command=="excel-element"){
			$this->excel_element();
			return NULL;
		}else if($command=="pdf"){
			$content		 = $this->pdf();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="pdf-element"){
			$content		 = $this->pdf_element();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="multipart_view"){
			$content		 = $this->multipart_view();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else if($command=="detail"){
			$content		 = $this->detail();
			$this->response_pack->setContent($content);
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
		}else{
			$this->response_pack->setStatus(ResponsePackage::$STATUS_OK);
			$this->response_pack->setWarning(true, "Operation not Permitted !!","You have no permission to do this operation !!! ");
			if($command=="save") $this->response_pack->setContent("");
			else $this->response_pack->setContent(NULL);
		}
		return $this->response_pack->getPackage();
    }

	public function isAutoTakeID(){
		return $this->is_auto_take_id;
	}

	public function take_id(){
		if($this->auto_take_id_completed_column==null){
			return array();
		}
		$row = $this->getDBTable()->select(array($this->auto_take_id_completed_column=>0));
		if($row!=null){
			$_POST['id'] = $row->id;
		}else{
			$this->getDBTable()->insert(array());
			$id = $this->getDBTable()->get_inserted_id();
			$_POST['id'] = $id;
		}
		return $this->edit();
	}

	public function save_bulk(){
        $idl = $_POST['id'];
		foreach($idl as $idx){
			$_POST['id'] = $idx;
			$this->save();
		}
		$_POST['id'] = $idl;
    }

	public function truncate(){
		$this->dbtable->truncate();
	}
    
	public function printSelected(){
		$idx = $_POST['id'];
		$result = "";
		foreach($idx as $id){
			$this->dbtable->addCustomKriteria($this->dbtable->getName().".id","='".$id."'");
			$d			= $this->dbtable->view("","0");
			$data		= $d['data'];
			$uidata		= $this->adapter->getContent($data);
			$_POST['id'] = $id;
			$raw		= $this->select();
			$row		= $uidata[0];
			$result .= "<div class='clear'></br></div>".$this->uitable->getPrintedElement($raw,$row);
		}
		return $result;
	}
    
	
    /* get the data detail */
    public function detail(){
       $this->getDBTable()->setFetchMethode(DBTable::$ARRAY_FETCH);
       $x		= $this->select();
       $id		= $_POST['id'];
       $table	= new TablePrint("");
       $table	->setDefaultBootrapClass(true);
	   if($this->detail_title==""){
			$table	->addColumn("Data of : [ <strong>".$id."</strong> ]",2,1,"title");
	   }else{
			$table	->addColumn($this->detail_title,2,1,"title");
	   }
	   $table	->setMaxWidth(false);
	   
	   	if($this->column_detail==null){
			foreach($x as $n=>$v){
				if(is_int($n)){
				  continue;
				}  
				$table ->addColumn($n,1,1)
					   ->addColumn($v,1,1)
					   ->commit("body");
			}
	   	}else{
			foreach($this->column_detail as $name=>$ctx){
				$db_column = $ctx['column'];
				$db_value  = $x[$db_column];
				$format	   = $ctx['format'];
				if($format!="text"){
					$db_value = ArrayAdapter::format($format,$db_value);
				}
				$table ->addColumn($name,1,1)
					   ->addColumn($db_value,1,1)
					   ->commit("body");
			}
		} 
       return $table->getHtml();
    }
	
	private function multipart_view(){
		$query = $this->dbtable->getQueryCount("");
		$total = $this->dbtable->get_db()->get_var($query);
		return $total;
	}
	
	protected function getPost($name,$default){
        if(isset($this->column_fix_value[$name]))
            return $this->column_fix_value[$name];
		if(isset($_POST[$name]))
			return $_POST[$name];
		return $default;
	}
	
	/**
	 * get Capability to add item
	 */
	public function getAddCapability(){
		 if( $this->is_add_enable) {
			 return true;
		 }
		return $this->getEditCapability();
	}
	
	/**
	 * get Capability to Select Item
	 */
	public function getSelectCapability(){
		 return ( $this->is_select_enabled );
	}
	
	/**
	 * get Capability to Delete Item
	 */
	public function getDeleteCapability(){
		return ($this->is_del_enable);
		
	}
	
	/**
	 * get Capability to Edit
	 */
	public function getEditCapability(){
		return($this->is_edit_enable);
	}
	
	/**
	 * handling excel creation when header menu excel button
	 * clicked. it's used simple excel library that only work for several and simple 
	 * excel code creation
	 */
	public function excel(){
		global $user;
		loadLibrary("smis-libs-function-export");
		$kriteria		= isset($_POST['kriteria'])?$_POST['kriteria']:""; 
		$kriteria		= $this->dbtable->escaped_string($kriteria);
		$number			= (isset($_POST['number']) && $_POST['number']!="")?$_POST['number']:0;
        $max			= isset($_POST['max'])?$_POST['max']:"10";
        $page           = isset($_POST['page'])?$_POST['page]']:"0";
		$this->dbtable->setMaximum($max);		
		$d			= $this->dbtable->view($kriteria,$number);
		$start_number		= $page*$max;
		$this->adapter->setNumber($start_number);
		$data			= $d['data'];
		$uidata			= $this->adapter->getContent($data);
		$filename		= $this->dbtable->getName();
		$filename	   .= "-".$kriteria;
		$filename	   .= " [ ".($start_number)." - ".($start_number+count($uidata))." ]";
		$filename	   .= " ( ".ArrayAdapter::format("date d M Y H:i:s", date("Y-m-d H:i:s")).") ";
		$filename	   .= " - ".$user->getNameOnly();
		createExcel($filename, $uidata);
		return;
	}

	public function pdf(){
		echo "Override PDF function in DBResponder";
		return;
	}
	
	public function reload(){
		return $this->uitable->getHtml();
	}
	
	public function excel_element(){
		echo "Override Excel_Element Function in DBResponder";
	}

	public function pdf_element(){
		echo "Override PDF_Element Function in DBResponder";
	}
	
	/**
	 * this is Facade Design Patern
	 * print single or several data from current Table in Database.
	 * what this function do is.
	 * 1. get the id of data that need to be print from post
	 * 2. search single row of the raw data in database using DBTable Class.
	 * 3. Adapt the raw data using Adapter for suitable purpose.
	 * 4. class Function getPrintedElement or getPrinted that will return string of how this each single data of this databse will be print
	 *   a. getPrintedElement will return single data for print purpose.
	 *   b. getPrined will return several data for print purpose (usually for table)
	 * @return string of HTML that viewing data for print purpose.
	 */
	public function printing(){
		$id 			= $_POST['id'];
		$this->dbtable->addCustomKriteria($this->dbtable->getViewTableName().".id","='".$id."'");
		$d				= $this->dbtable->view("","0");
		$data			= $d['data'];
		$uidata			= $this->adapter->getContent($data);
		$raw			= $this->select($id);
		$row			= $uidata[0];
		$slug			= $_POST['slug'];
		$print_data		= "";		
		if($slug=="print-element"){
			$print_data = $this->uitable->getPrintedElement($raw,$row); 
		}else{
			$print_data = $this->uitable->getPrinted($raw,$row,$slug);
		}
		return $print_data;
	}
	
	/**
	 * this is Facade Design Patern
	 * print single data from current Table in Database.
	 * what this function do is.
	 * 1. get the id of data that need to be print from post
	 * 2. search single row of the raw data in database using DBTable Class.
	 * 3. Adapt the raw data using Adapter for suitable purpose.
	 * 4. call Function getPrintedElement of Table that will return string of how this each single data of this databse will be print
	 * @return string of HTML that viewing single data for print purpose.
	 */
	public function printElement(){
		$id			= $_POST['id'];
		$this->dbtable->addCustomKriteria($this->dbtable->getName().".id","='".$id."'");
		$d			= $this->dbtable->view("","0");
		$data		= $d['data'];
		$uidata		= $this->adapter->getContent($data);
		$raw		= $this->select();
		$row		= $uidata[0];
		return $this->uitable->getPrintedElement($raw,$row);
    }
    
    public function mail_element(){
        $id         = $_POST['id'];
		$x = $this->getDBTable()->select($id);
        $email =  $this->uitable->getMailElement($x);
        $this->response_pack->setMail($email);
        return 1;
    }

    public function mail(){
        $id 			= $_POST['id'];
		$this->dbtable->addCustomKriteria($this->dbtable->getViewTableName().".id","='".$id."'");
		$d				= $this->dbtable->view("","0");
		$data			= $d['data'];
		$uidata			= $this->adapter->getContent($data);
		$raw			= $this->select($id);
		$row			= $uidata[0];
		$slug			= $_POST['slug'];
        
        $email = $this->uitable->getMail($raw,$row,$slug);	
        $this->response_pack->setMail($email);
		return 1;
    }
	
	/**
	 * get all data from post that needed for this DBResponder.
	 * @return Array String of needed data
	 */
	public function postToArray(){
		$result					= array();
		foreach ($this->column as $c){
			if(isset($_POST[$c])){
				$value			= function_exists('smis_strip_xss') ? smis_strip_xss($_POST[$c]) : $_POST[$c];
				if(is_array($value) ){
					if( in_array($c,$this->column_comma) ){
						$result[$c]	= implode(",",$value);
					}else{
						$result[$c]	= json_encode($value);
					}
				}else if(in_array($c,$this->base64_column)){
					$result[$c]	= $this->saveToImage($value,$c);
				}else{
					$result[$c]	= $value;
				}				
			}
		}
		foreach($this->column_fix_value as $c=>$v){
			$result[$c]			= $v;
		}
		return $result;
	}
	
	/**
	 * get all data from get that needed for this DBResponder.
	 * @return Array String of needed data
	 */
	public function getToArray(){
		$result			= array();
		foreach ($this->column as $c){
			if(isset($_GET[$c]))
			$result[$c] = $_GET[$c];
		}
		return $result;
	}
	
	public function setDebuggable($debug){
		$this->dbtable->setDebuggable($debug);
		$this->debug = $debug;		
	}
	
	/**
	 * Facade Pattern That Combining from several Class DBTable, Adapter, Table
	 * for viewing array from database. Adapter and Table is Brige Design Patter with DBResponder
	 * which each one of them can be vary indepedently
	 * what this function do are :
	 * - step 1 : look into database the requested data, based on kriteria, start , and limit of maximum data using DBTable class
	 * - step 2 : convert  the data from step 2 using Adapter Class so it's will be suitable for the Table Class
	 * - step 3 : implement the suitable data from step 2 to Table Class.
	 * 
	 * @return Array of package
	 */
	public function view(){
		$number				 = (isset($_POST['number']) && $_POST['number']!="")?$_POST['number']:0;
		$max				 = isset($_POST['max'])?$_POST['max']:"10";
		
		if(!$this->dbtable->isOrder() && isset($_POST['sorter']) && count($_POST['sorter'])>0 ){
			$this->dbtable->setOrder(implode(" , ",$_POST['sorter']),true);
		}
		$kriteria = "";
		if(isset($_POST['filter']) && count($_POST['filter'])>0 ){
			foreach($_POST['filter'] as $f){
				$col = $f['column'];
				$template = $f['template'];
				$value = $f['value'];
				$template = str_replace("#",$value,$template);
				$this->dbtable->addCustomKriteria(NULL," $col $template ");
			}
		}else{
			$kriteria			 = isset($_POST['kriteria'])?$_POST['kriteria']:""; 
			$kriteria			 = $this->dbtable->escaped_string($kriteria);
		}

		$this->dbtable->setMaximum($max);		
		$d					 = $this->dbtable->view($kriteria,$number);
		$page				 = $d['page'];
		$data				 = $d['data'];
		$max_page			 = $d['max_page'];
		$this->adapter->setResponsePackage($this->response_pack);
		$this->adapter->setNumber($page*$max);
		$uidata				 = $this->adapter->getContent($data);
		
		$this->uitable->setContent($uidata);
		$list				 = $this->uitable->getBodyContent(getUserDevice()=="phone");
		$pagination			 = $this->uitable->getPagination($page,3,$max_page);		
		$json['list']		 = $list;
		if(!$this->debug) {
			unset($d['custom_kriteria']);
			unset($d['query']);
		}
		$json['debug']		 = $this->debug;
		$json['dbtable']	 = $d;
		if($this->include_adapter_data){
			$json['adapter'] = $uidata;
		}
		if($this->include_raw_data){
			$json['raw']	 = $data;
		}
		$json['pagination']	 = $pagination->getHtml();
		$json['number']		 = $page;
		$json['number_p']	 = $number;
		$this->afterView();
		return $json;
	}

	/**this methode mean to be override so wat user want to do after finish view */
	public function afterView(){

	}
	
	/**
	 * Facade Design Pattern for saving in Database, what this function do is
	 * 1. get All need data From post using posToArray Function
	 * 2. lookup if the ID Exist or not
	 * -- a. if Exist update current data in Database using DBTable Class.
	 * -- b. if Not Exist insert new data into Database using DBTable Class.
	 * 3. inform that success, by returning id (whether is new inserted id or updated id)
	 * @return Array of string
	 */
	public function save(){
        $data					= $this->postToArray();
        $id['id']				= $this->getPost("id", 0);
        
		if($id['id']=="0" || $id['id']=="" || !$this->dbtable->is_exist($id,$this->is_exist_include_del)){
			$result				= $this->dbtable->insert($data,$this->is_use_prop,$this->upsave_condition);
			$id['id']			= $this->dbtable->get_inserted_id();
			$success['type']	= 'insert';
		}else {
			if($this->is_auto_take_id){
				$data[$this->auto_take_id_completed_column]=1;
			}
			$result				= $this->dbtable->update($data,$id,$this->upsave_condition);
			$success['type']	= 'update';
		}
		$success['id']			= $id['id'];
		$success['success']		= 1;
		if($result===false){
			$success['success'] = 0;
		}
		return $success;
    }
    
    /**clone */
    public function cloning($id_clone){
        $result = $this->save();
        return $result;
    }
	
	/**
	 * facade design pattern that used for deleting data in Database.
	 * what this function do is :
	 * 1. Get the id of data that want to be delete.
	 * 2. check wether real delete or just hide it (mean change the prop only)
	 * 3. inform the consumet whether success or fail
	 * @return number
	 */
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
		return $success;
    }
    
    /**
	 * facade design pattern that used for deleting data in Database.
	 * what this function do is :
	 * 1. Get the id of data that want to be delete.
	 * 2. check wether real delete or just hide it (mean change the prop only)
	 * 3. inform the consumet whether success or fail
	 * @return number
	 */
	public function bulk_delete(){
        $list_id = $_POST['id'];
        $res = 0;
        foreach($list_id as $id){
            $_POST['id'] = $id;
            $r = $this->delete();
            if($r['success']==1){
                $res++;
            }
        }
		$success['success']		= $res;
		return $success;
	}
	
	/**
	 * get raw data of current id in the database based on id
	 * 1. get the id of the data that need to be found
	 * 2. find the data in database using DBTable Class.
	 * 3. return to the consumer as is (raw data from the Database)
	 * @return raw data of current row.
	 */
	public function edit(){
		$id		= $_POST['id'];
		$row	= $this->dbtable->select($id,false);
		if(count($this->column_comma)>0 ){
			$rx = (array) $row;
			foreach($this->column_comma as $key){
				$rx[$key] = explode(",",$rx[$key]);
				$rx[$key] = json_encode($rx[$key]);
			}
			return $rx;
		}
		return $row;
	}
	
	/**
	 * get adapted data of current id in the database based on id
	 * 1. get the id of the data that need to be found
	 * 2. find the data in database using DBTable Class.
	 * 3. adapt the data that found in step 2 using Adapter Class.
	 * 4. return the adapted data to the consumer
	 * if the is_adapter_for_select is false and dbtable adapter is false then this class as same as edit
	 * @return raw data of current row.
	 */	
	public function select(){
		$row		= $this->edit();
		if($this->is_adapter_for_select || $this->dbtable->isUseAdapterForSelect()){
			$row	= $this->adapter->adapt($row);
		}
		return $row;
	}
	
}