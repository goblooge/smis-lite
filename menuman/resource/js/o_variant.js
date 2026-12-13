$(document).ready(function(){
    o_variant.detail = function(id){
        var a = this.getRegulerData();
        a['action'] = "variant_modifier";
        a['id_item'] = o_variant.get("id_item");
        a['id_variant'] = id;
        showLoading();
        $.post("",a,function(res){
            $("#price-modifier-loader").html(res);
            dismissLoading();
        });
    };

    $("#variant_list").sortable({
        handle: ".handle-variant",
        stop         : function(event,ui){ 
            o_variant.sorting();        
        }
    });

    o_variant.sorting = function(){        
        var ls = new Array();
        $("#variant_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_variant.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            o_variant.view();
            //dismissLoading();
        });
    }
});