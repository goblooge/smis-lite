var patron_authorize;
var patron_user;

$(document).ready(function(){
	patron_authorize=new TableAction("patron_authorize","smis-administrator","patron_authorize");
	patron_authorize.setWSSEnable(true);
	patron_user=new TableAction("patron_user","smis-administrator","patron_authorize");
	patron_user.setWSSEnable(true);
	patron_user.setSuperCommand("patron_user");
	patron_user.selected=function(json){
		$("#patron_authorize_name").val(json.name);
		$("#patron_authorize_id").val(json.id);
        $("#patron_authorize_is_predefined").val(json.is_predefined);
		patron_authorize.show_patron();
	};

	patron_authorize.onall=function(e){
		if($("#patron_authorize_is_predefined").val()=="1"){
			smis_alert("Error","Predefined Patron Cannot be Changed, Saving Failed","alert-danger");
			return;
		}
		$("#table_content_patron input[menu='"+e+"']").each(function(index,value){
			$(this).bootstrapSwitch('setState', true, true);
		});
		patron_authorize.activatedAll(e, true);
	};

	patron_authorize.ofall=function(e){
		if($("#patron_authorize_is_predefined").val()=="1"){
			smis_alert("Error","Predefined Patron Cannot be Changed, Saving Failed","alert-danger");
			return;
		}
		$("#table_content_patron input[menu='"+e+"']").each(function(index,value){
			$(this).bootstrapSwitch('setState', false, true);
		});
		patron_authorize.activatedAll(e, false);
	};

	patron_authorize.activatedAll = function(menu, enabled){
		var value = enabled ? 1 : 0;
		var submenus = [];
		$("#table_content_patron input[menu='" + menu + "']").each(function () {
			var sub = $(this).attr("submenu");
			if (sub) submenus.push(sub);
		});
		var data = {
			page: 'smis-administrator',
			action: 'patron_authorize',
			command: "save_all",
			patron_userid: $("#patron_authorize_id").val(),
			menu: menu,
			submenus: submenus,
			value: value
		};
		showLoading();
		$.post(this.getURL(), data, function(res){
			getContent(res);
			dismissLoading();
		});
	};
    
    patron_authorize.show_patron = function(){
        showLoading();
        var data={	
                page		    : 'smis-administrator',
                action		    : 'patron_authorize',
                command		    : "show",
                patron_userid	: $("#patron_authorize_id").val()
            };
        $.post(this.getURL(),data,function(res){
            $("#table_content_patron").html(res);
            $("#table_content_patron div").removeClass("well");

            $('#patron_authorize .smis_switch').bootstrapSwitch();
            $('#patron_authorize .smis_switch').on('switch-change', function (e, data) {
                if($("#patron_authorize_is_predefined").val()=="1"){
                    smis_alert("Error","Predefined Patron Cannot be Changed, Saving Failed","alert-danger");
                }else{
                    var menu	= $(data.el).attr("menu");
                    var submenu	= $(data.el).attr("submenu");
                    var enabled	= data.value;
                    console.log("DA => "+enabled+" "+menu+" "+submenu);
                    patron_authorize.activated(menu,submenu,enabled);    
                }
            });
            dismissLoading();
        });
    };

    patron_authorize.activated = function(menu,submenu,enabled){
        var value=0;
        if(enabled) value=1;
        var data={	
                page:'smis-administrator',
                action:'patron_authorize',
                command:"save",
                patron_userid:$("#patron_authorize_id").val(),
                menu:menu,
                submenu:submenu,
                value:value
                };
        showLoading();
        $.post(this.getURL(),data,function(res){
            var content=getContent(res);
            dismissLoading();
        });
    };
    
});



