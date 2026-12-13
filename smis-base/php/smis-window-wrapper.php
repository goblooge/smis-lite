<div id="smis_window_wrapper"  >
	<!--<div id='smis_control_top' >
		 <div  style='text-align: right; float:right;'>
			 <a  class='btn btn-success' href='#' onclick='location.reload()' > <i class='icon-white icon-repeat'></i> </a>
			<a  class='btn btn-warning' href='#' onclick='reload_page()'> <i class='icon-white icon-refresh'></i> </a> 
			<a  class='btn btn-primary' href='#' onclick='show_hide_smis_container()' > <i class='fa fa-remove'></i> </a>
		</div> 
		<div  style='text-align: center; float:left; margin-left:20px; margin-top:-5px; text-transform:uppercase;' >
			<font><a class='' href='#' id='breadcrumb'><i class='fa fa-home'></i> Home </a></font>
		</div>
	</div> -->
    <div id='smis_container' class="noSwipe" >
        
        <?php 
            if(getSettings($db,"smis-admin-multitab","0")=="1" && getUserDevice() !="phone"){
                $tabulator = new Tabulator("smis-multitab","multitab");
                if(isset($_COOKIE['smis-index'])){
                    $coo = json_decode($_COOKIE['smis-index'],true);
                    if($coo['page']!=""){
                        ob_start ();
                        if(getSettings($db, "smis-debuggable-mode","0")=="1"){
                            show_error();
                        }
                        $_POST = $coo;
                        require_once(loadPage($_POST));
                        $result = ob_get_clean ();
                        $tabulator ->add("smis_home","Home",$result,Tabulator::$TYPE_HTML,$coo['smis_icon']);
                    }else{
                        $tabulator ->add("smis_home","Home","smis-base/php/smis-index-home.php",Tabulator::$TYPE_INCLUDE,"fa fa-home");
                    }
                }
                $tabulator ->setClosedButtonEnabled(true);
                echo $tabulator ->getHtml();
            }else{  
                if(isset($_COOKIE['smis-index'])){
                    $home = $user->getHome();
                    if($home==""){
                        $home = getSettings($db,"smis-backend-home","");
                    }
                    if($home!="" && file_exists($home."/home.php")){
                        require_once $home."/home.php";
                        return;
                    }

                    $coo = json_decode($_COOKIE['smis-index'],true);
                    if($coo['page']!=""){
                        ob_start ();
                        if(getSettings($db, "smis-debuggable-mode","0")=="1"){
                            show_error();
                        }
                        $_POST = $coo;
                        $_POST['no-cookie-change'] = 1;
                        require_once(loadPage($_POST));
                        $dpage = ob_get_clean ();
                        echo $dpage;
                    }else{
                        require_once 'smis-base/php/smis-index-home.php';
                    }
                }else{
                    require_once 'smis-base/php/smis-index-home.php';
                }

            }
        ?>
        
    </div>
</div>