<?php 

unsetSession('name');
unsetSession('email');
unsetSession('phone');
unsetSession('address');
unsetSession('card');
unsetSession('cart');

$tformat = "hh:ii";
if(defined("SMIS_TIME_FORMAT")){
    $tformat = SMIS_TIME_FORMAT;
}

if(isset($_GET['language'])){
   setSession('language',$_GET['language']);
}

if(!issetSession('language')){
    setSession('language',"en");
}

require_once "menuman/function/get_current_restaurant.php";
require_once "menuman/function/format_desk_code.php";

echo addJS("smis-libs-out/jquery-mask/jquery.mask.js",false);

$its_default = true;
$default = getSettings($db,"ks-bg-desktop","");
$bga = "";
if($default!=""){
    $bga  = $default;
}
$onclick = "frontpage.start_menuman_mobile()";

$useragent=$_SERVER['HTTP_USER_AGENT'];
$bgm = "";
if(preg_match('/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows (ce|phone)|xda|xiino/i',$useragent)||preg_match('/1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i',substr($useragent,0,4))){
    $url = getSettings($db,"ks-bg-mobile","");
    if($url!=""){
        $bgm = $url;
    }
}
$bgwall = getSettings($db,"background-wallpaper","");
$frontpage_background = "";
if($bgm!="" && is_file_exist($bgm)){
    $frontpage_background = $bgm;
}elseif($bga!="" && is_file_exist($bga)){
    $frontpage_background = $bga;
}elseif($bgwall!="" && is_file_exist($bgwall)){
    $frontpage_background = $bgwall;
}
$bg = $frontpage_background;
$current_desk_subdomain = get_current_restaurant();
$preset_desk_code = isset($_GET['desk']) ? trim($_GET['desk']) : "";
$desk_buttons = "";
$preset_desk_id = "";
if($current_desk_subdomain!=""){
    $deskdb = new DBTable($db,"mm_desk");
    $deskdb->addCustomKriteria("subdomain","='".$current_desk_subdomain."' ");
    $deskdb->setOrder("desk_number ASC",true);
    $deskdb->setShowAll(true);
    $desklist = $deskdb->getData();
    foreach($desklist as $desk){
        $desk_code = format_desk_code($desk->desk_number);
        $active = "";
        if($preset_desk_code==$desk_code){
            $active = " active";
            $preset_desk_id = $desk->id;
        }
        $desk_buttons .= "<div class='desk-card".$active."' onclick='frontpage.select_desk(this)' data-id='".$desk->id."' data-code='".$desk_code."'>"
                        ."<div class='desk-card-radio'><i class='fa fa-circle'></i></div>"
                        ."<div class='desk-card-name'>".$desk_code."</div>"
                        ."<div class='desk-card-caption'>Desk ".intval($desk->desk_number)."</div>"
                        ."</div>";
    }
}

$frontpage_layout = isset($GLOBALS["ks_frontpage_layout"]) ? $GLOBALS["ks_frontpage_layout"] : (getSettings($db, "mm-front-orientation", "0") == "1" ? "frontpage-layout-portrait" : "frontpage-layout-landscape");
$is_phone_device = function_exists("getUserDevice") && getUserDevice() == "phone";
$frontpage_css = $frontpage_layout == "frontpage-layout-portrait"
    ? "menuman/resource/css/frontpage-portrait.css"
    : "menuman/resource/css/frontpage-landscape.css";

echo addCSS("menuman/resource/css/checkbox.css",false);
echo addCSS("menuman/resource/css/checkbox-min.css",false);
echo addCSS($frontpage_css,false);
echo "<script type='text/javascript'>
    (function(){
        var body = document.body;
        if(!body){ return; }
        body.classList.remove('frontpage-layout-portrait','frontpage-layout-landscape');
        body.classList.add('".$frontpage_layout."');
        ".($is_phone_device ? "body.classList.add('mobile-device');" : "")."
    })();
</script>";

?>
<div class='fp <?php if($frontpage_background!=""){echo "nowhite"; } ?>' style="<?php if($frontpage_background!=""){echo "background : url('".get_fileurl($frontpage_background)."') center center / cover no-repeat; ";} ?>" onClick="frontpage.start_menuman_mobile()" >
    <!-- maine menu -->
    <div class='preopen' id='main-menu'>
        <?php  if($bg=="" || $its_default){ ?>
            <!-- <div class='start' onClick='frontpage.start_menuman()'>
                <a href="#"  class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                    <i class='fas fa-forward'></i> <?php echo getLanguage($db,"Tap to Start") ?>
                </a>
            </div>-->
        <?php } ?>
    </div>

    <!-- language chhoser -->
    <div class='preopen hide' id="language-chooser">
        <h2 class='t-center'><?php echo getLanguage($db,"Select Language"); ?></h2>
        <div></div>
        <?php 
            $dbtable = new DBTable($db,"smis_adm_language");
            $dbtable->addCustomKriteria(" is_active "," != '2' ");
            $data = $dbtable->view("",0);
            $list = $data['data'];
            foreach($list as $x){
                echo "<div onClick='frontpage.language(this)' > ";
                    echo "<a href='#' data-code='".$x->code."' class='menuman-btn menuman-btn-primary fp-start menuman-round' >"; 
                        echo "<i class='fa fa-flag'></i> ".$x->language;
                    echo "</a>";
                echo "</div>";
    
            }
        ?>

        <div onClick='frontpage.back_from_language()'>
            <a href='#' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
            <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
            </a>
        </div>
    </div>

    <!-- register chooser -->
    <div class='hide' id="register-chooser">

            <div><h1><?php echo getLanguage($db,"Register New  user"); ?></h1></div>    
            <div><h3><?php echo getLanguage($db,"Name"); ?></h3></div>
            <div><input type='text' id="reg-name" ></div>
            <div><h3><?php echo getLanguage($db,"Phone"); ?></h3></div>
            <div><input type='text' id="reg-phone" ></div>
            <div><h3><?php echo getLanguage($db,"Email"); ?></h3></div>
            <div><input type='text' id="reg-email" ></div>
            <div><h3><?php echo getLanguage($db,"Address"); ?></h3></div>
            <div><input type='text' id="reg-address" ></div>
            <div><h3><?php echo getLanguage($db,"Password"); ?></h3></div>
            <div><input type='password' id="reg-password" ></div>
            <div><h3><?php echo getLanguage($db,"Retype Password"); ?></h3></div>
            <div><input type='password' id="reg-re_password" ></div>
            </br>

            <div class='half-container'>
                <div class='half'>
                    <div onClick='frontpage.submit_register()' >
                        <a href='#' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-save'></i> <?php echo getLanguage($db,"Submit"); ?>
                        </a>
                    </div>
                </div>

                <div class='half'>
                    <div onClick='frontpage.back_from_register()'>
                        <a href='#' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
                        </a>
                    </div>
                </div>
            </div>
    </div>

    <!-- login chooser -->
    <div class='hide' id="login-chooser">

            <div><h1><?php echo getLanguage($db,"Login"); ?></h1></div>    
            <div><h3><?php echo getLanguage($db,"Email"); ?></h3></div>
            <div><input type='text' id="login-email" ></div>
            <div><h3><?php echo getLanguage($db,"Password"); ?></h3></div>
            <div><input type='password' id="login-password" ></div>
            </br>

            <div class='half-container'>
                <div class='half'>
                    <div>
                        <a onClick='frontpage.submit_login()' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-sign-in-alt'></i> <?php echo getLanguage($db,"Login"); ?>
                        </a>
                    </div>
                </div>

                <div class='half'>
                    <div>
                        <a onClick='frontpage.back_from_login()' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
                        </a>
                    </div>
                </div>
            </div>
    </div>

    <!-- groceries -->
    <div class="opened hide">
        <div class='header' id="header-left">
            <h1> <!-- <img src='menuman/resource/image/logo.svg' />--> <span id='title'></span></h1>
            <?php 
                $btn = new Button("search-btn","","");
                $btn->setClass("btn btn-warning");
                $btn->setIcon("fa fa-search  fa-2x");
                $btn->setIsButton(Button::$ICONIC);
                $btn->setAction("frontpage.search()");

                $mute = new Button("mute-btn","","");
                $mute->setClass("btn btn-warning");
                $mute->setIcon("fa fa-volume-up fa-2x");
                $mute->setIsButton(Button::$ICONIC);
                $mute->setAction("frontpage.mute(this)");

                $cartheader = new Button("header-cart-btn","","");
                $cartheader->setClass("btn btn-warning");
                $cartheader->setIcon("fa fa-shopping-cart fa-2x");
                $cartheader->setIsButton(Button::$ICONIC);
                $cartheader->setAction("frontpage.showCart()");

                $inpt = new Text("search-input","","");
                $inpt->setAction("frontpage.search()");
                $bg = new InputGroup("search-box","","");
                $bg->addComponent($inpt);
                $bg->addComponent($btn);
                $bg->addComponent($mute);
                $bg->addComponent($cartheader);
                echo $bg->getHtml();
            ?> 
        </div>
        
        <div class='menu scroller'>
            <div onclick='frontpage.menuscroll(-80)' class='nav-up'><i class='fa fa-chevron-up'></i></div>
            <div onclick='frontpage.menuscroll(80)' class='nav-down'><i class='fa fa-chevron-down'></i></div>
            
            <div id='fp-list-category'>
                <?php  require_once "menuman/resource/php/frontpage/fp-list-category.php"; ?>
            </div>
        </div>

     

        <!-- where menu item loaded -->
        <div class='content scroller'>
            <h1 id='selector-category' ><i class='fa fa-arrow-left'></i> Select Category</h1>
            <div id='fp-list-item'>
                <?php  require_once "menuman/resource/php/frontpage/fp-list-item.php"; ?>
            </div>
            <h1 id="select-item-for-description" class='hide'> <i class='fa fa-arrow-up'></i> Select Item for Description</h1>
            <h1 id="back-to-menu" class='hide' onclick="frontpage.back_to_category()"> <i class='fa fa-arrow-left'></i> Back to Category</h1>
        </div>

        <!-- where back from menu -->
        <div class='back-button' id='back-cart'>
            <div onclick="frontpage.hideContent()" class="btn-menuman menuman-white menuman-big"> 
                <a href="#" > <i class='fa fa-arrow-left'></i></a> 
            </div>
        </div>

        <div class='resume'>
            <div class='total-price-container clear'>
                <h4 id="total-price" class='hide'><?php  echo ArrayAdapter::format("money",0); ?></h4>
            </div>  
            <div class="btn-menuman menuman-white menuman-big  menuman-round" onclick="front_reload()"> <a href="#" > <i class='fa fa-arrow-left'></i>  <?php echo getLanguage($db,"Cancel"); ?> </a> </div>
            
            <div class='menuman-blue menuman-big menuman-round proceed-btn no-cash-only no-skip-timepicker'  onclick="frontpage.order_option()" ><a href="#" > <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Next"); ?></a></div> 
            <div class='menuman-blue menuman-big menuman-round proceed-btn no-cash-only skip-timepicker'  onclick="frontpage.pickup_delivery()" ><a href="#" > <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Next"); ?></a></div> 
            <div class='menuman-blue menuman-big menuman-round proceed-btn cash-only no-skip-timepicker'  onclick="frontpage.order_option()" ><a href="#" > <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Next"); ?></a></div> 
            <div class='menuman-blue menuman-big menuman-round proceed-btn cash-only skip-timepicker'  onclick="frontpage.submit_pide_cash()" ><a href="#" > <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Finish"); ?></a></div> 
            
            <div class="cart-btn btn-menuman menuman-white menuman-big   menuman-round" onclick="frontpage.showCart()" > 
                <div class='cart-total'>0</div> 
                <a href="#" > <i class='fa fa-shopping-cart'></i> </a>
            </div>
        </div>
    </div>


    <!-- cart area
    todo open when ready -->
    <div class='cart-open hide'>
        <div class="header">
            <div class="cart-back-btn" onclick="frontpage.showCart()">
                <a href="#"><i class='fa fa-arrow-left'></i> Back</a>
            </div>
            <h1>CART</h1>
        </div>
        <div class="cart scroller"></div>
            
        <!-- END NAME BOTTOM BUTTON -->
        <div class="cart-footer">
                <div class="total-cart">
                    <div class="title">
                        <h2>Total Price  : £ 0.00 </h2>
                        <h2>Total Item  &nbsp;: 0 Item </h2>
                        <div>
                            <div onclick="frontpage.pickup_delivery()" id="pay-mobile" class="half no-cash-only menuman-blue menuman-big menuman-round">
                                <a href="#"> <i class="fa fa-credit-card"></i> Finish</a>
                            </div>
                        </div>
                    </div>
                </div>
        </div>
        <div class="resume">
            <div onclick="frontpage.showCart()" class="cart-btn btn-menuman menuman-white menuman-big   menuman-round"> 
                    <div class="cart-total">0</div> 
                    <a href="#"> <i class="fa fa-shopping-cart"></i> </a>
            </div>
        </div>
    </div>

    <div class='order-options hide'>
        <h1 style="text-align: center;background: #FFFF00;margin: 0 auto;padding-top: 2px;padding-bottom: 2px;color: #222222;">Pick time or click soon as</h1>
        <br>
        <br>
        <div class='service'>
            <div class='half'>
                <div>
                    <a onClick="frontpage.scheduled_order_soon(0,this)" class='menuman-round menuman-btn menuman-btn-bold menuman-invert fp-start ' > 
                    <i class='fa'></i> <?php echo getLanguage($db,"Dine In"); ?>
                    </a>
                </div>
            </div>

            <div class='half'>
                <div>
                    <a onClick="frontpage.scheduled_order_soon(1,this)" class='menuman-round menuman-btn menuman-btn-bold menuman-invert fp-start ' > 
                    <i class='fa'></i> <?php echo getLanguage($db,"Scheduled Order"); ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="scheduled-container">
            <div class="time-schedule hide" >
                <input type="hidden" id="time" />
                <ul class='hour'>
                    <li data-num='1'  data-pick='01' data-ampm='AM'> 01:00 AM <i class='fa'></i> </li>
                    <li data-num='2'  data-pick='02' data-ampm='AM'> 02:00 AM <i class='fa'></i> </li>
                    <li data-num='3'  data-pick='03' data-ampm='AM'> 03:00 AM <i class='fa'></i> </li>
                    <li data-num='4'  data-pick='04' data-ampm='AM'> 04:00 AM <i class='fa'></i> </li>
                    <li data-num='5'  data-pick='05' data-ampm='AM'> 05:00 AM <i class='fa'></i> </li>
                    <li data-num='6'  data-pick='06' data-ampm='AM'> 06:00 AM <i class='fa'></i> </li>
                    <li data-num='7'  data-pick='07' data-ampm='AM'> 07:00 AM <i class='fa'></i> </li>
                    <li data-num='8'  data-pick='08' data-ampm='AM'> 08:00 AM <i class='fa'></i> </li>
                    <li data-num='9'  data-pick='09' data-ampm='AM'> 09:00 AM <i class='fa'></i> </li>
                    <li data-num='10' data-pick='10' data-ampm='AM'> 10:00 AM <i class='fa'></i> </li>
                    <li data-num='11' data-pick='11' data-ampm='AM'> 11:00 AM <i class='fa'></i> </li>
                    <li data-num='12' data-pick='12' data-ampm='AM'> 12:00 AM <i class='fa'></i> </li>
                    <li data-num='13' data-pick='01' data-ampm='PM'> 01:00 PM <i class='fa'></i> </li>
                    <li data-num='14' data-pick='02' data-ampm='PM'> 02:00 PM <i class='fa'></i> </li>
                    <li data-num='15' data-pick='03' data-ampm='PM'> 03:00 PM <i class='fa'></i> </li>
                    <li data-num='16' data-pick='04' data-ampm='PM'> 04:00 PM <i class='fa'></i> </li>
                    <li data-num='17' data-pick='05' data-ampm='PM'> 05:00 PM <i class='fa'></i> </li>
                    <li data-num='18' data-pick='06' data-ampm='PM'> 06:00 PM <i class='fa'></i> </li>
                    <li data-num='19' data-pick='07' data-ampm='PM'> 07:00 PM <i class='fa'></i> </li>
                    <li data-num='20' data-pick='08' data-ampm='PM'> 08:00 PM <i class='fa'></i> </li>
                    <li data-num='21' data-pick='09' data-ampm='PM'> 09:00 PM <i class='fa'></i> </li>
                    <li data-num='22' data-pick='10' data-ampm='PM'> 10:00 PM <i class='fa'></i> </li>
                    <li data-num='23' data-pick='11' data-ampm='PM'> 11:00 PM <i class='fa'></i> </li>
                </ul>

                <ul class='minute hide'>
                    <li data-num='0'>  <span class='hour-pick'></span>:00 <span class='ampm'></span> <i class='fa'></i> </li>
                    <li data-num='10'> <span class='hour-pick'></span>:10 <span class='ampm'></span> <i class='fa'></i> </li>
                    <li data-num='20'> <span class='hour-pick'></span>:20 <span class='ampm'></span> <i class='fa'></i> </li>
                    <li data-num='30'> <span class='hour-pick'></span>:30 <span class='ampm'></span> <i class='fa'></i> </li>
                    <li data-num='40'> <span class='hour-pick'></span>:40 <span class='ampm'></span> <i class='fa'></i> </li>
                    <li data-num='50'> <span class='hour-pick'></span>:50 <span class='ampm'></span> <i class='fa'></i> </li>
                </ul>

            </div>
        </div>

        <div class='half-container fixbottom'>
                <div class='half no-cash-only'>
                    <div>
                        <a onClick='frontpage.pickup_delivery()' class='no-cash-only menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Next"); ?>
                        </a>
                    </div>
                </div>

                <div class='half cash-only'>
                    <div>
                        <a onClick='frontpage.submit_pide_cash()' class='cash-only menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Finish"); ?>
                        </a>
                    </div>
                </div>


                <div class='half'>
                    <div>
                        <a onClick='frontpage.back_from_order_option()' class='menuman-btn menuman-btn-primary fp-start menuman-round' > 
                        <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
                        </a>
                    </div>
                </div>
            </div>


    </div>


    <!-- pickup delivery -->
    <?php
        $customer_name_mode = getSettings($db, "ks-customer-name-mode", "optional");
        $customer_phone_mode = getSettings($db, "ks-customer-phone-mode", "optional");
    ?>
    <div class='hide' id="pickup-delivery" data-name-mode="<?php echo $customer_name_mode; ?>" data-phone-mode="<?php echo $customer_phone_mode; ?>">
            <!-- <div><h1><?php echo getLanguage($db,"Pickup or Delivery"); ?></h1></div>-->   

            <h3 style="text-align: center;background: #FFFF00;margin: 0;padding-top: 2px;padding-bottom: 2px;color: #222222;width: 100%;margin-bottom: 20px;">Pay by card or cash</h3>
            <div class='n-title neon-text desk-only-dinein hide'><h3><?php echo getLanguage($db,"Desk"); ?></h3></div>
            <div class='n-input neon-text desk-only-dinein hide'>
                <input type="hidden" id="pide-desk" value="<?php echo $preset_desk_id; ?>">
                <input type="hidden" id="pide-desk-code" value="<?php echo $preset_desk_code; ?>">
                <div id="desk-selector" class="desk-selector">
                    <?php echo $desk_buttons != "" ? $desk_buttons : "<div class='desk-empty'>No desk available yet</div>"; ?>
                </div>
            </div>
            <div class='desk-only-dinein hide' style="clear: both;width:100%; height:5px;"></div>
            <div class="customer-field customer-field-name <?php if($customer_name_mode == 'hidden'){ echo 'hide'; } ?>" data-field="name">
                <div class='n-title neon-text'><h3><?php echo getLanguage($db,"Name"); ?></h3></div>
                <div class='n-input neon-text'><input style="max-width: 100%;height: 64px;border: solid 2px var(--blue) !important;" type='text' id="pide-name" placeholder="optional"></div>
                <div class="clear-both customer-field-gap"></div>
            </div>

            <div class="customer-field customer-field-phone <?php if($customer_phone_mode == 'hidden'){ echo 'hide'; } ?>" data-field="phone">
                <div class='n-title neon-text'><h3><?php echo getLanguage($db,"Phone"); ?></h3></div>
                <div class='n-input neon-text'><input inputmode="numeric" pattern="[0-9]*" style="max-width: 100%;height: 64px;border: solid 2px var(--blue) !important;" type='text' id="pide-phone" placeholder="optional"></div>
                <div class="clear-both customer-field-gap"></div>
            </div>


            <div class='n-title neon-text'><h3><?php echo getLanguage($db,"Payment"); ?></h3></div>
            <div class='n-input neon-text' >
                <div class='service'>
                    <div class='payment-options'>

                        <div class="payment-option-wrap <?php if(getSettings($db,"ks-payment-qrcode","0")=="0"){echo "hide";} ?>">
                            <a onClick="frontpage.paid_status(1,this)" data-methode="card" class='payment-option neon-text menuman-btn menuman-btn-bold menuman-round fp-start'> 
                                <span class="payment-option-check"><i class='fa fa-check hide'></i></span>
                                <span class="payment-option-title"><?php echo getLanguage($db,"QR Code"); ?></span>
                                <span class="payment-option-note">Pay by qr code</span>
                            </a>
                        </div>

                        <div class="payment-option-wrap <?php if(getSettings($db,"ks-payment-cash-cashier","0")=="0"){echo "hide";} ?>">
                            <a onClick="frontpage.paid_status(0,this)" data-methode="cashier" class='payment-option neon-text menuman-btn menuman-btn-bold menuman-round fp-start'> 
                                <span class="payment-option-check"><i class='fa fa-check hide'></i></span>
                                <span class="payment-option-title"><?php echo getLanguage($db,"Pay at Cashier"); ?></span>
                                <span class="payment-option-note">Save order first, then pay at cashier</span>
                            </a>
                        </div>

                        <div class="payment-option-wrap <?php if(getSettings($db,"ks-payment-cash-acceptor","0")=="0"){echo "hide";} ?>">
                            <a onClick="frontpage.paid_status(0,this)" data-methode="bill" class='payment-option neon-text menuman-btn menuman-btn-bold menuman-round fp-start'> 
                                <span class="payment-option-check"><i class='fa fa-check hide'></i></span>
                                <span class="payment-option-title"><?php echo getLanguage($db,"Cash"); ?></span>
                                <span class="payment-option-note">Bill Acceptor</span>
                            </a>
                        </div>

                        <div class="payment-option-wrap <?php if(getSettings($db,"ks-payment-sms","0")=="0"){echo "hide";} ?>">
                            <a onClick="frontpage.paid_status(0,this)" data-methode="sms" class='payment-option neon-text menuman-btn menuman-btn-bold menuman-round fp-start'> 
                                <span class="payment-option-check"><i class='fa fa-check hide'></i></span>
                                <span class="payment-option-title"><?php echo getLanguage($db,"SMS"); ?></span>
                                <span class="payment-option-note">Receive a text link to pay</span>
                            </a>
                        </div>

                        <div class="payment-option-wrap <?php if(getSettings($db,"ks-payment-credit-card","0")=="0"){echo "hide";} ?>">
                            <a onClick="frontpage.paid_status(1,this)" data-methode="clover" class='payment-option neon-text menuman-btn menuman-btn-bold menuman-round fp-start'> 
                                <span class="payment-option-check"><i class='fa fa-check hide'></i></span>
                                <span class="payment-option-title"><?php echo getLanguage($db,"Credit Card"); ?></span>
                                <span class="payment-option-note">Swipe your Credit Card on Payment Device</span>
                            </a>
                        </div>

                    </div>
                </div>
            </div>

                     
            
            <input type="hidden" id="pide-paid" value="-1">
            <!-- <div  class='n-title'><h3><?php echo getLanguage($db,"Phone"); ?></h3></div>
            <div  class='n-input'><input type='text' id="pide-phone" ></div>-->




            <!--
            <div class='n-input'>
                <select id="pide-service" class='hide' onclick="frontpage.change_service()" >
                    <option value='pickup'><?php echo getLanguage($db,"Collection"); ?></option>
                    <option value='delivery'><?php echo getLanguage($db,"Delivery"); ?></option>
                </select>
            </div>
            <div class='clear-both'><br></div>

            <div class='delivery hide'><h3><?php echo getLanguage($db,"Deliver to Address"); ?></h3></div>
            <div class='delivery hide n-title'><h3><?php echo getLanguage($db,"Door"); ?></h3></div>
            <div class='delivery hide n-input'><input type='text' id="pide-door" ></div>
            <div class='delivery hide n-title'><h3><?php echo getLanguage($db,"Street"); ?></h3></div>
            <div class='delivery hide n-input'><input type='text' id="pide-street" ></div>
            <div class='delivery hide n-title'><h3><?php echo getLanguage($db,"Post Code"); ?></h3></div>
            <div class='delivery hide n-input'><input type='text' id="pide-postalcode" ></div>
            <div class='delivery hide n-title'><h3><?php echo getLanguage($db,"General Note"); ?></h3></div>
            <div class='delivery hide'><textarea  id="pide-note" ></textarea></div>


                <div class='delivery hide'>
                        <div>
                            <a  onClick="frontpage.show_map()" class='map-picker menuman-btn menuman-btn-primary menuman-blue fp-start ' > 
                            <i class='fa fa-map-marker'></i> <?php echo getLanguage($db,"Pick Map"); ?>
                            </a>
                        </div>
                </div>
            -->

            <div class='pickup hide'><h3><?php echo getLanguage($db,"Pick Up at"); ?></h3></div>
            <div class='pickup hide'><input type='text' data-date-format='<?php echo $tformat ?>'  readonly id="pide-pickup" placeholder="<?php echo getLanguage($db,"Tap to Select Time");  ?>"  ></div>

            
            <input type='hidden' id="pide-id-pickup" >
            </br>
            <div id='end-last-button' class='half-container'>
                <div class='half'>
                    <div>
                        <a onClick='frontpage.submit_pide()' class='neon-text menuman-btn menuman-btn-primary menuman-btn-bold fp-start menuman-round' > 
                        <i class='fa fa-credit-card'></i> <?php echo getLanguage($db,"Finish"); ?>
                        </a>
                    </div>
                </div>

                <div class='half'>
                    <div>
                        <a onClick='frontpage.back_from_pide()' class='neon-text menuman-btn menuman-btn-primary fp-start menuman-round no-skip-timepicker' > 
                        <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
                        </a>
                    </div>
                </div>
                <div class='half'>
                    <div>
                        <a onClick='frontpage.back_from_order_option_no_time()' class='neon-text menuman-btn menuman-btn-primary fp-start menuman-round skip-timepicker' > 
                        <i class='fa fa-arrow-left'></i> <?php echo getLanguage($db,"Back"); ?>
                        </a>
                    </div>
                </div>
            </div>
    </div>

    <!-- pickup location -->
    <div class='hide' id="pickup-location"></div>

</div>
<div id='fp-masker' style="display:none;">
    <img src="menuman/resource/image/icon-512x512.png" />
    <h1>Still Thinking</h1>
    <i class='fa fa-exclamation-triangle fa-3x'></i>
    <h4>if you ready to continue, tap below, after a while we will start over again</h4>
    <div class='continue-button btn-right menuman-blue menuman-big menuman-round' onclick="continuity()"><i class='fa fa-check'></i> Continue</div>
    <div class='reload-button btn-danger btn-left menuman-white menuman-big menuman-round' onclick="front_reload()"><i class='fa fa-sync-alt'></i> Restart</div>
</div>
<?php 
    //echo addJS ( "base/js/smis-base-gps.js");
    //echo addJS ( "framework/bootstrap/js/bootstrap-datetimepicker.js" );
    //echo addCSS ( "framework/bootstrap/css/bootstrap-datetimepicker.css" );
    //echo addJS ( "framework/smis/js/table_action.js" );
    
    echo addJS("menuman/resource/js/easy-scroll.js",false);
    echo addJS("menuman/resource/js/frontpage.js",false);
    echo addJS("menuman/resource/js/checkbox.js",false);
    
    if(getSettings($db,"ks-tracking-debug","0")=="1"){
        echo  "<div id='tracking-debug'>THIS IS DEBUG PAGE</div>";
    }

$sliding_time = new Hidden("sliding_time","",getSettings($db,"ks-restaurant-sliding-time",100));
$sliding_multiply = new Hidden("sliding_multiply","",getSettings($db,"ks-restaurant-sliding-multiply",100));
$front_order_option_enabled = new Hidden("front_order_option_enabled","",getSettings($db,"mm-front-order-option-enabled",1));

echo $sliding_time->getHtml();
echo $sliding_multiply->getHtml();
echo $front_order_option_enabled->getHtml();


/**block to save all template and etc */
$fpitem = file_get_contents("menuman/resource/html/fp-item.html");

/**updating cache and also cache the variable and item data 
require_once "menuman/function/rebuild_cache.php";
$item = new DBTable($db,"mm_item");
$item->setShowAll(true);
$ilist = $item->getData();
foreach($ilist as $i){
    echo "<pre class='hide' id='ks-fp-item-".$i->id."'>".rebuild_cache($db,$i->id,$i->description)."</pre>";
}*/
echo "<pre class='hide' id='template-fp-item'>".$fpitem."</pre>";
