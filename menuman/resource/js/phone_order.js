
$(document).ready(function(){
    _sgps.initgoogle();
    stypeahead("#phone_order_postal_code",6,searcher,"searcher",function(item){
        setTimeout(function(){
            $("#phone_order_postal_code").val(item.postcode);
            if(item.fake=="1"){
                $("#phone_order_address").val("");
            }else if(item.address!=""){
                $("#phone_order_address").val(item.full_address);
                phone_order.search_gps();
            }else{
                var x = searcher.getRegulerData();
                x['command'] = "edit";
                x['id'] = item.id;
                x['idtide'] = item.idtide;
                showLoading();
                $.post("",x,function(res){
                    var json = getContent(res);
                    $("#phone_order_address").val(json.full_address);
                    phone_order.search_gps();
                    dismissLoading();
                });
            }
        },200);
    });

    stypeahead("#phone_order_phone",6,customer,"phone",function(item){
        customer.selected(item);
    });

    customer.afterSelected = function(json){
        phone_order.find_price();
    };

    phone_order.find_price = function(){
        var going = false;
        if(phone_order.get("milleage")==""){
            going = true;
        }else{
            var jsx = phone_order.get("milleage");
            var obj = $.parseJSON(jsx);
            if(obj==null){
                going = true;
            }else{
                var subd = phone_order.get("subdomain");
                if(typeof obj[subd] !== "undefined"){
                    var distance = obj[subd];
                    if(distance==""){
                        going = true;
                    }else{
                        phone_order.set("distance",distance);
                        var d = phone_order.getRegulerData();
                        d['action']    = "find_delivery_price";
                        d['subdomain'] = phone_order.get("subdomain");
                        d['distance']  = distance;
                        showLoading();
                        $.post("",d,function(res){
                            var content = getContent(res);
                            phone_order.set("delivery_price",content);
                            dismissLoading();
                        });                
                    }
                }else{
                    going = true;
                }
            }
        }

        if(phone_order.get("longitude")!="" && going){
            var lat1 = Number(phone_order.get("r_latitude"));
            var lon1 = Number(phone_order.get("r_longitude"));
            var lat2 = Number(phone_order.get("latitude"));
            var lon2 = Number(phone_order.get("longitude")); 
        
            _sgps.route_direction(lat1,lon1,lat2,lon2,function(distance){
                phone_order.set("distance",distance);
                var d = phone_order.getRegulerData();
                d['action']    = "find_delivery_price";
                d['subdomain'] = phone_order.get("subdomain");
                d['distance']  = distance;
                showLoading();
                $.post("",d,function(res){
                    var content = getContent(res);
                    phone_order.set("delivery_price",content);
                    dismissLoading();
                });                
            });
        }
    }

    phone_order.getElement("subdomain").on("click",function(){
        var lat = phone_order.getOptionData("subdomain","latitude");
        var lon = phone_order.getOptionData("subdomain","longitude");
        phone_order.set("r_latitude",lat);
        phone_order.set("r_longitude",lon);
    });
    phone_order.trigger("subdomain","click");

    phone_order.getElement("phone").mask("+00 (000) 000-0000");
    phone_order.getElement("phone").on("keyup",function(event){
        var mkey = event.key;        
        console.log(mkey);
        if (phone_order.get("phone")=="" || mkey === "Backspace" || mkey === "Delete") {
            phone_order.set("id","");
            phone_order.set("fname","");
            phone_order.set("lname","");
            phone_order.set("postal_code","");
            phone_order.set("address","");
            phone_order.set("longitude","");
            phone_order.set("latitude","");
            phone_order.set("milleage","");
            phone_order.set("distance","");
            phone_order.set("delivery_price",0);
            return false;
        }
    });
    phone_order.getElement("order_type").on("change",function(){
        if($(this).val()=="deliver"){            
            phone_order.setVisible("phone",true);
            phone_order.setVisible("fname",true);
            phone_order.setVisible("lname",true);
            phone_order.setVisible("postal_code",true);
            phone_order.setVisible("address",true);
            phone_order.setVisible("delivery_price",true);            
            phone_order.setEmpty("phone",false);
            phone_order.setEmpty("fname",false);
            phone_order.setEmpty("lname",false);
            phone_order.setEmpty("postal_code",false);
            phone_order.setEmpty("address",false);
            phone_order.setEmpty("delivery_price",false);
        }else if($(this).val()=="pickup"){
            phone_order.setVisible("phone",true);
            phone_order.setVisible("fname",true);
            phone_order.setVisible("lname",true);
            phone_order.setVisible("postal_code",false);
            phone_order.setVisible("address",false);
            phone_order.setVisible("delivery_price",false);
            phone_order.setEmpty("phone",false);
            phone_order.setEmpty("fname",false);
            phone_order.setEmpty("lname",false);
            phone_order.setEmpty("postal_code",true);
            phone_order.setEmpty("address",true);    
            phone_order.setEmpty("delivery_price",true);        
        }else{
            phone_order.setVisible("phone",true);
            phone_order.setVisible("fname",true);
            phone_order.setVisible("lname",true);
            phone_order.setVisible("postal_code",false);
            phone_order.setVisible("address",false);
            phone_order.setVisible("delivery_price",false);
            phone_order.setEmpty("phone",true);
            phone_order.setEmpty("fname",false);
            phone_order.setEmpty("lname",false);
            phone_order.setEmpty("postal_code",true);
            phone_order.setEmpty("address",true);
            phone_order.setEmpty("delivery_price",true); 
        }
    });
    
    phone_order.search_gps = function(){
        _sgps.findAddress($("#phone_order_address").val(),function(result){
            if(result!=null){
                phone_order.set("longitude",result.lng);
                phone_order.set("latitude",result.lat);
                phone_order.find_price();
            }else{
                phone_order.set("longitude","-");
                phone_order.set("latitude","-");
            }
        });
    }

    phone_order.postAction = function(id){
        phone_order.make_order(id);
    }

    phone_order.make_order = function(id){
        var d = this.getRegulerData();
        d['id'] = id;
        d['action'] = "employee";
        showLoading();
        $.post("",d,function(res){
            dismissLoading();
        });
    }
});