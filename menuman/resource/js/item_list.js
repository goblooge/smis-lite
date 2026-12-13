$(document).ready(function(){
    item_list.detail = function(id){
        var a = this.getRegulerData();
        a['action'] = "variant";
        a['parent_id'] = id;
        showLoading();
        $.post("",a,function(res){
            $("#variant-loader").html(res);
            $("#price-modifier-loader").html("");
            dismissLoading();
        });
    }
});