$(document).ready(function(){
    o_modifier2depth.detail = function(id){
        var a = this.getRegulerData();
        a['action'] = "o_modifier2depth_detail";
        a['parent_id'] = id;
        showLoading();
        $.post("",a,function(res){
            $("#html-loader").html(res);
            dismissLoading();
        });
    };

    $("#o_modifier2depth_list").sortable({
        handle: ".handle-modifier",
        stop         : function(event,ui){ 
            o_modifier2depth.sorting();        
        }
    });

    o_modifier2depth.sorting = function(){
        var ls = new Array();
        $("#o_modifier2depth_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_modifier2depth.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        $.post("",d,function(res){
            var json = getContent(res);
            o_modifier2depth.view();
        });
    }
    
});