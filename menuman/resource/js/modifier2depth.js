$(document).ready(function(){
    modifier2depth.detail = function(id){
        var a = this.getRegulerData();
        a['action'] = "modifier2depth_detail";
        a['parent_id'] = id;
        showLoading();
        $.post("",a,function(res){
            $("#html-loader").html(res);
            dismissLoading();
        });
    };

    $("#modifier2depth_list").sortable({
        handle: ".handle-modifier",
        stop         : function(event,ui){ 
            modifier2depth.sorting();        
        }
    });

    modifier2depth.sorting = function(){
        var ls = new Array();
        $("#modifier2depth_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = modifier2depth.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        $.post("",d,function(res){
            var json = getContent(res);
            modifier2depth.view();
        });
    }
    
});