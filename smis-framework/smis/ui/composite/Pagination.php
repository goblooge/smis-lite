<?php

class Pagination{
	
	private $id;
	private $class;
	private $active;
	private $total;
	private $action;
	private $max;
	
	public	function __construct($id,$class,$active,$total,$action,$max){
		$this->id	= $id;
		$this->class	= $class;
		$this->active	= $active;
		$this->total	= $total;
		$this->action	= $action;
		$this->max	= $max;
	}
	
	public function getHtml(){		
		$content="<div class='pagination ".$this->class."' id='".$this->id."'>";
			$content.="<ul>";
				$start=0;
				if($this->active<$this->max){
					$start=$this->active-floor($this->total/2);
					if($start<0) $start=0;
				}
				
				if($start!=0) {
					$content.="<li class='page-item '>".$this->newLink($this->action,0,"<i class='fa fa-fast-backward'></i>")."</li>";
				}
				
				for($i=0;$i<$this->total;$i++){
					$no = $start+$i;
					if($no > $this->max-1){
						break;
					}
					if($no==$this->active) {
						$content.="<li class='page-item active'>".$this->newLink($this->action,$no,($no+1))."</li>";
					}else if($no==$this->active+1){
						$content.="<li class='page-item '>".$this->newLink($this->action,$no,"<i class='fa fa-step-forward'></i>")."</li>";
					}else if($no==$this->active-1){
						$content.="<li class='page-item '>".$this->newLink($this->action,$no,"<i class='fa fa-step-backward'></i>")."</li>";
					}
				}
				
				if($start+$this->total<=$this->max){
					$content.="<li class='page-item'>".$this->newLink($this->action,"~","<i class='fa fa-fast-forward'></i>")."</li>";
				}
				
			$content.="</ul>";
		$content.="</div>";
		return $content;
	} 
	
	private function newLink($action,$value,$name){
		return "<a class='page-link' onclick='".$action."' val='".$value."' > ".$name." </a>";
	}
	
}