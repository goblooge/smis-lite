var cur_id = 0;
$(document).ready(function(){
    $("#modifier_list").sortable({
        handle: ".handle",
        stop         : function(event,ui){ 
            modifier.sorting();        
        }
    });

    modifier.sorting = function(){        
        var ls = new Array();
        $("#modifier_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = modifier.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
            modifier.view();
            //dismissLoading();
        });
    }

    modifier.edit = function(id){        
        var d = this.getRegulerData();
        d['action'] = "modifier_edit";
        d['id'] = id;
        LoadSmisPage(d);
    }
    modifier.postAction = function (id) {
        d = {
          page: "menuman",
          action: "run_update",
        };
    
        $.post("", d, function (res) {
        //   item_edit.backward();
        });
      };
    modifier.show_add_form = function(){
        var d = this.getRegulerData();
        d['action'] = "modifier_edit";
        d['id'] = "";
        LoadSmisPage(d);
   };

    modifier.addRegulerData = function(x){
        x['s_subdomain'] =  $("#modifier_s_subdomain").val();
        return x;
    };

    $("#modifier_s_subdomain").on("change",function(){
        modifier.view();
    });

    modifier.include_item = function(id_mod){
        var d = this.getRegulerData();
        d['command'] = "modifier_include";
        d['subdomain'] = modifier.get("s_subdomain");
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            modifier.view();
            dismissLoading();
        });
    }

    modifier.exclude_item=function(id_mod){
        var d = this.getRegulerData();
        d['command'] = "modifier_exclude";
        d['subdomain'] = modifier.get("s_subdomain");
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            modifier.view();
            dismissLoading();
        });
    }

    modifier.include_item_domain = function(id_mod,subdomain){
        var d = this.getRegulerData();
        d['command'] = "modifier_include";
        d['subdomain'] = subdomain;
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            modifier_owner.view();
            dismissLoading();
        });
    }

    modifier.exclude_item_domain=function(id_mod,subdomain){
        var d = this.getRegulerData();
        d['command'] = "modifier_exclude";
        d['subdomain'] = subdomain;
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            modifier_owner.view();
            dismissLoading();
        });
    }

    modifier.view();
    periodicReload(0);
    
});

function include_item(id_mod){
    modifier.include_item(id_mod);
}

function exclude_item(id_mod){
    modifier.exclude_item(id_mod);    
}

function include_item_domain(id_mod,domain){
    modifier.include_item_domain(id_mod,domain);
}

function exclude_item_domain(id_mod,domain){
    modifier.exclude_item_domain(id_mod,domain);    
}