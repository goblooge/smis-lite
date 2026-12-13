<?php 

class MachineAdapter extends SimpleAdapter{
    
    public function adapt($d){
        $a = parent::adapt($d);
        $a['Status'] = $this->timeAdapter($d->last_synch,$d->second_delay);
        $a['Today'] = ArrayAdapter::format("money",$this->getCashToday($d->name,$d->revenue));
        $a['Yesterday'] = ArrayAdapter::format("money",$this->getCashYesterday($d->name,$d->revenue));
        $a['Week'] = ArrayAdapter::format("money",$this->getCashWeek($d->name,$d->revenue));
        $a['Month'] = ArrayAdapter::format("money",$this->getCashMonth($d->name,$d->revenue));
        $a['Year'] = ArrayAdapter::format("money",$this->getCashYear($d->name,$d->revenue));
        return $a;
    }

    public function timeAdapter($dtime,$delay){
        $d1 = strtotime($dtime);
        $d2 = strtotime("now");
        $totalSecondsDiff = $d2-$d1;
        if($totalSecondsDiff>=intval($delay)){
            return "<span class='badge badge-important'>Off</span>";
        }else{
            return "<span class='badge badge-success'>On</span>";
        }
    }

    public function getCashYear($machine,$rev){
        global $db;
        if(getSettings($db,"kiosk-moneylog","0")=="1"){
            $yearly = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$machine' ) AND YEAR(ctime) = '".date("Y")."'  ";
        }else{
            $yearly = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$machine' ) AND YEAR(dtime) = '".date("Y")."'  ".($rev=="half"?" AND MOD(id,2)=1":"");
        }
        return $db->get_var($yearly);
    }

    public function getCashMonth($machine,$rev){
        global $db;
        if(getSettings($db,"kiosk-moneylog","0")=="1"){
            $monthly  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$machine' ) AND  YEAR(ctime) = '".date("Y")."' AND MONTH(ctime) = '".date("m")."'  ";
        }else{
            $monthly  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$machine' ) AND  YEAR(dtime) = '".date("Y")."' AND MONTH(dtime) = '".date("m")."'  ".($rev=="half"?" AND MOD(id,2)=1":"");
        }
        return $db->get_var($monthly);
    }

    public function getCashToday($machine,$rev){
        global $db;
        if(getSettings($db,"kiosk-moneylog","0")=="1"){
            $daily  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$machine' ) AND  DATE(ctime) = '".date("Y-m-d")."' ";
        }else{
            $daily  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$machine' ) AND  DATE(dtime) = '".date("Y-m-d")."' ".($rev=="half"?" AND MOD(id,2)=1":"");
        }
        return $db->get_var($daily);
    }

    public function getCashYesterday($machine,$rev){
        global $db;
        if(getSettings($db,"kiosk-moneylog","0")=="1"){
            $daily  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$machine' ) AND  DATE(ctime) = '".date("Y-m-d",strtotime("-1 days"))."' ";
        }else{
            $daily  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$machine' ) AND  DATE(dtime) = '".date("Y-m-d")."' ".($rev=="half"?" AND MOD(id,2)=1":"");
        }
        return $db->get_var($daily);
    }

    public function getCashWeek($machine,$rev){
        global $db;
        $monday = date('Y-m-d', strtotime('last Monday'));
        if(date("D")=="Monday"){
            $monday = date("Y-m-d");
        }
        if(getSettings($db,"kiosk-moneylog","0")=="1"){
            $weekly  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$machine' ) AND  DATE(ctime) >= '".$monday."' ";
        }else{
            $weekly  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$machine' ) AND  DATE(dtime) >= '".$monday."' ".($rev=="half"?" AND MOD(id,2)=1":"");
        }
        return $db->get_var($weekly);
    }

}