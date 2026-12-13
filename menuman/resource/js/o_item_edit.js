var o_item_edit;
$(document).ready(function(){
    o_item_edit = new TableAction("o_item_edit","menuman","o_item_edit",new Array("id","category_id","name","photo","modifier","description","is_single_variant","subdomain"));
   
    o_item_edit.backward = function(){
        var d = {}
        d['merchant_subdomain'] = $("#merchant_subdomain").val();
        o_item_edit.loadPage(o_item_edit.page,"o_item",d,"","","","#o_item");
    };

    o_item_edit.addSaveData = function(d){
        d['category_name'] = o_item_edit.getOptionText("category_id");
        return d;
    }

    o_item_edit.addRegulerData = function(d){
        d['merchant_subdomain'] = $("#merchant_subdomain").val();
        return d;
    }
   
    o_item_edit.afterEdit = function(json){
        $("#o_item_edit_add_form_form legend").html(json.name);
        var a = this.getRegulerData();
        a['action'] = "o_variant";
        a['parent_id'] = json.id;
        showLoading();
        $.post("",a,function(res){
            $("#variant-loader").html(res);
            $("#price-modifier-loader").html("");
            dismissLoading();
        });
    }

    o_item_edit.postAction=function(id){
        o_item_edit.backward();
    }


    
    o_item_edit.loadCurrentID();
    o_item_edit.on("modifier","change",function(){
        o_item_edit.addNoClear("id");
        o_item_edit.addNoClear("category_id");
        o_item_edit.addNoClear("name");
        o_item_edit.addNoClear("photo");
        o_item_edit.addNoClear("modifier");
        o_item_edit.addNoClear("description");
        o_item_edit.addNoClear("is_single_variant");
        o_item_edit.addNoClear("subdomain");

        o_item_edit.postAction=function(id){
            var dtl = $("#variant_modifier_id_variant").val();
            if(dtl!=""){
                variant.detail(o_item_edit.get(dtl));
            }
            o_item_edit.postAction=function(id){
                o_item_edit.backward();
            }
        }
        console.log(this);
        o_item_edit.save();
    });
});