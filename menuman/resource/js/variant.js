$(document).ready(function(){
    variant.detail = function(id){
        var a = this.getRegulerData();
        a['action'] = "variant_modifier";
        a['id_item'] = variant.get("id_item");
        a['id_variant'] = id;
        showLoading();
        $.post("",a,function(res){
            $("#price-modifier-loader").html(res);
            dismissLoading();
        });
    };

    $("#variant_list").sortable({
        handle: ".handle-variant",
        stop         : function(event,ui){ 
            variant.sorting();        
        }
    });

    variant.postAction =function(id){
        variant.detail(id);
        d = {
            page: "menuman",
            action: "run_update",
          };

          $.post("", d, function (res) {
            
          });
    }

    variant.sorting = function(){        
        var ls = new Array();
        $("#variant_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = variant.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            variant.view();
            d = {
                page: "menuman",
                action: "run_update",
              };
    
              $.post("", d, function (res) {
                
              });
            //dismissLoading();
        });
    }
});