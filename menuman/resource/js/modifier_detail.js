$(document).ready(function(){
    $("#modifier_detail_list").sortable({
        handle: ".handle",
        stop         : function(event,ui){ 
            modifier_detail.sorting();        
        }
    });
    modifier_detail.sorting = function(){        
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
    }

    modifier_detail.cek_item = function(id){
        var d       = this.getRegulerData();
        d['action'] = "modifier_cek_item";
        d['id']     = id;
        showLoading();
        $.post("",d,function(res){
            getContent(res);
        });
    }
    modifier_detail.postAction = function (id) {
        d = {
          page: "menuman",
          action: "run_update",
        };
    
        $.post("", d, function (res) {
        //   item_edit.backward();
        });
      };

    modifier_detail.disable_all = function(id){
        var d               = this.getRegulerData();
        d['action']         = "modifier_cek_item";
        d['id']             = id;
        d['command']        = "disable_all";
        showLoading();
        $.post("",d,function(res){
            getContent(res);
        });
    }

    modifier_detail.enable_all = function(id){
        var d               = this.getRegulerData();
        d['action']         = "modifier_cek_item";
        d['id']             = id;
        d['command']        = "enable_all";
        showLoading();
        $.post("",d,function(res){
            getContent(res);
        });
    }


    modifier_detail.enable_it = function(id){
        var d               = this.getRegulerData();
        d['action']         = "modifier_cek_item";
        d['id_mod']             = id;
        d['command']        = "enable_it";      
        d['id'] = $("#modifier_cek_item_id").val(); 
        showLoading();
        $.post("",d,function(res){
            getContent(res);
        });
    }

    modifier_detail.disable_it = function(id){
        var d               = this.getRegulerData();
        d['action']         = "modifier_cek_item";
        d['id_mod']             = id;
        d['command']        = "disable_it";
        d['id'] = $("#modifier_cek_item_id").val();
        showLoading();
        $.post("",d,function(res){
            getContent(res);
        });
    }

    modifier_detail.addRegulerData=function(x){
        x['group_id'] = $("#modifier_edit_id").val();
        return x;
    }

    


});