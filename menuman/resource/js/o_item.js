$(document).ready(function(){
    o_item.edit = function(id){
        var d = {id:id};
        d['merchant_subdomain'] = $("#merchant_subdomain").val();
        o_item.loadPage("menuman","o_item_edit",d,"","","","#o_item");
    }

    o_item.available = function(id){
        let d = this.getRegulerData();
        d['id'] =  id;
        d['command'] =  "save";
        d['out_of_stock'] =  "0";
        showLoading();
        $.post("",d,function(r){
            var json = getContent(r);
            o_item.view();
            dismissLoading();
        });
    }

    o_item.addViewData = function(d){
        d['subdomain'] = $("#s_subdomain").val();
        d['category'] = $("#s_category").val();
        return d;
    }

    o_item.out_of_stock = function(id){
        let d = this.getRegulerData();
        d['id'] =  id;
        d['command'] =  "save";
        d['out_of_stock'] =  "1";
        showLoading();
        $.post("",d,function(r){
            var json = getContent(r);
            o_item.view();
            dismissLoading();
        });
    }

});

function myview(){
    item.view();
}