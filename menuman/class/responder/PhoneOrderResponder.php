<?php 
require_once "menuman/class/responder/PostCodeResponder.php";
class PhoneOrderResponder extends PostCodeResponder{
    public function view(){
        return DBResponder::view();
    }

    
    public function save(){
        global $db;
        $insert = $this->postToArray();
        $customer = new DBTable($db,"mm_customer");
        if(isset($insert['id']) &&  $insert['id']==""  ){
            $xtra = array(
                "fname"=>$_POST['fname'],
                "lname"=>$_POST['lname'],
                "phone"=>$_POST['phone'],
                "address"=>$_POST['address'],
                "postal_code"=>$_POST['postal_code'],
                "longitude"=>$_POST['longitude'],
                "latitude"=>$_POST['latitude'],
            );
            $customer->insert($xtra);
            $insert['id'] = $customer->get_inserted_id();
        }

        $milleage = json_decode($_POST['milleage'],true);
        if($milleage==null){
            $milleage=array();
        }

        $subdomain = $_POST['subdomain'];
        $milleage[$subdomain] = $_POST['distance'];
        $customer->update(array("milleage"=>json_encode($milleage)),array("id"=>$insert['id']));

        $newporder = array(
            "subdomain"=>$_POST['subdomain'],
            "cdate"=>date("Y-m-d H:i"),
            "name"=>$_POST['fname']." ".$_POST['lname'],
            "phone"=>$_POST['phone'],
            "is_paid"=>0,
            "address"=>$_POST['address'],
            "order_detail"=>"[]",
            "order_type"=>$_POST['order_type'],
            "id_customer"=>$insert['id']
        );
        $this->dbtable->insert($newporder);

        setSession("por_cdate",$newporder['cdate']);
        setSession("por_name",$newporder['name']);
        setSession("por_phone",$newporder['phone']);
        setSession("por_address",$newporder['address']);
        setSession("order_type",$newporder['order_type']);

        return array("success"=>1,"id"=>$this->dbtable->get_inserted_id());
    }
}