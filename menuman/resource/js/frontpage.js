var frontpage;
var opened=false;
var hour_time = "";
$(document).ready(function(){
    function isAppsAutoStartEnabled() {
        try{
            var params = new URLSearchParams(window.location.search || "");
            return params.get("isapps") === "1";
        }catch(e){
            return false;
        }
    }

    function applyClientMobileDeviceClass() {
        var viewportWidth = Math.min(window.innerWidth || 0, document.documentElement.clientWidth || 0) || window.screen.width || 0;
        var screenWidth = window.screen.width || viewportWidth || 0;
        var screenHeight = window.screen.height || window.innerHeight || 0;
        var shortSide = Math.min(screenWidth, screenHeight);
        var longSide = Math.max(screenWidth, screenHeight);
        var hasTouch = window.matchMedia("(pointer: coarse)").matches || navigator.maxTouchPoints > 0 || ("ontouchstart" in window);
        var ua = (navigator.userAgent || "").toLowerCase();
        var mobileUa = /android.+mobile|iphone|ipod|iemobile|windows phone|opera mini|mobile/.test(ua);
        var tabletUa = /ipad|tablet|nexus 7|nexus 9|sm-t|kindle|silk/.test(ua);
        var sizeLooksLikePhone = viewportWidth <= 767 && shortSide <= 500 && longSide <= 950;
        var isPhoneLike = !tabletUa && (mobileUa || (sizeLooksLikePhone && hasTouch) || sizeLooksLikePhone);

        if (isPhoneLike) {
            document.body.classList.add("mobile-device");
            document.body.classList.remove("frontpage-layout-landscape");
            document.body.classList.add("frontpage-layout-portrait");
        } else {
            document.body.classList.remove("mobile-device");
        }
    }

    applyClientMobileDeviceClass();
    $(window).on("resize orientationchange", applyClientMobileDeviceClass);
        
    $(".hour li").on("click",function(){
        
        $(".hour li").find("i").removeClass("fa-check");
        $(".hour li").removeClass("active");
        var num = $(this).data("num");
        var pick = $(this).data("pick");
        var ampm = $(this).data("ampm");
        $(".hour-pick").html(pick);
        $(".ampm").html(ampm);
        $(".minute").show();
        hour_time = num;
        $(this).find('i').addClass("fa-check");
        $(this).addClass("active");
        frontpage.fix_time();
    });

    $(".minute li").on("click",function(){
        
        $(".minute li").find("i").removeClass("fa-check");
        $(".minute li").removeClass("active");
 
        let ht = hour_time;
        var minute = $(this).data("num");
        if(minute=="0"){
            hour_time = hour_time+":00";
        }else{
            hour_time = hour_time+":"+minute;
        }
        $("#time").val(hour_time);
        $(this).find('i').addClass("fa-check");
        $(this).addClass("active");
        frontpage.fix_time();
    });

    //$("#pide-pickup").datetimepicker({ minuteStep: 5,startView:'day',maxView:'day',autoclose:true});
    $('#login-email').keypress(function (e) {
        if (e.which == '13') {
            $("#login-password").focus();
        }
    });

    $('#login-password').keypress(function (e) {
        if (e.which == '13') {
            frontpage.submit_login();
        }
    });

    frontpage = new TableAction("frontpage","menuman","frontpage",new Array());
    frontpage.isapps_auto_start = isAppsAutoStartEnabled();
    frontpage.isapps_auto_started = false;
    frontpage.welcome = "";
    frontpage.timeframe = "";
    frontpage.paymethode = "";
    frontpage.qrcode = "";
    frontpage.btn = "";
    frontpage.subdomain="";
    frontpage.device_serial = "";
    frontpage.current_version = 0;
    frontpage.updaters_version = 0;
    frontpage.p_clover_session_number = 0;
    frontpage.cek_domain = function(){
        var data = this.getRegulerData();
        data['action'] = "cek-subdomain";
        $.post("",data,function(res){
            try{
                var j = getContent(res);
                //var lc = localStorage.getItem("ks-subdomain");
                console.log(j);
                if(j.sub==1){
                    console.log("inside the j");
                    $("#register_page").hide();
                    $("#restaurant_page").show();
                    var subdomain = j.subdomain;
                    frontpage.subdomain = j.subdomain;
                    frontpage.device_serial = j.device_serial;
                    var subdomain_category = j.category.split(",");
                    //no longer used
                    //$(".cat").hide();
                    //$(".cat-"+subdomain).show();
                    //localStorage.setItem("ks-subdomain", subdomain);
    
                    $("div.cat").each(function(){
                        var id_category = $(this).data("id")+"";
                        if(!subdomain_category.includes(id_category)){
                            $(this).remove();
                            console.log("Remove "+id_category);
                            console.log(subdomain_category);
                    
                        }
                    });
    
                    $(".item-product").each(function(){
                        var id_category = $(this).data("category")+"";
                        var subd =  $(this).data("subdomain");
                        if(!subdomain_category.includes(id_category) || subd!=subdomain){
                            $(this).remove();
                        }
                    });
    
                    frontpage.cash_only = Number(j.cash_only);
                    frontpage.skip_timepick = Number(j.skip_timepick);

                    if(j.cash_only==1){
                        $(".no-cash-only").remove();
                    }else{
                        $(".cash-only").remove();
                    }
    
                    if(j.skip_timepick==1){
                        $(".no-skip-timepicker").remove();                    
                    }else{
                        $(".skip-timepicker").remove();
                    }
                    frontpage.welcome = j.welcome;
                    frontpage.timeframe = j.timeframe;
                    frontpage.paymethode = j.payment;
                    frontpage.qrcode = j.qrcode;
                    frontpage.btn = j.button;
                    frontpage.do_front_update();                
                }else if(lc!="" && lc!=null){
                    $("#register_page").hide();
                    $("#restaurant_page").show();
                    var subdomain = j.subdomain;
                    $(".cat").hide();
                    $(".cat-"+subdomain).show();
                    console.log("using local "+subdomain);
                }else{
                    $("#register_page").show();
                    $("#restaurant_page").hide();
                }


            }catch(e){
                console.log(e);
            }

        });
    };
    frontpage.selected = function(d){
        $("#pide-delivery").val(d['address']);
    }
    frontpage.current_modifier = null;
    frontpage.current_step_index = 0;
    frontpage.select_language =  function(){
        $("#main-menu").hide();
        $("#language-chooser").show();
    };

    frontpage.back_from_language = function(){
        $("#main-menu").show();
        $("#language-chooser").hide();
    };

    frontpage.showCart=function(){
        var isMobileCart = $("body").hasClass("mobile-device");
        var $cart = $(".cart-open");

        if(isMobileCart){
            if($("body").hasClass("cart-overlay-open")){
                $("body").removeClass("cart-overlay-open");
                $(".opened > .resume").show();
                $("#back-cart").css({ 'opacity' : 1 });
                console.log("hide");
            }else{
                $("body").addClass("cart-overlay-open");
                $(".opened > .resume").hide();
                $cart.show();
                $("#back-cart").css({ 'opacity' : 0 });
                console.log("show");
            }
            return;
        }

        if($(".cart-list-open").is(":visible")){
            $(".cart-list-open").hide();
            $(".resume").show();
            $("#back-cart").css({ 'opacity' : 1 });
            console.log("hide");
        }else{
            $(".resume").hide();
            $(".cart-list-open").show();
            $("#back-cart").css({ 'opacity' : 0 });
            console.log("show");
        }
    }


    frontpage.start_menuman =  function(){
        frontpage.getidle();
        if(opened){
            return;
        }       
        $("#main-menu").hide();
        $(".opened").show();
        $(".fp").addClass("white");
        $(".fp").attr("style", ""); 
        $(".cart-open").addClass("cart-list-open");
        $(".cart-open").show();
        $("#selector-category").show();
        $(".item-product").hide();
    
        frontpage.cart();
        $(".menu div:first-child").trigger("click");
        opened=true;
    };
    frontpage.idleload = false;
    frontpage.getidle = function(){
        if(frontpage.idleload){
           return; 
        }
        $.getScript("menuman/resource/js/idle-detector.js",function(){
            console.log("idle loaded");
            frontpage.idleload = true;
        });
    }

    frontpage.start_menuman_mobile = function(){
        if(frontpage.subdomain==""){            
            smis_alert("Updating","Please Wait a moment we update the price","alert-info");
            return;
        }
        frontpage.getidle();
        if(opened){
            return;
        }
        $("#main-menu").hide();
        $(".opened").show();
        $(".item-product").hide();
        $("#selector-category").show();
        $("#select-item-for-description").hide();
        $(".content").show();
        $("body").removeClass("cart-overlay-open");
        if(!$(".fp").hasClass("nowhite")){
            $(".fp").addClass("white");
            $(".fp").attr("style", ""); 
        }
        $(".cart-open").addClass("cart-list-open");
        $(".cart-open").show();
        frontpage.cart();
        opened=true;
        //frontpage.cek_out_of_stock();
        frontpage.voiceit(frontpage.welcome);
    } 

    frontpage.cek_out_of_stock = function(){
       let oos = {};
       oos['page'] = "menuman";
       oos['action'] = "cek_out_of_stock";
       $.post("",oos,function(res){
        var json = getContent(res);
        console.log(json);
        $(".out_of_stock").each(function(){
            var idoos = $(this).data("id");
            console.log(idoos);
            if(json.includes(idoos)){
                console.log(idoos+" OOS ");
                $(this).removeClass("hide");
            }else{
                console.log(idoos+" NOT OOS ");
                $(this).addClass("hide");
            }
        });
       });
       
    } 

    frontpage.service = function(a){
        $("#pide-service").val(a);
        frontpage.change_service();
    }


    frontpage.register = function(){
        $("#main-menu").hide();
        $("#register-chooser").show();
    };

    frontpage.login = function(){
        $("#main-menu").hide();
        $("#login-chooser").show();
    };

    frontpage.back_from_register = function(){
        $("#main-menu").show();
        $("#register-chooser").hide();
        $("#reg-name").val("");
        $("#reg-phone").val("");
        $("#reg-email").val("");
        $("#reg-address").val("");
        $("#reg-password").val("");
        $("#reg-re_password").val("");
    };

    frontpage.back_from_login = function(){
        $("#main-menu").show();
        $("#login-chooser").hide();
        $("#login-email").val("");
        $("#login-password").val("");
    };
    
    frontpage.back_to_category=function(){
        $(".opened .content").hide();
    }
    frontpage.cat_already_load = false;
    frontpage.current_loaded_category = 0;
    frontpage.loadCategory = function(e){
        if(!frontpage.cat_already_load){
            frontpage.voiceit("bt-category");
            frontpage.cat_already_load = true;
        }
        $("#search-input").val("");
        $(".opened .content").show();
        $("#select-item-for-description").show();
        $(".menu > div.cat").removeClass("active");
        $(e).addClass("active");
        var idx = $(e).data("id");
        frontpage.current_loaded_category = idx;
        var data = this.getRegulerData();
        var tt = $(e).find("h3").html();
        $(".header #title").html("&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"+tt);
        $("#selector-category").hide();        
        $(".item-product").each(function(){
            console.log($(this).data("category")+" vs "+idx);
            if($(this).data("category")==idx){
                $(this).removeClass("hide");
                $(this).show();
            }else{
                $(this).hide();
                $(this).addClass("hide");
            }
        });
        $(".content.scroller").scrollTop(0);
        
    };
    frontpage.cancel= function(){
        frontpage.voicestop();
        $("#").smodal('hide');
    };
    frontpage.cancel_item=function(){
        frontpage.voicestop();
        $("#").smodal('hide');
    }

    frontpage.back_from_order_option = function(){
        frontpage.voicestop();
        $("#order-options").hide();
        $(".order-options").hide();
        $(".cart-open").show();
    }

    frontpage.restore_menu_from_checkout = function(){
        $("body").removeClass("cart-overlay-open");
        $("#pickup-delivery").hide();
        $("#order-options").hide();
        $(".order-options").hide();
        $("#pickup-location").hide();
        $(".cart-open").hide();
        $(".opened").show();
        $(".opened .content").show();

        if(frontpage.current_loaded_category && frontpage.current_loaded_category != "0"){
            var $activeCategory = $(".menu > div.cat.active");
            if($activeCategory.length){
                $activeCategory.trigger("click");
            }else{
                $(".menu > div.cat").each(function(){
                    if($(this).data("id") == frontpage.current_loaded_category){
                        $(this).trigger("click");
                    }
                });
            }
        }else{
            $("#selector-category").show();
            $("#select-item-for-description").hide();
            $(".item-product").hide().addClass("hide");
        }
    };

    frontpage.back_from_order_option_no_time = function(){
        frontpage.voicestop();
        frontpage.restore_menu_from_checkout();
    }
    
    frontpage.methode = null;
    frontpage.get_customer_field_mode = function(field){
        var mode = ($("#pickup-delivery").data(field + "-mode") || "optional") + "";
        mode = mode.toLowerCase();
        if(mode !== "required" && mode !== "hidden"){
            mode = "optional";
        }
        return mode;
    };
    frontpage.apply_customer_field_mode = function(field, extra){
        extra = extra || {};
        var mode = frontpage.get_customer_field_mode(field);
        var forceVisible = !!extra.visible;
        var forceRequired = !!extra.required;
        var $wrapper = $("#pickup-delivery .customer-field-" + field);
        var $input = $("#pide-" + field);
        var isVisible = forceVisible || mode !== "hidden";
        var isRequired = forceRequired || mode === "required";

        $wrapper.toggleClass("hide", !isVisible);
        $input.prop("disabled", !isVisible);
        if(!isVisible){
            $input.val("");
        }

        $input.attr("placeholder", isRequired ? "required" : "optional");
        $input.data("required", isRequired ? "1" : "0");
    };
    frontpage.refresh_customer_field_modes = function(){
        frontpage.apply_customer_field_mode("name");
        frontpage.apply_customer_field_mode("phone", {
            visible: frontpage.methode == "sms",
            required: frontpage.methode == "sms"
        });
    };
    frontpage.validate_customer_fields = function(){
        var nameRequired = $("#pide-name").data("required") == "1";
        var phoneRequired = $("#pide-phone").data("required") == "1";

        if(nameRequired && $("#pide-name").val().trim() == ""){
            showWarning("Name Required","Please fill in the customer name before continuing.");
            return false;
        }

        if(phoneRequired && $("#pide-phone").val().trim() == ""){
            if(frontpage.methode == "sms"){
                showWarning("Phone Required","Since we are going to send an SMS payment link, the phone number is required.");
            }else{
                showWarning("Phone Required","Please fill in the customer phone before continuing.");
            }
            return false;
        }

        return true;
    };
    frontpage.paid_status=function(um,i){
        frontpage.methode = $(i).data("methode");
        frontpage.refresh_customer_field_modes();
        $("#pide-paid").val(um);
        var $group = $(i).closest(".payment-options");
        $group.find(".menuman-btn").removeClass("active");
        $group.find(".menuman-btn").find("i").addClass("hide");
        
        $(i).addClass("active");
        $(i).find("i").addClass("fa-check");
        $(i).find("i").removeClass("hide");
    }

    frontpage.next_variant=function(){

        //console.log("SINGLE >>> "+frontpage.is_single);
        //if(frontpage.is_single=="1"){
        //    $(".variant").find(".check-container").first().find("div").trigger("click");
        //}else{    
        //}
        
        //console.log("NEXT VARIANT SINGLE >>> "+$(".modal-body  .variant .check-container").length);
        if($(".modal-body  .variant .check-container").length==1){
            frontpage.do_ux_change=false;
            frontpage.next_modifier();
            if($(".modal-body .variant .check-container").hasClass("checked")){
                $(".modal-body .variant .check-container .checkbox-square").trigger("click");
                setTimeout(function(){
                    $(".modal-body .variant .check-container .checkbox-square").trigger("click");
                },10);
            }else{
                $(".modal-body .variant .check-container .checkbox-square").trigger("click");
            }
            frontpage.do_ux_change = true;
        }else{
            frontpage.next_modifier();
            $(".modal-body .variant .check-container").removeClass("checked");
        }


        //if($(".variant .check-container").length==1){
        //    $(".variant .check-container .checkbox-square").trigger("click");
        //}
        frontpage.current_name_price();
    }

    frontpage.out_of_stock = function(e){
        showWarning("Out of Stock","Unfortunately this item is Out Of Stock for now")
    }
    frontpage.is_single = "0";
    frontpage.loadItem = function(e){
       
        frontpage.voiceit("bt-description");
        if($(e).hasClass("item-product") && !$(e).find('.out_of_stock').hasClass("hide")){
            frontpage.out_of_stock($(e).find('.out_of_stock'));
            return;
        }

        $(".latest-step").hide();
        frontpage.current_modifier = null;
        frontpage.current_step_index = 0;
        frontpage.do_ux_change = true;
        frontpage.is_single = $(e).data("is-single");
        var idx = $(e).data("id");
        var nm = $(e).find(".iname").html();
        console.log(idx+" >> "+nm);
        //var tpl ="menuman/resource/html/fp-item.html";
        //var tx = "smis-temp/ks-fp-item-"+idx+".json";

        var tpl =$("#template-fp-item").html();
        console.log(tpl);
        var json = frontpage.var_object[idx];// JSON.parse($("#ks-fp-item-"+idx).html());
        console.log(json);
        var d = new Date();
        var random = Math.floor((Math.random() * 100000) + 1);
        json.id_cart = MD5(d.toDateString+random);
        
        var t = new TemplateEngine("kiosk-machine","kiosk-machine");
        var m = t.apply(tpl,json);
        console.log(m);
        showFullWarning(nm,m,"screen_model");
        
        $(".modal-body .preguide").show();
        $(".modal-body .variant").hide();

        var src = $(e).find("img").attr("src");
        console.log(src);
        if(src!="smis-upload/" && src!="" && src!=null){
            $(".preguide .image img").attr("src",src);
        }

        frontpage.initclick();

        //if(is_single=="1"){
        //    $(".variant").find(".check-container").first().find("div").trigger("click");
        //}

        //t.prefetchJSONResult = function(a,b){
        //    var d = new Date();
        //    var random = Math.floor((Math.random() * 100000) + 1);
        //    b.id_cart = MD5(d.toDateString+random);
        //    return b; 
        //}
        //t.getApply(tpl,tx,function(res){
        //    showFullWarning(nm,res,"screen_model");
        //    //var json = getContent(res);
        //    //frontpage.current_modifier = null;
        //    //$(".one-grup").hide();
        //    //$(".one-grup").first().show();
        //    //dismissLoading();
        //});
        

        /*var idx = $(e).data("id");
        var data = this.getRegulerData();
        data['action'] = "fp-item";
        data['id_item'] = idx;
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            frontpage.current_modifier = null;
            //$(".one-grup").hide();
            //$(".one-grup").first().show();
            dismissLoading();
        });*/  
    };

    frontpage.hideContent = function(){
        $(".content").hide();
        $(".back-button").removeClass("back-button-show");
        $(".search-box").removeClass("search-box-show");
    }

    /**get all modifier after variant been clicked */
    frontpage.loadModifier = function(e){
        console.log("LOCATING LOAD MODIFIER "+$(e).val());
        var self = this;
        var data            = self.getRegulerData();
        data['action']      = "fp-modifier";
        data['id_item']     = $(e).data("id-item");
        data['id_cart']     = $(e).data("id-cart");
        data['id_variant']  = $("#id_variant").val();
        if(data['id_variant']==""){
            return;
        }
        
        var current_data_value = $(e).val();

        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);

            //after aplly json to remove exclude
            var excld = null;
            console.log("SEARCHING EXCLUDE");
            $(e).find("option").each(function(i){
                var dtid = $(this).data("id");
                console.log("SEARCHING DATA ID "+current_data_value+" <> "+dtid);
                if(dtid==current_data_value){
                    excld = $(this).data("exclude");
                }
            });
            console.log("Location Exclude -> "+excld);
            var exd = null;
            if(excld!=null || excld==""){
                try{
                    var exd = excld.split(",");  
                    $.each(exd,function(index,value){
                        console.log("EXLCUDE = "+index+" >> "+value+" ==> "+"#group_"+value);
                        $("#group_"+value).parent().remove();
                    });              
                }catch(e){
                    console.log(e);
                }
            }

            console.log(frontpage.current_modifier);
            if(frontpage.current_modifier !=null){
                $.each(frontpage.current_modifier,function(k,v){
                    /**got modifier */
                    $("#mod_container .purpose-checkbox-input").each(function(){
                        var vl = $(this).data("value");
                        if(vl==k){
                            //console.log("LOAD_MODIF : "+k+" = "+vl+" >> "+frontpage.current_step_index);
                            $(this).trigger("click");
                        }
                    });
                });
                setTimeout(function(){
                    $.each(frontpage.current_modifier,function(k,v){
                        /**got modifier */
                        //console.log(k+" "+v);
                        $("#qty-id-"+k).val(v);
                        //console.log("#qty-id-"+k);
                    });
                    console.log("DETECT CURENT STEP INDEX "+frontpage.current_step_index);
                    if(frontpage.current_step_index==-1 || frontpage.current_step_index==0){
                        frontpage.current_step_index = 1;
                    }else{
                        $(".modal-body .variant").hide();
                        frontpage.next_modifier();
                    }

                    /**final step while reload */
                    setTimeout(function(){
                        if(!frontpage.do_ux_change){
                            console.log("LATEST STEEEP");
                            var count = 0;
                            $(".modal-body .one-step").each(function(){
                                count++;
                            });
                            frontpage.current_step_index=count-1;
                            //console.log("Current Step Index >>>>> "+frontpage.current_step_index);
                            //frontpage.current_name_price();
                            //$(".one-step").hide();                
                            $(".latest-step").removeClass("hide").show();
                            frontpage.do_ux_change = true;    
                        }
                        frontpage.initclick();
                    },500);
                    frontpage.check_all_quantity();
                    //$(".variant").hide(); //tidak perlu lagi karena sekarang sudah tidak lagi otomatis trigger next
                },500);
            }else{
                frontpage.current_step_index = 1;
                frontpage.next_modifier();
                frontpage.initclick();
            }
            dismissLoading();
        });  
    }


    frontpage.loadItemCart = function(e){
        var idx = $(e).data("id-item");
        var idc = $(e).data("id-cart");
        var data = this.getRegulerData();
        data['action'] = "fp-item";
        data['is_cart'] = "1";
        data['id_item'] = idx;
        data['id_cart'] = idc;

        var tpl =$("#template-fp-item").html();
        console.log("Template URL");
        console.log(tpl);
        
        //var json = JSON.parse($("#ks-fp-item-"+idx).html());
        var json = frontpage.var_object[idx];

        console.log("JSON TEMPLATE");
        console.log(json);
        var t = new TemplateEngine("kiosk-machine","kiosk-machine");
        var m = t.apply(tpl,json);
        var pr = $(m).find(".preguide").html();
        
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            $(".modal-body .preguide").html(pr);
            /**got modifier */
            frontpage.current_step_index = -1;
            console.log("HERE  "+frontpage.current_step_index);
            frontpage.current_modifier = json;
            var v = frontpage.get("id_variant");
            console.log("id_variant "+v );
            //calling the variant
            frontpage.do_ux_change = false;
            if(v!=""){
                $(".modal-body .variant .purpose-checkbox-input").each(function(){                    
                    var vl = $(this).data("value");
                    console.log("Variant = > "+vl+" = "+v);
                    if(vl==v){
                        console.log("Pick Variant = > "+vl+" = "+v+" "+$(this).html());
                        var that = this;
                        $(that).trigger("click");
                    }
                });                
            }
            dismissLoading();
        });  
    };

    frontpage.cancel_warning = function(){
        frontpage.voicestop();
        $("#warning").smodal('hide')
    };

    frontpage.info = function(e){
        $(e).parent().find('.image-info').show();
    }
    frontpage.dispose_image = function(e){
        $(e).hide();
    }

    frontpage.up = function(e){
        var vl = Number($(e).parent().find(".qty-mod").val());
        vl++;
        if(vl>3){
            vl=3;
        }

        $(e).parent().find(".qty-mod").val(vl);
        var id_option  = $(e).parent().parent().parent().find(".checkbox-square").data("value");
        var price = $(e).parent().parent().parent().parent().parent().find("select option[value="+id_option+"]").data("price");
        var ttl = Number(price)*vl;
        $(e).parent().parent().parent().find(".desc-has-quantor").html(frontpage.currency+" "+ttl.toFixed(2));
    }
    frontpage.down = function(e){
        var vl = Number($(e).parent().find(".qty-mod").val());
        vl--;
        if(vl<0){
            vl=0;
        }
        $(e).parent().find(".qty-mod").val(vl);
        var id_option  = $(e).parent().parent().parent().find(".checkbox-square").data("value");
        var price = $(e).parent().parent().parent().parent().parent().find("select option[value="+id_option+"]").data("price");
        var ttl = Number(price)*vl;
        $(e).parent().parent().parent().find(".desc-has-quantor").html(frontpage.currency+" "+ttl.toFixed(2));
    }

    frontpage.check_all_quantity = function(){
        $("#mod_container .check-container .checkbox-square").each(function(){
            cekQuantor(this);
        });
    };
    frontpage.do_ux_change = true;
    frontpage.next_modifier = function(){
        console.trace();
        console.log("THIS IS NEXT MODIFIER "+frontpage.current_step_index);
        if(frontpage.current_step_index==-1){
            console.log("RETURN");
        }
        frontpage.current_step_index++;
        $(".one-step").each(function(index){
            console.log(index+" vs "+frontpage.current_step_index);
            if(index==frontpage.current_step_index){
                if(frontpage.do_ux_change){
                    if($(this).hasClass("latest-step")){
                        $(this).removeClass("hide");
                    }
                    $(this).show();
                    frontpage.voice(this);
                    if($(this).hasClass("latest-step")){
                        frontpage.last_step();
                    }
                }
                var select = $(this).find('select');
                if(typeof(select)!='undefined' && !$(select).attr("multiple") && !$(this).hasClass("latest-step") ){
                    console.log(index+" vs "+frontpage.current_step_index+" >>> Hide Next");
                    if(!$(this).find(".button-component").children().eq(1).hasClass("non-hide")){
                        $(this).find(".button-component").children().eq(1).hide();
                    }
                    $(this).find(".button-component").children().eq(0).removeClass("menuman-white").addClass("menuman-blue");
                    $(".fp-item").addClass("tiny");
                }else{
                    $(this).find(".button-component").children().eq(0).removeClass("menuman-blue").addClass("menuman-white");
                    console.log(index+" vs "+frontpage.current_step_index+" >>> NOT HIDE Next");
                }
            }else{
                if(frontpage.do_ux_change){
                    $(this).hide();
                }
            }
        });
        if(frontpage.do_ux_change){
            frontpage.current_name_price();  
        }
    }

    frontpage.currency = $("#smis_currency").val();
    frontpage.last_step = function(){
        //calculate everything here
        var html = "";
        var current_grupname = "";
        var current_total_groupname = 0;
        var current_count_groupname = 0;
        
        $("#mod_container .check-container").each(function(){
            if($(this).hasClass("checked")){
                var id_option  = $(this).find(".checkbox-square").data("value");
                var mnum = $(this).parent().parent().find("select option[value="+id_option+"]").data("price");

                var quantor = 1;
                if($('#qty-id-'+id_option).length){
                    quantor = Number($('#qty-id-'+id_option).val());
                }
                var ngrup = $(this).parent().parent().find("select").attr("group_name");
                if(current_grupname!=ngrup){
                    if(current_grupname!=""){
                        html += '<div class="ls-modifier-price" >'+frontpage.currency+" "+current_total_groupname.toFixed(2)+'</div>';
                        html += '</div>';
                    }
                    current_total_groupname = 0;
                    current_count_groupname = 0;
                    html += '<div>';
                    html += '<div class="ls-modifier-title">'+ngrup+'</div>';
                    current_grupname = ngrup;
                }
                html += "<div class='ls-modifier-name third-container'>";
                var ttl_quator = Number(mnum)*quantor;
                    if(quantor>1){
                        html += '<div class="ls-sub-mod-name">'+$(this).find(".label-name").html()+' x'+quantor+' </div>';
                        html += '<div class="ls-sub-mod-price" >'+frontpage.currency+' '+ttl_quator.toFixed(2)+'</div>';
                    }else{
                        html += '<div class="ls-sub-mod-name">'+$(this).find(".label-name").html()+'</div>';
                        html += '<div class="ls-sub-mod-price" >'+$(this).find(".label-desc").html()+'</div>';
                    }
                    
                    
                html += "</div>";                
                current_total_groupname += Number(mnum)*quantor;
                current_count_groupname++;
            }
        });
        //penutup
        if(current_count_groupname>0){
            html += '<div class="ls-modifier-price" >'+frontpage.currency+" "+current_total_groupname.toFixed(2)+'</div>';
            html += '</div>';
        }
        $(".modal-body .modifier-description").html(html);
        
        var vname =  $(".variant .check-container.checked .label-name ").html().trim();
        var vprice = $(".variant .check-container.checked .label-desc ").html().trim();
        $("#ls-variant-name #var-name").html(vname);
        $("#ls-variant-price").html(vprice);

        var varprixe = Number($(".modal-body #id_variant option:selected").data('price'));

        mprice = 0;
        $(".modal-body .item-modifier option:selected").each(function(){
            var id = $(this).data("id");
            var modqty = $("#qty-id-"+id).val();
            if(typeof(modqty)==='undefined'){
                modqty = 1;
            }
            
            var price = $(this).data("price");
            console.log(varprixe);
            var name = $(this).data("name");
            if(typeof(name)!=="undefined"){
                mprice += Number(modqty)*Number(price);
            }else{
                console.log(this);
            }
            console.log(name+"  >> "+price); 
        });
        varprixe = varprixe+mprice;
        
        $("#ls-total-price").html(frontpage.currency+" "+varprixe.toFixed(2));
        //$("#frontpage_note").focus();

    }

    frontpage.prev_modifier = function(){
        frontpage.voicestop();
        console.log("PRV MOD CURRENT "+frontpage.current_step_index);
        frontpage.current_step_index--;
        if(frontpage.current_step_index<0){
            frontpage.current_step_index=0;
        }
        $(".one-step").each(function(index){           
            if(index==frontpage.current_step_index){
                console.log(index+" vs "+frontpage.current_step_index+" >>> show");
                if($(this).hasClass("variant") &&  $(".modal-body .variant .check-container").length<=1 ){
                    frontpage.prev_modifier();
                    return;
                }

                if($(this).hasClass("latest-step")){
                    $(this).removeClass("hide");
                }
                $(this).show();             
                frontpage.voice(this);
                var select = $(this).find('select');
                if(typeof(select)!='undefined' && !$(select).attr("multiple")  && !$(this).hasClass("latest-step") ){
                    console.log(index+" vs "+frontpage.current_step_index+" >>> Hide Next");
                    if(!$(this).find(".button-component").children().eq(1).hasClass("non-hide")){
                        $(this).find(".button-component").children().eq(1).hide();
                    }
                    //$(this).find(".button-component").children().eq(1).hide();
                }else{
                    console.log(index+" vs "+frontpage.current_step_index+" >>> NOT HIDE Next");
                }
            }else{
                console.log(index+" vs "+frontpage.current_step_index+" >>> hide");
                $(this).hide();
            }
        });
    }

    frontpage.current_audio = null;
    frontpage.voice = function(e){
        frontpage.voicestop();
        if(frontpage.is_mute){
            return;
        }
        try{
            var v = $(e).data("voice");
            console.log("VOICE >> "+v);
            var audioElement = document.getElementById(v);
            if(audioElement!=null){
                audioElement.play();    
                frontpage.current_audio=audioElement;    
            }
        }catch(e){

        }
    }

    frontpage.voicestop = function(){
        try{
            if(frontpage.current_audio!=null){
                frontpage.current_audio.pause();
                frontpage.current_audio.currentTime = 0;
            }    
        }catch(e){

        }
    }

    frontpage.voiceit = function(url){
        try{            
            frontpage.voicestop();
            if(frontpage.is_mute){
                return;
            }
            console.log("VOICE IT >> "+url);
            if(url==""){
                return;
            }
            var audioElement = document.getElementById(url);
            if(audioElement!=null){
                audioElement.play();    
                frontpage.current_audio=audioElement;    
            }
        }catch(e){

        }
    }

    frontpage.cancel = function(){
        $("#warning").smodal("hide");
    };

    frontpage.back_to_front = function(){
        $("body").removeClass("cart-overlay-open");
        $(".opened").show();
        $(".cart-open").hide();
        frontpage.get_total_cart();
    };

    frontpage.normalize_dynamic_actions = function(scope){
        var $scope = scope ? $(scope) : $(document);

        if(frontpage.cash_only === 1){
            $scope.find(".no-cash-only").remove();
        }else{
            $scope.find(".cash-only").remove();
        }

        if(frontpage.skip_timepick === 1){
            $scope.find(".no-skip-timepicker").remove();
        }else{
            $scope.find(".skip-timepicker").remove();
        }

        $scope.find("#pickup-delivery #end-last-button .half").each(function(){
            if($(this).find(".fp-start").length === 0){
                $(this).remove();
            }
        });
    };

    frontpage.cart = function(){        
        var data = this.getRegulerData();
        data['action'] = "fp-cart";
        //showLoading();
        $.post("",data,function(res){
            $(".cart-open").html(res);
            frontpage.normalize_dynamic_actions(".cart-open");
            //$(".opened").hide();
            //$(".cart-open").show();
            //setTimeout(function(){
            //    do_cart_thing_wth_scroll();
            //},1000);
            //dismissLoading();
        });
    };

    frontpage.removeCart = function(e){
        var idx = $(e).data("id");
        var data = this.getRegulerData();
        data['action'] = "fp-delete-cart";
        data['id'] = idx;
        showLoading();
        $.post("",data,function(res){
            frontpage.cart();
            dismissLoading();
        });  
    };

    frontpage.clear_cart = function(){
        var data = this.getRegulerData();
        data['action'] = "fp-clear-cart";
        showLoading();
        $.post("",data,function(res){
            frontpage.cart();
            dismissLoading();
        });  
    };

    frontpage.current_name_price = function(){
        var vname =  $("#id_variant option:selected").text().trim();
        var modname = "";
        var vprice = $("#id_variant option:selected").data('price');
        console.log("NI VPRICE : "+vprice);

        var mprice = 0;
        if(typeof(vprice) !== "undefined"){
            mprice = Number(vprice);
        }
        $(".item-modifier option:selected").each(function(){
            var id = $(this).data("id");
            var modqty = $("#qty-id-"+id).val();
            if(typeof(modqty)==='undefined'){
                modqty = 1;
            }
            var price = $(this).data("price");
            console.log(vprice);
            var name = $(this).data("name");
            if(typeof(name)!=="undefined"){
                mprice += Number(modqty)*Number(price);
                modname = modname+" <span>"+name+"</span>";
                console.log(name+"  MASUK--> "+price+" QTY "+modqty);
            }else{
                console.log(this);
            }
            console.log(name+"  >> "+price);
        });
        console.log(vname+" FINAL PRICE "+mprice);
        vname += "  "+modname;   
        $("#full-name-item").html("&nbsp;"+vname);
        $("#full-price-item").html(mprice.toFixed(2));             
    }

    frontpage.add_to_cart = function(is_cart){
        frontpage.voiceit("bt-addotcart");
        var modifier = new Array();
        $(".item-modifier option:selected").each(function(){
            var price = $(this).data("price");
            var group_id = $(this).data("group_id");
            var id = $(this).data("id");
            var name = $(this).data("name");
            var modqty = $("#qty-id-"+id).val();
            var group_name = $(this).parent().attr("group_name");
            //alert(name+" >> "+modqty);
            var md = {
                id:id,
                group_id:group_id,
                group_name:group_name,
                name:name,
                price:price,
                modqty:modqty
            }
            modifier.push(md);
        });

        var data                = this.getRegulerData();
        data['id_item']         = frontpage.get("id_item");
        data['id_cart']         = frontpage.get("id_cart");
        data['name']            = frontpage.get("name");
        data['price']           = $("#id_variant option:selected").data('price');
        data['qty']             = frontpage.get("qty");
        data['picture']         = frontpage.get("picture");
        data['id_variant']      = $("#id_variant").val();
        data['name_variant']    = $("#id_variant option:selected").text().trim();
        data['modifier']        = modifier;
        data['note']            = frontpage.get("note");
        data['action']          = "fp-add-to-cart";
        showLoading();
        
        $.post("",data,function(res){
            if(is_cart=="1"){
                frontpage.cart();
                hideWarning();
            }else{
                var json = getContent(res);
                //alert(json.total_price+" "+json.cart_total);
                $("#total-price").html(json.total_price); 
                $(".cart-total").html(json.cart_total); 
                frontpage.cart();   
            }
            dismissLoading();
        });
    };
    frontpage.show_map = function(){
        _sgps.show(frontpage,38.96716302607983,-2.635400380227054,'pide-delivery'); 
    }

    frontpage.get_total_cart = function(){
        var data = this.getRegulerData();
        data['action']      = "fp-total-cart";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            $("#total-price").html(json);  
            dismissLoading();
        });
    }

    frontpage.plus = function(){
        var qty = Number(frontpage.get("qty"));
        qty++;
        frontpage.set("qty",qty);
    };

    frontpage.minus = function(){
        var qty = Number(frontpage.get("qty"));
        qty--;
        if(qty<1){
            qty=1;
        }
        frontpage.set("qty",qty);
    };

    
    frontpage.done_reload = false;
    frontpage.saveOrder = function(){
        var dx = frontpage.getRegulerData();
        dx['action'] = "fp-save-order";
        dx['subdomain'] = frontpage.subdomain;
        frontpage.done_reload = false;
        showLoading();
        $.post("",dx,function(res){
            var json = getContent(res);
            frontpage.voiceit("bt-done");
            setTimeout(function(){
                if(!frontpage.done_reload){
                    front_reload();
                }
            },10000);
            dismissLoading();
        });
    };

    frontpage.doPayment = function(){
        var dx = frontpage.getRegulerData();
        dx['action'] = "nb-stripe";
        dx['fp-do-payment'] = frontpage.get_total_cart();
        showLoading();
        $.post("",dx,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    };

    frontpage.putName = function(){
        /*
        bootbox.prompt("Please put Your name", function(result){ 
            if(result!=""){
                var dx = frontpage.getRegulerData();
                dx['action'] = "fp-save-name";
                dx['name'] = result;
                showLoading();
                $.post("",dx,function(res){
                    dismissLoading();
                    frontpage.doPayment();
                });
                
            }
        });*/
        frontpage.doPayment();
    };

    frontpage.doPayment = function(){
        var dx = frontpage.getRegulerData();
        dx['action'] = "fp-choose-payment";
        dx['subdomain'] = frontpage.subdomain;
        showLoading();
        $.post("",dx,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    };


    frontpage.get_total_cart();


    /**jumper kiosk machine - initiate the kiosk machine caller*/
    
    frontpage.fp_cash = function(){
        var data = this.getRegulerData();
        data['action'] = "fp-cash";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            setTimeout(function(){
                _payment.setCallBack(function(data){                   
                    frontpage.fp_paid_cash(data);
                });
            },2000);
            dismissLoading();
        });
    };


    /**jumper kiosk machine - save order after payment cash done*/
    frontpage.paidcash = function(data){
        hideWarning();
        var dt = this.getRegulerData();
        dt['action'] = "pb-save-order";
        dt['pay-methode'] = "cash";
        showLoading();
        $.post("",dt,function(res){
            getContent(res);
            dismissLoading();
        });
    };


    /**jumper kiosk machine , handle when user or customer cancel it */
    frontpage.cancel = function(){
        hideWarning();
        _payment.hide();
    }

    frontpage.language = function(e){
        var code = $(e).data("code");
        var data = this.getRegulerData();
        data['language'] = code;
        data['action'] = 'fp-change-language';
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            dismissLoading();
        });   
    }

    $("#reg-phone").mask("(000) 000-000-00");
    $("#pide-phone").mask("(000) 000-000-00");
    frontpage.submit_register = function(){
        var data = this.getRegulerData();
        data['name'] = $("#reg-name").val();
        data['phone'] = $("#reg-phone").val();
        data['email'] = $("#reg-email").val();
        data['address'] = $("#reg-address").val();
        data['password'] = $("#reg-password").val();
        data['re_password'] = $("#reg-re_password").val();
        data['action'] = "fp-register";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            if(json==1){
                frontpage.back_from_register();
            }
            dismissLoading();
        });
    }


    frontpage.cek_payment = function(){
        var data = {
            prototype_slug : "", 
            prototype_name : "",
            prototype_implement : "",
            page : "menuman",
            action : "cek-payment"
        };
        $.post("",data,function(res){
            var j = getContent(res);
            if(j==1){
                setTimeout(function(){
                    front_reload();
                },5000);
            }else{
                setTimeout(function(){
                    frontpage.cek_payment();
                },3000);
            }            
        });
    }

    frontpage.submit_login = function(){
        var data = this.getRegulerData();
        data['email'] = $("#login-email").val();
        data['password'] = $("#login-password").val();
        data['action'] = "fp-login";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            if(json==1){
                $("#login-email").val("");
                $("#login-password").val("");
                $("#login-chooser").hide();
                $(".opened").show();
            }else{
                $('#login-email').focus();
            }
            dismissLoading();
        });
    };

    

    frontpage.change_service = function(){
        var pide = $("#pide-service").val();
        if(pide=="pickup"){
            $(".pickup").show();
            $(".delivery").hide();
        }else{
            $(".delivery").show();
            $(".pickup").hide();
        }
    };

    frontpage.choose_pide = function(){
        var dt = this.getRegulerData();
        dt['action'] = "fp-pickup-delivery";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            $("#pide-name").val(json.name);
            $("#pide-phone").val(json.phone);
            $("#pide-delivery").val(json.address);
            frontpage.refresh_customer_field_modes();
            $("#pickup-delivery").show();
            frontpage.normalize_dynamic_actions("#pickup-delivery");
            $("body").removeClass("cart-overlay-open");
            $(".cart-open").hide();
            frontpage.change_service();
            dismissLoading();
        });
    };

    frontpage.back_from_pide = function(){
        frontpage.voicestop();
        frontpage.restore_menu_from_checkout();
    };

    frontpage.show_pickup_location = function(){
        var dt = this.getRegulerData();
        dt['action'] = "fp-pickup-location";
        showLoading();
        $.post("",dt,function(res){
            $("#pickup-location").html(res);
            $("#pickup-delivery").hide();
            $("#pickup-location").show();
            dismissLoading();
        });
        
    };

    frontpage.back_from_pickup_location = function(){
        $("#pickup-location").hide();
        $("#pickup-delivery").show();
    };

    frontpage.select_pickup = function(x){
        var id = $(x).data("id");
        var name = $(x).data("name");
        $("#pide-id-pickup").val(id);
        $("#pide-pickup").val(name);
        frontpage.back_from_pickup_location();
    };

    frontpage.submit_pide = function(){
        frontpage.voicestop();
        if($("#pide-paid").val()=="-1"){
            frontpage.voiceit("bt-oops");
            showFullWarning("Select a payment method and then press finish !!!!","<h1>Please select the payment method !!</h1>","half-model");
            return;
        }
        if(!frontpage.validate_customer_fields()){
            return;
        }
        if(frontpage.current_number==0 && $("#pide-desk").length>0 && $("#pide-desk").val()==""){
            showWarning("Desk Required","Please select the desk number for dine in order.");
            return;
        }
        if(frontpage.methode=="sms"){
            frontpage.submit_sms();
        }else if(frontpage.methode=="card"){
            frontpage.voiceit(frontpage.qrcode);
            frontpage.submit_credit();
            return;
        }else if(frontpage.methode=="clover"){
            //frontpage.voiceit(frontpage.qrcode);
            frontpage.submit_clover();
            return;
        }else if(frontpage.methode=="bill"){
            //frontpage.voiceit(frontpage.qrcode);
            frontpage.submit_acceptor();
            return;
        }else if(frontpage.methode=="cashier"){
            frontpage.fp_paid_cash({});
        }else{
            frontpage.fp_paid_cash({});
        }
    };

    frontpage.submit_acceptor = function () {
        var data = this.getRegulerData();
        data['action'] = "fp-cash";
        data['amount'] = $("#kiosk-price-cash").val();

        showLoading();
        $.post("", data, function (res) {
            var json = getContent(res);
            setTimeout(function () {
                console.log("Set Call Back of payment");
                _payment.setCallBack(function (data) {
                    frontpage.paysuccess(data, "cash");
                });
                _total = Number($("#kiosk-price").val());
                console.log("Show The Payment");
                _payment.setCost(_total);
                _payment.show();
            }, 1000);
            dismissLoading();
        });
    };


    frontpage.submit_pide_cash = function(){
        if(frontpage.methode==null || frontpage.methode==""){
            if($("[data-methode='cashier']").length>0 && !$("[data-methode='cashier']").parent().hasClass("hide")){
                frontpage.methode = "cashier";
            }else if($("[data-methode='bill']").length>0 && !$("[data-methode='bill']").parent().hasClass("hide")){
                frontpage.methode = "bill";
            }else{
                frontpage.methode = "cashier";
            }
        }
        $("#pide-paid").val(0);
        frontpage.submit_pide();
    };

    frontpage.submit_sms = function(){
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "fp-choose-payment";
        data['pide-name'] = $("#pide-name").val(); 
        data['pide-phone'] = $("#pide-phone").val(); 
        data['pide-methode'] = frontpage.methode; 
        data['subdomain'] = frontpage.subdomain;
        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        data['pide-note'] = $("#pide-note").val();
        data['pide-pickup'] = $("#pide-pickup").val(); 
        data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            frontpage.fp_paid_cash({random_id:json});
            dismissLoading();
        });
    }

    frontpage.submit_credit = function(){
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "fp-choose-payment";
        data['pide-name'] = $("#pide-name").val(); 
        data['pide-phone'] = $("#pide-phone").val(); 
        data['pide-methode'] = frontpage.methode; 
        data['subdomain'] = frontpage.subdomain;
        //data['pide-service'] = $("#pide-service").val(); 
        //data['pide-delivery'] = $("#pide-door").val()+", "+$("#pide-street").val()+", "+$("#pide-postalcode").val(); 

        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        data['pide-note'] = $("#pide-note").val();
        data['pide-pickup'] = $("#pide-pickup").val(); 
        data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            frontpage.cek_payment();
            dismissLoading();
        });
    }

    frontpage.submit_clover = function(){
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "clover_online";
        data['pide-name'] = $("#pide-name").val(); 
        data['pide-phone'] = $("#pide-phone").val(); 
        data['pide-methode'] = frontpage.methode; 
        data['subdomain'] = frontpage.subdomain;
        data['clover_session_number'] = frontpage.getCloverSession();
        
        //data['pide-service'] = $("#pide-service").val(); 
        //data['pide-delivery'] = $("#pide-door").val()+", "+$("#pide-street").val()+", "+$("#pide-postalcode").val(); 

        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        data['pide-note'] = $("#pide-note").val();
        data['pide-pickup'] = $("#pide-pickup").val(); 
        data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            frontpage.cek_payment();
            dismissLoading();
        });
    }

    frontpage.getCloverSession=function(){
        if(this.p_clover_session_number==0){
            this.p_clover_session_number = this.generateCloverNumber(); 
        }
        return this.p_clover_session_number;
    };

    frontpage.clear_clover = function(){
        var self = this;
        var d = new Date();
        var month = d.getMonth()+1;
        if(month<10){
            month = "0"+month;
        }
    
        var dte = d.getDate();
        if(dte<10){
            dte = "0"+dte;
        }
    
        var hour = d.getHours();
        if(hour<10){
            hour = "0"+hour;
        }
    
        var min = d.getMinutes();
        if(min<10){
            min = "0"+min;
        }
    
        var sec = d.getSeconds();
        if(sec<10){
            sec = "0"+sec;
        }
    
        var timestamp1 = d.getFullYear()+"-"+month+"-"+dte+"%20"+hour+"%3A"+min+"%3A"+sec;
        var timestamp2 = d.getFullYear()+"-"+month+"-"+dte+" "+hour+":"+min+":"+sec;
    
        var tk = MD5(timestamp2+"#"+_code);
        var xxurl =  "http://"+_kiosk_url+":"+_port+"/?authdate="+timestamp1+"&&authtoken="+tk+"&&request=reset_clover";
        //showLoading();
        $.ajax({
            url: xxurl,
            data: {},
            type: 'GET',
            crossDomain: true,
            timeout:5000,
            success: function(res) {  
                var json = $.parseJSON(res);
                if(json==null){
                    //no bridging
                }else if(json['machine']==""){
                    //connect but failed
                    //showWarning("Machine System Failed",json['message']);
                }else{
                   self.setMachine(json['machine']);
                }
            },
            fail : function(res){
                self.setMachine("");
            },
            error : function(){
                self.setMachine("");
            },
            complete : function(res){
                if(self.p_machine==""){
                    $("#clover_btn").addClass("hide");
                }else{
                    $("#clover_btn").removeClass("hide");
                }
                $("#fp-payment").show("fast");
                //dismissLoading();
            }        
        });
    };


    frontpage.generateCloverNumber = function(){
        var length = 10;
        var characters ='ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        var charactersLength = characters.length;
        let result = ' ';
        for ( let i = 0; i < length; i++ ) {
            result += characters.charAt(Math.floor(Math.random() * charactersLength));
        }
    
        var d = new Date();
        var month = d.getMonth()+1;
        if(month<10){
            month = "0"+month;
        }
    
        var dte = d.getDate();
        if(dte<10){
            dte = "0"+dte;
        }
    
        var hour = d.getHours();
        if(hour<10){
            hour = "0"+hour;
        }
    
        var min = d.getMinutes();
        if(min<10){
            min = "0"+min;
        }
    
        var sec = d.getSeconds();
        if(sec<10){
            sec = "0"+sec;
        }
        var timestamp2 = d.getFullYear()+"_"+month+"_"+dte+"_"+hour+"_"+min+"_"+sec;
    
        return result+"-"+Math.floor(Math.random() * (1000 - 2 + 1) + 2)+"-"+timestamp2;
    };

    

    frontpage.fp_paid_cash = function(x){
        frontpage.done_reload = false;
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "fp-save-order";
        data['pide-name'] = $("#pide-name").val(); 
        data['pide-phone'] = $("#pide-phone").val(); 
        data['pide-methode'] = frontpage.methode; 
        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();     
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        data['subdomain'] = frontpage.subdomain;   
        if( typeof(x['random_id']) !== "undefined" && x['random_id']!=null && x['random_id']!=""){
            data['pide-random-id'] = x['random_id'];        
        }

        //data['pide-service'] = $("#pide-service").val(); 
        //data['pide-delivery'] = $("#pide-delivery").val(); 
        //data['pide-pickup'] = $("#pide-pickup").val(); 
        //data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        //data['machine'] = x['machine'];
        //data['pay-methode'] = 'cash';
        frontpage.voiceit("bt-done");
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            if(!frontpage_is_apps_mode()){
                setTimeout(function(){
                    if(!frontpage.done_reload){
                        front_reload();
                    }
                },10000);
            }
            dismissLoading();
        });
    };

    frontpage.fp_paid_clover = function(x){
        frontpage.done_reload = false;
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "fp-save-order";
        data['pide-name'] = $("#pide-name").val(); 
        data['pide-phone'] = $("#pide-phone").val(); 
        data['pide-methode'] = frontpage.methode; 
        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();     
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        data['subdomain'] = frontpage.subdomain;  
        data['pide-random-id'] =  frontpage.getCloverSession();
        /** @TODO check if clover payment already finnish, then no nedd to pay again, if not pay again*/
        //data['pide-service'] = $("#pide-service").val(); 
        //data['pide-delivery'] = $("#pide-delivery").val(); 
        //data['pide-pickup'] = $("#pide-pickup").val(); 
        //data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        //data['machine'] = x['machine'];
        //data['pay-methode'] = 'cash';
        frontpage.voiceit("bt-done");
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            if(!frontpage_is_apps_mode()){
                setTimeout(function(){
                    if(!frontpage.done_reload){
                        front_reload();
                    }
                },10000);
            }
            dismissLoading();
        });
    };

    frontpage.fp_paid_stripe = function(x){
        var desk = frontpage.get_selected_desk();
        var data = this.getRegulerData();
        data['action'] = "fp-save-order";
        data['subdomain'] = frontpage.subdomain;
        data['pide-methode'] = frontpage.methode;
        data['pide-service'] = frontpage.get_service_name();
        data['pide-time'] = $("#time").val();
        data['pide-desk-id'] = desk.id;
        data['pide-desk-code'] = desk.code;
        //data['pide-name'] = $("#pide-name").val(); 
        //data['pide-phone'] = $("#pide-phone").val(); 
        //data['pide-service'] = $("#pide-service").val(); 
        //data['pide-delivery'] = $("#pide-delivery").val(); 
        //data['pide-pickup'] = $("#pide-pickup").val(); 
        //data['pide-id-pickup'] = $("#pide-id-pickup").val(); 
        data['token'] = x['token'];
        data['pay-methode'] = 'online';
        
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            if(!frontpage_is_apps_mode()){
                setTimeout(function(){
                    if(!frontpage.done_reload){
                        front_reload();
                    }
                },10000);
            }
            dismissLoading();
        });
    };



    frontpage.nb_stripe = function(){
        var data = this.getRegulerData();
        data['action'] = "nb-stripe";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            //window.location = res;
            dismissLoading();
        });
    };

    frontpage.current_number = -1;
    frontpage.scheduled_order_soon = function(num,e){
        
        if(frontpage.current_number!=num){
            frontpage.current_number = num;
            frontpage.fix_time();
            $(".hour li, .minute li ").find("i").removeClass("fa-check");
            $(".hour li, .minute li ").removeClass("active");
    
            $(".service a i").removeClass("fa-check");
            $(e).find("i").addClass("fa-check");
            if(num==1){
                $(".time-schedule").show();
            }else{
                $(".time-schedule").hide();
                $("#time").val("");
            }
            frontpage.toggle_desk_selection();
        }else{
            frontpage.current_number = -1;
            $(".hour li, .minute li ").find("i").removeClass("fa-check");
            $(".hour li, .minute li ").removeClass("active");
            $(".service a i").removeClass("fa-check");
            $(".time-schedule").hide();
            $("#time").val("");
            frontpage.toggle_desk_selection();
        }
    }

    frontpage.fix_time = function(){
        $(".hour li").each(function(){
            var num = $(this).data("num");
            if(num<frontpage.server_hour){
                $(this).hide();
            }else if(num==frontpage.server_hour){
                if(frontpage.server_minute>=50){
                    $(this).hide();
                }else{
                    $(this).show();
                }
            }else{
                if(num>frontpage.end_hour){
                    $(this).hide();
                }else{
                    $(this).show();
                }
            }
        });

        var current_hour = Number($(".hour li.active").data("num"));
        $(".minute li").each(function(){
            var numli = $(this).data("num");
            if(current_hour>frontpage.server_hour){
                if(current_hour>frontpage.end_hour){
                    $(this).hide();    
                }else if(current_hour==frontpage.end_hour){
                    if(numli>=frontpage.end_minute){
                        $(this).hide();
                    }else{
                        $(this).show();
                    }
                }else{
                    $(this).show();
                }
            }else if(current_hour<frontpage.server_hour){
                $(this).hide();
            }else{
                if(numli<=frontpage.server_minute){
                    $(this).hide();
                }else{
                    $(this).show();
                }
            }
            
        });


    }



    frontpage.server_hour = 0;
    frontpage.server_minute = 0;

    frontpage.end_hour = 0;
    frontpage.end_minute = 0;

    frontpage.get_service_name = function(){
        return frontpage.current_number==1 ? "Scheduled" : "Dine In";
    };

    frontpage.toggle_desk_selection = function(){
        if(frontpage.current_number==0){
            $(".desk-only-dinein").show();
        }else{
            $(".desk-only-dinein").hide();
            $("#pide-desk").val("");
            $("#pide-desk-code").val("");
            $(".desk-card").removeClass("active");
        }
    };

    frontpage.select_desk = function(e){
        $(".desk-card").removeClass("active");
        $(e).addClass("active");
        $("#pide-desk").val($(e).data("id"));
        $("#pide-desk-code").val($(e).data("code"));
    };

    frontpage.get_selected_desk = function(){
        var id = $("#pide-desk").val();
        var code = $("#pide-desk-code").val();
        return {id:id,code:code};
    };

    frontpage.is_order_option_enabled = function(){
        return $("#front_order_option_enabled").val() == "1";
    };

    frontpage.skip_order_option = function(){
        $(".order-options").hide();
        if($(".no-cash-only").length>0){
            frontpage.pickup_delivery();
        }else{
            frontpage.submit_pide_cash();
        }
    };
    
    frontpage.order_option = function(){
        if(!frontpage.is_order_option_enabled()){
            frontpage.skip_order_option();
            return;
        }
        var data = this.getRegulerData();
        data['action'] = "cek-server-time";
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            dismissLoading();
            if(json==null){
                return;
            }
            frontpage.server_hour = Number(json.start.hour);
            frontpage.server_minute = Number(json.start.minute);
            frontpage.end_hour = Number(json.end.hour);
            frontpage.end_minute = Number(json.end.minute);
            frontpage.fix_time();
            $(".order-options").show();
            $("body").removeClass("cart-overlay-open");
            $(".cart-open").hide();

            frontpage.voiceit(frontpage.timeframe);
        });
    }

    frontpage.pickup_delivery = function(){
       frontpage.toggle_desk_selection();
       frontpage.refresh_customer_field_modes();
       $("#pickup-delivery").show();
       frontpage.normalize_dynamic_actions("#pickup-delivery");
       frontpage.voiceit(frontpage.paymethode);
    };

    frontpage.menuscroll = function(add){
        var y = $(".menu").scrollTop();
        $(".menu").animate({
            scrollTop: y + Number(add)
          }, 200, function(){
    
        });

        //$(".menu").scrollTop( ); 
    }

    frontpage.showImage = function(id){
        var data = this.getRegulerData();
        data['action'] = "show-image-item";
        data['id'] = id;        
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    }

    frontpage.mute = function(e){
        if($(e).find("i").hasClass("fa-volume-up")){
            $(e).find("i").addClass("fa-volume-mute");
            $(e).find("i").removeClass("fa-volume-up");
            frontpage.is_mute = true;
            frontpage.voicestop();
        }else{
            $(e).find("i").addClass("fa-volume-up");
            $(e).find("i").removeClass("fa-volume-mute");
            frontpage.is_mute = false;
        }
    }

    frontpage.clear_mute = function(){
        if($("#mute-btn").find("i").hasClass("fa-volume-up")){

        }else{
            $("#mute-btn").find("i").addClass("fa-volume-up");
            $("#mute-btn").find("i").removeClass("fa-volume-mute");
            frontpage.is_mute = false;
        }
    }

    frontpage.is_mute=false;
    if($("body").hasClass("mobile-device")){
        frontpage.is_mute = true;
        $("#mute-btn").find("i").addClass("fa-volume-mute").removeClass("fa-volume-up");
    }


    frontpage.current_time = 0;
    frontpage.search = function(){
        var d = new Date();
        frontpage.current_time =  d.getTime();
        setTimeout(function(){
            var ct = new Date();
            var vtime = ct.getTime();
            if(vtime-frontpage.current_time>=1000){
                var ps =$("#search-input").val().trim().toLowerCase();
                if(ps==""){
                    if(frontpage.current_loaded_category!="0"){
                        $(".cat").each(function(){
                            var idxx = $(this).data("id");
                            if(idxx==frontpage.current_loaded_category){
                                $(this).trigger("click");
                            }
                        });  
                    }
                }else{
                    $(".item-product").each(function(){
                        var name = $(this).find(".iname").html().toLowerCase();
                        if(name.includes(ps)){
                            $(this).show();
                        }else{
                            $(this).hide();
                        }
                    });
                }

            }
        },1000);
    }

    frontpage.clicksound = false;
    frontpage.click = function(){
        idleTime = 0;
        if(frontpage.btn!="" && !frontpage.clicksound){
            frontpage.clicksound = true;
            var audioElement = document.getElementById(frontpage.btn);
            audioElement.currentTime = 0;
            audioElement.addEventListener('ended', (event) => {
                frontpage.clicksound = false;
            });
            audioElement.play();                    
        }
    }
    frontpage.initclick = function(){
        $(".fp, .cat, .item-product, .menuman-blue, .menuman-white, .check-container, .plus, .minus").on("click",function(){
            console.log("CLICK >> "+this);
            frontpage.click();
        });
        console.log("INIT CLICK >> "+this);
    }

    frontpage.cek_domain();  
    frontpage.var_object = null;
    frontpage.do_front_update = function(){
        var d = frontpage.getRegulerData();
        d['subdomain']  = frontpage.subdomain;
        d['device']     = frontpage.device_serial;
        d['action']     = "do_front_update";
        $.post("",d,function(res){
            //todo front update
            var json = getContent(res);
            $("#fp-list-audio").html(json.audio);
            $("#fp-list-category").html(json.category);
            $("#fp-list-item").html(json.item);
            frontpage.var_object = json.variant_object;
            frontpage.initclick();
            if(frontpage.isapps_auto_start && !frontpage.isapps_auto_started && !opened && frontpage.subdomain!=""){
                frontpage.isapps_auto_started = true;
                setTimeout(function(){
                    frontpage.start_menuman_mobile();
                },50);
            }

        });
    }

    periodicReload(false);
    check_update(true);
});


function check_update(first=false){

    if(opened){
        setTimeout(function(){
            check_update(false);
        },first?1:20000);// 20 second
        console.log("skip updated");
        return;
    }
    console.log("cek updated");

    setTimeout(function(){
        var d = frontpage.getRegulerData();
        d['subdomain'] = frontpage.subdomain;
        d['device'] = frontpage.device_serial;
        d['action'] = "check_reload";        
        $.post("",d,function(res){
            var g = getContent(res);
            console.log(frontpage.subdomain);
            console.log(res);
            if(g!=""){
                try{
                    var num = Number(g.version);
                    if(num==0){
                        //do nothing
                    }else if(frontpage.current_version==0){
                        frontpage.current_version = num;
                    }else if(frontpage.current_version<num){
                        
                        if(!opened){
                            //_smisdroid.toast("Pleasse wait for 15 seconds, Updating into version "+num+);
                            frontpage.current_version = num;
                            smis_clear_cache(num);
                            return;
                        }
                    }

                    var data_num = Number(g.updaters);
                    if(data_num==0){
                        //do nothing
                    }else if(frontpage.updaters_version==0){
                        frontpage.updaters_version = data_num
                        if(frontpage.var_object==null){
                            frontpage.do_front_update();
                            check_update(false);
                        }
                    }else if(frontpage.updaters_version<data_num){
                        if(!opened){
                            frontpage.do_front_update();
                            check_update(false);
                            return;
                        }
                    }

                }catch(e){
                    
                }
            }
            check_update(false);
        });
    },30000); //30 second
}

function movenext(e){

}

function fp_paid_stripe(dtx){
    frontpage.fp_paid_stripe(dtx);
}

function showLoading(){

}

function front_reload(){
    frontpage.current_loaded_category = "0";
    frontpage.voicestop();
    frontpage.clear_mute();
    $(".menu").scrollTop(0);
    frontpage.done_reload = true;
    $("#pickup-delivery").hide();
    $("#order-options").hide();
    $(".order-options").hide();
    $(".cart-open").hide();
    $("body").removeClass("cart-overlay-open");
    //clear pide-name
    $("#pide-name").val("");
    $("#pide-phone").val("");
    $("#pide-paid").val("-1");
    frontpage.methode = null;
    frontpage.refresh_customer_field_modes();
    $(".service .menuman-btn").removeClass("active");

    //clear time pick
    $(".hour li, .minute li ").find("i").removeClass("fa-check");
    $(".hour li, .minute li ").removeClass("active");
    $(".service a i").removeClass("fa-check");
    $(".time-schedule").hide();
    $("#time").val("");

    $("#main-menu").show();
    $(".opened").hide();
    $(".fp").removeClass("white");
    $(".cart-open").removeClass("cart-list-open");
    $(".cart-open .scroller").html("<h1>No Item Selected</h1>");

    $(".opened .content").hide();
    $(".menu > div.cat").removeClass("active");
    dismissLoading();
    hideWarning();    
    setTimeout(function(){
        frontpage.clear_cart();
        opened=false;
    },500);
 }

function frontpage_is_apps_mode(){
    try{
        var params = new URLSearchParams(window.location.search || "");
        return params.get("isapps") === "1";
    }catch(e){
        return false;
    }
}

function frontpage_open_saved_order_receipt(url){
    if(typeof frontpage !== "undefined"){
        frontpage.done_reload = true;
    }
    window.location.href = url;
}

function frontpage_download_saved_order_receipt(url){
    if(frontpage_is_apps_mode()){
        window.location.href = url;
        return;
    }
    window.open(url, "_blank");
}



 function dismissLoading() {}
 function showLoading() {}
