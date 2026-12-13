
$(document).ready(function(){	
    shortcut.add("Ctrl+Shift+H", function() {
        sidebar();
    });

    shortcut.add("Ctrl+Shift+M", function() {
        $("#search_menu_box").focus();
    });

    shortcut.add("Ctrl+Shift+P", function() {
        if($("div#non_printing_area").is(':visible')){
            $("div#non_printing_area").hide();
            $("div#printing_area").show();
        }else{
            $("div#non_printing_area").show();
            $("div#printing_area").hide();			
        }
    });

    
    shortcut.add("Ctrl+Shift+F", function() {
        frontpage_switch();
    });

    shortcut.add("Ctrl+Shift+Z", function() {
        dismissLoading();
    });

    shortcut.add("Ctrl+Shift+L", function() {
        log_area_switch();
    });

    shortcut.add("Ctrl+Shift+B", function() {
        navigate();
    });

    $("#float-menu").trigger("click");
});


function frontpage_switch(){
    if($("div#frontpage").is(':visible')){
        $("div#frontpage").hide("slow");
    }else{
        $("div#frontpage").show("fast");			
    }
};

function log_area_switch(){
    if($("div#log_area").is(':visible')){
        $("div#log_area").hide();
        $("div#non_printing_area").show();
    }else{
        $("div#log_area").show();
        $("div#non_printing_area").hide();			
    }
};

function clear_log_pad(){
    $("#error_pad").html("");
    $("#log_pad").html("");    
}

function navigate(is_switch=true){
    if(is_switch){
        if($("div#navigator").is(':visible')){
            //$.cookie("navigator", "1");
            $("div#navigator").hide("slow");
            $(".i_container").css("top","0px");
        }else{
            //$.cookie("navigator", "0");
            $("div#navigator").show("fast");			
            $(".i_container").css("top","40px");
        }
    }else{
        if($("div#navigator").is(':visible')){
            //$.cookie("navigator", "1");
            $("div#navigator").hide("slow");
            $(".i_container").css("top","0px");
        } 
    }
    
}

function sidebar(is_switch=true){
    if(is_switch){
        if(!$("#smis-menu").hasClass("menu-hide") ){
            //$.cookie("sidebar", "1");
            $("#smis-menu").addClass('menu-hide');
            //$("#float-menu").show();
        }else{
            //$.cookie("sidebar", "0");
            $("#smis-menu").removeClass('menu-hide');
            //$("#float-menu").hide();
        }    
    }else{
        if($("#smis-menu").hasClass("menu-hide") ){
            $("#smis-menu").removeClass('menu-hide');
           // $("#float-menu").show();
        }    
    }
}
