<?php 

class CategoryOwnerListAdapter extends SimpleAdapter{
    
    private $id_category;

    public function adapt($d){
        $a = parent::adapt($d);
        $explode = explode(",",$d->category);
        $a['Include'] = in_array($this->id_category,$explode)?"<i onclick=\"exclude_item_domain_cat('$this->id_category','$d->subdomain')\" style='color:green' class='fa fa-check'></i>":"<i onclick=\"include_item_domain_cat('$this->id_category','$d->subdomain')\"  style='color:red' class='fa fa-times'></i>";
        return $a;
    }

    public function getContent($data){
        $this->id_category = getSession("kr-current-category");
        return parent::getContent($data);
    }

}