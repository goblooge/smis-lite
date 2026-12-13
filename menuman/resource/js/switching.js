function sidebar(is_switch=true){
    if(is_switch){
        if(!$("#smis-menu").hasClass("menu-hide") ){
            $("#smis-menu").addClass('menu-hide');
            $(".navbar-login").show();
        }else{
            $("#smis-menu").removeClass('menu-hide');
            $(".navbar-login").hide();
        }    
    }else{
        if($("#smis-menu").hasClass("menu-hide") ){
            $("#smis-menu").removeClass('menu-hide');
        }    
    }
}


$(document).ready(function(){
    if($("#smis-menu").hasClass("menu-hide") ){
        sidebar();
    }
});

function on_no_connectivity(){
    periodicReload(0);
    $("#no-connectivity").show();
}

function on_online(){
    reload_page();
}

function on_offline(){
    on_no_connectivity();
}