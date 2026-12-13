<div class='header'>
    <h1><!-- <img src='menuman/resource/image/logo.svg' /> --> CART</h1>
</div>

<?php 
    global $db;
    $dbtable = new DBTable($db,"mm_pickup");
    $dbtable->setShowAll(true);
    $dbtable->setFetchMethode(DBTable::$ARRAY_FETCH);
    $data = $dbtable->view();
    $list = $data['data'];
?>

<div class='pickup-location-list'>
    <?php 
       foreach($list as $item){
           echo "<div class='item' >";
               echo    "<div class='item-identity' onClick='frontpage.select_pickup(this)' data-id='".$item['id']."'  data-name='".$item['name']."' >
                          <div class='picture'>
                              <img src='smis-upload/".$item['picture']."' />
                          </div>
                          <div class='name'>
                              <h3>".$item['name']."</h3>
                              <h4> <i class='fa fa-phone'></i> &nbsp;".$item['phone']."</h4>
                              <h4> <i class='fa fa-map-pin'></i> &nbsp;&nbsp;&nbsp;".$item['address']."</h4>
                              
                          </div>
                       </div>";
           echo "</div>";
       }
    ?>
</div>

<div class='pickup-location-footer'>
        <div onclick="frontpage.back_from_pickup_location()" class="btn-menuman menuman-white menuman-big  menuman-round"> <a href="#" >Back</a> </div>
</div>