
$(document).ready(function(){
    $("#customer_phone").mask("+00 (000) 000-0000");
    stypeahead("#customer_postal_code",6,searcher,"searcher",function(item){
        setTimeout(function(){
            $("#customer_postal_code").val(item.postcode);
            if(item.fake=="1"){
                $("#customer_address").val("");
            }else if(item.full_address!=""){
                $("#customer_address").val(item.full_address);
                customer.search_gps();
            }else{
                var x = searcher.getRegulerData();
                x['command'] = "edit";
                x['id'] = item.id;
                x['idtide'] = item.idtide;
                showLoading();
                $.post("",x,function(res){
                    var json = getContent(res);
                    $("#customer_address").val(json.full_address);
                    customer.search_gps();
                    dismissLoading();
                });
                
            }
        },200);
    });

    customer.search_gps = function(){
        _sgps.findAddress($("#customer_address").val(),function(result){
            if(result!=null){
                customer.set("longitude",result.lng);
                customer.set("latitude",result.lat);
            }else{
                customer.set("longitude","-");
                customer.set("latitude","-");
            }
        });
        
    }


});