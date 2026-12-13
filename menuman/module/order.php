<?php 
global $db;
$GLOBALS["menuman_order_view_mode"] = "paid";
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
if($cs!=null){
    setSession("kr-subdomain-login",$cs->subdomain);
    setSession("kr-subdomain-login-id",$cs->id);
}else{
    echo "Please Make Merchant First and Set it as Single Mode";
    return;
}

if(getUserDevice()=="phone"){
    require_once "menuman/resource/php/order/order_mini.php";
    echo addJS("menuman/resource/js/order.js",false);
}else{
    $row = new RowSpan();
    $row->addSpan("menuman/resource/php/order/order_history.php",4,RowSpan::$TYPE_INCLUDE,"panel-loader");
    $row->addSpan("",8,RowSpan::$TYPE_HTML,"detail-loader");
    echo $row->getHtml();
    echo addJS("menuman/resource/js/order.js",false);

echo '<audio preload="auto" id="bt-o0"><source src="menuman/resource/sound/order/o0.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o1"><source src="menuman/resource/sound/order/o1.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o2"><source src="menuman/resource/sound/order/o2.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o3"><source src="menuman/resource/sound/order/o3.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o4"><source src="menuman/resource/sound/order/o4.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o5"><source src="menuman/resource/sound/order/o5.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o6"><source src="menuman/resource/sound/order/o6.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o7"><source src="menuman/resource/sound/order/o7.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o8"><source src="menuman/resource/sound/order/o8.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o9"><source src="menuman/resource/sound/order/o9.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o10"><source src="menuman/resource/sound/order/o10.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o11"><source src="menuman/resource/sound/order/o11.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o12"><source src="menuman/resource/sound/order/o12.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o13"><source src="menuman/resource/sound/order/o13.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o14"><source src="menuman/resource/sound/order/o14.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o15"><source src="menuman/resource/sound/order/o15.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o16"><source src="menuman/resource/sound/order/o16.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o17"><source src="menuman/resource/sound/order/o17.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o18"><source src="menuman/resource/sound/order/o18.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o19"><source src="menuman/resource/sound/order/o19.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o20"><source src="menuman/resource/sound/order/o20.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o21"><source src="menuman/resource/sound/order/o21.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o22"><source src="menuman/resource/sound/order/o22.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o23"><source src="menuman/resource/sound/order/o23.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o24"><source src="menuman/resource/sound/order/o24.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o25"><source src="menuman/resource/sound/order/o25.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o26"><source src="menuman/resource/sound/order/o26.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o27"><source src="menuman/resource/sound/order/o27.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o28"><source src="menuman/resource/sound/order/o28.ogg" type="audio/ogg"></audio>';
echo '<audio preload="auto" id="bt-o29"><source src="menuman/resource/sound/order/o29.ogg" type="audio/ogg"></audio>';
}
