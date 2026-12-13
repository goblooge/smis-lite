<?php 

global $NAVIGATOR;
$user		= new User();
$user		->loadUser(getSession('userid'));
$mode		= $user->getSettingsNavigatorMode();
$notif		= $user->getNotification();
$NAVIGATOR 	->setUser($user->getCapability(), $user->getMenu(),$user);
$NAVIGATOR 	->setNavigatorMode($mode);
$NAVIGATOR 	->setNotification($notif);
echo $NAVIGATOR->getHtml();


?>
<div id='smis-menu' class='usermenu smis_sidebar'>
    <div>
        <a title="" id="menuman__pending_order" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="pending_order">
            <i class="fa fa-book"></i> Pending Order
        </a>
    </div>
    <div>
        <a title="" id="menuman__order" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="order">
            <i class="fa fa-book"></i> Order
        </a>
    </div>
    <div>
        <a title="" id="menuman__order_progress" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="order_progress">
            <i class="fa fa-tasks"></i> Order Progress
        </a>
    </div>
    <div>
        <a title="" id="menuman__status" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="status">
            <i class="fa fa-flag"></i> Master Status
        </a>
    </div>
    <!--
    <div>
        <a title="" id="menuman__category" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="category">
            <i class="fa fa-list-alt"></i> Category
        </a>
    </div>
    <div>
        <a title="" id="menuman__modifier" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="modifier">
            <i class="fa fa-utensils"></i> Modifier
        </a>
    </div>
    <div>
        <a title="" id="menuman__modifier2" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="modifier2">
            <i class="fa fa-utensils"></i> Modifier 2 Depth
        </a>
    </div>-->
    <div>
        <a title="" id="menuman__item" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="item">
            <i class="fa fa-list"></i> Item
        </a>
    </div>
    <div>
        <a title="" id="menuman__summary" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="summary">
            <i class="fa fa-chart-bar"></i> Summary
        </a>
    </div>
    <div>
        <a title="" id="menuman__desk" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="desk">
            <i class="fa fa-qrcode"></i> Desk
        </a>
    </div>
    <div>
        <a title="" id="menuman__onboard" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="onboard">
            <i class="fa fa-terminal"></i> Connect Stripe
        </a>
    </div>
    <div>
        <a title="" id="menuman__f_setting" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="f_setting">
            <i class="fa fa-cogs"></i> Setting's 
        </a>
    </div>
    <div>
        <a title="" id="menuman__printer" href="javascript:;" target="" class="smis_action" page="menuman" prototype_name="" prototype_slug="" prototype_implement="" action="printer">
            <i class="fa fa-print"></i> Printer's 
        </a>
    </div>
</div>
