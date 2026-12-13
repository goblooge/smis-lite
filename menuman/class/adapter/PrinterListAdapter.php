<?php 

class PrinterListAdapter extends SimpleAdapter{
    // private $category;
    // public function setModifier($db,$subd){
    //     $bd = new DBTable($db,"mm_owner");
    //     $row = $bd->select(array("subdomain"=>$subd));

    //     $explode = explode(",",$row->category);
    //     foreach($explode as $x){
    //         $this->category[$x]=1;
    //     }
    //     return $this;
    // }

    // public function adapt($d){
    //     global $user;
    //     $a = parent::adapt($d);
    //     $id = $d->id;
    //     if(!isset($this->category[$id]) && !$user->isAdministrator()){
    //         return null;
    //     }
    //     $a['Include'] = isset($this->category[$id])?"<i onclick=\"exclude_item_cat('$d->id')\" style='color:green' class='fa fa-check'></i>":"<i onclick=\"include_item_cat('$d->id')\"  style='color:red' class='fa fa-times'></i>";
    //     return $a;
    // }

}