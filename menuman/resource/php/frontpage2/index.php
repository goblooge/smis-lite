<?php
global $db;

function fp2_h($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function fp2_excerpt($value, $limit = 128){
    $value = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));
    if($value === ""){
        return "";
    }

    if(function_exists("mb_strlen") && function_exists("mb_substr")){
        if(mb_strlen($value) <= $limit){
            return $value;
        }
        return rtrim(mb_substr($value, 0, $limit - 1)) . "…";
    }

    if(strlen($value) <= $limit){
        return $value;
    }

    return rtrim(substr($value, 0, $limit - 1)) . "…";
}

function fp2_slug($value, $fallback = "section"){
    $value = strtolower(trim((string) $value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = trim((string) $value, '-');
    return $value !== "" ? $value : $fallback;
}

function fp2_money($value){
    return ArrayAdapter::format("only-money", doubleval($value));
}

require_once "menuman/resource/php/frontpage2/fp2-cart-helper.php";

function fp2_media_url($path, $fallback){
    $path = trim((string) $path);
    if($path !== ""){
        if(function_exists("is_file_exist") && is_file_exist($path)){
            return get_fileurl($path);
        }
        if(file_exists("smis-upload/" . $path)){
            return get_fileurl($path);
        }
    }
    return $fallback;
}

function fp2_price_range_label($minPrice, $maxPrice){
    $minPrice = doubleval($minPrice);
    $maxPrice = doubleval($maxPrice);

    if($minPrice <= 0 && $maxPrice <= 0){
        return "Ask for price";
    }

    if(abs($maxPrice - $minPrice) < 0.00001){
        return "Starts at " . fp2_money($minPrice);
    }

    return "Starts at " . fp2_money($minPrice) . " - " . fp2_money($maxPrice);
}

function fp2_should_show_tooth_map($product){
    $haystack = strtolower(
        trim($product["name"] . " " . $product["category_name"] . " " . $product["description"])
    );
    return strpos($haystack, "grill") !== false;
}

function fp2_get_payment_options(){
    global $db;

    $options = array(
        array(
            "enabled" => getSettings($db, "ks-payment-qrcode", "0") === "1",
            "key" => "card",
            "title" => "QR Code",
            "note" => "Pay by qr code"
        ),
        array(
            "enabled" => getSettings($db, "ks-payment-cash-cashier", "0") === "1",
            "key" => "cashier",
            "title" => "Pay at Cashier",
            "note" => "Save order first, then pay at cashier"
        ),
        array(
            "enabled" => getSettings($db, "ks-payment-cash-acceptor", "0") === "1",
            "key" => "bill",
            "title" => "Cash",
            "note" => "Bill Acceptor"
        ),
        array(
            "enabled" => getSettings($db, "ks-payment-sms", "0") === "1",
            "key" => "sms",
            "title" => "SMS",
            "note" => "Receive a text link to pay"
        ),
        array(
            "enabled" => getSettings($db, "ks-payment-credit-card", "0") === "1",
            "key" => "clover",
            "title" => "Credit Card",
            "note" => "Swipe your Credit Card on Payment Device"
        ),
    );

    $enabled = array();
    foreach($options as $option){
        if($option["enabled"]){
            $enabled[] = $option;
        }
    }

    if(count($enabled) < 1){
        $enabled[] = array(
            "enabled" => true,
            "key" => "cashier",
            "title" => "Pay at Cashier",
            "note" => "Checkout popup is ready. Wire your Frontpage 2 flow here."
        );
    }

    return $enabled;
}

function fp2_render_checkout_options(){
    $options = fp2_get_payment_options();
    $html = '<div class="fp2-checkout__methods" data-fp2-payment-options>';
    foreach($options as $index => $option){
        $isActive = $index === 0 ? " is-active" : "";
        $html .= '<button type="button" class="fp2-checkout__method' . $isActive . '" data-fp2-payment-method="' . fp2_h($option["key"]) . '">';
        $html .= '<strong>' . fp2_h($option["title"]) . '</strong>';
        $html .= '<span>' . fp2_h($option["note"]) . '</span>';
        $html .= '</button>';
    }
    $html .= '</div>';
    return $html;
}

function fp2_tooth_layout(){
    return array(
        "top" => array(
            "TR5" => array("x" => 140, "y" => 44, "scale" => 0.76),
            "TR4" => array("x" => 210, "y" => 40, "scale" => 0.88),
            "TR3" => array("x" => 288, "y" => 32, "scale" => 1.04),
            "TR2" => array("x" => 380, "y" => 26, "scale" => 1.18),
            "TR1" => array("x" => 482, "y" => 22, "scale" => 1.28),
            "TL1" => array("x" => 590, "y" => 22, "scale" => 1.28),
            "TL2" => array("x" => 692, "y" => 26, "scale" => 1.18),
            "TL3" => array("x" => 784, "y" => 32, "scale" => 1.04),
            "TL4" => array("x" => 862, "y" => 40, "scale" => 0.88),
            "TL5" => array("x" => 932, "y" => 44, "scale" => 0.76)
        ),
        "bottom" => array(
            "BR5" => array("x" => 146, "y" => 320, "scale" => 0.76),
            "BR4" => array("x" => 220, "y" => 326, "scale" => 0.86),
            "BR3" => array("x" => 304, "y" => 332, "scale" => 0.98),
            "BR2" => array("x" => 398, "y" => 336, "scale" => 1.08),
            "BR1" => array("x" => 494, "y" => 338, "scale" => 1.10),
            "BL1" => array("x" => 586, "y" => 338, "scale" => 1.10),
            "BL2" => array("x" => 682, "y" => 336, "scale" => 1.08),
            "BL3" => array("x" => 776, "y" => 332, "scale" => 0.98),
            "BL4" => array("x" => 860, "y" => 326, "scale" => 0.86),
            "BL5" => array("x" => 934, "y" => 320, "scale" => 0.76)
        )
    );
}

function fp2_render_tooth_code_row($codes){
    $html = '<div class="fp2-tooth-map__codes">';
    foreach($codes as $code){
        $html .= '<button type="button" class="fp2-tooth-map__code" data-fp2-tooth-code="' . fp2_h($code) . '">' . fp2_h($code) . '</button>';
    }
    $html .= '</div>';
    return $html;
}

function fp2_render_tooth_map($mapKey = "default"){
    $topCodes = array("TR5", "TR4", "TR3", "TR2", "TR1", "TL1", "TL2", "TL3", "TL4", "TL5");
    $bottomCodes = array("BR5", "BR4", "BR3", "BR2", "BR1", "BL1", "BL2", "BL3", "BL4", "BL5");
    $suffix = preg_replace("/[^a-zA-Z0-9_-]/", "", (string) $mapKey);
    if($suffix === ""){
        $suffix = "default";
    }
    $yellowGradId = "stl-grad-yellow-" . $suffix;
    $roseGradId = "stl-grad-rose-" . $suffix;
    $whiteGradId = "stl-grad-white-" . $suffix;
    $shineGradId = "stl-grad-shine-" . $suffix;
    $shineClipId = "stl-shine-clip-" . $suffix;

    $html = '<div class="fp2-modal__section fp2-modal__section--tooth-map">';
    $html .= '<h4>Tooth Map</h4>';
    $html .= '<p class="fp2-modal__hint">Use this numbering system for tooth-based notes. We can connect colors to these tooth numbers next.</p>';
    $html .= '<div class="fp2-tooth-map" data-fp2-tooth-map>';
    $html .= '<div class="fp2-tooth-map__tones">';
    $html .= '<button type="button" class="fp2-tooth-map__tone is-active" data-fp2-tooth-tone="yellow">Yellow Gold</button>';
    $html .= '<button type="button" class="fp2-tooth-map__tone" data-fp2-tooth-tone="rose">Rose Gold</button>';
    $html .= '<button type="button" class="fp2-tooth-map__tone" data-fp2-tooth-tone="white">White Gold</button>';
    $html .= '</div>';
    $html .= '<div class="fp2-tooth-map__direction fp2-tooth-map__direction--top">TOP</div>';
    $html .= fp2_render_tooth_code_row($topCodes);
    $html .= '<div class="stl-grillz-mouth-wrap stl-theme-yellow" data-fp2-tone-wrap data-fp2-grad-yellow="' . fp2_h($yellowGradId) . '" data-fp2-grad-rose="' . fp2_h($roseGradId) . '" data-fp2-grad-white="' . fp2_h($whiteGradId) . '">';
    $html .= '<span class="stl-grillz-side stl-grillz-side-r">R</span>';
    $html .= '<span class="stl-grillz-side stl-grillz-side-l">L</span>';
    $html .= '<svg class="stl-grillz-mouth fp2-tooth-map__svg" viewBox="0 0 509.33334 199.55556" xmlns="http://www.w3.org/2000/svg" role="group" aria-label="Tooth selector">';
    $html .= '<defs>';
    $html .= '<linearGradient id="' . fp2_h($yellowGradId) . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f8ecba"></stop><stop offset="0.18" stop-color="#f0d471"></stop><stop offset="0.42" stop-color="#ddb63f"></stop><stop offset="0.7" stop-color="#ba9026"></stop><stop offset="1" stop-color="#89661b"></stop></linearGradient>';
    $html .= '<linearGradient id="' . fp2_h($roseGradId) . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f8e2d8"></stop><stop offset="0.18" stop-color="#edc0b2"></stop><stop offset="0.42" stop-color="#d99a8d"></stop><stop offset="0.7" stop-color="#ba776c"></stop><stop offset="1" stop-color="#88524e"></stop></linearGradient>';
    $html .= '<linearGradient id="' . fp2_h($whiteGradId) . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"></stop><stop offset="0.18" stop-color="#f1f3f5"></stop><stop offset="0.42" stop-color="#dde1e5"></stop><stop offset="0.7" stop-color="#b8bec5"></stop><stop offset="1" stop-color="#8f98a2"></stop></linearGradient>';
    $html .= '<linearGradient id="' . fp2_h($shineGradId) . '" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#ffffff" stop-opacity="0"></stop><stop offset="0.5" stop-color="#ffffff" stop-opacity="0.55"></stop><stop offset="1" stop-color="#ffffff" stop-opacity="0"></stop></linearGradient>';
    $html .= '<clipPath id="' . fp2_h($shineClipId) . '"><use href="#stlT-top-R3"></use><use href="#stlT-top-L3"></use></clipPath>';
    $html .= '</defs>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="R5" data-fp2-tooth-code="TR5" d="m 84.281884,98.994749 2.461382,0.0454 1.979475,-1 1.979475,-1 1.0077,-1.51627 1.0077,-1.51627 0.662554,-2.23106 0.662554,-2.23106 v -1.81842 -1.81841 l -1.065548,-4.212033 -1.065548,-4.21203 -0.323945,-3.555555 -0.323944,-3.555556 -1.315276,-3.333333 -1.315275,-3.333333 -2.675442,-4.444445 -2.675441,-4.444444 -2.821781,-3.801696 -2.821781,-3.801696 -0.876053,-0.792817 -0.876052,-0.792816 -0.763745,0.150068 -0.763744,0.150068 -0.812616,1.111111 -0.812616,1.111111 -0.689532,2.666667 -0.689533,2.666666 -0.485125,8.444445 -0.485124,8.444444 0.240488,6.444445 0.240489,6.444444 0.912193,3.477565 0.912193,3.47757 1.216956,2.23595 1.216955,2.23594 1.888341,1.66219 1.88834,1.66218 1.459972,0.46782 1.459971,0.46782 z" id="stlT-top-R5"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="R4" data-fp2-tooth-code="TR4" d="m 106.55147,97.697059 1.1754,0.01 2.89327,-0.89364 2.89326,-0.89364 2.7017,-1.98888 2.70171,-1.98889 1.37527,-1.89525 1.37526,-1.89526 -0.19459,-1.55555 -0.19458,-1.55556 -0.93281,-4.293548 -0.9328,-4.293551 -0.50283,-5.039782 -0.50283,-5.039783 -2.81894,-5.777778 -2.81894,-5.777777 -2.00802,-4.967825 -2.00803,-4.967824 -1.62504,-3.254398 -1.62505,-3.254398 -0.91866,-1 -0.91866,-1 h -0.77723 -0.77723 l -1.38746,1.387465 -1.38747,1.387465 -1.040555,2.056979 -1.040556,2.05698 -0.893425,2.89764 -0.893426,2.897639 -0.699694,3.769027 -0.699694,3.769027 -0.679715,5.542285 -0.679715,5.542285 v 3.630841 3.63084 l 0.692187,3.648913 0.692187,3.648913 1.140698,3.177965 1.140699,3.17796 1.055962,2.09625 1.055963,2.09626 1.621764,1.62177 1.62177,1.62176 1.82272,0.82777 1.82272,0.82778 z" id="stlT-top-R4"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="R3" data-fp2-tooth-code="TR3" d="m 139.8205,107.6023 1.55556,-0.18899 3.30973,-1.58707 3.30974,-1.58706 3.62147,-3.59914 3.62148,-3.599141 1.59289,-2.74792 1.59289,-2.74793 1.08218,-3.02985 1.08217,-3.02985 -0.17343,-12.297563 -0.17343,-12.29756 -1.32008,-4.701223 -1.32008,-4.701223 -1.61816,-4.112328 -1.61816,-4.112328 -2.66146,-5.333333 -2.66146,-5.333334 -2.02204,-3.555555 -2.02203,-3.555556 -1.77095,-2.564895 -1.77095,-2.564894 -1.04879,-0.26323 -1.04879,-0.26323 -1.25248,0.518796 -1.25249,0.518796 -2.24969,2.309328 -2.24969,2.309329 -2.02176,3.048437 -2.02177,3.048437 -1.79748,3.679201 -1.79748,3.679201 -1.28701,3.939029 -1.28701,3.939029 -0.91986,4.444444 -0.91987,4.444444 -0.4518,4.777778 -0.45181,4.777778 0.44044,4.777778 0.44044,4.777778 0.93121,4.666666 0.93122,4.666667 0.89108,2.888886 0.89109,2.88889 2.00507,3.99323 2.00507,3.99322 2.11912,3.117891 2.11913,3.11788 1.56119,1.49228 1.56118,1.49227 1.48505,0.32736 1.48505,0.32736 z" id="stlT-top-R3"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="R2" data-fp2-tooth-code="TR2" d="m 185.15383,101.97952 4.66667,-0.15976 3.24398,-1.13063 3.24398,-1.130621 2.39887,-1.81116 2.39887,-1.81117 1.31064,-1.90495 1.31065,-1.90496 0.70654,-2.37919 0.70655,-2.3792 -0.47176,-8.052769 -0.47175,-8.052766 -2.2601,-6.888889 -2.26009,-6.888889 -2.13269,-5.193715 -2.1327,-5.193716 -2.72747,-5.440949 -2.72746,-5.44095 -1.73819,-2.75223 -1.73819,-2.75223 -2.16265,-2.022908 -2.16266,-2.022909 -1.81922,-0.545053 -1.81923,-0.545053 -1.99321,0.761217 -1.99322,0.761216 -2.46493,2.662422 -2.46494,2.662422 -1.75109,3.642329 -1.75109,3.642329 -1.10762,4 -1.10761,4 -0.90539,4.724692 -0.9054,4.724691 -0.52689,7.200057 -0.52689,7.200057 0.52342,6.811827 0.52343,6.811827 0.90856,3.48565 0.90856,3.48564 1.32332,2.07131 1.32331,2.0713 2.31255,1.57133 2.31254,1.57133 1.78517,0.697461 1.78517,0.69745 2.8815,0.65393 2.8815,0.65393 z" id="stlT-top-R2"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="R1" data-fp2-tooth-code="TR1" d="m 229.98969,103.00508 5.94696,0.0353 4.49748,-0.69947 4.49748,-0.69948 2.63494,-0.66659 2.63493,-0.6666 2.10845,-1.068431 2.10845,-1.06843 2.2807,-2.31696 2.2807,-2.31696 1.55168,-3.22607 1.55168,-3.22608 0.70431,-3.689128 0.70431,-3.689132 -0.27766,-8 -0.27766,-8 -0.44872,-3.111112 -0.44872,-3.111111 -1.40719,-4.423212 -1.40719,-4.423212 -3.01769,-6.021232 -3.01769,-6.021233 -3.82856,-5.111111 -3.82855,-5.111111 -2.30026,-2.37811 -2.30026,-2.37811 -3.05186,-2.164916 -3.05186,-2.164917 -2.50369,-0.957389 -2.5037,-0.957389 -2.5392,-0.0181 -2.53921,-0.0181 -2.11924,1.31023 -2.11925,1.31023 -2.14019,2.652733 -2.1402,2.652733 -2.64102,5.333333 -2.64101,5.333334 -1.10075,4.222222 -1.10074,4.222222 -0.89498,5.111111 -0.89498,5.111111 -0.67573,6.542916 -0.67572,6.542915 0.004,7.01264 0.004,7.012641 0.65858,5.33333 0.65857,5.33334 1.57251,3.19821 1.57251,3.19822 1.84121,1.576004 1.84121,1.57601 2.47971,0.935751 2.47971,0.93574 2.66667,0.58803 2.66666,0.58804 z" id="stlT-top-R1"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="L1" data-fp2-tooth-code="TL1" d="m 298.76351,102.99708 6.27635,0.043 4.30844,-1.09292 4.30843,-1.09293 1.41522,-0.879081 1.41522,-0.87909 1.63669,-1.69466 1.63669,-1.69465 1.11884,-2.24248 1.11885,-2.24249 0.4248,-1.97974 0.4248,-1.97973 0.548,-6.222227 0.548,-6.222222 -0.29855,-6.652726 -0.29855,-6.652725 -0.87124,-6.78545 -0.87124,-6.78545 -1.09226,-5.006269 -1.09227,-5.006269 -1.06996,-3.110292 -1.06996,-3.111111 -1.67489,-3.333333 -1.67488,-3.333333 -2.24359,-3.254338 -2.24359,-3.254338 -1.87138,-1.287539 -1.87137,-1.287539 -1.91495,-0.430261 -1.91495,-0.43026 -2.17387,0.412266 -2.17387,0.412266 -3.18432,1.641195 -3.18431,1.641195 -4.66685,4.696454 -4.66684,4.696454 -3.00478,4.222222 -3.00478,4.222223 -2.86558,5.777777 -2.86558,5.777778 -1.32679,4 -1.32679,4 -0.43857,2.740078 -0.43858,2.740078 -0.5401,7.096222 -0.5401,7.096222 0.52901,4.125025 0.52902,4.125025 0.90829,2.705342 0.9083,2.70534 1.53632,2.53526 1.53631,2.53525 1.99511,1.75616 1.99511,1.75617 1.91656,0.90089 1.91656,0.900891 2.78827,0.72251 2.78826,0.72251 3.83577,0.59769 3.83578,0.59769 z" id="stlT-top-L1"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="L2" data-fp2-tooth-code="TL2" d="m 344.55919,102.09968 3.18312,0.0516 3.44646,-0.65941 3.44645,-0.65942 2.75859,-1.290901 2.75859,-1.29089 1.82081,-1.645 1.82082,-1.645 1.10085,-2.29358 1.10084,-2.29357 0.7207,-3.33334 0.72069,-3.33333 0.25007,-9.174423 0.25006,-9.174424 -0.52815,-5.047799 -0.52816,-5.047799 -1.1081,-5.250074 -1.1081,-5.250075 -1.35408,-3.861037 -1.35409,-3.861036 -1.30757,-2.471885 -1.30758,-2.471885 -1.9823,-2.266063 -1.9823,-2.266064 -1.99948,-0.967935 -1.99949,-0.967934 -1.76203,0.297694 -1.76204,0.297693 -1.77483,1.285684 -1.77484,1.285685 -2.26088,3.219374 -2.26087,3.219375 -3.25555,6.509614 -3.25555,6.509613 -2.25165,5.72685 -2.25164,5.726851 -1.96941,6 -1.9694,6 -0.29423,8.666666 -0.29422,8.666664 1.28045,2.66667 1.28046,2.66667 2.22821,2.07371 2.22821,2.07372 2.17012,1.07813 2.17013,1.078131 2,0.50037 2,0.50036 0.88889,0.18512 0.88889,0.18512 z" id="stlT-top-L2"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="L3" data-fp2-tooth-code="TL3" d="m 391.82051,107.5943 1.11111,-0.21551 1.33333,-0.74237 1.33333,-0.74238 2.23825,-2.96713 2.23825,-2.967131 1.79718,-3.23746 1.79718,-3.23745 1.35997,-3.33334 1.35998,-3.33333 0.94551,-4.087292 0.94551,-4.087292 0.65094,-4.579374 0.65095,-4.579375 0.008,-4.078951 0.008,-4.078951 -0.4588,-3.476605 -0.45881,-3.476604 -0.93238,-4.222222 -0.93238,-4.222222 -1.53465,-4.421025 -1.53465,-4.421024 -1.12888,-2.245642 -1.12887,-2.245643 -2.3778,-3.663646 -2.37779,-3.663645 -1.87777,-2.037145 -1.87778,-2.037144 -1.2232,-0.632543 -1.22321,-0.632544 h -1.10082 -1.10083 l -1.27758,1.549932 -1.27758,1.549931 -2.14959,3.613711 -2.1496,3.613711 -3.2253,6.280802 -3.2253,6.280802 -1.58111,4.002639 -1.58111,4.002639 -1.5722,5.462237 -1.5722,5.462236 0.25899,5.868458 0.25899,5.868458 -0.44114,5.238136 -0.44113,5.238135 0.60055,2.276572 0.60055,2.27658 1.74693,3.5964 1.74693,3.5964 2.03583,2.35005 2.03582,2.350041 2.2709,1.9384 2.27089,1.9384 2.62674,1.40004 2.62674,1.40003 1.89686,0.36288 1.89685,0.36287 z" id="stlT-top-L3"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="L4" data-fp2-tooth-code="TL4" d="m 422.21339,97.662159 0.83732,0.0447 1.74453,-0.52267 1.74453,-0.52268 2.0529,-1.80703 2.0529,-1.80704 1.72916,-3.68993 1.72916,-3.68993 1.15173,-4.313693 1.15172,-4.313694 -0.004,-6 -0.004,-6 -1.18582,-7.368487 -1.18581,-7.368486 -0.8941,-3.226465 -0.8941,-3.226464 -1.09781,-2.16642 -1.09781,-2.16642 -1.3802,-1.571963 -1.3802,-1.571962 h -1.03481 -1.0348 l -0.86286,1.222222 -0.86237,1.222932 -1.36608,2.718448 -1.36607,2.718447 -2.73945,6.614886 -2.73945,6.614886 -2.24387,4.391077 -2.24387,4.391078 -0.34908,4.137295 -0.34908,4.137296 -0.4984,2.80496 -0.49839,2.804961 -0.87287,3.46005 -0.87287,3.460046 0.71648,1.50988 0.71649,1.50988 2.3337,2.20712 2.33371,2.20713 2.29478,1.16285 2.29477,1.16285 1.66848,0.39323 1.66848,0.39323 z" id="stlT-top-L4"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="top" data-tooth="L5" data-fp2-tooth-code="TL5" d="m 445.44019,98.897949 3.17524,-0.16271 1.97744,-1.15885 1.97743,-1.15886 1.2082,-1.58404 1.20821,-1.58404 1.10022,-2.4032 1.10023,-2.40321 0.68949,-3.257 0.68948,-3.256998 -0.21568,-13.555556 -0.21569,-13.555555 -0.69614,-3.031888 -0.69614,-3.031888 -0.94168,-1.523668 -0.94168,-1.523668 h -0.79604 -0.79603 l -1.73783,1.888889 -1.73784,1.888889 -2.99133,4.294236 -2.99133,4.294236 -1.97425,3.711218 -1.97426,3.711219 -1.07001,2.883434 -1.07001,2.883435 -0.26664,3.555556 -0.26664,3.555555 -0.99808,3.555556 -0.99807,3.555558 0.0512,2.31603 0.0512,2.31604 0.75732,2.28008 0.75733,2.28008 1.38699,1.57969 1.38699,1.5797 1.34159,0.61222 1.3416,0.61222 z" id="stlT-top-L5"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="R5" data-fp2-tooth-code="BR5" d="m 102.97174,138.15047 1.59568,0.002 2.84876,-1.41575 2.84877,-1.41576 2.72998,-2.71751 2.72997,-2.71751 1.81542,-2.80881 1.81541,-2.8088 0.26268,-1.61348 0.26268,-1.61349 0.66684,-3.11111 0.66683,-3.11111 1.08065,-2.70154 1.08065,-2.70153 v -1.90462 -1.90462 l -0.97643,-1.73732 -0.97643,-1.73732 -2.26473,-1.10802 -2.26473,-1.108031 -3.75884,-0.71106 -3.75884,-0.71106 -3.52791,0.49684 -3.52792,0.49683 -1.07164,0.999061 -1.07163,0.99906 -1.062203,2.08663 -1.062201,2.08664 -1.092967,4.2066 -1.092966,4.20659 -0.495026,4.59778 -0.495027,4.59778 0.460882,3.55343 0.460881,3.55344 0.451779,1.55555 0.451779,1.55556 0.888577,1.4485 0.888576,1.44851 1.448506,0.88317 1.44851,0.88316 z" id="stlT-bottom-R5"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="R4" data-fp2-tooth-code="BR4" d="m 126.76462,157.69029 0.94412,0.0174 1.88123,-0.66374 1.88123,-0.66373 2.13335,-1.56602 2.13334,-1.56602 2.46022,-3.21469 2.46022,-3.21469 2.21273,-3.84834 2.21273,-3.84835 1.5348,-3.49075 1.53479,-3.49076 0.31824,-7.32757 0.31825,-7.32756 0.0709,-2.52022 0.0709,-2.52022 -1.08501,-1.15448 -1.08502,-1.15447 -2.21787,-0.65864 -2.21788,-0.65864 h -2.60027 -2.60028 l -1.49927,-0.62643 -1.49927,-0.62644 -2.44561,-0.50771 -2.44561,-0.5077 -1.50604,0.62926 -1.50604,0.62927 -1.1603,1.37893 -1.1603,1.37894 -0.93122,2.79831 -0.93122,2.79832 -0.65771,3.1054 -0.65771,3.10541 -0.74232,11.64374 -0.74231,11.64374 0.73612,3.67015 0.73613,3.67015 1.13791,1.71951 1.13792,1.71951 1.41603,0.61587 1.41604,0.61587 z" id="stlT-bottom-R4"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="R3" data-fp2-tooth-code="BR3" d="m 165.02085,168.34451 0.53368,0.0297 2.25023,-0.48259 2.25024,-0.48259 2.28763,-1.71889 2.28762,-1.71889 1.95074,-2.35408 1.95074,-2.35407 3.53323,-7.11112 3.53324,-7.11111 1.14574,-4.44444 1.14574,-4.44445 -0.25817,-5.77777 -0.25816,-5.77778 -0.36836,-6.88889 -0.36836,-6.88889 -0.88949,-2 -0.88949,-2 -1.59911,-1.40402 -1.5991,-1.40402 -2.36392,-0.66718 -2.36391,-0.66718 -3.33333,-0.55041 -3.33333,-0.5504 -3.77778,-0.0244 -3.77778,-0.0244 -2.44444,0.34524 -2.44444,0.34524 -1.11111,0.59524 -1.11111,0.59524 -0.89286,0.98413 -0.89286,0.98413 -0.69048,1.68254 -0.69048,1.68254 -0.34127,2.87302 -0.34127,2.87302 0.29365,6.66667 0.29365,6.66666 0.66667,4.88889 0.66666,4.88889 1.07937,3.11111 1.07937,3.11111 1.6627,2.57143 1.6627,2.57143 1.93651,1.68254 1.93651,1.68254 1.8254,0.92063 1.8254,0.92064 z" id="stlT-bottom-R3"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="R2" data-fp2-tooth-code="BR2" d="m 207.10227,166.56514 1.28177,0.0313 1.82934,-0.54659 1.82934,-0.5466 1.9326,-1.92986 1.9326,-1.92987 1.45845,-3.19021 1.45844,-3.1902 2.48548,-7.80899 2.48549,-7.80899 0.93346,-3.74657 0.93346,-3.74657 0.24922,-7.36644 0.24922,-7.36644 -0.53562,-3.07577 -0.53563,-3.07577 -1.37545,-2.58063 -1.37546,-2.58062 -1.25231,-1.05375 -1.2523,-1.05374 -2.56249,-0.98475 -2.56249,-0.98475 -6.00256,-0.2144 -6.00256,-0.2144 -2.88633,0.72443 -2.88633,0.72442 -2.40429,1.21797 -2.40428,1.21798 -1.47794,2.14996 -1.47793,2.14996 -0.5251,1.85004 -0.5251,1.85004 0.0246,4.66666 0.0246,4.66667 1.38702,10.54692 1.38702,10.54692 0.64119,3.00864 0.64119,3.00863 0.95668,2.88889 0.95668,2.88889 0.68133,1.33333 0.68133,1.33334 1.37391,1.9258 1.37392,1.9258 2.08276,1.52889 2.08276,1.52889 1.70428,0.6251 1.70427,0.62511 z" id="stlT-bottom-R2"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="R1" data-fp2-tooth-code="BR1" d="m 249.59242,162.75457 1.99415,-0.24414 1.33919,-0.67341 1.33919,-0.67341 1.47552,-1.39469 1.47552,-1.39468 1.53765,-2.52427 1.53766,-2.52427 0.89805,-2.58684 0.89805,-2.58685 0.95779,-3.77777 0.95779,-3.77778 -0.0566,-9.35513 -0.0566,-9.35513 -1.14034,-5.08932 -1.14035,-5.08931 -1.6721,-3.33177 -1.67209,-3.33177 -1.33966,-0.75905 -1.33965,-0.75905 -3.30734,-0.51315 -3.30733,-0.51316 -3.13079,0.30439 -3.13079,0.30438 -3.11111,0.62379 -3.11111,0.62379 -2.577,0.75266 -2.577,0.75266 -1.29281,1.47243 -1.29281,1.47243 -0.68575,2.30916 -0.68574,2.30915 0.009,6.03044 0.009,6.03045 0.64667,6.35628 0.64667,6.35629 0.91708,3.86594 0.91708,3.86593 1.72879,3.57429 1.72879,3.57429 2.02368,2.74897 2.02367,2.74897 2.45442,1.62964 2.45441,1.62964 2.3317,0.58156 2.3317,0.58156 z" id="stlT-bottom-R1"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="L1" data-fp2-tooth-code="BL1" d="m 281.8205,162.74957 2.22223,-0.23755 2.56558,-1.13403 2.56559,-1.13402 2.56184,-2.73862 2.56184,-2.73862 2.10719,-4.19619 2.10719,-4.19618 1.07296,-4.28877 1.07295,-4.28877 0.74633,-7.93345 0.74633,-7.93346 -0.24653,-4.88889 -0.24652,-4.88889 -0.57019,-1.73696 -0.57019,-1.73696 -1.35541,-1.43716 -1.35541,-1.43716 -2.43733,-0.73372 -2.43734,-0.73373 -5.33333,-0.91993 -5.33333,-0.91993 -3.39648,0.27862 -3.39648,0.27862 -1.49241,0.49961 -1.49241,0.49961 -1.04325,0.93844 -1.04326,0.93843 -0.90044,1.7564 -0.90045,1.7564 -0.80058,2.32692 -0.80058,2.32692 -0.96606,4.77251 -0.96606,4.7725 0.20442,9.14418 0.20442,9.14417 1.18814,4.20131 1.18814,4.20131 1.16494,2.59582 1.16493,2.59582 1.41868,1.9954 1.41868,1.9954 1.73787,1.27804 1.73787,1.27805 1.55185,0.45803 1.55185,0.45803 z" id="stlT-bottom-L1"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="L2" data-fp2-tooth-code="BL2" d="m 322.36614,166.42509 2.32342,-0.2068 2.24284,-1.22071 2.24284,-1.2207 2.01819,-2.15762 2.0182,-2.15762 1.32165,-2.82429 1.32165,-2.8243 1.26878,-5.05274 1.26879,-5.05274 1.42576,-11.33333 1.42576,-11.33334 -0.19756,-4.44444 -0.19756,-4.44445 -1.02057,-2.35007 -1.02058,-2.35008 -2.01142,-1.77052 -2.01142,-1.77052 -3.14887,-0.99052 -3.14887,-0.99051 -6.66667,0.002 -6.66666,0.002 -2.57611,0.7939 -2.57611,0.7939 -2.14341,2.09272 -2.1434,2.09272 -0.99856,2.66667 -0.99856,2.66666 -0.38869,5.74335 -0.38869,5.74334 0.45441,4.01136 0.45441,4.01135 0.68647,3.32344 0.68648,3.32344 2.68741,8.25519 2.68742,8.2552 1.22134,2.71327 1.22134,2.71327 1.72379,1.91175 1.72379,1.91175 1.77778,0.83714 1.77778,0.83714 z" id="stlT-bottom-L2"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="L3" data-fp2-tooth-code="BL3" d="m 364.86129,168.12973 1.70745,-0.22349 1.62588,-0.83816 1.62588,-0.83817 1.40997,-1.48339 1.40997,-1.48339 1.54462,-3.11112 1.54461,-3.11111 0.92817,-3.02696 0.92818,-3.02696 0.90624,-6.2031 0.90623,-6.2031 0.44306,-5.82197 0.44306,-5.82198 -0.46351,-4.5567 -0.4635,-4.55669 -0.67649,-2.61349 -0.67648,-2.61349 -0.91727,-1.90497 -0.91728,-1.90497 -2.20138,-2.40867 -2.20139,-2.40867 -2.52896,-1.22 -2.52896,-1.21999 -4.22222,0.0327 -4.22222,0.0327 -4,0.60952 -4,0.60952 -1.31112,0.84762 -1.31112,0.84762 -0.84412,1.16572 -0.84413,1.16572 -0.27211,1.72888 -0.27211,1.72888 0.0135,2.31747 0.0135,2.31746 0.37776,4.35555 0.37776,4.35556 0.75556,4.64444 0.75555,4.64444 1.90476,5.84391 1.90476,5.84391 1.28238,2.43175 1.28237,2.43175 1.46032,1.77778 1.46031,1.77777 1.47619,1.01587 1.47619,1.01587 z" id="stlT-bottom-L3"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="L4" data-fp2-tooth-code="BL4" d="m 403.15256,157.51617 1.77649,-0.1978 1.63153,-1.74908 1.63152,-1.74908 0.48728,-1.72293 0.48728,-1.72292 0.44579,-3.06601 0.44579,-3.066 -0.2194,-1.37844 -0.2194,-1.37844 -0.48611,-8.88889 -0.48611,-8.88889 -0.81698,-4.22222 -0.81698,-4.22222 -0.96424,-2.56249 -0.96423,-2.56249 -1.09113,-1.29673 -1.09113,-1.29674 -1.54535,-0.51001 -1.54535,-0.51001 -2.25201,0.48297 -2.25202,0.48297 -0.90842,0.48618 -0.90843,0.48618 -4.39634,0.38187 -4.39634,0.38187 -1.60998,0.76398 -1.60997,0.76399 -0.8605,1.9453 -0.8605,1.9453 0.52228,2.30893 0.52229,2.30893 0.22549,6.66666 0.22549,6.66667 2.54533,5.35808 2.54533,5.35809 2.38152,3.5308 2.38151,3.53081 1.97632,2.11428 1.97631,2.11429 1.55056,0.9583 1.55056,0.9583 1.60788,0.59722 1.60787,0.59722 z" id="stlT-bottom-L4"></path>';
    $html .= '<path class="stl-grillz-tooth" data-row="bottom" data-tooth="L5" data-fp2-tooth-code="BL5" d="m 426.61906,138.02383 2.13189,-0.18965 1.35326,-1.28547 1.35326,-1.28546 0.82375,-1.60107 0.82375,-1.60107 0.52695,-3.02593 0.52694,-3.02593 -0.22621,-5.15078 -0.22621,-5.15078 -0.99434,-4.22222 -0.99435,-4.22222 -1.45591,-3.18036 -1.45592,-3.18035 -1.11599,-0.73123 -1.116,-0.731231 -3.02694,-0.47125 -3.02694,-0.47125 -3.12755,0.51156 -3.12755,0.51155 -2.41507,0.755981 -2.41506,0.75599 -1.4297,1.34838 -1.4297,1.34838 -0.52598,1.95335 -0.52598,1.95334 0.21985,0.92468 0.21986,0.92468 1.18592,3.33333 1.18592,3.33333 0.79345,4.04001 0.79345,4.04 1.25742,2.18222 1.25742,2.18222 3.58077,3.58736 3.58076,3.58736 2.44445,1.22109 2.44444,1.2211 z" id="stlT-bottom-L5"></path>';
    $html .= '<g class="stl-grillz-shine" clip-path="url(#' . fp2_h($shineClipId) . ')"><rect class="stl-grillz-shine-bar" x="0" y="-20" width="140" height="240" fill="url(#' . fp2_h($shineGradId) . ')"></rect></g>';
    $html .= '</svg>';
    $html .= '</div>';
    $html .= fp2_render_tooth_code_row($bottomCodes);
    $html .= '<div class="fp2-tooth-map__direction fp2-tooth-map__direction--bottom">BOTTOM</div>';
    $html .= '<div class="fp2-tooth-map__selected" data-fp2-tooth-selected>Selected: none</div>';
    $html .= '</div>';
    $html .= '</div>';
    return $html;
}

function fp2_render_card($product, $index = 0, $featured = false){
    $cardClass = "fp2-card";
    if($featured){
        $cardClass .= " fp2-card--featured";
    }
    if(!empty($product["is_sold_out"])){
        $cardClass .= " is-sold-out";
    }

    $statusClass = !empty($product["is_sold_out"]) ? "is-sold-out" : "is-live";
    $statusLabel = !empty($product["is_sold_out"]) ? "Unavailable" : "Ready";
    $variantPreview = array_slice($product["variant_names"], 0, 3);
    $metaCode = "MM-" . str_pad((string) $product["id"], 4, "0", STR_PAD_LEFT);
    $sourceId = "fp2-source-" . intval($product["id"]);
    ?>
    <article class="<?php echo fp2_h($cardClass); ?>" style="--card-index:<?php echo intval($index); ?>;">
        <button type="button" class="fp2-card__image" data-modal-source="<?php echo fp2_h($sourceId); ?>">
            <img src="<?php echo fp2_h($product["photo"]); ?>" alt="<?php echo fp2_h($product["name"]); ?>">
            <span class="fp2-card__label"><?php echo fp2_h($product["category_name"]); ?></span>
            <span class="fp2-card__status <?php echo fp2_h($statusClass); ?>"><?php echo fp2_h($statusLabel); ?></span>
        </button>
        <div class="fp2-card__body">
            <div class="fp2-card__meta">
                <span><?php echo fp2_h($metaCode); ?></span>
                <span><?php echo fp2_h($product["variant_count"]); ?> options</span>
            </div>
            <h3 class="fp2-card__title"><?php echo fp2_h($product["name"]); ?></h3>
            <p class="fp2-card__text"><?php echo fp2_h($product["short_description"]); ?></p>
            <?php if(count($variantPreview) > 0){ ?>
            <div class="fp2-card__variants">
                <?php foreach($variantPreview as $variantName){ ?>
                <span><?php echo fp2_h($variantName); ?></span>
                <?php } ?>
            </div>
            <?php } ?>
            <div class="fp2-card__footer">
                <div class="fp2-card__price">
                    <small>Starts at</small>
                    <strong><?php echo fp2_h(fp2_money($product["price_min"])); ?></strong>
                </div>
                <button type="button" class="fp2-card__cta" data-modal-source="<?php echo fp2_h($sourceId); ?>">See Details</button>
            </div>
        </div>
        <div class="fp2-card__source" id="<?php echo fp2_h($sourceId); ?>">
            <div class="fp2-modal__layout">
                <div class="fp2-modal__media">
                    <img src="<?php echo fp2_h($product["photo"]); ?>" alt="<?php echo fp2_h($product["name"]); ?>">
                </div>
                <div class="fp2-modal__content">
                    <div class="fp2-modal__label"><?php echo fp2_h($product["category_name"]); ?> Menu Piece</div>
                    <h3 class="fp2-modal__title"><?php echo fp2_h($product["name"]); ?></h3>
                    <div class="fp2-modal__price"><?php echo fp2_h(fp2_price_range_label($product["price_min"], $product["price_max"])); ?></div>
                    <p class="fp2-modal__desc"><?php echo nl2br(fp2_h($product["description"])); ?></p>
                    <div class="fp2-modal__meta">
                        <span><?php echo fp2_h($metaCode); ?></span>
                        <span><?php echo fp2_h($product["variant_count"]); ?> variants</span>
                        <span><?php echo !empty($product["is_sold_out"]) ? "Currently unavailable" : "Currently available"; ?></span>
                    </div>
                    <div class="fp2-modal__section">
                        <h4>Available Variants</h4>
                        <div class="fp2-modal__variants">
                            <?php foreach($product["variants"] as $variant){ ?>
                            <div class="fp2-modal__variant">
                                <div>
                                    <strong><?php echo fp2_h($variant["name"]); ?></strong>
                                    <?php if(trim($variant["description"]) !== ""){ ?>
                                    <p><?php echo fp2_h($variant["description"]); ?></p>
                                    <?php } ?>
                                </div>
                                <div class="fp2-modal__variant-side">
                                    <em><?php echo fp2_h(fp2_money($variant["price"])); ?></em>
                                    <?php if(empty($product["is_sold_out"])){ ?>
                                    <button
                                        type="button"
                                        class="fp2-modal__add"
                                        data-fp2-add
                                        data-item-id="<?php echo intval($product["id"]); ?>"
                                        data-item-name="<?php echo fp2_h($product["name"]); ?>"
                                        data-item-photo="<?php echo fp2_h($product["photo_cart"]); ?>"
                                        data-variant-id="<?php echo intval($variant["id"]); ?>"
                                        data-variant-name="<?php echo fp2_h($variant["name"]); ?>"
                                        data-variant-price="<?php echo fp2_h($variant["price"]); ?>"
                                    >Add to Cart</button>
                                    <?php } ?>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                    <?php if(fp2_should_show_tooth_map($product)){ ?>
                    <?php echo fp2_render_tooth_map("product-" . intval($product["id"])); ?>
                    <?php } ?>
                </div>
            </div>
        </div>
    </article>
    <?php
}

$baseUrl = rtrim(get_base_url(), "/");
$defaultImage = $baseUrl . "/menuman/resource/image/default.jpg";
$owner = $db->get_row("SELECT * FROM mm_owner WHERE single_mode=1 AND prop!='del' ORDER BY id DESC LIMIT 1");

$restaurantName = trim(getSettings($db, "smis_autonomous_name", ""));
if($restaurantName === ""){
    $restaurantName = $owner != null && trim((string) $owner->subdomain) !== ""
        ? ucwords(str_replace(array("-", "_"), " ", $owner->subdomain))
        : "Menuman";
}

$headlineTail = trim(getSettings($db, "smis_autonomous_title", ""));
if($headlineTail === ""){
    $headlineTail = "Bold Presentation";
}

$address = $owner != null ? trim((string) $owner->address) : "";
$phone = $owner != null ? trim((string) $owner->phone) : "";
$heroNote = trim($phone !== "" ? "Call us directly at " . $phone : ($address !== "" ? $address : "A sharper showcase built around your live menu lineup."));

$allowedCategoryIds = array();
if($owner != null && trim((string) $owner->category) !== ""){
    foreach(explode(",", $owner->category) as $idCategory){
        $idCategory = intval(trim((string) $idCategory));
        if($idCategory > 0){
            $allowedCategoryIds[$idCategory] = $idCategory;
        }
    }
}

$categorySql = "SELECT * FROM mm_category WHERE prop!='del'";
if(count($allowedCategoryIds) > 0){
    $categorySql .= " AND id IN (" . implode(",", $allowedCategoryIds) . ")";
}
$categorySql .= " ORDER BY order_number ASC, id ASC";
$categoryRows = $db->get_result($categorySql);
if(!is_array($categoryRows)){
    $categoryRows = array();
}

$categories = array();
$featuredProducts = array();
$totalProducts = 0;
$lowestPrice = null;

foreach($categoryRows as $category){
    $categoryPhoto = fp2_media_url(isset($category->photo) ? $category->photo : "", $defaultImage);
    $itemSql = "SELECT * FROM mm_item WHERE category_id=" . intval($category->id) . " AND prop!='del' ORDER BY order_number ASC, id ASC";
    $itemRows = $db->get_result($itemSql);
    if(!is_array($itemRows)){
        $itemRows = array();
    }

    $products = array();
    foreach($itemRows as $item){
        $variantSql = "SELECT * FROM mm_variant WHERE id_item=" . intval($item->id) . " AND prop!='del' ORDER BY order_number ASC, id ASC";
        $variantRows = $db->get_result($variantSql);
        if(!is_array($variantRows) || count($variantRows) < 1){
            continue;
        }

        $variantNames = array();
        $variants = array();
        $minPrice = null;
        $maxPrice = 0;
        foreach($variantRows as $variant){
            $variantPrice = doubleval($variant->price);
            if($minPrice === null || $variantPrice < $minPrice){
                $minPrice = $variantPrice;
            }
            if($variantPrice > $maxPrice){
                $maxPrice = $variantPrice;
            }
            $variantName = trim((string) $variant->name);
            $variantNames[] = $variantName;
            $variants[] = array(
                "id" => intval($variant->id),
                "name" => $variantName,
                "price" => $variantPrice,
                "description" => trim((string) $variant->description)
            );
        }

        if($minPrice === null){
            continue;
        }

        if($lowestPrice === null || $minPrice < $lowestPrice){
            $lowestPrice = $minPrice;
        }

        $description = trim((string) $item->description);
        if($description === ""){
            $description = "A signature " . trim((string) $category->name) . " option with multiple variants ready to be presented in a premium storefront layout.";
        }

        $itemPhoto = fp2_media_url(isset($item->photo) ? $item->photo : "", $categoryPhoto);
        $product = array(
            "id" => intval($item->id),
            "name" => trim((string) $item->name),
            "description" => $description,
            "short_description" => fp2_excerpt($description, 132),
            "photo" => $itemPhoto,
            "photo_cart" => isset($item->photo) ? trim((string) $item->photo) : "",
            "category_name" => trim((string) $category->name),
            "category_slug" => fp2_slug($category->name, "category") . "-" . intval($category->id),
            "price_min" => $minPrice,
            "price_max" => $maxPrice,
            "variant_count" => count($variants),
            "variant_names" => $variantNames,
            "variants" => $variants,
            "is_sold_out" => isset($item->out_of_stock) && strval($item->out_of_stock) === "1"
        );

        $products[] = $product;
        $totalProducts++;
        if(count($featuredProducts) < 4){
            $featuredProducts[] = $product;
        }
    }

    if(count($products) < 1){
        continue;
    }

    $categories[] = array(
        "id" => intval($category->id),
        "name" => trim((string) $category->name),
        "slug" => fp2_slug($category->name, "category") . "-" . intval($category->id),
        "photo" => $categoryPhoto,
        "count" => count($products),
        "products" => $products
    );
}

$heroProduct = count($featuredProducts) > 0 ? $featuredProducts[0] : null;
$heroImage = $heroProduct != null ? $heroProduct["photo"] : $defaultImage;
$heroLabel = $heroProduct != null ? $heroProduct["name"] : "Signature Menu";
$lowestPriceText = $lowestPrice !== null ? fp2_money($lowestPrice) : "Ask";
$categoryCount = count($categories);

$marqueeParts = array();
foreach($categories as $category){
    $marqueeParts[] = strtoupper($category["name"]);
}
if(count($marqueeParts) < 1){
    $marqueeParts = array("SIGNATURE MENU", "CURATED PICKS", "BOLD PRESENTATION", "PREMIUM CARDS");
}
$marqueeTrack = array_merge($marqueeParts, $marqueeParts, $marqueeParts);

$heroDescription = "A darker, more dramatic storefront treatment that turns everyday menu items into statement pieces worth exploring.";
$heroSubDescription = "Browse bold collections, open each card for live variant pricing, and give the catalog a premium feel before guests ever reach the checkout flow.";
$fp2CartState = fp2_get_cart_state_data();
?>
<!DOCTYPE html>
<html>
    <head>
        <title><?php echo fp2_h($restaurantName); ?> | Frontpage 2</title>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="color-scheme" content="dark">
        <link rel="icon" type="image/png" href="menuman/resource/image/favicon.ico">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700&family=Bebas+Neue&family=Cormorant+Garamond:wght@600&display=swap" rel="stylesheet">
        <?php echo addCSS("menuman/resource/css/frontpage-full.css", false); ?>
        <?php echo addCSS("menuman/resource/css/frontpage2.css", false); ?>
        <?php echo addJS("smis-framework/jquery/jquery-2.1.1.min.js", false); ?>
        <?php echo addJS("smis-framework/jquery/jquery.touchSwipe.min.js", false); ?>
        <?php echo addJS("smis-base/js/smis-base-android.js", false); ?>
        <?php echo addJS("smis-framework/bootstrap/js/bootstrap.min.js", false); ?>
        <?php echo addJS("smis-base/js/smis-base.js", false); ?>
        <?php echo addJS("smis-base/js/smis-base-ui.js", false); ?>
        <?php echo addJS("smis-base/js/smis-base-table.js", false); ?>
        <?php echo addJS("smis-base/js/smis-base-smodal.js", false); ?>
        <?php echo addJS("smis-framework/bootstrap/js/jquery.visible.min.js", false); ?>
        <?php echo addJS("smis-framework/smis/js/table_action.js", false); ?>
        <?php echo addJS("smis-framework/smis/js/template_engine.js", false); ?>
        <?php echo addJS("menuman/resource/js/frontpage2.js", false); ?>
    </head>
    <body>
        <div class="fp2-page">
            <header class="fp2-topbar">
                <div class="fp2-shell fp2-topbar__inner">
                    <div class="fp2-brand">
                        <div class="fp2-brand__mark" aria-hidden="true"></div>
                        <div class="fp2-brand__text">
                            <div class="fp2-brand__eyebrow">House Collection</div>
                            <div class="fp2-brand__name"><?php echo fp2_h($restaurantName); ?></div>
                        </div>
                    </div>
                    <div class="fp2-topbar__meta">
                        <?php if($phone !== ""){ ?><span><strong>Call</strong> <?php echo fp2_h($phone); ?></span><?php } ?>
                        <?php if($address !== ""){ ?><span><strong>Spot</strong> <?php echo fp2_h($address); ?></span><?php } ?>
                        <button type="button" class="fp2-topbar__cart" data-fp2-cart-toggle onclick="return fp2OpenCart(event);">
                            <i class="fa fa-shopping-cart"></i>
                            <span>Cart</span>
                            <strong data-fp2-cart-count><?php echo intval($fp2CartState["count"]); ?></strong>
                        </button>
                        <a class="fp2-topbar__cta" href="#fp2-menu">Browse Catalog</a>
                    </div>
                </div>
            </header>

            <section class="fp2-hero">
                <div class="fp2-shell fp2-hero__grid">
                    <div class="fp2-hero__copy">
                        <p class="fp2-eyebrow">Signature Menu</p>
                        <h1 class="fp2-title"><?php echo fp2_h($restaurantName); ?><span><?php echo fp2_h($headlineTail); ?></span></h1>
                        <p class="fp2-lede"><?php echo fp2_h($heroDescription); ?></p>
                        <p class="fp2-sublede"><?php echo fp2_h($heroSubDescription); ?></p>
                        <div class="fp2-hero__actions">
                            <a class="fp2-btn fp2-btn--primary" href="#featured-pieces">Featured Pieces</a>
                            <a class="fp2-btn fp2-btn--ghost" href="#fp2-menu">Browse Collections</a>
                        </div>
                        <div class="fp2-stats">
                            <div class="fp2-stat">
                                <span class="fp2-stat__value"><?php echo intval($categoryCount); ?></span>
                                <span class="fp2-stat__label">Collections Live</span>
                            </div>
                            <div class="fp2-stat">
                                <span class="fp2-stat__value"><?php echo intval($totalProducts); ?></span>
                                <span class="fp2-stat__label">Cards Rendered</span>
                            </div>
                            <div class="fp2-stat">
                                <span class="fp2-stat__value"><?php echo fp2_h($lowestPriceText); ?></span>
                                <span class="fp2-stat__label">Starting Price</span>
                            </div>
                        </div>
                    </div>

                    <div class="fp2-hero__visual">
                        <div class="fp2-hero-media">
                            <img src="<?php echo fp2_h($heroImage); ?>" alt="<?php echo fp2_h($heroLabel); ?>">
                            <div class="fp2-hero-badge">Signature Pick</div>
                            <?php if($heroProduct != null){ ?>
                            <div class="fp2-hero-spotlight">
                                <div class="fp2-hero-spotlight__label"><?php echo fp2_h($heroProduct["category_name"]); ?> Highlight</div>
                                <h2 class="fp2-hero-spotlight__title"><?php echo fp2_h($heroProduct["name"]); ?></h2>
                                <div class="fp2-hero-spotlight__meta">
                                    <span><?php echo fp2_h(fp2_price_range_label($heroProduct["price_min"], $heroProduct["price_max"])); ?></span>
                                    <span><?php echo fp2_h($heroProduct["variant_count"]); ?> variants</span>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                        <div class="fp2-hero-note">
                            <div class="fp2-hero-note__mark">M</div>
                            <div>
                            <p class="fp2-hero-note__title">Now Showing</p>
                                <p class="fp2-hero-note__text"><?php echo fp2_h($heroNote); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="fp2-marquee" aria-hidden="true">
                <div class="fp2-marquee__track">
                    <?php foreach($marqueeTrack as $trackText){ ?>
                    <span><?php echo fp2_h($trackText); ?></span>
                    <?php } ?>
                </div>
            </div>

            <nav class="fp2-nav">
                <div class="fp2-shell fp2-nav__inner">
                    <a class="fp2-chip is-active" href="#featured-pieces" data-category-chip="featured">Featured</a>
                    <?php foreach($categories as $category){ ?>
                    <a class="fp2-chip" href="#<?php echo fp2_h($category["slug"]); ?>" data-category-chip="<?php echo fp2_h($category["slug"]); ?>"><?php echo fp2_h($category["name"]); ?></a>
                    <?php } ?>
                </div>
            </nav>

            <main class="fp2-sections">
                <div class="fp2-shell">
                    <?php if(count($categories) < 1){ ?>
                    <section class="fp2-empty">
                        <h2>No Live Products Yet</h2>
                        <p>The new showcase is ready. Add live categories and active variants to start filling the catalog.</p>
                    </section>
                    <?php }else{ ?>
                    <section class="fp2-section" id="featured-pieces" data-category-section="featured">
                        <div class="fp2-section__head">
                            <div>
                                <p class="fp2-section__eyebrow">Featured Set</p>
                                <h2 class="fp2-section__title">Hero Cards</h2>
                                <p class="fp2-section__text">A handpicked front row of standout pieces, styled to set the tone before guests dive into the full collection below.</p>
                            </div>
                            <div class="fp2-section__aside">
                                <span class="fp2-section__count"><?php echo intval(count($featuredProducts)); ?></span>
                                <span class="fp2-section__caption">Pinned cards</span>
                            </div>
                        </div>
                        <div class="fp2-grid" id="fp2-menu">
                            <?php foreach($featuredProducts as $index => $product){ fp2_render_card($product, $index, true); } ?>
                        </div>
                    </section>

                    <?php foreach($categories as $categoryIndex => $category){ ?>
                    <section class="fp2-section" id="<?php echo fp2_h($category["slug"]); ?>" data-category-section="<?php echo fp2_h($category["slug"]); ?>">
                        <div class="fp2-section__head">
                            <div>
                                <p class="fp2-section__eyebrow">Collection <?php echo str_pad((string) ($categoryIndex + 1), 2, "0", STR_PAD_LEFT); ?></p>
                                <h2 class="fp2-section__title"><?php echo fp2_h($category["name"]); ?></h2>
                                <p class="fp2-section__text"><?php echo fp2_h($category["count"]); ?> standout options in this collection, each shown with live variant pricing and a stronger visual presence.</p>
                            </div>
                            <div class="fp2-section__aside">
                                <span class="fp2-section__count"><?php echo intval($category["count"]); ?></span>
                                <span class="fp2-section__caption">Available pieces</span>
                            </div>
                        </div>
                        <div class="fp2-grid">
                            <?php foreach($category["products"] as $productIndex => $product){ fp2_render_card($product, ($categoryIndex * 10) + $productIndex, false); } ?>
                        </div>
                    </section>
                    <?php } ?>
                    <?php } ?>
                </div>
            </main>

            <footer class="fp2-footer">
                <div class="fp2-shell">
                    <div class="fp2-footer__box">
                        <div>
                            <h2 class="fp2-footer__title"><?php echo fp2_h($restaurantName); ?>, Signature Edit.</h2>
                            <p class="fp2-footer__text">Built for a bolder first impression: richer contrast, sharper cards, and a catalog experience that feels more premium on both desktop and mobile.</p>
                        </div>
                        <div class="fp2-footer__meta">
                            <span><?php echo intval($categoryCount); ?> collections</span>
                            <span><?php echo intval($totalProducts); ?> live products</span>
                            <span>premium showcase</span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>

        <div class="fp2-modal" id="fp2-modal" hidden>
            <div class="fp2-modal__dialog">
                <button type="button" class="fp2-modal__close" data-modal-close aria-label="Close details">&times;</button>
                <div class="fp2-modal__body" data-modal-body></div>
            </div>
        </div>

        <aside class="fp2-cart" id="fp2-cart" hidden>
            <div class="fp2-cart__panel">
                <div class="fp2-cart__head">
                    <h2>Cart</h2>
                    <button type="button" class="fp2-cart__close" data-fp2-cart-close aria-label="Close cart" onclick="return fp2CloseCart(event);">&times;</button>
                </div>
                <div class="fp2-cart__body" data-fp2-cart-body></div>
                <div class="fp2-cart__foot">
                    <div class="fp2-cart__summary">
                        <span>Total</span>
                        <strong data-fp2-cart-total><?php echo fp2_h($fp2CartState["total"]); ?></strong>
                    </div>
                    <button type="button" class="fp2-btn fp2-btn--primary fp2-cart__checkout" data-fp2-cart-checkout>Checkout</button>
                </div>
            </div>
        </aside>

        <aside class="fp2-checkout" id="fp2-checkout" hidden>
            <div class="fp2-checkout__panel">
                <div class="fp2-checkout__head">
                    <h2>Checkout</h2>
                    <button type="button" class="fp2-checkout__close" data-fp2-checkout-close aria-label="Close checkout">&times;</button>
                </div>
                <div class="fp2-checkout__body">
                    <p class="fp2-checkout__intro">Frontpage 2 can stay on this screen. Choose the payment method here without leaving the page.</p>
                    <div class="fp2-checkout__fields">
                        <label class="fp2-checkout__field">
                            <span>Name</span>
                            <input type="text" data-fp2-checkout-name placeholder="Optional name">
                        </label>
                        <label class="fp2-checkout__field">
                            <span>Phone</span>
                            <input type="text" data-fp2-checkout-phone placeholder="Optional phone">
                        </label>
                    </div>
                    <div class="fp2-checkout__section">
                        <h3>Payment Method</h3>
                        <?php echo fp2_render_checkout_options(); ?>
                    </div>
                    <div class="fp2-checkout__note">
                        This popup is isolated to Frontpage 2, so you can continue wiring the payment flow here without changing Frontpage 1.
                    </div>
                </div>
                <div class="fp2-checkout__foot">
                    <button type="button" class="fp2-btn fp2-btn--ghost" data-fp2-checkout-close>Back</button>
                    <button type="button" class="fp2-btn fp2-btn--primary" data-fp2-checkout-confirm>Continue</button>
                </div>
            </div>
        </aside>

        <script type="text/javascript">
        window.FP2_INITIAL_CART = <?php echo json_encode($fp2CartState); ?>;
        </script>
    </body>
</html>
