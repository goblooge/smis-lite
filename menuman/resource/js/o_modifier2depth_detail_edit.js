

var o_modifier2depth_detail_edit;
$(document).ready(function(){
	$('[data-toggle="popover"]').popover({trigger: 'hover','placement': 'top'});
	var column=new Array("id","group_name","description","is_multiple","order_number","is_quantity","id_child","subdomain");
	o_modifier2depth_detail_edit = new TableAction("o_modifier2depth_detail_edit","menuman","o_modifier2depth_detail_edit",column);
    o_modifier2depth_detail_edit.kembali = function(){
        var d = {
            page:"menuman",
            action:"o_modifier2depth_detail",
            prototype_name:"",
            prototype_slug:"",
            prototype_implement:"",
            parent_id:o_modifier2depth_detail_edit.get("id_child"),
            merchant_subdomain:$("#merchant_subdomain").val()
        };
        $.post("",d,function(res){
            $("#html-loader").html(res);
        });
    };
    o_modifier2depth_detail_edit.view = function(){};
    


    o_modifier2depth_detail_edit.save=function (){
        if(!this.cekSave()){
            return;
        }
        this.beforesave();
        var self	= this;
        var a		= this.getSaveData();
        showLoading();
        $.ajax({url:"index.php",data:a,type:'post',success:function(res){
            var json = getContent(res);
            if(json==null) {
                return;		
            }else if(json.success=="1"){
                self.clear();
                o_modifier2depth_detail_edit.kembali();
            }
            dismissLoading();
        }});
        return this;
    };

    o_modifier2depth_detail_edit.sorting = function(){        
        var ls = new Array();
        $("#o_modifier2depth_detail_detail_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_modifier2depth_detail_detail.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            o_modifier2depth_detail_detail.view();
            //dismissLoading();
        });
    };

    $("#o_modifier2depth_detail_detail_list").sortable({
        handle: ".handle-modifier-detail",
        stop         : function(event,ui){ 
            o_modifier2depth_detail_edit.sorting();        
        }
    });



});