
function checkedgrupclick(e,hide,is_multiple){
    var target = $(e).data("target");
    var curval = $(target).val();
    var vl = $(e).data('value');
    console.log(e);
    if(is_multiple==1){
        if( $(e).find("input[type=checkbox]").is(":checked")){
            $(e).parent().find(".qty-mod").val(0);
            $(e).find("input[type=checkbox]").prop("checked",false);
            $(e).find("input[type=checkbox]").parent().parent().removeClass("checked");
            $(target+" option[value='" + vl + "']").prop("selected", false);
        }else{
            var mximc = Number($(target).data("max-select"));
            var lengthc = $(target+' > option:selected').length;
            if(mximc<=lengthc && mximc!=0){
                return;
            }
            $(e).parent().find(".qty-mod").val(1);
            $(e).find("input[type=checkbox]").prop("checked",true);
            $(e).find("input[type=checkbox]").parent().parent().addClass("checked");
            $(target+" option[value='" + vl + "']").prop("selected", true);
        }
        
        var curval = $(target).val();
        console.log(curval + " > "+target+" => "+vl);
        var mxim = Number($(target).data("max-select"));
        var length = $(target+' > option:selected').length;
        console.log(mxim+" vs "+length);
        if(mxim<=length && mxim!=0){
            if($(target).attr("onchange")=="" || $(target).attr("onchange")==null){
                frontpage.next_modifier();
            }
        }
        $(target).trigger("change");
    }else{
        $(e).parent().find(".checkbox input[type=checkbox]").prop("checked",false);
        $(e).parent().find(".checkbox").parent().removeClass("checked");
        
        $(e).parent().parent().find(".checkbox input[type=checkbox]").prop("checked",false);
        $(e).parent().parent().find(".checkbox").parent().removeClass("checked");

        $(e).parent().parent().find(".qty-mod").val(0);
        if(curval==vl){
            $(e).find("input[type=checkbox]").prop("checked",false);
            $(e).find("input[type=checkbox]").parent().parent().removeClass("checked");

            $(target).val("");
            if(hide==1){
                $(e).parent().find(".checkbox").show("fast");
            }
            console.log("A. Uncheck : "+vl+" == "+curval+" >> "+target);
        }else{
            if(hide==1){
                $(e).parent().find(".checkbox").each(function(){
                    if(e!=this){
                        $(this).hide("fast");
                    }
                });
            }
            console.log("B. Checked : "+vl+" X "+curval+" >> "+target);
            $(e).find("input[type=checkbox]").prop("checked",true);
            $(e).find("input[type=checkbox]").parent().parent().addClass("checked");
            $(e).parent().find(".qty-mod").val(1);
            $(target).val(vl);
            //call next modifier
            if($(target).attr("onchange")=="" || $(target).attr("onchange")==null){
                frontpage.next_modifier();
            }
        }
        $(target).trigger("change");
    }
    cekQuantor(e);
}

function cekQuantor(e){
    var id_option  = $(e).data("value");
    var price = $(e).parent().parent().parent().find("select option[value="+id_option+"]").data("price");
    var qty = $(e).parent().find(".qty-mod").val();
    var qtt = Number(qty);
    if(qtt==0){
        qtt=1;
    }
    var total = qtt*Number(price);    
    $(e).find(".desc-has-quantor").html(frontpage.currency+" "+total.toFixed(2));
}

function radiogrupclick(e){
    var vl = $(e).data('value');
    var target = $(e).data("target");
    $(target).val(vl);
    $(e).parent().find(".radio-active").removeClass("radio-active");
    $(e).addClass("radio-active");
    $(target).trigger("change");
}