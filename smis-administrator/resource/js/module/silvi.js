var silvi;
$(document).ready(function(){
    silvi = new TableAction("silvi","smis-administrator","silvi",new Array("var_name","var_value"));
    silvi.setWSSEnable(true);
    //silvi.search_element = function(){
    //    var s_name = silvi.get("search_name");
    //    var tr = $("#silvi_list").children();
    //    $(tr).each(function(){
    //        var child = $(this).children();
    //        var ch_name = child[1];
    //        var name = $(ch_name).html();   
    //        $(this).removeClass("hide");         
    //        if(!name.includes(s_name) && s_name!=name ){                
    //            $(this).addClass("hide");
    //        }
    //    });
    //};

    

    silvi.afterview = function(ec){
        var tr = $("#silvi_list").children();
        $(tr).on("click",function(e){
            var child = $(this).children();
            var ch_name = child[1];
            var name = $(ch_name).html();   
            var ch_data = child[2];
            var data = $(ch_data).html(); 
            silvi.set("var_name",name);
            silvi.set("var_value",data);
            silvi.show_form();
        });
    };

    silvi.view();
    
});