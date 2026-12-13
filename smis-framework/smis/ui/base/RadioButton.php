<?php 
class RadioButton extends HTML{
    private $selected;
	private $selected_type;
	private $is_multiple;
	protected $empty;
	
	private $dv;
	
	public function __construct($id, $name, $value){
		$this->selected=0;
		$this->is_multiple=false;
		$this->selected_type="value";
		parent::__construct($id, $name, $value);
	}
	
	public function setEmpty($empty){
		$this->empty=$empty;
	}
	
	public function setMultiple($multiple){
		$this->is_multiple=$multiple;
	}

	public function isMultiple(){
		return $this->is_multiple;
	}
	
	public function getValue(){
		return $this->value;
	}
	
	public function setSelected($selected,$selected_type="value"){
		$this->selected=$selected;
		$this->selected_type=$selected_type;
	}
	
	public function getSelected($selected){
		return $this->selected;
	}
	
	public function getHtml(){
		$multi=$this->is_multiple?" multiple ":"";
		$content="<div style=\"".$this->style."\"  empty='".$this->empty."'  dv=\"".$this->dv."\" ".$this->element." class='smis-radio-group ".$this->class."' id='".$this->id."' name='".$this->name."'>".$this->value."</div>";
		return $content;
	}
	
	public function is_selected($selected,$number,$value){
		if($this->selected_type=="value") return $selected==$value;
		else return $selected==$number;		
	}
	
	/**
	 * the var should be array 2D that contains name and value
	 * (non-PHPdoc)
	 * @see HTML::setValue()
	 */
	public function setValue($var){
		if(!is_array($var)) return;
		$val="";
		$number=0;
		foreach($var as $v){
			$selected="";
			if(isset($v['default']) && $v['default']=="1" && $this->selected==""){
				$this->dv=$v['value'];
				$this->selected=$v['value'];
			}
			if($this->is_selected($this->selected, $number, $v['value'])) 
				$selected="checked='checked'";
			
            $extra_data = "";
            if(isset($v['extra'])){
                $extra = $v['extra'];
                if($extra!=null){
                    foreach($extra as $ex_name=>$ex_val){
                        $extra_data .= " data-".$ex_name."='".$ex_val."' ";
                    }
                }    
            }
			$val.="<div class='div-radio'><input type='radio' class=' ".$this->input_class." ' name='".$this->id."' ".$this->getAtribute()." ".$this->getDisabled()." ".$extra_data." data-type='".$this->selected_type."' data-if=\"".($this->is_selected($this->selected, $number, $v['value'])?1:0)."\" data-selected='$this->selected' data-number='$number' ".$selected." value='".$v['value']."' > ".$v['name']."</div>";
			$number++;
		}
		$this->value=$val;
	}
}