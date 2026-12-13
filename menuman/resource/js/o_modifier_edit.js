

var o_modifier_edit;
$(document).ready(function(){
	$('[data-toggle="popover"]').popover({trigger: 'hover','placement': 'top'});
	var column=new Array("id","group_name","description","is_multiple","order_number","is_quantity","subdomain");
	o_modifier_edit = new TableAction("o_modifier_edit","menuman","o_modifier_edit",column);
    o_modifier_edit.addRegulerData = function(x){
        x['merchant_subdomain'] = $("#merchant_subdomain").val();
        return x;
    }
    o_modifier_edit.kembali = function(){
        LoadSmisPage({
            page:"menuman",
            action:"o_modifier",
            prototype_name:"",
            prototype_slug:"",
            prototype_implement:"",
            merchant_subdomain:$("#merchant_subdomain").val()
        },true,"#o_modifier");
    };
    o_modifier_edit.view = function(){};
    


    o_modifier_edit.save=function (){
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
                o_modifier_edit.kembali();
            }
            dismissLoading();
        }});
        return this;
    };

    o_modifier_edit.sorting = function(){        
        var ls = new Array();
        $("#o_modifier_detail_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_modifier_detail.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            o_modifier_detail.view();
            //dismissLoading();
        });
    };

   



});