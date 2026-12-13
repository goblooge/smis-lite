<?php
	global $db;
	global $user;
	require_once "smis-base/class/Policy.php";
	$policy = new Policy("menuman", $user);
	$policy	->setDefaultPolicy(Policy::$DEFAULT_POLICY_RESTRICT)
			->addPolicy("recheck","recheck",Policy::$DEFAULT_COOKIE_CHANGE,"module/recheck")
			->addPolicy("owner_device","owner_device",Policy::$DEFAULT_COOKIE_CHANGE,"module/owner_device")
			->addPolicy("owner","owner",Policy::$DEFAULT_COOKIE_CHANGE,"module/owner")
			->addPolicy("onboarding_link","owner",Policy::$DEFAULT_COOKIE_CHANGE,"resource/php/owner/onboarding_link")
			
			->addPolicy("activate_owner","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/activate_owner")
			->addPolicy("duplicate_restaurant","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/duplicate_restaurant")
			
			->addPolicy("milleage","milleage",Policy::$DEFAULT_COOKIE_CHANGE,"module/milleage")
			->addPolicy("apk","apk",Policy::$DEFAULT_COOKIE_CHANGE,"module/apk")
			
			->addPolicy("customer","customer",Policy::$DEFAULT_COOKIE_CHANGE,"module/customer")
			->addPolicy("desk","desk",Policy::$DEFAULT_COOKIE_CHANGE,"module/desk")
			->addPolicy("desk_qr","desk",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/desk/desk_qr")
			->addPolicy("item","item",Policy::$DEFAULT_COOKIE_CHANGE,"module/item")
			->addPolicy("item_edit","item",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/item/item_edit")
			->addPolicy("item_list","item",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/item/item_list")
			->addPolicy("variant","item",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/item/variant")
			->addPolicy("variant_modifier","item",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/item/variant_modifier")

			->addPolicy("employee","employee",Policy::$DEFAULT_COOKIE_CHANGE,"module/employee")

			->addPolicy("phone_order","phone_order",Policy::$DEFAULT_COOKIE_CHANGE,"module/phone_order")
			->addPolicy("find_delivery_price","phone_order",Policy::$DEFAULT_COOKIE_KEEP,"snippet/find_delivery_price")
            
			->addPolicy("category","category",Policy::$DEFAULT_COOKIE_CHANGE,"module/category")
            ->addPolicy("category_owner","category",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/category/category_owner")
			->addPolicy("category_item","category",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/category/category_item")			
			
			->addPolicy("settings","settings",Policy::$DEFAULT_COOKIE_CHANGE,"module/settings")
			->addPolicy("m_status","settings",Policy::$DEFAULT_COOKIE_CHANGE,"module/m_status")
			->addPolicy("modifier","modifier",Policy::$DEFAULT_COOKIE_CHANGE,"module/modifier")
			->addPolicy("modifier_owner","modifier",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier/modifier_owner")
			->addPolicy("modifier_edit","modifier",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier/modifier_edit")
			->addPolicy("modifier_detail","modifier",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier/modifier_detail")
			->addPolicy("modifier_cek_item","modifier",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier/modifier_cek_item")
			
            ->addPolicy("pickup","pickup",Policy::$DEFAULT_COOKIE_CHANGE,"module/pickup")
            ->addPolicy("order","order",Policy::$DEFAULT_COOKIE_CHANGE,"module/order")
            ->addPolicy("pending_order","pending_order",Policy::$DEFAULT_COOKIE_CHANGE,"module/pending_order")
            ->addPolicy("order_progress","order",Policy::$DEFAULT_COOKIE_CHANGE,"module/order_progress")
            ->addPolicy("order_history","order",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/order/order_history")
			->addPolicy("order_mini","order",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/order/order_mini")
			->addPolicy("order_mini_section","order",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/order/order_mini")
			->addPolicy("onboard","onboard",Policy::$DEFAULT_COOKIE_KEEP,"module/onboard")
			->addPolicy("summary","summary",Policy::$DEFAULT_COOKIE_KEEP,"module/summary")
			->addPolicy("f_setting","f_setting",Policy::$DEFAULT_COOKIE_KEEP,"module/f_setting")
			->addPolicy("printer","printer",Policy::$DEFAULT_COOKIE_KEEP,"module/printer")
			
			->addPolicy("modifier2","modifier2",Policy::$DEFAULT_COOKIE_CHANGE,"module/modifier2")
			->addPolicy("modifier2depth","modifier2",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier2/modifier2depth")
			->addPolicy("modifier2depth_detail","modifier2depth",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier2/modifier2depth_detail")
			->addPolicy("modifier2depth_detail_edit","modifier2depth",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier2/modifier2depth_detail_edit")
			->addPolicy("modifier2depth_detail_detail","modifier2depth",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/modifier2/modifier2depth_detail_detail");

	$policy ->addPolicy("o_tab","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_tab")
			->addPolicy("o_category","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_category")
			->addPolicy("o_item","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_item")
			->addPolicy("o_item_edit","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_item_edit")
			->addPolicy("o_variant","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_variant")
			->addPolicy("o_order","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_order")
			->addPolicy("o_order_history","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_order_history")
			->addPolicy("o_order_mini","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_order_mini")
			->addPolicy("o_modifier","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier")
			->addPolicy("o_modifier_edit","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier_edit")
			->addPolicy("o_modifier_detail","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier_detail")
			->addPolicy("o_modifier2","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier2")
			->addPolicy("o_modifier2depth","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier2depth")
			->addPolicy("o_modifier2depth_detail","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier2depth_detail")
			->addPolicy("o_modifier2depth_detail_edit","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier2depth_detail_edit")
			->addPolicy("o_modifier2depth_detail_detail","owner",Policy::$DEFAULT_COOKIE_KEEP,"resource/php/owner/o_modifier2depth_detail_detail");

	$policy ->addFrontPage("checking_new_order","snippet/checking_new_order");
	$policy ->addFrontPage("run_update","snippet/run_update");
	$policy ->addFrontPage("remove_variant_modifire","snippet/remove_variant_modifire");
	$policy ->addFrontPage("cek_out_of_stock","resource/php/frontpage/cek_out_of_stock");
    $policy ->addFrontPage("fp-category","resource/php/frontpage/fp-category");
	$policy ->addFrontPage("fp-search","resource/php/frontpage/fp-search");
	$policy ->addFrontPage("fp-item","resource/php/frontpage/fp-item");
	$policy ->addFrontPage("fp-modifier","resource/php/frontpage/fp-modifier");
	$policy ->addFrontPage("fp-add-to-cart","resource/php/frontpage/fp-add-to-cart");
	$policy ->addFrontPage("fp-cart","resource/php/frontpage/fp-cart");
	$policy ->addFrontPage("fp-total-cart","resource/php/frontpage/fp-total-cart");
	$policy ->addFrontPage("fp-delete-cart","resource/php/frontpage/fp-delete-cart");
	$policy ->addFrontPage("fp2-add-to-cart","resource/php/frontpage2/fp2-add-to-cart");
	$policy ->addFrontPage("fp2-cart-state","resource/php/frontpage2/fp2-cart-state");
	$policy ->addFrontPage("fp2-delete-cart","resource/php/frontpage2/fp2-delete-cart");
	$policy ->addFrontPage("fp-save-name","resource/php/frontpage/fp-save-name");
	$policy ->addFrontPage("fp-save-order","resource/php/frontpage/fp-save-order");
	$policy ->addFrontPage("fp-clear-cart","resource/php/frontpage/fp-clear-cart");
	$policy ->addFrontPage("fp-do-payment","resource/php/frontpage/fp-do-payment");
	$policy ->addFrontPage("fp-change-language","resource/php/frontpage/fp-change-language");
	$policy ->addFrontPage("fp-register","resource/php/frontpage/fp-register");
	$policy ->addFrontPage("fp-login","resource/php/frontpage/fp-login");
	$policy ->addFrontPage("fp-pickup-delivery","resource/php/frontpage/fp-pickup-delivery");
	$policy ->addFrontPage("fp-pickup-location","resource/php/frontpage/fp-pickup-location");
	$policy ->addFrontPage("fp-choose-payment","resource/php/frontpage/fp-choose-payment");
	
	$policy ->addFrontPage("clover_online","resource/php/clover/clover_online");
	$policy ->addFrontPage("clover_check","snippet/clover_check");

	$policy ->addFrontPage("nb-save-receipt","resource/php/frontpage/nb-save-receipt");
	$policy ->addFrontPage("show-image-item","resource/php/frontpage/show-image-item");
	$policy ->addFrontPage("onboarding","resource/php/frontpage/onboarding");
	$policy ->addFrontPage("cek_domain","resource/php/frontpage/cek_domain");
	$policy ->addFrontPage("cek-subdomain","resource/php/frontpage/cek-subdomain");
	$policy ->addFrontPage("cek-payment","resource/php/frontpage/cek-payment");
	$policy ->addFrontPage("cek-server-time","snippet/cek-server-time");
	$policy ->addFrontPage("check_reload","snippet/check_reload");
	$policy ->addFrontPage("do_front_update","snippet/do_front_update");
	
	

	$policy ->addFrontPage("send_otp","snippet/send_otp");
	
	
	/**kiosk-stripe jumper */
	$policy ->addFrontPage("nb-stripe","resource/php/frontpage/nb-stripe");
	$policy ->addFrontPage("nb-stripe-process","resource/php/frontpage/nb-stripe-process");

	 /**kiosk-machine jumper */
	 $policy->addFrontPage("bill_acceptor_check","resource/php/frontpage/bill_acceptor_check");
	 $policy->addFrontPage("fp-cash","resource/php/frontpage/fp-cash");
	 $policy ->addFrontPage("pwa-update","snippet/pwa-update");
	 $policy ->initialize();
