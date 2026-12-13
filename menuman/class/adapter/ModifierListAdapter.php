<?php 

class ModifierListAdapter extends SimpleAdapter{
    private $modifier;
    public function setModifier($db,$subd){
        $bd = new DBTable($db,"mm_owner");
        $row = $bd->select(array("subdomain"=>$subd));

        $explode = explode(",",$row->modifier);
        foreach($explode as $x){
            $this->modifier[$x]=1;
        }
        return $this;
    }

    public function adapt($d){
        $a = parent::adapt($d);
        $id = $d->id;
        $a['Include'] = isset($this->modifier[$id])?"<i onclick=\"exclude_item('$d->id')\" style='color:green' class='fa fa-check'></i>":"<i onclick=\"include_item('$d->id')\"  style='color:red' class='fa fa-times'></i>";
        return $a;
    }

}