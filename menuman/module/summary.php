<?php
global $db;
global $user;
$btn = new Button("", "", "Yesterday");
$btn->setIcon("fa fa-calendar");
$btn->setAction("get_yesterday()");
if (!isset($_POST['daypick'])) {

    $btn->setClass("btn-topx btn-info btn-left");
} else {

    $btn->setClass("btn-topx btn-info btn-left btn-active");
}
$btn->setIsButton(Button::$ICONIC_TEXT);
echo $btn->getHtml();


$btn = new Button("", "", "Today");
$btn->setIcon("fa fa-calendar");
$btn->setAction("get_today()");
if (!isset($_POST['daypick'])) {

    $btn->setClass("btn-topx btn-info btn-right btn-active");
} else {

    $btn->setClass("btn-topx btn-info btn-right ");
}
$btn->setIsButton(Button::$ICONIC_TEXT);
echo $btn->getHtml();

$uitabe = new Table(array("Name", "Orders", "Value"));
$uitabe->setName('summary');
$uitabe->setForceToNonPhone(true);
$uitabe->setHeaderVisible(false);
$uitabe->addHeader("before", "<tr><td colspan='100' id='sum_header' style='color:#F86A0D; text-align:center; font-weight:800;'>Today Order's</td></tr>");
$uitabe->setAction(false);
$uitabe->setFooterVisible(false);
$subdomain = getSession("kr-subdomain-login");

if (!isset($_POST['daypick'])) {
    $current_day = date("Y-m-d");
    $current_hour = date("H");
    // echo $current_hour;
    if (intval($current_hour) < 7) {
        $current_day = date('Y-m-d', strtotime("-1 days"));
    }
    // echo 'crunt day = '.$current_day;
    $query = "  SELECT  SUM(total) as total, 
                        SUM(IF(`is_paid`=1 AND service='shop',total,0)) as `shop_card`,
                        SUM(IF(`is_paid`=0 AND service='shop',total,0)) as shop_cash,

                        SUM(IF(`is_paid`=1 ,total,0)) as `card`,
                        SUM(IF(`is_paid`=0 ,total,0)) as cash,

                        SUM(IF(`is_paid`=1 AND service='collection',total,0)) as `collection_card`,
                        SUM(IF(`is_paid`=0 AND service='collection',total,0)) as collection_cash,

                        SUM(IF(`is_paid`=1 AND service='delivery',total,0)) as `delivery_card`,
                        SUM(IF(`is_paid`=0 AND service='delivery',total,0)) as delivery_cash,                        

                        count(CASE WHEN `is_paid`=1 AND service='shop' THEN `card` END) as shop_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='shop' THEN `card` END) as shop_cash_count,

                        count(CASE WHEN `is_paid`=1 AND service='collection' THEN `card` END) as collection_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='collection' THEN `card` END) as collection_cash_count,

                        count(CASE WHEN `is_paid`=1 AND service='delivery' THEN `card` END) as delivery_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='delivery' THEN `card` END) as delivery_cash_count,

                        count(CASE WHEN `is_paid`=1 THEN `card` END) as card_count,
                        count(CASE WHEN `is_paid`=0 THEN `card` END) as cash_count,
                        count(*) as total_order                    
                FROM mm_order WHERE ctime >= '$current_day 07:00:00'  AND `status` ='Accept' AND prop !='del'";
} else {
    $current_day = date("Y-m-d", strtotime("-1 days"));
    $current_hour = date("H");
    // echo $current_hour;

    $current_day1 = date("Y-m-d");
    if (intval($current_hour) < 7) {
        $current_day = date('Y-m-d', strtotime("-2 days"));
        $current_day1 = date('Y-m-d', strtotime("-1 days"));
    }
    // echo ' crunt day = '.$current_day;
    // echo ' crunt day1 = '.$current_day1;
    $query = "  SELECT  SUM(total) as total, 
                        SUM(IF(`is_paid`=1 AND service='shop',total,0)) as `shop_card`,
                        SUM(IF(`is_paid`=0 AND service='shop',total,0)) as shop_cash,

                        SUM(IF(`is_paid`=1 ,total,0)) as `card`,
                        SUM(IF(`is_paid`=0 ,total,0)) as cash,

                        SUM(IF(`is_paid`=1 AND service='collection',total,0)) as `collection_card`,
                        SUM(IF(`is_paid`=0 AND service='collection',total,0)) as collection_cash,

                        SUM(IF(`is_paid`=1 AND service='delivery',total,0)) as `delivery_card`,
                        SUM(IF(`is_paid`=0 AND service='delivery',total,0)) as delivery_cash,                        

                        count(CASE WHEN `is_paid`=1 AND service='shop' THEN `card` END) as shop_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='shop' THEN `card` END) as shop_cash_count,

                        count(CASE WHEN `is_paid`=1 AND service='collection' THEN `card` END) as collection_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='collection' THEN `card` END) as collection_cash_count,

                        count(CASE WHEN `is_paid`=1 AND service='delivery' THEN `card` END) as delivery_card_count,
                        count(CASE WHEN `is_paid`=0 AND service='delivery' THEN `card` END) as delivery_cash_count,

                        count(CASE WHEN `is_paid`=1 THEN `card` END) as card_count,
                        count(CASE WHEN `is_paid`=0 THEN `card` END) as cash_count,                      
                        count(*) as total_order                    
                FROM mm_order WHERE ctime >= '$current_day 07:00:00' AND ctime <= '$current_day1 07:00:00' AND `status` ='Accept' AND prop !='del' ";
}
// print_r($query);
$row = $db->get_row($query);

// echo '<br>';
// echo '<br>';
// echo '<br>';
// print_r($row);
// echo '<br>';
// echo '<br>';
// echo date("Y-m-d H:i:s");

$content = array();
// $content[] = array(
//     "Name"=>"<strong style='color:#F86A0D;'>Total Money</strong>",
//     // "Value"=>ArrayAdapter::format("money",$row->total)
//     "Value"=>"<div style='text-align: end;'>£&nbsp;".number_format((float)$row->total, 2, '.', '')."</div>"
// );
$first = false;
$shop_order = $row->shop_card_count + $row->shop_cash_count;
$shop_amount =$row->shop_card + $row->shop_cash;
if ($shop_order > 0) {
    $first=true;
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D; font-size: 20px;'>Shop Order's</strong>"
    );
    $content[] = array(
        "Name" => " - Card",
        "Orders" => $row->shop_card_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->shop_card, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => " - Cash",
        "Orders" => $row->shop_cash_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->shop_cash, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D;'>Shop Total Order's</strong>",
        "Orders" => "<strong>" . ($row->shop_card_count + $row->shop_cash_count) . " </strong>",
        "Value" => "<div style='text-align: end;'><strong>£&nbsp;" . number_format((float)$row->shop_card + $row->shop_cash, 2, '.', '') . "</strong></div>"
        // "Value"=>ArrayAdapter::format("back Order",$row->total_order)
    );
}
$collection_order = $row->collection_card_count + $row->collection_cash_count;
$collection_amount = $row->collection_card + $row->collection_cash;
if ($collection_order > 0) {
    if($first){

        $content[] = array(
            "Name"=>"<div class='ffd'></div>",
            "Orders"=>"<div class='ffd'></div>",
            "Value"=>"<div class='ffd'></div>",
        );
    }
    $first=true;
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D;font-size: 20px;'>Collection Order's</strong>"
    );
    $content[] = array(
        "Name" => " - Card",
        "Orders" => $row->collection_card_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->collection_card, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => " - Cash",
        "Orders" => $row->collection_cash_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->collection_cash, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D;'>Collection Total Order's</strong>",
        "Orders" => "<strong>" . ($row->collection_card_count + $row->collection_cash_count) . " </strong>",
        "Value" => "<div style='text-align: end;'><strong>£&nbsp;" . number_format((float)$row->collection_card + $row->collection_cash, 2, '.', '') . "</strong></div>"
        // "Value"=>ArrayAdapter::format("back Order",$row->total_order)
    );
}
$delivery_order = $row->delivery_card_count + $row->delivery_cash_count;
$delivery_amount = $row->delivery_card + $row->delivery_cash;
if ($delivery_order > 0) {
    if($first){

        $content[] = array(
            "Name"=>"<div class='ffd'></div>",
            "Orders"=>"<div class='ffd'></div>",
            "Value"=>"<div class='ffd'></div>",
        );
    }
    $first = true;
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D;font-size: 20px;'>Delivery Order's</strong>"
    );
    $content[] = array(
        "Name" => " - Card",
        "Orders" => $row->delivery_card_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->delivery_card, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => " - Cash",
        "Orders" => $row->delivery_cash_count,
        "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->delivery_cash, 2, '.', '') . "</div>"
    );
    $content[] = array(
        "Name" => "<strong style='color:#F86A0D;'>Delivery Total Order's</strong>",
        "Orders" => "<strong>" . ($row->delivery_card_count + $row->delivery_cash_count) . " </strong>",
        "Value" => "<div style='text-align: end;'><strong>£&nbsp;" . number_format((float)$row->delivery_card + $row->delivery_cash, 2, '.', '') . "</strong></div>"
        // "Value"=>ArrayAdapter::format("back Order",$row->total_order)
    );
}
if($first){

    $content[] = array(
        "Name"=>"<div class='ffd'></div>",
        "Orders"=>"<div class='ffd'></div>",
        "Value"=>"<div class='ffd'></div>",
    );
}
$content[] = array(
    "Name" => "<strong style='color:#F86A0D;font-size: 20px;'>Grand Total</strong>",
);
$content[] = array(
    "Name" => " - Card",
    "Orders" => $row->card_count,
    "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->card, 2, '.', '') . "</div>"
);
$content[] = array(
    "Name" => " - Cash",
    "Orders" => $row->cash_count,
    "Value" => "<div style='text-align: end;'>£&nbsp;" . number_format((float)$row->cash, 2, '.', '') . "</div>"
);
$total_count = $row->card_count+$row->cash_count;
$total_amount = $row->card+$row->cash;
// $total_count = $row->shop_card_count + $row->shop_cash_count + $row->collection_card_count + $row->collection_cash_count + $row->delivery_card_count + $row->delivery_cash_count;
// $total_amount = $row->shop_card + $row->shop_cash + $row->collection_card + $row->collection_cash + $row->delivery_card + $row->delivery_cash;
$content[] = array(
    "Name" => "<strong style='color:#F86A0D;font-size: 20px;'>Grand Total Order's</strong>",
    "Orders" => "<strong>" . $total_count . " </strong>",
    "Value" => "<div style='text-align: end;'><strong>£&nbsp;" . number_format((float)$total_amount, 2, '.', '') . "</strong></div>"
    // "Value"=>ArrayAdapter::format("back Order",$row->total_order)
);




// if($row->dine>0){
//     $content[] = array(
//         "Name"=>" - Dine In",
//         "Value"=>ArrayAdapter::format("back Order",$row->dine)
//     );    
// }

// if($row->pick>0){
//     $content[] = array(
//         "Name"=>" - Collection",
//         "Value"=>ArrayAdapter::format("back Order",$row->pick)
//     );    
// }
// if($row->delivery>0){
//     $content[] = array(
//         "Name"=>" - Delivery",
//         "Value"=>ArrayAdapter::format("back Order",$row->delivery)
//     );    
// }
$uitabe->setContent($content);
echo $uitabe->getHtml();
$printername = $db->get_var("SELECT printername FROM mm_owner WHERE subdomain = '" . $subdomain . "' ");
if ($printername == null || trim($printername) == "") {
    $printername = "IposPrinter";
}

$hid = new Hidden("printername", "", $printername);
echo $hid->getHtml();


$btn = new Button("", "", "Print");
$btn->setIcon("fa fa-print");
$btn->setAction("print_result()");
$btn->setClass("btn-success");
$btn->setIsButton(Button::$ICONIC_TEXT);
echo "<div class='print_btn'>";
echo $btn->getHtml();
echo "</div>";




function f($align, $length, $text, $newline = "")
{
    if (strlen($text) > $length) {
        $text = substr($text, 0, $length - 3) . "";
        // $text = substr($text,0,$length-3)."***";
    }
    $sisa = $length - strlen($text);
    if ($sisa < 0) {
        $sisa = 0;
    }
    if ($sisa == 0) {
        return $text . $newline;
    }
    $additonal_front = "";
    $additonal_back  = "";
    if ($align == 0) { //left
        for ($i = 0; $i < $sisa; $i++) {
            $additonal_back .= " ";
        }
    } else if ($align == 1) { //rigth
        for ($i = 0; $i < $sisa; $i++) {
            $additonal_front .= " ";
        }
    } else { //center
        $sisa_kiri = floor($sisa / 2);
        $sisa_kanan = $sisa - $sisa_kiri;
        for ($i = 0; $i < $sisa_kiri; $i++) {
            $additonal_front .= " ";
        }
        for ($i = 0; $i < $sisa_kanan; $i++) {
            $additonal_back .= " ";
        }
    }

    return  $additonal_front . $text . $additonal_back . $newline;
}

function fcut($length, $text)
{
    $asli = trim($text);
    $word = explode(" ", $asli);
    $current_length = 0;
    $result = array();
    $newchar = 0;
    foreach ($word as $w) {
        if (!isset($result[$newchar])) {
            $result[$newchar] = "";
        }

        $looped = true;
        while ($looped) {
            if ($current_length >= $length) {
                $newchar++;
            }
            $wlen = strlen($w);
            if ($wlen < $length) {
                if ($current_length + $wlen + 1 < $length) {
                    if ($current_length == 0) {
                        $current_length += ($wlen);
                        $result[$newchar] .= " " . $w;
                    } else {
                        $current_length += ($wlen + 1);
                        $result[$newchar] .= " " . $w;
                    }
                } else if ($current_length + $wlen + 1 == $length) {
                    if ($current_length == 0) {
                        $result[$newchar] .= " " . $w;
                    } else {
                        $current_length += ($wlen + 1);
                        $result[$newchar] .= " " . $w;
                    }
                    $newchar++;
                    $current_length = 0;
                } else {
                    $newchar++;
                    $result[$newchar] = " " . $w;
                    $current_length = $wlen;
                }
                $looped = false;
            } else if ($wlen == $length) {
                if ($current_length == 0) {
                    $result[$newchar] = " " . $w;
                    $current_length = 0;
                    $newchar++;
                } else {
                    $newchar++;
                    $result[$newchar] = " " . $w;
                    $newchar++;
                    $current_length = 0;
                }
                $looped = false;
            } else {
                $sisa = 0;
                if ($current_length == 0) {
                    $sisa = $wlen - $current_length;
                } else {
                    $sisa = $wlen - $current_length - 1;
                }
                if ($sisa == 0) {
                    $newchar++;
                    $sub = substr($w, 0, $length);
                    $result[$newchar]  = " " . $sub;
                    $current_length = 0;
                    $w = substr($w, $length);
                } else {
                    $sub = substr($w, 0, $sisa);
                    $result[$newchar] .= " " . $sub;
                    $w = substr($w, $sisa);
                }
            }
        }
    }
    return $result;
}


/**Printing of The Summary Page */
echo "<div class='hide' id='print_summary'>";
$result = array();
// $result[] = array("t"=>"------------------------\n","s"=>3,"a"=>0);
// $result[] = array("t"=>"Resume At : ".ArrayAdapter::format("date d M Y",date("Y-m-d"))."\n\n\n\n","s"=>3,"a"=>0);
$result[] = array("t" => f(2, 24, ArrayAdapter::format("date d M Y", date("Y-m-d")), "\n\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => f(2, 24, "MEGAPOS", "\n\n\n"), "s" => 17, "a" => 0);
// $result[] = array("t"=>f(2,24,"Order's Detail","\n\n"),"s"=>13,"a"=>0);


$result[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
$result[] = array("t" => f(0, 9, " Type", ""), "s" => 13, "a" => 0);
$result[] = array("t" => f(0, 5, "Order", ""), "s" => 13, "a" => 0);
$result[] = array("t" => f(2, 10, "Total", "\n\n"), "s" => 13, "a" => 0);

$result[] = array("t" => f(0, 11, "Shop", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 3, ($shop_order * 1) . "", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 10, "" . ($shop_amount * 1), "\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => f(0, 11, "Collection", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 3, ($collection_order * 1) . "", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 10, "" . ($collection_amount * 1), "\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => f(0, 11, "Delivery", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 3, ($delivery_order * 1) . "", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 10, "" . ($delivery_amount * 1), "\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
$result[] = array("t" => f(0, 11, "In Card", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 3, ($row->card_count * 1) . "", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 10, "" . ($row->card * 1), "\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => f(0, 11, "In Cash", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 3, ($row->cash_count * 1) . "", ""), "s" => 3, "a" => 0);
$result[] = array("t" => f(2, 10, "" . ($row->cash * 1), "\n\n"), "s" => 3, "a" => 0);

$result[] = array("t" => "- - - - - - - - - - - - - - - - - - - - - - - - \n", "s" => 0, "a" => 0);
$result[] = array("t" => f(0, 11, " Total", ""), "s" => 13, "a" => 0);
$result[] = array("t" => f(2, 3, ($total_count * 1) . "", ""), "s" => 13, "a" => 0);
$result[] = array("t" => f(2, 10, "GBP " . ($total_amount * 1), "\n"), "s" => 13, "a" => 0);

// $result[] = array("t"=>"* Card","s"=>3,"a"=>0);
// $result[] = array("t"=>"      : GBP ".($row->card*1)."\n","s"=>3,"a"=>0);

// $result[] = array("t"=>"* Cash","s"=>3,"a"=>0);
// $result[] = array("t"=>"      : GBP ".($row->cash*1)."\n","s"=>3,"a"=>0);

// $result[] = array("t"=>"* Total","s"=>3,"a"=>0);
// $result[] = array("t"=>"     : GBP ".($row->total*1)."\n","s"=>3,"a"=>0);



// $result[] = array("t"=>"\n\n","s"=>3,"a"=>0);
// $result[] = array("t"=>f(2,24,"Orders","\n\n"),"s"=>13,"a"=>0);


// $result[] = array("t"=>"* Shop","s"=>3,"a"=>0);
// $result[] = array("t"=>"       : ".($row->dine*1)." Order\n","s"=>3,"a"=>0);

// if($row->delivery>0){
//     $result[] = array("t"=>"* Delivery","s"=>3,"a"=>0);
//     $result[] = array("t"=>"   : ".($row->delivery*1)." Order\n","s"=>3,"a"=>0);
// }

// if($row->pick>0){
//     $result[] = array("t"=>"* Collection","s"=>3,"a"=>0);
//     $result[] = array("t"=>" : ".($row->pick*1)." Order\n","s"=>3,"a"=>0);
// }
// 123456789012345678901234
//  total  Order  Total    8 6 10   
//  card   1000  GBP 100.00
//  cash   1000  GBP 100.00
//  total  1000  GBP 100.00

// $result[] = array("t"=>f(2,24,"Total Order's","\n"),"s"=>13,"a"=>0);
// $result[] = array("t"=>f(2,24,($row->total_order*1)." Order's","\n\n"),"s"=>3,"a"=>0);

// $result[] = array("t"=>"* Dine In","s"=>1,"a"=>0);
// $result[] = array("t"=>" : ".($row->dine*1)." Order \n","s"=>1,"a"=>0);

$result[] = array("t" => "", "s" => 1, "a" => -100);
echo json_encode($result);
echo "</div>";
// foreach($result as $l){
//     echo $l['t'];
//     echo '<br>';
// }
echo addJS("menuman/resource/js/summary.js", false);
echo addCSS("menuman/resource/css/summary.css", false);
if (!$user->isAdministrator()) {
    // setSession("kr-current-item-subdomain",$_POST['subdomain']);
    echo addJS("menuman/resource/js/checking_new_order.js", false);
} else {
    // echo addJS("menuman/resource/js/checking_new_order.js",false);

    // require_once "menuman/module/order.php";
    // if(!isset($_POST['daypick'])){
    //     echo "<input type='hidden' id='in_summary' value='1'>";
    // }else{
    //     echo "<input type='hidden' id='in_summary' value='1'>";
    //     echo "<input type='hidden' id='in_summary_yesterday' value='1'>";
    // }
}
