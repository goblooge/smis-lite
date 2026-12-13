<?php
global $db;
global $user;
require_once "smis-base/class/Policy.php";
$policy = new Policy("kiosk-machine", $user);
$policy->setDefaultPolicy(Policy::$DEFAULT_POLICY_RESTRICT);
$policy->addPolicy("dashboard_kiosk_machine", "dashboard", Policy::$DEFAULT_COOKIE_CHANGE, "module/dashboard_kiosk_machine")
        ->addFrontPage("dashboard_kiosk_machine", "module/dashboard_kiosk_machine")
        ->addPolicy("machine_test", "machine_test", Policy::$DEFAULT_COOKIE_CHANGE, "module/machine_test")
        ->addPolicy("machine", "machine", Policy::$DEFAULT_COOKIE_KEEP, "module/machine")
        ->addPolicy("show_qrcode", "machine", Policy::$DEFAULT_COOKIE_KEEP, "snippet/show_qrcode")
        ->addPolicy("generate_token", "machine", Policy::$DEFAULT_COOKIE_KEEP, "snippet/generate_token")
        ->addPolicy("kiosk_log", "machine", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/machine/kiosk_log")
        ->addPolicy("kiosk_command", "machine", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/machine/kiosk_command")
        ->addPolicy("kiosk_box", "machine", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/machine/kiosk_box")
        ->addPolicy("gourl", "machine", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/machine/gourl")

        ->addPolicy("owner", "owner", Policy::$DEFAULT_COOKIE_CHANGE, "module/owner")
        ->addPolicy("add_command", "owner", Policy::$DEFAULT_COOKIE_KEEP, "snippet/add_command")
        ->addPolicy("refill_payment", "owner", Policy::$DEFAULT_COOKIE_KEEP, "snippet/refill_payment")
        ->addPolicy("clear_cashbox", "owner", Policy::$DEFAULT_COOKIE_KEEP, "snippet/clear_cashbox")

        ->addPolicy("kiosk_money", "kiosk_money", Policy::$DEFAULT_COOKIE_CHANGE, "module/kiosk_money")
        ->addPolicy("money_log", "kiosk_money", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/kiosk_money/money_log")
        ->addPolicy("money_cashbox", "money_cashbox", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/kiosk_money/money_cashbox")
        ->addPolicy("money_accept", "kiosk_money", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/kiosk_money/money_accept")
        ->addPolicy("money_customer", "kiosk_money", Policy::$DEFAULT_COOKIE_KEEP, "resource/php/kiosk_money/money_customer")
        ->addPolicy("settings", "settings", Policy::$DEFAULT_COOKIE_KEEP, "module/settings")

        ->addPolicy("kiosk_money", "kiosk_money", Policy::$DEFAULT_COOKIE_CHANGE, "module/kiosk_money")

        ->addPolicy("keymaker", "keymaker", Policy::$DEFAULT_COOKIE_KEEP, "module/keymaker");
$policy->initialize();
