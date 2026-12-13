<?php 

class OrderAdapter extends SimpleAdapter{
    private $total_money_pickup;
    private $total_money_delivery;
    private $total_pickup;
    private $total_delivery;
    
    public function adapt($d){
        $a = parent::adapt($d);
        //if($d->status=="Accept"){
            if($d->service=="pickup"){
                $this->total_money_pickup += $d->total; 
                $this->total_pickup ++;
            }else{
                $this->total_money_delivery += $d->total; 
                $this->total_delivery ++;
            }
        //}
        return $a;
    }

    public function getContent($data){
        $dx = parent::getContent($data);
        if(count($data)==0){
            $rp = ResponsePackage::getInstance();
            $rp->addShowHideElement("#no-order",false);
        }else{
            $rp = ResponsePackage::getInstance();
            $rp->addShowHideElement("#no-order",true);
        }
        $dx[] = array(
            "Name"=>"Total",
            "Total"=>self::format("only-money",$this->total_money_pickup+$this->total_money_delivery),
            "Order Number"=>($this->total_pickup+$this->total_delivery)." Orders"
        );
        /*
        $dx[] = array(
            "Name"=>"Collection",
            "Total"=>self::format("only-money",$this->total_money_pickup),
            "Order Number"=>($this->total_pickup)." Orders"
        );
        $dx[] = array(
            "Name"=>"Delivery",
            "Total"=>self::format("only-money",$this->total_money_delivery),
            "Order Number"=>($this->total_delivery)." Orders"
        );*/
        return $dx;
        
    }
    


} 