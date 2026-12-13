<?php

class Panel extends HTML{
    public function getHTML(){        
        $result = " <div onclick='".$this->action."' id='".$this->id."' class='panel ".$this->class."'   ".$this->getAtribute()." >";
        if($this->name!=""){
            $result .= "<div class='panel-heading'>
                            <h3 class='panel-title'>".$this->name."</h3>
                        </div>";
        }
        $result .= "<div class='panel-body'>
                            ".$this->getValue()."
                        </div>
                    </div>";
        return $result;
        
    }
}

?>