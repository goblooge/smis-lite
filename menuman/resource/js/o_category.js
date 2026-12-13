
$(document).ready(function(){
    $("#o_category_list").sortable({
        handle: ".handle",
        stop         : function(event,ui){ 
            o_category.sorting();        
        }
    });

    o_category.sorting = function(){        
        var ls = new Array();
        $("#o_category_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_category.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            o_category.view();
            //dismissLoading();
        });
    }
   
});