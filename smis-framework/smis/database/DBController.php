<?php
/**
 * the controller is the wpdb wrapper
 * before then, smis is wordpress plugins
 * until i decide to remove the wordpress
 * and make smis a new whole framework
 * 
 * @author      : Nurul Huda
 * @since       : 14 Mei 2014
 * @license     : LGPLv3
 * @version     : 5.0.2
 * @copyright   : goblooge@gmail.com
 *
 */
 
class DBController{
	private $last_query;
	private $last_error;
    /**@var DBConnector */
    private $dbconnector;

    
    public static $NO_STRIP_WRAP=1;
	public static $NO_STRIP_ESCAPE_WRAP=2;
	
	public function __construct(DBConnector $dbconnector){
		$this->last_query = "";
		$this->last_error = "";
        $this->dbconnector = $dbconnector;
	}
	

	private function isNoSQL(){
		if(defined('SMIS_NODB')){
			return true;
		}
		return false;
	}

	public function getMode(){
		$this->dbconnector->getDBMode();
	}

	public function escapeString($string){
		return $this->dbconnector->escape($string);
	}

	public function is_installed(){
		$res = $this->dbconnector->query("SHOW TABLES LIKE 'smis_adm%'");
		if($res){
			if($this->dbconnector->num_rows($res)>3)
				return true;
		}

		return false;
	}

	public function query($query){

		if($this->isNoSQL()){
			return null;
		}

		$this->last_query=$query;
		$this->last_error="";

		$res = $this->dbconnector->query($query);

		if(!$res){
			$error = "MySQL error ".$this->dbconnector->errno().": ".$this->dbconnector->error()."\n<br> When executing: <br><font class='diff'>$query</font><br>";
			$this->last_error=$error;
		}

		return $res;
	}

	public function get_col_info($table){

		$query="SHOW FIELDS FROM ".$table;

		$res=$this->query($query);

		$column=array();

		if($res!=null){
			while($row=$this->dbconnector->fetch_assoc($res)){
				$column[]=$row["Field"];
			}
		}

		return $column;
	}


	public function get_table_info($table){

		$result = array();

		$query="SHOW TABLE STATUS WHERE Name = '".$table."' ";

		$res=$this->query($query);

		if($res!=null){

			while($row=$this->dbconnector->fetch_assoc($res)){

				$result["Name"] = $row["Name"];
				$result["Engine"] = $row["Engine"];
				$result["Version"] = $row["Version"];
				$result["Row_format"] = $row["Row_format"];
				$result["Rows"] = $row["Rows"];
				$result["Avg_row_length"] = $row["Avg_row_length"];
				$result["Data_length"] = $row["Data_length"];
				$result["Max_data_length"] = $row["Max_data_length"];
				$result["Index_length"] = $row["Index_length"];
				$result["Data_free"] = $row["Data_free"];
				$result["Auto_increment"] = $row["Auto_increment"];
				$result["Create_time"] = $row["Create_time"];
				$result["Update_time"] = $row["Update_time"];
				$result["Check_time"] = $row["Check_time"];
				$result["Collation"] = $row["Collation"];
				$result["Checksum"] = $row["Checksum"];
				$result["Create_options"] = $row["Create_options"];
				$result["Comment"] = $row["Comment"];

			}
		}

		return $result;
	}

	public function get_full_col_info($table){

		$query="SHOW FIELDS FROM ".$table;

		$res=$this->query($query);

		$column=array();

		if($res!=null){

			while($row=$this->dbconnector->fetch_assoc($res)){

				$one=array();

                $one['field']=$row['Field'];
                $one['type']=$row['Type'];
                $one['null']=$row['Null'];
                $one['key']=$row['Key'];
                $one['default']=$row['Default'];
                $one['extra']=$row['Extra'];

                $column[$one['field']]=$one;
			}
		}

		return $column;
	}

	public function get_index_group($table){

        $query="SHOW INDEX FROM ".$table;

		$res=$this->query($query);

		$index=array();
		$non_unique=array();
		$result=array();

		if($res!=null){

			while($row=$this->dbconnector->fetch_assoc($res)){

				$key=$row['Key_name'];
				$val=$row['Column_name'];
				$nuniq=$row['Non_unique'];

                if(!isset($index[$key])){
                    $index[$key]=array();
				}

				if($nuniq=="1"){
					$non_unique[$key]=true;
				}

                $index[$key][]=$val;
			}
		}

		$result['index']=$index;
		$result['nuniq']=$non_unique;

		return $result;
    }


	public function get_index_info($table){

		$query="SHOW INDEX FROM ".$table;

		$res=$this->query($query);

		$index=array();

		if($res!=null){

			while($row=$this->dbconnector->fetch_assoc($res)){

				$one=array();

                $one['key']=$row['Key_name'];
				$one['column']=$row['Column_name'];
				$one['nuniq']=$row['Non_unique'];

                $index[]=$one;
			}
		}

		return $index;
	}

	public function is_exist($table){

        $query="SHOW TABLES LIKE '".$table."';";

        $row=$this->get_row($query);

        if($row!=null){
            return true;
        }

        return false;
    }


	public function getLastQuery(){
		return $this->last_query;
	}

	public function getLastError(){
		return $this->last_error;
	}


	public function get_results($query,$is_object=true){

		$res=$this->query($query);

		if(!$res) return null;

		$result=array();

		if($is_object){

			while($row=$this->dbconnector->fetch_object($res)){
				$result[]=$row;
			}

		}else{

			while($row=$this->dbconnector->fetch_assoc($res)){
				$result[]=$row;
			}

		}

		return $result;
	}


	public function get_row($query,$is_object=true){

		$res=$this->query($query);

		if(!$res) return null;

		if($is_object){

			while($row=$this->dbconnector->fetch_object($res)){
				return $row;
			}

		}else{

			while($row=$this->dbconnector->fetch_assoc($res)){
				return $row;
			}

		}

		return null;
	}


	public function get_var($query){

		$row = $this->get_row($query,false);

		if($row != null){

			$vals = array_values($row);

			return $vals[0];
		}

		return null;
	}


	public function insert($name,$data,$use_prop=true,$warp=null){

		$column=" (";
		$values=" (";
		$number=0;

		if( !isset($data['prop']) && $use_prop){
			$data['prop']="";
		}

		foreach($data as $c=>$v){

			if($c=="id" && $v=="")
				continue;

			if($number==0){

                $column.="`".$c."`";

				if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_WRAP )
                    $values.=$this->escapeString($v);

                else if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_ESCAPE_WRAP )
                    $values.=$v;

                else
                    $values.="'".$this->escapeString($v)."'";

			}else{

				$column.=",`".$c."`";

                if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_WRAP )
                    $values.=",".$this->escapeString($v);

                else if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_ESCAPE_WRAP )
                    $values.=",".$v;

                else
                    $values.=",'".$this->escapeString($v)."'";
			}

			$number++;
		}

		$column.=") ";
		$values.=") ";

        $query="INSERT INTO `".$name."` ".$column." VALUES ".$values;

		return $this->query($query);
	}


	public function update($name,$data,$id,$warp=null){

		$set=" ";
		$number=0;

		foreach($data as $c=>$v){

			if($number==0){

                if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_WRAP )
                    $set.=$c."=".$this->escapeString($v);

                else if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_ESCAPE_WRAP )
                    $set.=$c."=".$v;

                else
                    $set.=$c."='".$this->escapeString($v)."'";

			}else{

                if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_WRAP )
                    $set.=",".$c."=".$this->escapeString($v);

                else if($warp!=null && isset($warp[$c]) && $warp[$c]==self::$NO_STRIP_ESCAPE_WRAP )
                    $set.=",".$c."=".$v;

                else
                    $set.=",".$c."='".$this->escapeString($v)."'";
			}

			$number++;
		}

		$where=" WHERE 1 ";

		foreach($id as $n=>$v){
			$where.=" AND ".$n."='".$this->escapeString($v)."'";
		}

        $query="UPDATE ".$name." SET ".$set.$where;

		$this->query($query);

        if($this->last_error!="")
            return false;

		return $this->get_affected_rows();
	}


	public function updateByCustomKriteria($name,$data,$kriteria,$warp=null){

        $set=" ";
		$number=0;

		foreach($data as $c=>$v){

			if($number==0){

                if($warp!=null && isset($warp[$c]) && $warp[$c]==1 )
                    $set.=$c."=".$this->escapeString($v);

                else
                    $set.=$c."='".$this->escapeString($v)."'";

			}else{

                if($warp!=null && isset($warp[$c]) && $warp[$c]==1 )
                    $set.=",".$c."=".$this->escapeString($v);

                else
                    $set.=",".$c."='".$this->escapeString($v)."'";
			}

			$number++;
		}

        $where=" WHERE ".$kriteria;

        $query="UPDATE ".$name." SET ".$set.$where;

        $this->query($query);

		return $this->get_affected_rows();
    }


	public function delete($name,$id,$value=""){

		$query="DELETE FROM ".$name." WHERE 1 ";

		if(is_array($id)){

			foreach($id as $n=>$v){
				$query.=" AND ".$n."='".$this->escapeString($v)."'";
			}

		}else if($value=="" || $value===null){

			$query.=" AND id='".$this->escapeString($id)."' ";

		}else{

			$query.=" AND ".$this->escapeString($id)."='".$this->escapeString($value)."'";
		}

		return $this->query($query);
	}


	public function get_affected_rows(){
		return $this->dbconnector->affected_rows();
	}


	public function escaped_string($unescape_string){
		return $this->dbconnector->escape($unescape_string);
	}


	public function set_autocommit($auto=true){
		return $this->dbconnector->autocommit($auto);
	}


	public function begin_transaction(){
		return $this->dbconnector->begin();
	}


	public function commit(){
		return $this->dbconnector->commit();
	}


	public function rollback(){
		return $this->dbconnector->rollback();
	}


	public function get_inserted_id(){
		return $this->dbconnector->insert_id();
    }


    public function close(){
        $this->dbconnector->close();
    }


    public function toString(){
        return $this->dbconnector->toString();
    }


    public function getConnector(){
        return $this->dbconnector;
    }

}
?>