$(document).ready(function(){
    modifier2depth_detail.edit = function(id){        
        var d = this.getRegulerData();
        d['action'] = "modifier2depth_detail_edit";
        d['id'] = id;
        $.post("",d,function(res){
            $("#html-loader").html(res);
        });
    };

    modifier2depth_detail.show_add_form = function(){
        var d = this.getRegulerData();
        d['action'] = "modifier2depth_detail_edit";
        showLoading();
        $.post("",d,function(res){
            $("#html-loader").html(res);
            dismissLoading();
        })
   };

    modifier2depth_detail.sorting = function(){
        var ls = new Array();
        $("#modifier2depth_detail_list tr").each(function(index){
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
            modifier2depth_detail.view();
        });
    };

    $("#modifier2depth_detail_list").sortable({
        handle: ".handle-sub-modifier",
        stop         : function(event,ui){ 
            modifier2depth_detail.sorting();        
        }
    });
});