$(document).ready(function(){
    o_modifier2depth_detail.edit = function(id){        
        var d = this.getRegulerData();
        d['action'] = "o_modifier2depth_detail_edit";
        d['id'] = id;
        $.post("",d,function(res){
            $("#html-loader").html(res);
        });
    };

    o_modifier2depth_detail.show_add_form = function(){
        var d = this.getRegulerData();
        d['action'] = "o_modifier2depth_detail_edit";
        showLoading();
        $.post("",d,function(res){
            $("#html-loader").html(res);
            dismissLoading();
        })
   };

    o_modifier2depth_detail.sorting = function(){
        var ls = new Array();
        $("#o_modifier2depth_detail_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = this.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        $.post("",d,function(res){
            var json = getContent(res);
            o_modifier2depth_detail.view();
        });
    };

    $("#o_modifier2depth_detail_list").sortable({
        handle: ".handle-sub-modifier",
        stop         : function(event,ui){ 
            o_modifier2depth_detail.sorting();        
        }
    });
});