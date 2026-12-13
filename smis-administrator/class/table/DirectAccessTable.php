<?php 

class DirectAccessTable extends Table{
    public function getContentButton($id){
        if($this->current_data['Module']==""){
            $this->setEditButtonEnable(true);
            $this->setDelButtonEnable(true);
        }else{
            $this->setEditButtonEnable(true);
            $this->setDelButtonEnable(false);
        }
        return parent::getContentButton($id);
    }
}
