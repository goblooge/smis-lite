var cur_id = 0;
$(document).ready(function(){
    category.addRegulerData = function(x){
        x['s_subdomain'] =  $("#category_s_subdomain").val();
        return x;
    };
    $("#category_list").sortable({
        handle: ".handle",
        stop         : function(event,ui){ 
            category.sorting();        
        }
    });

    category.all_item=function(id){
        var data=this.getRegulerData();
        data['command']='all_item';
        data['id']=id;
        showLoading();
        $.post("",data,function(res){
            dismissLoading();
            showFullWarning("All Item in Category",res,"half_model");
            setTimeout(function(){
                try{
                    category_item.view();
                }catch(e){

                }
            },1000);
        });
        return this;
    };

    

    category.sorting = function(){        
        var ls = new Array();
        $("#category_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = category.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            category.view();
            d = {
                page: "menuman",
                action: "run_update",
            };
            
            $.post("", d, function (res) {
                
            });
            //dismissLoading();
        });
    }

    category.show_add_form = function(){
        TableAction.prototype.show_add_form.call(this);
        var dl = category.get("s_subdomain");
        if(dl!=null && typeof(dl)!='undefined' && dl!="" ){
            category.set("subdomain",category.get("s_subdomain"));
        }
    }
    
    $("#category_s_subdomain").on("change",function(){
        category.view();
    });

    category.include_item = function(id_mod){
        var d = this.getRegulerData();
        d['command'] = "category_include";
        d['subdomain'] = category.get("s_subdomain");
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            category.view();
            dismissLoading();
        });
    }

    category.exclude_item=function(id_mod){
        var d = this.getRegulerData();
        d['command'] = "category_exclude";
        d['subdomain'] = category.get("s_subdomain");
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            category.view();
            dismissLoading();
        });
    }

    category.include_item_domain = function(id_mod,subdomain){
        var d = this.getRegulerData();
        d['command'] = "category_include";
        d['subdomain'] = subdomain;
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            category_owner.view();
            dismissLoading();
        });
    }

    category.exclude_item_domain=function(id_mod,subdomain){
        var d = this.getRegulerData();
        d['command'] = "category_exclude";
        d['subdomain'] = subdomain;
        d['id'] = id_mod;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            category_owner.view();
            dismissLoading();
        });
    }

    category.move_to = function(id){
        var d = this.getRegulerData();
        d['command'] = "category_moveto";
        d['subdomain'] = category.get("s_subdomain");
        d['id'] = id;
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            dismissLoading();
        });
    }

    category.move_it = function(){
        var d = this.getRegulerData();
        d['mt_id'] = category.get("mt_id");
        d['mt_name'] = category.get("mt_name");
        d['mt_subdomain'] = category.get("mt_subdomain");
        d['mt_all'] = category.get("mt_all");
        d['mt_target'] = category.get("mt_target");
        if(d['mt_target']==""){
            smis_alert("Wanring","Cannot Move to Empty target","alert-error");
            return;
        }
        d['command'] = "category_moveit";
        hideWarning();
        showLoading();
        $.post("",d,function(res){
            var j = getContent(res);
            category.view();
            dismissLoading();
        });
    }
    category.postAction = function (id) {
        d = {
            page: "menuman",
            action: "run_update",
          };

          $.post("", d, function (res) {
            
          });
        category.hide_add_form();
    }
    category.view();
    periodicReload(0);

});

function include_item_cat(id_mod){
    category.include_item(id_mod);
}

function exclude_item_cat(id_mod){
    category.exclude_item(id_mod);    
}

function include_item_domain_cat(id_mod,domain){
    category.include_item_domain(id_mod,domain);
}

function exclude_item_domain_cat(id_mod,domain){
    category.exclude_item_domain(id_mod,domain);    
}