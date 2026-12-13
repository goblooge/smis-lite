<?php 

class Calendar extends Table{
	
	public function __construct($header, $title, $content){
		parent::__construct($header, $title, $content, false);
		$this->setAction(true);
	}
	
	
	
}

?>