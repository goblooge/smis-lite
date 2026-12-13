
<div class='header'>
    <div class="cart-back-btn" onclick="frontpage.showCart()">
        <a href="#"><i class='fa fa-arrow-left'></i> Back</a>
    </div>
    <h1> <!-- <img src='menuman/resource/image/logo.svg' />--> CART</h1>
</div>


<div class='cart scroller'>
    <?php 
        global $db;
        $total = 0;
        $count = 0;
        if(!issetSession('cart')){
            echo "<h1 class='no-item-selected'>".getLanguage($db,"No Item Selected")."</h1>";
        }else{
            $cart = getSessionContent('cart','detail');
            $total = getSessionContent('cart','total');
            //echo "<div>";
            foreach($cart as $item){
                $modifier = $item['modifier'];
                $variant = $item['name_variant'];
                $name = array();
                $count += $item['qty']; 
                foreach($modifier as $m){
                    $name[] = $m['name']." (".$m['modqty']." x ".$m['price'].") ";
                }

                echo "<div class='item' >";
                    echo    "<div class='item-identity' onClick='frontpage.loadItemCart(this)' data-id-item='".$item['id']."' data-id-cart='".$item['id_cart']."'>
                               <div class='picture'>
                                    <div class='faded-name'>".$item['name']."</div>
                                   <img src='smis-upload/".$item['photo']."' />
                               </div>
                               <div class='name'>
                                   <h4>".getLanguage($db,$item['name'])."</h4>
                                   <div class='item-modifier' onClick='frontpage.loadItemCart(this)' data-id-item='".$item['id']."' data-id-cart='".$item['id_cart']."' > ".ArrayAdapter::format("only-money",$item['total'])."</div>
                               </div>
                            </div>";
                            /*
                        echo    "<div class='item-identity' onClick='frontpage.loadItemCart(this)' data-id-item='".$item['id']."' data-id-cart='".$item['id_cart']."'>
                            <div class='picture'>
                                <img src='smis-upload/".$item['photo']."' />
                            </div>
                            <div class='name'>
                                <h4>".getLanguage($db,$item['name'])."</h4>
                                <div class='item-modifier' onClick='frontpage.loadItemCart(this)' data-id-item='".$item['id']."' data-id-cart='".$item['id_cart']."' > ".$variant ." - ".ArrayAdapter::format("only-money",$item['total'])."</div>
                            </div>
                         </div>";*/

                    echo    "<div class='item-delete' onClick='frontpage.removeCart(this)' data-id='".$item['id_cart']."' >
                                 <div class='btn-remove'> <i class='fa fa-trash'></i> Delete </div>
                            </div>";
    
                echo "</div>";
            }
            //echo "</div>";


        }
    ?>
</div>
    
<!-- END NAME BOTTOM BUTTON -->
<div class='cart-footer'>
        <div class='total-cart'>
            <div class='title'>
                <h2><?php echo getLanguage($db,"Total Price "); ?> : <?php  echo ArrayAdapter::format("only-money",$total); ?> </h2>
                <h2><?php echo getLanguage($db,"Total Item "); ?> &nbsp;: <?php echo $count.($count>1?" Items":" Item") ?> </h2>
                <div>
                    <div onclick="frontpage.pickup_delivery()" id='pay-mobile' class="half no-cash-only menuman-blue menuman-big menuman-round">
                        <a href="#"> <i class="fa fa-credit-card"></i> Finish</a>
                    </div>
                    <div onclick="frontpage.submit_pide_cash()" id='pay-mobile' class="half cash-only menuman-blue menuman-big menuman-round">
                        <a href="#"> <i class="fa fa-credit-card"></i> Finish</a>
                    </div>
                </div>
            </div>
        </div>
</div>
<div class="resume">
    <div onclick="frontpage.showCart()" class="cart-btn btn-menuman menuman-white menuman-big   menuman-round" > 
            <div class='cart-total'>0</div> 
            <a href="#" > <i class='fa fa-shopping-cart'></i> </a>
    </div>
</div>
