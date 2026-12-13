<?php 
global $user;
$button = new ButtonGroup("");
$button->add("","","Home","reload_page()","btn-danger","","fa fa-home");
$button->add("","","Statistic","statistic()","btn-success","","fa fa-money-bill-alt");
$button->add("","","Settings","myaccount()","btn-warning","","fa fa-cogs");
echo $button->getHtml();
echo "<br><br>";
$table = new TablePrint("","");
$table->addColumn("Login Info",2,1);
$table->commit("header");
$table->addColumn("Login As",1,1);
$table->addColumn($user->getNameOnly(),1,1);
$table->commit("body");
$table->addColumn("Last Login",1,1);
$table->addColumn(date('d F Y, H:i:s')." (".getSettings($db, "smis_autonomous_timezone", "Asia/Jakarta").")",1,1);
$table->commit("body");

echo '<div class="row">';
    $thisweek   = new Panel("w1","Current User","<h4><i class='fa fa-user'></i><font> Members</font></h4>".$table->getHtml()."<br><br><br><br><br>");
    $thisweek   ->setClass("panel-primary panel-dashboard");
    echo '<div class="span6">'.$thisweek->getHtml().'</div>';


    $select = "select name,revenue from kiosk_machine where owner ='".$user->getUsername()."' and prop!='del' ";
    $res = $db->get_result($select);
    $kiosk = array();
    foreach($res as $r){
        $kiosk[$r->name] = $r->revenue;
    }
    $monday = date('Y-m-d', strtotime('last Monday'));
    if(date("D")=="Monday"){
        $monday = date("Y-m-d");
    }


    $m_yearly = 0;
    $m_monthly = 0;
    $m_weekly = 0;
    $m_daily = 0;
    $m_yesterday = 0;

    if(getSettings($db,"kiosk-moneylog","0")=="1"){
        foreach($kiosk as $name=>$rev){
            $yearly = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$name' ) AND YEAR(ctime) = '".date("Y")."'";
            $monthly  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$name' ) AND  YEAR(ctime) = '".date("Y")."' AND MONTH(ctime) = '".date("m")."'  ";
            $weekly  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$name' ) AND  DATE(ctime) >= '".$monday."' ";
            $daily  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$name' ) AND  DATE(ctime) = '".date("Y-m-d")."' ";
            $yesterday  = " SELECT SUM(money) as total FROM kiosk_mlog WHERE ( machine='$name' ) AND  DATE(ctime) = '".date("Y-m-d",strtotime("-1 days"))."' ";
    
            //echo "</br>".$weekly;
    
            $m_yearly = $m_yearly+doubleval($db->get_var($yearly));
            $m_monthly = $m_monthly+doubleval($db->get_var($monthly));
            $m_weekly = $m_weekly+doubleval($db->get_var($weekly));
            $m_daily = $m_daily+doubleval($db->get_var($daily));
            $m_yesterday = $m_yesterday+doubleval($db->get_var($yesterday));
        }    
    }else{
        foreach($kiosk as $name=>$rev){
            $yearly = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$name' ) AND YEAR(dtime) = '".date("Y")."'  ".($rev=="half"?" AND MOD(id,2)=1":"");
            $monthly  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$name' ) AND  YEAR(dtime) = '".date("Y")."' AND MONTH(dtime) = '".date("m")."'  ".($rev=="half"?" AND MOD(id,2)=1":"");
            $weekly  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$name' ) AND  DATE(dtime) >= '".$monday."' ".($rev=="half"?" AND MOD(id,2)=1":"");
            $daily  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$name' ) AND  DATE(dtime) = '".date("Y-m-d")."' ".($rev=="half"?" AND MOD(id,2)=1":"");
            $yesterday  = " SELECT SUM(money) as total FROM kiosk_money WHERE ( machine='$name' ) AND  DATE(dtime) = '".date("Y-m-d",strtotime("-1 days"))."' ".($rev=="half"?" AND MOD(id,2)=1":"");
    
            //echo "</br>".$weekly;
    
            $m_yearly = $m_yearly+doubleval($db->get_var($yearly));
            $m_monthly = $m_monthly+doubleval($db->get_var($monthly));
            $m_weekly = $m_weekly+doubleval($db->get_var($weekly));
            $m_daily = $m_daily+doubleval($db->get_var($daily));
        }    
    }

    

    //echo $yearly."</br></br>";
    //echo $monthly."</br></br>";
    //echo $weekly."</br></br>";
    //echo $daily."</br></br>";

    $table = new TablePrint("","");
    $table->addColumn("Total Income of All Kiosk",2,1);
    $table->commit("header");

    $table->addColumn("Today",1,1);
    $table->addColumn(ArrayAdapter::format("only-money",$m_daily),1,1);
    $table->commit("body");

    $table->addColumn("Yesterday",1,1);
    $table->addColumn(ArrayAdapter::format("only-money",$m_yesterday),1,1);
    $table->commit("body");

    $table->addColumn("This Week",1,1);
    $table->addColumn(ArrayAdapter::format("only-money",$m_weekly),1,1);
    $table->commit("body");

    $table->addColumn("This Month",1,1);
    $table->addColumn(ArrayAdapter::format("only-money",$m_monthly),1,1);
    $table->commit("body");

    $table->addColumn("This Year",1,1);
    $table->addColumn(ArrayAdapter::format("only-money",$m_yearly),1,1);
    $table->commit("body");


    $thisweek   = new Panel("w1","revenue","<h4><i class='fa fa-money-bill-alt'></i><font> Revenue</font></h4>".$table->getHtml()."<br><br><br><br><br>");
    $thisweek   ->setClass("panel-primary panel-dashboard");
    echo '<div class="span6">'.$thisweek->getHtml().'</div>';

echo '</div>';

echo addJS("kiosk-machine/resource/js/home.js",false);
echo "<br><br>";
echo "<div id='kpage'>";
require_once "kiosk-machine/module/machine.php";
echo "</div>";

echo addCSS("kiosk-machine/resource/css/home.css",false);