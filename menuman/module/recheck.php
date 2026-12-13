<?php 

if(isset($_POST['command']) && $_POST['command']=="do_updating"){
    $query = "UPDATE mm_owner set updaters = updaters+1 where single_mode=1 ";
    $db->query($query);
    ob_start();
    require_once "menuman/direct/api-fetch.php";
    require_once "menuman/snippet/do_front_update.php";
    ob_get_clean();
    setSettings($db,"kr-last-update",date("Y-m-d H:i:s"));

    return;
}

$NO_FORCE_UPDATE = true;
$JSON_RESULT = array();

require_once "menuman/direct/api-fetch.php";

echo "<div style='float:left;width:45%; margin-right:1%; height:95%; overflow:auto;'>";
echo "<h1 style='color:#fff;'>New Data : ".ArrayAdapter::format("date d M Y h:i A",getSettings($db,"kr-last-edit",""))."</h1>";
foreach($JSON_RESULT as $category){
    echo "<h2 style='color:#F86A0D !important;'>".$category['number'].". ".$category['name']."</h2>";
    $itemlist = $category['itemlist'];
    foreach($itemlist as $item){
        echo "<h3 style='color:#fff !important; padding-left:20px;'>".$item['number'].". ".$item['name']."</h3>";

        $varlist = $item['variantlist'];
        foreach($varlist as $variant){
            echo "<h4 style='color:red; padding-left:40px;'>".$variant['number'].". ".$item['name']." - ".$variant['name']." - ".ArrayAdapter::format("only-money",$variant['price'])."</h4>";
            $modifierlist = $variant['modifierlist'];
            foreach($modifierlist as $modf){
                echo "<table class='recheck-table' style='background:#212F42; margin-left:100px; width:400px; margin-bottom:20px;'>";
                    echo "<tr><th colspan='10'>".$modf['name']."</th></tr>";
                    $list = $modf['list'];
                    foreach($list as $l){
                        echo "<tr> 
                                <td>".$l['order_number']."</td>
                                <td>".$l['name']."</td>
                                <td>".ArrayAdapter::format("only-money",$l['price'])."</td>
                             </tr>";
                    }
                echo "</table>";
            }
        }
    }
}
echo "</div>";


$json = file_get_contents($filename);
$jsonx = json_decode($json,true);
$JSON_RESULT = $jsonx['categorylist'];

echo "<div style='float:left;width:45%; height:95%; overflow:auto;'>";
echo "<h1 style='color:#fff;'>Last Data : ".ArrayAdapter::format("date d M Y h:i A",getSettings($db,"kr-last-update",""))."</h1>";
foreach($JSON_RESULT as $category){
    echo "<h2 style='color:#F86A0D !important;'>".$category['number'].". ".$category['name']."</h2>";
    $itemlist = $category['itemlist'];
    foreach($itemlist as $item){
        echo "<h3 style='color:#fff !important; padding-left:20px;'>".$item['number'].". ".$item['name']."</h3>";

        $varlist = $item['variantlist'];
        foreach($varlist as $variant){
            echo "<h4 style='color:red; padding-left:40px;'>".$variant['number']." ".$item['name']." - ".$variant['name']." - ".ArrayAdapter::format("only-money",$variant['price'])."</h4>";
            $modifierlist = $variant['modifierlist'];
            foreach($modifierlist as $modf){
                echo "<table class='recheck-table' style='background:#212F42; margin-left:100px; width:400px; margin-bottom:20px;'>";
                    echo "<tr><th colspan='10'>".$modf['name']."</th></tr>";
                    $list = $modf['list'];
                    foreach($list as $l){
                        echo "<tr> 
                                <td>".$l['order_number']."</td>
                                <td>".$l['name']."</td>
                                <td>".ArrayAdapter::format("only-money",$l['price'])."</td>
                             </tr>";
                    }
                echo "</table>";
            }
        }
    }
}
echo "</div>";



$but = new Button("","","Update Data");
$but->setAction("update_data()");
$but->addClass("update_button");
echo $but->getHtml();

?>
<style>
    .big-button{
        font-size: 30px !important;
        padding: 25px !important;
        border-radius: 20px !important;
        position: fixed;
        top: 70px;
        right: 40px;
    }
</style>
<script>
    function update_data(){
        var d = {
            prototype_name:"",
            prototype_slug:"",
            prototype_implement:"",
            page:"menuman",
            action:"recheck",
            command:"do_updating"
        }
        showLoading();
        $.post("",d,function(res){
            $("#menuman__recheck").trigger("click");
            dismissLoading();
        });
    }
</script>