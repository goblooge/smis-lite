<?php

global $db;
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$array = array();
$array['version'] = intval($cs->updaters);
$array['skip_timepick'] = intval($cs->skip_timepick);
$array['cash_only'] = intval($cs->cash_only);
$array['voice_disabled'] = getSettings($db,"ks-front-panel-voice","")?1:0;
$array['order_discount'] = getSettings($db,"ks-order-discount","")?intval(getSettings($db,"ks-order-discount","")):0;
// $array['voice_disabled'] = intval($cs->voice_disabled);
// $array['front_panel_voice'] = getSettings($db,"ks-front-panel-voice","")?1:0;

$query = "SELECT stripe_connected_id FROM stripe_client_id WHERE username = '".$cs->subdomain."' AND prop!='del'";
$connected_id = $db->get_var($query);
if($connected_id==null){
    $connected_id="";
}
$array['connected_id'] = trim($connected_id);
echo json_encode($array);