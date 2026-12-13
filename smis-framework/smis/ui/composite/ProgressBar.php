<?php 

class ProgressBar extends HTML{

    protected $bar;

    public static $COLOR_INFO = "bar-info";
    public static $COLOR_SUCCESS = "bar-success";
    public static $COLOR_WARNING = "bar-warning";
    public static $COLOR_DANGER = "bar-danger";
    
    public function __construct($id){
		parent::__construct($id,"","");
        $this->bar = array();
	}

    public function addBar($title,$percent,$color){
        $this->bar[] = array("title"=>$title,"percent"=>$percent,"color"=>$color);
        return $this;
    }

    public function getHtml(){
        $result  = '<div class="progress" id="'.$this->id.'">';
            foreach($this->bar as $t){
                $result .= '<div class="bar '.$t['color'].' " style="width: '.$t['percent'].'%; text-align:left;"> '.$t['title'].' </div>';
            }
        $result .= '</div>';
        return $result;
    }

}