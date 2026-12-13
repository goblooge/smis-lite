<?php
class SimpleAdapter extends ArrayAdapter
{

	protected $lname;
	protected $lvalue;
	protected $lformat;
	protected $is_use_number;
	protected $number_name;
	protected $is_use_id;
	protected $number_format;
	protected $fix_column;

	public function __construct($use_number = false, $number_name = "")
	{
		parent::__construct();
		$this->lname            = array();
		$this->lvalue           = array();
		$this->lformat          = array();
		$this->is_use_number    = $use_number;
		$this->number_name      = $number_name;
		$this->is_use_id        = true;
		$this->number_format    = NULL;
		$this->fix_column 		= array();
	}

	public function addFixColumn($col, $value)
	{
		$this->fix_column[$col] = $value;
	}

	public function setUseNumber($use, $name, $format = NULL)
	{
		$this->is_use_number    = $use;
		$this->number_name      = $name;
		$this->number_format    = $format;
		return $this;
	}

	public function setUseID($enable)
	{
		$this->is_use_id    = $enable;
		return $this;
	}

	public function add($name, $dbname, $format = null)
	{
		$this->lname[]          = $name;
		$this->lvalue[$name]    = $dbname;
		$this->lformat[$name]   = $format;
		return $this;
	}

	public function adapt($d)
	{
		$ar = array();
		if (is_array($d)) {
			$ar = $d;
		} else {
			$ar = get_object_vars($d);
		}

		$array  = array();
		if ($this->is_use_id && isset($ar['id']))
			$array["id"]    = $ar['id'];
		foreach ($this->lname as $n) {

			$format = $this->lformat[$n];
			$value  = "";
			if (isset($this->lvalue[$n]) && isset($ar[$this->lvalue[$n]])) {
				$value = $ar[$this->lvalue[$n]];
			} else {
				$value = $this->lvalue[$n];
			}
			if ($format != null) {
				$value = self::format($format, $value);
			}
			$array[$n] = $value;
		}

		foreach ($this->fix_column as $col => $val) {
			$array[$col]  = $val;
		}

		if ($this->is_use_number) {
			$this->number++;
			$array[$this->number_name] = self::format($this->number_format, $this->number);
		}
		return $array;
	}
}
