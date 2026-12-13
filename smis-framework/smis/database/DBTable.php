<?php

/**
 * this class represent Model in MVC of Safethree.
 * this class handling communication beetween 
 * DBResponder and Database. it also provide several
 * function that DBResponder Need to.
 * 
 * @author Nurul Huda
 * @version 5.12
 * @since 1 Januari 2014
 * @license LGPL v2
 * @copyright Nurul Huda <goblooge@gmail.com>
 */
class DBTable extends MySQLTable{
	/*@var Database*/
	protected $db;
	public static $OBJECT_FETCH = "object";
	public static $ARRAY_FETCH  = "array";
	public static $ASSOC_FETCH  = "assoc";
	protected $before_update;
	protected $after_update;
	protected $fetch;
    protected $max_data_inc = 3;
	/**
	 * @param Database $db
	 * @param Table name $name
	 * @param array of column $column
	 */
	public function __construct(Database $db,$name,$column=NULL){
        $this->db           = $db;
        parent::__construct($name,$column);        
		$this->inserted_id  = -1;
        $this->fetch        = self::$OBJECT_FETCH;
	}

	public function setMaxDataIncremental($inc){
		$this->max_data_inc = $inc;
		return $this;
	}
    
     public function setFetchMethode($fetch){
		$this->fetch = $fetch;
		return $this;
	}
    
    /**
	 * get the next ID of the table
	 * @return unknown
	 */
	public function getNextID(){
		$query	= "SHOW TABLE STATUS LIKE '".$this->name."'";
		$row	= $this->db->get_row($query,false);
		$nextId = $row['Auto_increment'];
		return $nextId;
	}
	
	public function get_db(){
		return $this->db;
	}
	
	public function get_default_column($name=null){
        if($name==null){
            $name = $this->name;
        }
		$column = get_column_info($name);
		if($column==null){
			$column   = $this->db->get_col_info($name);
			set_column_info($name,$column);
		}
		//$column   = $this->db->get_col_info($name);
		return $column;
	}

	public function escaped_string($string){
		return $this->db->escaped_string($string);
	}

	
	
	public function isMongo(){
		if($this->db==null) return false;
		$wpdb = $this->db->getWPDB();
		return ($wpdb instanceof MongoLogController);
	}

	public function select($id,$is_view=false,$use_prop=true){
		if($this->isMongo()){
			$wpdb = $this->db->getWPDB();
			if(is_array($id)){
				$filter = $id;
			}else{
				$filter = $wpdb->buildIdFilter($id);
			}
			if($use_prop){
				$filter['prop'] = array('$ne' => 'del');
			}
			return $wpdb->findOne($this->name, $filter);
		}
		return parent::select($id, $is_view, $use_prop);
	}

	public function delete($id){	
		$before	= json_encode($this->select($id, false));
		$after	= '';
		$action	= 'purge';
		$this->db->log($this->name,$action, $before, $after,$id);
		if($this->isMongo()){
			$wpdb = $this->db->getWPDB();
			return $wpdb->delete($this->name, $id);
		}
		$query	= "DELETE FROM ".$this->name." WHERE id='".$id."'";
		$this->db->query($query);
	}

	/**get the frst item of view */
	public function get(){
		$list = $this->view("","0");
		$data = $list['data'];
		return $data[0];
	}
	
	/**
	 * get new inserted autoincrement id of Table in Database
	 * @return int number;
	 */
	public function get_inserted_id(){
		return $this->inserted_id;
	}
	
	/**
	 * Facade Function for inserting data to Database
	 * - insert the data into database
	 * - get the new inserted id 
	 * - save to the log action that perform
	 * - return the inserted proses 
	 * @param Array $data that want to be inserted
     * @param Array $user_prop is boolean if the data need have the prop
     * @param Array $warp if need e data set that mysql function
     * @param bool $is_synch if need e data set that mysql function
	 * @return status of inserting process
	 */
	public function insert($data,$use_prop=true,$warp=null,$is_synch=false){
		$before	= "";
		$do = false;
		if(is_force_to_duplicate() && !$is_synch){			
			$data['autonomous'] = "[".getSettings($this->db,"smis_autonomous_id","")."]";
			$data['time_updated'] = date("Y-m-d H:i:s");
			$data['origin_updated'] = getSettings($this->db,"smis_autonomous_id","");
			$data['origin'] = getSettings($this->db,"smis_autonomous_id","");
			if(isset($data['id']) && $data['id']!="" && $data['id']!="0"){
				$data['origin_id'] = $data['id'];
			}else{
				$do = true;	
			}
		}

		$result	= $this->db->insert($this->name,$data,$use_prop,$warp);
        $this->getLastQueryError();
		$this->inserted_id=$this->db->get_inserted_id();
		if($do){
			$query = "UPDATE ".$this->name." set origin_id = ".$this->inserted_id." WHERE id=".$this->inserted_id;
			$this->db->query($query);
		}

		$after	= json_encode($this->select($this->inserted_id, false,$use_prop));
		$action	= 'insert';
		$this->db->log($this->name,$action, $before, $after,$this->inserted_id);
		return $result;
	}
	
	/**
	 * Facade function that update a record in database
	 * if id is array then it will be a several kriteria.
	 * if di is string then it will represent the id in database table
	 * what this function do is :
	 * - make sure that view for select is set to false (backing up this first)
	 * - save the current state of data in $before variable
	 * - update the data in Database
	 * - save the new update data state in $after variable
	 * - check is the peform action is update or delete 
	 *   (delete in this system is update the content of prop field into 'del' )
	 * - save the state ($before and $after) into log Action Table
	 * - return the result.
	 * @param array $data that want to update
	 * @param array or string $id that as the kriteria of data want to update
     * @param array $warp is the format of data need to extracted, as string or as code
	 * @param bool $is_synch if this synch then non need autonomous updated
	 * @return boolean $result that tell the update success or failure
	 */
	public function update($data,$id,$warp=null,$is_synch=false){
		$b_fetch					= $this->fetch;
		$this->fetch				= self::$OBJECT_FETCH;
		$is_view_for_select			= $this->is_view_for_select;
		$this->is_view_for_select 	= false;
		
		if(is_force_to_duplicate() && !$is_synch){			
			$data['autonomous'] = "[".getSettings($this->db,"smis_autonomous_id","")."]";
			$data['time_updated'] = date("Y-m-d H:i:s");
			$data['origin_updated'] = getSettings($this->db,"smis_autonomous_id","");
		}

		$this->before_update	= $this->selectEventDel($id, false);
		$result	= $this->db->update($this->name,$data,$id,$warp);
        $this->getLastQueryError();
		$this->after_update	= $this->selectEventDel($id, false);
		$this->is_view_for_select=$is_view_for_select;
		$action = 'update';
		
		if($this->before_update!=null && $this->after_update!=null && $this->before_update->prop=='' && $this->after_update->prop=='del'){
			$action = 'delete';
		}
		$DBID = "";
		if(is_array($id) && isset($id['id']) && $id['id']!="" ){
			$DBID = $id['id'];
			$this->db->log($this->name,$action, json_encode($this->before_update), json_encode($this->after_update),$DBID);
		}else{
			/*TODO STUFF - something shit happen here, because many data that need to be log*/
			$DBID = "DBID-".json_encode($id);
		}
		$this->fetch = $b_fetch;
		return $result;
	}

	public function propDel($id){
		return $this->update(array("prop"=>"del"),array("id"=>$id));
	}
	
	
    
    /**
     * @brief this function using to update the system based on the custom kriteria that given by user
     * @param Array $update data 
     * @param String $kriteria that given by user 
     * @param Array $warp how to update data 
     * @return  
     */
    public function updateByCustomKriteria($update,$kriteria,$warp=null){
       return $this->db->updateByCustomKriteria($this->name,$update,$kriteria,$warp);
    }
	
	
	/**
	 * this action is actually update or insert but 
	 * this function calling only in restoring data based 
	 * on smis_adm_log table where every action and state of other table was store
	 * @param array $data
	 * @param array $id
	 * @return boolean status of restoring.
	 */
	public function restore($data,$id){
		$before	= "";
		$after	= "";
		$DBID	= "";
		if($this->is_exist($id['id'],true)){
			if($data==null){	
				$data 	= array("prop"=>"del");
			}
			$before 	= json_encode($this->selectEventDel($id['id'], false));
			$result 	= $this->db->update($this->name, $data,$id);
            $this->getLastQueryError();
			$after  	= json_encode($this->selectEventDel($id['id'], false));
			$DBID   	= $id['id'];
		}else if($data!=null){
			$result 	= $this->db->insert($this->name, $data);
            $this->getLastQueryError();
			$this->inserted_id=$this->db->get_inserted_id();
			$after  	= json_encode($this->selectEventDel($this->inserted_id, false));
			$DBID   	= $this->inserted_id;
		}		
		$action	= 'restore';
		$this->db->log($this->name,$action, $before, $after,$DBID);
		return $result;
	}

	public function cloneData($id,$new_id="",$unset=NULL,$reset=NULL){
		$cur_getch 	 = $this->fetch;
		$this->fetch = DBTable::$OBJECT_FETCH;
		$fetched_obj = $this->select($id);
		$fetched	 = (array) $fetched_obj;
		if($new_id!=""){
			$fetched['id'] = $new_id;
		}else{
			unset($fetched['id']);
        }
        
        if($unset!=NULL){
            foreach($unset as $ust){
                unset($fetched[$ust]);
            }
        }

        if($reset!=NULL){
            foreach($reset as $key=>$value){
                $fetched[$key]=$value;
            }
        }

		$this->insert($fetched);
		$this->fetch = $cur_getch;
		return $this->get_inserted_id();
	}
	

	/**
	 * check if the current data exist in database
	 * if the id is array then it could be several kriteria of the field in database
	 * if the id is a string then this it represent as id in database
	 * if include_del true, then seaching will including deleted (prop) row
	 * @param string or array $id
	 * @param boolean $include_del
	 * @return boolean true if exist in database, otherwise false
	 */
	public function is_exist($id,$include_del=false){
		if($this->isMongo()){
			$wpdb = $this->db->getWPDB();
			$filter = is_array($id) ? $id : $wpdb->buildIdFilter($id);
			if(!$include_del){
				$filter['prop'] = array('$ne' => 'del');
			}
			return $wpdb->count($this->name, $filter) > 0;
		}
		if(is_array($id)){
			$where		= " WHERE 1 ";
			foreach($id as $n=>$v){
				$where .= " AND ".$n."=\"".$v."\"";
			}
			if(!$include_del)
				$where .= " AND prop!='del' ";
			$query		= "SELECT count(*) FROM ".$this->name.$where;
			return $this->get_var($query)!="0";
		}else{
			$query		= "SELECT count(*) as total FROM ".$this->name." WHERE id='".$id."'";
			if(!$include_del)
				$query .= " AND prop!='del'";
			return $this->get_var($query)!="0";
		}
	}

	public function getColumnAsArray($colname){
		$rxs = array();
		$query = "SELECT ".$colname." as cname FROM ".$this->name." WHERE prop=''";
		$res = $this->db->get_result($query);
		foreach($res as $x){
			$rxs[] = $x->cname;
		}
		return $rxs;
	}
    
	public function view($term="",$page=0){
		$dpage		= $page;
		$data		= array();
		if($this->isShowAll()){
			$start		= 0;
			$q			= $this->getQueryView($term, $start);	
			$data		= $this->get_result($q['query']);
			$max_page	= 1;
			$page		= 0;
		}else if(is_string($page) && $page=="~"){
			//langsung last page
			$total		= $this->count($term);
			$max_page	= ceil($total/$this->maximum);
			$page		= $max_page-1;
			$start		= $page*$this->maximum;
			$q			= $this->getQueryView($term, $start);		
			$data		= $this->get_result($q['query']);
		}else{
			$start		= $page*$this->maximum;
			$q			= $this->getQueryView($term, $start);	
			$data		= $this->get_result($q['query']);
			$total_data	= count($data);
			if($total_data==$this->maximum){
				//normal page
				$max_page = $page + $this->max_data_inc;
				//echo "NORMAL".$max_page;				
			}else if($total_data==0){
				//no more data
                $total		= $this->count($term);
                $max_page	= ceil($total/$this->maximum);
				if($page>=$max_page && $page!=0) {
					$page	= $max_page-1;
				}
                $start	= $page*$this->maximum;
                if($start*1>=0){
                    $q		= $this->getQueryView($term, $start);		
                    $data	= $this->get_result($q['query']);    
                }
			}else{
				$max_page = $page+1;
			}
		}
		$pack['page']		= $page;
		$pack['data']		= $data;
		$pack['max_page']		= $max_page;		
		return $pack;
	}

	public function getData($term="",$page=0){
		$d = $this->view($term,$page);
		return $d['data'];
	}
	
	public function query($query){
		return $this->db->query($query);
	}
	
	/**@return array */
	public function get_result($query){	
		$is_object		= true;
		if($this->fetch==self::$ARRAY_FETCH){
			$is_object  = false;
		}
		$resx = $this->db->get_result($query,$is_object);
		if($resx==null){
			return array();
		}
		return $resx;
	}
	
	public function get_row($query){
		$is_object		= true;
		if($this->fetch==self::$ARRAY_FETCH){
			$is_object 	= false;
		}
		return $this->db->get_row($query,$is_object);
	}

	public function select_list($id,$is_view=false,$use_prop=false){	
		$where=" WHERE  ";
		if($use_prop){
			$where.=" prop NOT LIKE 'del'";
		}else{
			$where.=" 1 ";
		}
		foreach($id as $n=>$v){
			$where.=" AND ".$n."='".$v."'";
		}
		if($is_view) 
			$query=$query="SELECT ".$this->view." FROM ".$this->name.$where;
		else 
			$query="SELECT * FROM ".$this->name.$where;
		$result=$this->get_result($query);
		return $result;
	}
	
	public function get_var($query){
		return $this->db->get_var($query);
	}
    
    public function getLastQueryError(){
        $this->last_error = $this->db->getLastError();
        $this->last_query = $this->db->getLastQuery();
        return $this;
    }
}