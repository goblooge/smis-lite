<?php
	global $wpdb;
	require_once "smis-base/class/DBCreator.php";
	require_once "menuman/resource/database/model/mm_category.php";
	require_once "menuman/resource/database/model/mm_printer.php";
	require_once "menuman/resource/database/model/mm_item.php";
	require_once "menuman/resource/database/model/mm_modifier.php";
	require_once "menuman/resource/database/model/mm_modifier_group.php";
	require_once "menuman/resource/database/model/mm_order.php";
	require_once "menuman/resource/database/model/mm_status.php";
	require_once "menuman/resource/database/model/mm_order_detail.php";
	require_once "menuman/resource/database/model/mm_customer.php";
	require_once "menuman/resource/database/model/mm_pickup.php";
	require_once "menuman/resource/database/model/mm_owner.php";
	require_once "menuman/resource/database/model/mm_variant.php";
	require_once "menuman/resource/database/model/mm_variant_modifier.php";
	require_once "menuman/resource/database/model/mm_stripe_payment.php";
	require_once "menuman/resource/database/model/custom_mytable.php";
	require_once "menuman/resource/database/model/mm_device.php";
	require_once "menuman/resource/database/model/mm_milleage.php";
	require_once "menuman/resource/database/model/mm_employee.php";
	require_once "menuman/resource/database/model/mm_postcode.php";
	require_once "menuman/resource/database/model/mm_phone_order.php";
	require_once "menuman/resource/database/model/mm_android.php";
	require_once "menuman/resource/database/model/boba_clover.php";
	require_once "menuman/resource/database/model/boba_clover_request.php";
	require_once "menuman/resource/database/model/mm_desk.php";
	
	
	require_once "menuman/resource/database/view/mm_vvariant_modifier.php";
	require_once "menuman/resource/database/data/patron.php";
	require_once "menuman/resource/database/data/direct.php";
	
?>
