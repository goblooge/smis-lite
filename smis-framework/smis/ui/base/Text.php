<?php
class Text extends HTML{	
	protected $empty;
	protected $typical;
	protected $other_content;
    protected $model;
    protected $placeholder;
	protected $element_type;
	
    public static $TEXT			= "text";
    public static $SLIDER	    = "slider";
	public static $MONEY			= "money";
	public static $PERCENT			= "percent";
	public static $UNPRECISION			= "unprecision";
    public static $FOREIGN_MONEY		= "fmoney";	
    
    
	public static $DATE			= "date";
	public static $DATETIME			= "datetime";
	public static $TIME			= "time";
	public static $COLOR			= "color";
	public static $TYPEHEAD_STRICT		= "typehead-strict";
	public static $TYPEHEAD_FREE		= "typehead-free";
	public static $TYPEHEAD_SOURCE		= "typehead-source";
	public static $ARRAY_MODEL			= array("text","unprecision",'fmoney',"money","date","time","datetime","idate","itextdate","idatetime","color","typehead-strict","typehead-free","slider","percent");
	
	public function __construct($id, $name, $value,$model="text"){
		parent::__construct($id, $name, $value);
		$this->empty			= 'y';
		$this->typical			= 'free';
		$this->other_content	= '';
        $this->model			= $model;
        $this->placeholder      = "";
		$this->element_type = "text";
    }

	public function setElementType($type){
		$this->element_type = $type;
		return $this;
	}

    public function setPlaceHolder($text){
        if($text!=null){
			global $db;
            $this->placeholder = $this->isLanguageEnabled()?getLanguage($db,$text):$text;
        }
        return $this;
    }
    

	
	public function getHtml(){
		$this->convertModel();
		$content="<input ".($this->placeholder!=""?" placeholder = \"".htmlspecialchars($this->placeholder)."\" ":"")." style=\"".$this->style."\" dv=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" ".$this->getDisabled()." empty='".$this->empty."' typical='".$this->typical."' type='".$this->element_type."' onkeyup=\"".$this->action."\" ".$this->getAtribute()." class='".$this->class."  ".$this->input_class." ' id=\"".$this->id."\" name='".$this->name."' value=\"".htmlspecialchars($this->value, ENT_QUOTES)."\" />";
		return $content.$this->other_content;		
	}
	
	public function setOtherContent($other){
		$other = "<p id='".$this->id."_others' class='hide'>".$other."</p>";
		$this->other_content=$other;
	}
	
	public function setEmpty($empty){
		$this->empty=$empty;
	}
	
	public function setTypical($typical){
		$this->typical=$typical;
	}
	
	public function setModel($model){
		$this->model=$model;
	}
	
	public function setSlider($min=0,$max=360,$step=1){
		$this->addAtribute(" data-slider-min", $min);
		$this->addAtribute(" data-slider-max", $max);
		$this->addAtribute(" data-slider-step", $step);
        $this->addAtribute(" data-slider-value", $this->value);
        $this->addClass(" smis-slider ");
	}
	
	public function convertModel(){
		if(!defined("SMIS_THOUSAND_SEPARATOR")){
            define('SMIS_THOUSAND_SEPARATOR',".");
        }
		if(!defined("SMIS_DECIMAL_SEPARATOR")){
            define('SMIS_DECIMAL_SEPARATOR',",");
        }
		if(!defined("SMIS_DATE_FORMAT")){
            define('SMIS_DATE_FORMAT',"yyyy-mm-dd");
        }
		if(!defined("SMIS_DATETIME_FORMAT")){
            define('SMIS_DATETIME_FORMAT',"yyyy-mm-dd hh:ii");
        }
		if(!defined("SMIS_TIME_FORMAT")){
            define('SMIS_TIME_FORMAT',"hh:ii");
        }

		$tformat = SMIS_TIME_FORMAT;
		$dtformat = SMIS_DATETIME_FORMAT;
		$dformat = SMIS_DATE_FORMAT;
		$thousand = SMIS_THOUSAND_SEPARATOR;
		$decimal = SMIS_DECIMAL_SEPARATOR;

        $currency = get_currency();
        $precision = get_precision();

		$old_attribute=$this->atribute;
		if($this->model==self::$FOREIGN_MONEY){
			$prev = $this->typical; 
			$this->setTypical("money");
			$this->setAtribute(" data-thousands=\"$thousand\" data-decimal=\"$decimal\" data-prefix=\"$prev \"  data-precision=\"$precision\"  " );
		}else if($this->model==self::$UNPRECISION){
			$this->setTypical("money");
			$this->setAtribute(" data-thousands=\"$thousand\" data-decimal=\"$decimal\" data-prefix=\"".$currency." \"  data-precision=\"$precision\"  " );
		}else if($this->model==self::$MONEY){
			$this->setTypical("money");
			$this->setAtribute(" data-thousands=\"$thousand\" data-decimal=\"$decimal\" data-prefix=\"".$currency." \"  data-precision=\"$precision\"  " );
		}else if($this->model==self::$PERCENT){
			$this->setTypical("money");
			$this->setAtribute(" data-thousands=\"$thousand\" data-decimal=\"$decimal\" data-prefix=\"\"  data-suffix=\"%\"  data-precision=\"$precision\"  " );
		}else if($this->model==self::$TYPEHEAD_FREE){
			$this->addClass("typehead");
			$this->setAtribute("freeinput='y'");
		}else if($this->model==self::$TYPEHEAD_STRICT){
			$this->addClass("typehead");
			$this->setAtribute("freeinput='n'");
			$this->setOtherContent($this->value);
		}else if($this->model==self::$TYPEHEAD_SOURCE){
			$this->addClass("typeheadsource");
			$this->setAtribute("freeinput='n'");
			$this->setOtherContent($this->value);
        }else if($this->model==self::$DATE){
			$this->addClass("mydate");
			$this->setAtribute("data-date-format='".$dformat."' readonly ");
        }else if($this->model==self::$DATETIME){
			$this->addClass("mydatetime");
			$this->setAtribute("data-date-format='".$dtformat."' readonly ");
        }else if($this->model==self::$TIME){
			$this->addClass("mytime");
			$this->setAtribute("data-date-format='".$tformat."'  readonly");
		}else if($this->model==self::$COLOR){
            $this->addClass("mycolor");
            $this->setAtribute("  readonly");
		}else if($this->model==self::$SLIDER){
            $vl = explode("|",$this->value);
            if(count($vl)<4){
                $this->setSlider();
            }else{
                $min    = $vl[0];
                $max    = $vl[1];
                $step   = $vl[2];
                $realvalue   = $vl[3];
                $this->value = $realvalue;
                $this->setSlider($min,$max,$step);
            }
		}
		if(strpos($this->typical,"|")!==false){
			$explode = explode("|",$this->typical);
			foreach($explode as $x){
				$this->addAtribute($x);
			}	
		}
		$this->addAtribute($old_attribute);
	}
}