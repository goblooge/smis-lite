<?php 

class PatronTable extends Table{

    public function getContentButton($id){
        if($this->current_data['is_predefined']=="1"){
            $this->setEditButtonEnable(false);
            $this->setDelButtonEnable(false);
        }else{
            $this->setEditButtonEnable(true);
            $this->setDelButtonEnable(true);
        }
        return parent::getContentButton($id);
    }
    
}