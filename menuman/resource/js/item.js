$(document).ready(function(){

    $("#item_list").sortable({
        handle: ".btn-handle",
        stop         : function(event,ui){ 
            item.sorting();        
        }
    });


    item.postAction=function(id){
        d = {
            page:"menuman",
            action:"run_update",
        }

        $.post("",d,function(res){
            //do nothing
        });
    }
    item.setContinuesView(true);
    item.addViewData = function(d){
        d['subdomain'] = $("#s_subdomain").val();
        if(d['subdomain']!="" && d['subdomain']!=null){
            try{
                var cat = $("#s_subdomain option:selected").data("category").split(",");
                var mod = $("#s_subdomain option:selected").data("modifier").split(",");
                $("#s_category option, #item_category_id option").each(function(){
                    var dt = $(this).attr("value");
                    if(cat.includes(dt) || dt==null || dt=="" ){
                        $(this).show();
                    }else{
                        $(this).hide();
                    }
                });      
            }catch(e){
                console.log(e);
            }
        }

        try{
            $(".fcontainer_item_modifier .multi-checkbox-div .div-check input").each(function(){
                var dt = $(this).data("value")+"";            
                if(mod.includes(dt) || dt==null || dt=="" ){
                    $(this).parent().show();
                }else{
                    $(this).parent().hide();
                }
            });    
        }catch(e){
            console.log(e);
        }
        d['category'] = $("#s_category").val();
        return d;
    }

    item.handle = function(){

    }

    item.editing = function(id){
        var d = {id:id};
        item.loadPage("menuman","item_edit",d);
    }


    item.available = function(id){
        let d = this.getRegulerData();
        d['id'] =  id;
        d['command'] =  "save";
        d['out_of_stock'] =  "0";
        showLoading();
        $.post("",d,function(r){
            var json = getContent(r);
            item.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    }

    item.cloning = function(id){
        item.clone_mode = true;
        $("#item_save").html('<i class="fa fa-copy"> </i> Clone');
        item.edit(id);
    }

    item.clone_mode = false;
    item.show_add_form = function(){
        item.clone_mode = false;
        $("#item_save").html('<i class="fa fa-save"> </i> Save');
        TableAction.prototype.show_add_form.call(this);
        var dl = $("#s_subdomain").val();
        if(dl!=null && typeof(dl)!='undefined' && dl!="" ){
            item.set("subdomain",$("#s_subdomain").val());
        }
    }



    item.out_of_stock = function(id){
        let d = this.getRegulerData();
        d['id'] =  id;
        d['command'] =  "save";
        d['out_of_stock'] =  "1";
        showLoading();
        $.post("",d,function(r){
            var json = getContent(r);
            item.view();
            dismissLoading();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
        });
    }
    item.addSaveData = function(x){
        x['clone'] = item.clone_mode?1:0;
        return x;
    }

    item.sorting = function(){        
        var ls = new Array();
        $("#item_list .product_span").each(function(index){
            console.log('index ==== ',index);
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = item.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        console.log("list ------ ",ls);
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);

            item.view();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
            //dismissLoading();
        });
    }


    item.paginate=function(e){
        this.view(true,e);
        return this;
    };
    

    item.view=function(noloading=false,element=null){	
        var self		= this;
        var view_data	= this.getViewData();
        if(element!=null){
            var newnuber=Number($("#"+self.prefix+"_number").val())+1;
            //alert(newnuber);
            view_data['number']=newnuber;    
        }

        if(view_data==null){
            showWarning("Error",this.view_data_null_message);
            return;
        }
        if(!noloading){
            showLoading();
        }
        $.post('',view_data,function(res){
            var json=getContent(res);
            if(json==null) {
                
            }else{
                if(self.continues_view){
                    var current_number = Number($("#"+self.prefix+"_number").val());
                    var new_number = Number(json.number);
                    if(new_number>current_number || current_number==0){   
                        $("#"+self.prefix+"_list").html(json.list);
                        $("#"+self.prefix+"_pagination").html(json.pagination);	
                        $("#"+self.prefix+"_number").val(json.number);
                    }
                }else{
                    $("#"+self.prefix+"_list").html(json.list);
                    $("#"+self.prefix+"_pagination").html(json.pagination);	
                    $("#"+self.prefix+"_number").val(json.number);
                }
                
                
                self.initPopover();
            }
            self.afterview(json);
            if(!noloading){
                dismissLoading();
            }
        });
        return this;
    };

    item.view();
    periodicReload(0);

    // $("#smis_container").scroll(function() {

    //     var elem = $("#smis_container");
    //     var maxScrollTop = elem[0].scrollHeight - elem.outerHeight();

    //     if($("#smis_container").scrollTop() >= maxScrollTop-150) {
    //         //console.log("VERY BOTTOM : "+$("#smis_container").scrollTop()+" >> "+$("#smis_window_wrapper").height()+" -- "+maxScrollTop);
    //         //item.view();
    //         $("#load-more-btn").trigger("click");
    //     }
    //     //console.log($("#smis_container").scrollTop()+" >> "+$("#smis_container").height()+" -- "+$(document).height());
    //  });
});

function myview(){
    $("#"+item.prefix+"_list").html("");
    $("#"+item.prefix+"_number").val(0);
    item.view();
}

