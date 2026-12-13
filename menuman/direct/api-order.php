<?php

global $db;
$query = "SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ";
$cs = $db->get_row($query);
$subdomain = $cs->subdomain;

require_once "menuman/function/create_number.php";
$number_of_order = create_number($db, $subdomain);

$string = file_get_contents('php://input');
$json = json_decode($string, true);
$filename = "smis-temp/order-".date("Y-m-d H:i:s")."-".time().".json";
file_put_contents($filename,$string);
$payment = $json['payment']; //sms, cash, qrcode

$header               = array();
$header['name']       = $json['name'];
$header['phone']      = $json['phone'];
$header['service']    = $json['service']?$json['service']:"shop"; //scheduled or soon as
$header['delivery']   = $json['time']; //if scheduled then no time it will be empty string
$header['pickup']     = $json['address'];
$header['note']       = $json['delivery_note'];
$header['is_paid']    = 0; //will always be zero because not paid yet
$header['total']      = $json['total'];
$header['subdomain']  = $subdomain;
$listitem             = $json['listitem'];

$to_name  = $header['name'] == "" ? "No Name" : $header['name'];
$to_phone = $header['phone'];

//get addtional cost
$totalPrice = $header['total'];
if ($payment == "cash") {
    $header['additional_cost'] = 0;
} else {
    $serviceAmount = getSettings($db, "service-total-amount", "");
    if ($totalPrice != 0 && $totalPrice < $serviceAmount) {
        $additional_cost  = doubleval(getSettings($db, "stripe-service-less-three", 0));
    } elseif ($totalPrice != 0 && $totalPrice >= $serviceAmount) {
        $additional_cost  = doubleval(getSettings($db, "stripe-service-greater-three", 0));
    }
    $header['additional_cost'] = $additional_cost;
    $totalPrice = ($totalPrice + $additional_cost) * 100;
}
$detail = array();
foreach ($listitem as $c) {
    $randomize  = md5(date("Ymdhisu") . json_encode($c) . rand(0, 100000));

    $one                 = array();
    $one['id']           = $c['id'];
    $one['name']         = $c['name'];
    $one['name_variant'] = $c['name_variant'];
    $one['variant_id']   = $c['variant_id'];
    $one['price']        = $c['price'];
    $one['base_price']   = $c['base_price'];
    $one['total']        = $c['total'];
    $one['modifier']     = $c['modifier']; // this is array
    $one['qty']          = $c['qty'];
    $one['note']         = $c['note'];
    $detail[$randomize] = $one;

    /**
    modifier array look like
    {
        "id": "63",
        "group_id": "23",
        "group_name": "Dressing",
        "name": "White salt",
        "price": "0",
        "modqty": 1
    }
     */
}




$hostedCheckoutUrl = "";
$random_id = "";

if ($payment == "qrcode" || $payment == "sms") {
    $currency     = getSettings($db, "stripe-currency", "");
    $secretKey    = getSettings($db, "stripe-secret-key", "");

    $random_id      = md5(date("Y-m-d H:i:s") . "-" . rand(0, 100000) . "-" . $cs->subdomain);
    $currentDomain  = $_SERVER['REQUEST_URI'];
    $serverName     = $_SERVER['SERVER_NAME'];
    $expordeUrl     = implode('/', array_splice(explode('/', $currentDomain), 0, -1));
    $successUrl     = $serverName . '/index.php?smis_direct=kstripe&sdp=kstripe&sda=kstripe&random_id=' . $random_id . '&&subd=' . $subdomain . '&session_id={CHECKOUT_SESSION_ID}';
    $array = ['cancel_url' => 'https://example.com/cancel', 'success_url' => 'https://' . $successUrl, 'line_items' => [0 => ['price_data' => ['currency' => $currency, 'product_data' => ['name' => 'MegaPos Order'], 'unit_amount' => $totalPrice], 'quantity' => 1]], 'mode' => 'payment'];


    $requestBody = http_build_query($array);
    $data = $requestBody;
    $url = "https://api.stripe.com/v1/checkout/sessions";
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    $headers =   array(
        "Content-Type: application/x-www-form-urlencoded",
        'Authorization: Bearer ' . $secretKey
    );
    curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
    curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($curl);
    curl_close($curl);
    $results = json_decode($response);
    $hostedCheckoutUrl = $results->url;

    file_put_contents("smis-temp/debug_" . $random_id . ".txt", $response);
}


if ($payment == "cash" || $payment == "sms" || $payment == "terminal") {
    $headerdb = new DBTable($db, "mm_order");
    if ($payment == "sms") {
        $header['card'] = $random_id;
        $random_id = ""; // becaue sms or cash no need random id
    }
    if ($payment == "terminal") {
        $header['is_paid'] = 1;
    }

    $header['ctime'] = date("Y-m-d H:i:s");
    $header['number'] = $number_of_order;
    $headerdb->insert($header);
    $id_order = $headerdb->get_inserted_id();
    $detaildb = new DBTable($db, "mm_order_detail");
    foreach ($detail as $c) {
        $x['order_id']           = $id_order;
        $x['item_id']            = $c['id'];
        $x['item_name']          = $c['name'];
        $x['item_base_name']     = $c['name'];
        $x['item_variant']       = $c['name_variant'];
        $x['variant_id']         = $c['variant_id'];
        $x['item_price']         = $c['price'];
        $x['item_base_price']    = $c['base_price'];
        $x['item_total']         = $c['total'];
        $x['item_modifier']      = json_encode($c['modifier']);
        $x['item_qty']           = $c['qty'];
        $x['note']               = $c['note'];

        $modifier           = $c['modifier'];
        $variant            = $c['name_variant'];
        $name = array();
        foreach ($modifier as $m) {
            $name[] = $m['name'] . " (" . $m['modqty'] . ") ";
        }
        $x['item_name'] .= " " . $variant . " - " . implode(", ", $name);
        $detaildb->insert($x);
    }
}

$qrcodeurl = "";
if ($payment == "sms") {
    $md5 = md5($hostedCheckoutUrl);
    $random_start = rand(0, 10);
    $random_len = rand(5, 6);
    $md5 = substr($md5, $random_start, $random_len);
    $nlink = new DBTable($db, "stripe_link");
    $data = array(
        "linker" => $hostedCheckoutUrl,
        "subdomain" => $subdomain,
        "shortlink" => $md5
    );
    $nlink->insert($data);
    $ulink = get_base_url() . "index.php?smis_direct=p&sdp=a&sda=y&&sdb=" . $subdomain . "&&ul=" . $md5;
    $msg = "Hello, " . $to_name . ", this message from " . $subdomain . ", please click this link below to proceed your payment !!! " . $ulink;

    require_once "twilio/function/send_twilio_sms.php";
    send_twilio_sms($db, $to_phone, $msg);
} else if ($payment == "qrcode") {
    $number_of_order = 0;
    $CART = array();
    $CART['pide-name'] = $json['name'];
    $CART['pide-phone'] = $json['phone'];
    $CART['pide-service'] = $json['service']?$json['service']:"shop";
    $CART['pide-pickup'] = $json['address'];
    $CART['pide-delivery'] = $json['time'];
    $CART['pide-note'] = $json['delivery_note'];
    $CART['additional_cost'] = $header['additional_cost'];
    $CART['total'] = $header['total'];
    $CART['detail'] = $detail;

    file_put_contents('smis-temp/' . $random_id . ".json", json_encode($CART));
    require_once "menuman/function/ks_guid.php";
    $fname = "smis-temp/myqr_" . ks_guid() . ".png";
    require_once "smis-libs-out/phpqrcode/qrlib.php";
    QRcode::png($hostedCheckoutUrl, $fname, QR_ECLEVEL_Q, 4, 4);
    $qrcodeurl = get_base_url() . $fname;
}

$final_result = array(
    "qrcode" => $qrcodeurl,
    "random_id" => $random_id,
    "order_number" => $number_of_order,
    "checkhosturl" => $hostedCheckoutUrl
);

echo json_encode($final_result);
