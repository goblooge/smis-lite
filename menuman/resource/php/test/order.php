<?php 

$json = array();
$json['name'] = "Nurul Huda";
$json['phone'] = "+62 857 46 135531";
$json['service'] = "Scheduled";
$json['time'] = "17:00";
$json['payment'] = "qrcode";
$json['total'] = 150;
$json['listitem'] = array();

$modifier = array();
$modifier[] = array(
    "id"=>"63",
    "group_id"=>"23",
    "group_name"=>"Dressing",
    "name"=>"White salt",
    "price"=>10,
    "modqty"=>1
);
$modifier[] = array(
    "id"=>"64",
    "group_id"=>"23",
    "group_name"=>"Dressing",
    "name"=>"Black Pepper",
    "price"=>15,
    "modqty"=>1
);
$modifier[] = array(
    "id"=>"65",
    "group_id"=>"24",
    "group_name"=>"Salad",
    "name"=>"Onion",
    "price"=>5,
    "modqty"=>1
);
$item1 = array();
$item1['id'] = "1";
$item1['name'] = "Burger";
$item1['name_variant'] = "Big Bun Double";
$item1['base_price'] = 20;
$item1['price'] = 50; //base price + total price for each modifier
$item1['qty'] = 2;
$item1['total'] = 100;
$item1['modifier'] = $modifier;
$item1['note'] = "Make it Smooth";
$json['listitem'][]=$item1;



$modifier = array();
$modifier[] = array(
    "id"=>"63",
    "group_id"=>"23",
    "group_name"=>"Dressing",
    "name"=>"White salt",
    "price"=>2,
    "modqty"=>1 //always 1 for now
);
$modifier[] = array(
    "id"=>"64",
    "group_id"=>"23",
    "group_name"=>"Dressing",
    "name"=>"Black Pepper",
    "price"=>3,
    "modqty"=>1
);
$modifier[] = array(
    "id"=>"65",
    "group_id"=>"24",
    "group_name"=>"Salad",
    "name"=>"Onion",
    "price"=>3,
    "modqty"=>1
);

$item2 = array();
$item2['id'] = "2";
$item2['name'] = "Pizza Man";
$item2['name_variant'] = "Big Bun Double";
$item2['base_price'] = 2; //varint price
$item2['price'] = 10; //base price + total price for each modifier
$item2['qty'] = 5;
$item2['total'] = 50;
$item2['modifier'] = $modifier;
$item2['note'] = "Make it Soft";
$json['listitem'][]=$item2;

echo json_encode($json);