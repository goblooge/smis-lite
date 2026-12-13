var cur_id = 0;
$(document).ready(function(){
    printer.addRegulerData = function(x){
        x['s_subdomain'] =  $("#printer_s_subdomain").val();
        return x;
    };
    // $("#printer_list").sortable({
    //     handle: ".handle",
    //     stop         : function(event,ui){ 
    //         printer.sorting();        
    //     }
    // });

    // printer.all_item=function(id){
    //     var data=this.getRegulerData();
    //     data['command']='all_item';
    //     data['id']=id;
    //     showLoading();
    //     $.post("",data,function(res){
    //         dismissLoading();
    //         showFullWarning("All Item in Printer",res,"half_model");
    //         setTimeout(function(){
    //             try{
    //                 printer_item.view();
    //             }catch(e){

    //             }
    //         },1000);
    //     });
    //     return this;
    // };

    

    // printer.sorting = function(){        
    //     var ls = new Array();
    //     $("#printer_list tr").each(function(index){
    //         ls.push({
    //             id : $(this).data("id"),
    //             order_number : index
    //         });
    //     });
    //     var d = printer.getRegulerData();
    //     d['command'] = "sorting";
    //     d['list']   = ls;
    //     //showLoading();
    //     $.post("",d,function(res){
    //         var json = getContent(res);
    //         printer.view();
    //         //dismissLoading();
    //     });
    // }
    printer.select_all = function(){
        $(".printer_category_used .multi-checkbox-div .div-check input").each(
            function () {
              var valx = $(this).data("value") + "";            
               
                $(this).prop("checked", true);
                $("#printer_category_used option[value='" + valx + "']").prop(
                  "selected",
                  true
                );
             
            }
          );
    }
    printer.show_add_form = function(){
        TableAction.prototype.show_add_form.call(this);
        var dl = printer.get("s_subdomain");
        if(dl!=null && typeof(dl)!='undefined' && dl!="" ){
            printer.set("subdomain",printer.get("s_subdomain"));
        }
    }
    
    $("#printer_s_subdomain").on("change",function(){
        printer.view();
    });

    // printer.include_item = function(id_mod){
    //     var d = this.getRegulerData();
    //     d['command'] = "printer_include";
    //     d['subdomain'] = printer.get("s_subdomain");
    //     d['id'] = id_mod;
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         printer.view();
    //         dismissLoading();
    //     });
    // }

    // printer.exclude_item=function(id_mod){
    //     var d = this.getRegulerData();
    //     d['command'] = "printer_exclude";
    //     d['subdomain'] = printer.get("s_subdomain");
    //     d['id'] = id_mod;
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         printer.view();
    //         dismissLoading();
    //     });
    // }

    // printer.include_item_domain = function(id_mod,subdomain){
    //     var d = this.getRegulerData();
    //     d['command'] = "printer_include";
    //     d['subdomain'] = subdomain;
    //     d['id'] = id_mod;
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         printer_owner.view();
    //         dismissLoading();
    //     });
    // }

    // printer.exclude_item_domain=function(id_mod,subdomain){
    //     var d = this.getRegulerData();
    //     d['command'] = "printer_exclude";
    //     d['subdomain'] = subdomain;
    //     d['id'] = id_mod;
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         printer_owner.view();
    //         dismissLoading();
    //     });
    // }

    // printer.move_to = function(id){
    //     var d = this.getRegulerData();
    //     d['command'] = "printer_moveto";
    //     d['subdomain'] = printer.get("s_subdomain");
    //     d['id'] = id;
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         dismissLoading();
    //     });
    // }

    // printer.move_it = function(){
    //     var d = this.getRegulerData();
    //     d['mt_id'] = printer.get("mt_id");
    //     d['mt_name'] = printer.get("mt_name");
    //     d['mt_subdomain'] = printer.get("mt_subdomain");
    //     d['mt_all'] = printer.get("mt_all");
    //     d['mt_target'] = printer.get("mt_target");
    //     if(d['mt_target']==""){
    //         smis_alert("Wanring","Cannot Move to Empty target","alert-error");
    //         return;
    //     }
    //     d['command'] = "printer_moveit";
    //     hideWarning();
    //     showLoading();
    //     $.post("",d,function(res){
    //         var j = getContent(res);
    //         printer.view();
    //         dismissLoading();
    //     });
    // }
    printer.postAction = function (id) {
        console.log("data post from printer =========================================");
        printer.hide_add_form();
    }
    printer.view();
    periodicReload(0);

});

// function include_item_cat(id_mod){
//     printer.include_item(id_mod);
// }

// function exclude_item_cat(id_mod){
//     printer.exclude_item(id_mod);    
// }

// function include_item_domain_cat(id_mod,domain){
//     printer.include_item_domain(id_mod,domain);
// }

// function exclude_item_domain_cat(id_mod,domain){
//     printer.exclude_item_domain(id_mod,domain);    
// }