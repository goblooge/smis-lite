<?php 

class ModifierOwnerListAdapter extends SimpleAdapter{
    
    private $id_modifier;

    public function adapt($d){
        $a = parent::adapt($d);
        $explode = explode(",",$d->modifier);
        $a['Include'] = in_array($this->id_modifier,$explode)?"<i onclick=\"exclude_item_domain('$this->id_modifier','$d->subdomain')\" style='color:green' class='fa fa-check'></i>":"<i onclick=\"include_item_domain('$this->id_modifier','$d->subdomain')\"  style='color:red' class='fa fa-times'></i>";
        return $a;
    }

    public function getContent($data){
        $this->id_modifier = getSession("kr-current-modifier");
        return parent::getContent($data);
    }

}