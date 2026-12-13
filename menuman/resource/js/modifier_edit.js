

var modifier_edit;
$(document).ready(function(){
	$('[data-toggle="popover"]').popover({trigger: 'hover','placement': 'top'});
	var column=new Array("id","group_name","description","is_multiple","order_number","is_quantity","number_of_modifier","subdomain","mod_voice","web_mod_voice");
	modifier_edit = new TableAction("modifier_edit","menuman","modifier_edit",column);
    modifier_edit.kembali = function(){
        LoadSmisPage({
            page:"menuman",
            action:"modifier",
            prototype_name:"",
            prototype_slug:"",
            prototype_implement:""
        });
    };
    modifier_edit.view = function(){};
    


    modifier_edit.save=function (){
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
                modifier_edit.kembali();
                d = {
                    page: "menuman",
                    action: "run_update",
                  };
        
                  $.post("", d, function (res) {
                    
                  });   
            }
            dismissLoading();
        }});
        return this;
    };

    modifier_edit.sorting = function(){        
        var ls = new Array();
        $("#modifier_detail_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = modifier_detail.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            modifier_detail.view();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
            //dismissLoading();
        });
    };

    modifier_edit.postAction = function (id) {
        d = {
          page: "menuman",
          action: "run_update",
        };
    
        $.post("", d, function (res) {
          item_edit.backward();
        });
      };



});