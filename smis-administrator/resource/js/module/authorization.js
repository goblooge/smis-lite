var authorization;
var user;

$(document).ready(function(){
    $("#table_content").removeClass("well");
    
	authorization=new TableAction("authorization","smis-administrator","authorization");
	authorization.setWSSEnable(true);
	user=new TableAction("user","smis-administrator","authorization");
	user.setWSSEnable(true);
	user.setSuperCommand("user");
	user.selected=function(json){
		$("#authorization_nama").val(json.realname);
		$("#authorization_id").val(json.id);
		$("#authorization_username").val(json.username);
		$("#authorization_authority").val(json.authority);
		authorization.show();
	};

	authorization.onall=function(e){
		$("#table_content input[menu='"+e+"']").each(function(index,value){
			$(this).bootstrapSwitch('setState', true, true);
		});
		authorization.activatedAll(e, true);
	};

	authorization.ofall=function(e){
		$("#table_content input[menu='"+e+"']").each(function(index,value){
			$(this).bootstrapSwitch('setState', false, true);
		});
		authorization.activatedAll(e, false);
	};

	authorization.activatedAll = function(menu, enabled){
		var value = enabled ? 1 : 0;
		var submenus = [];
		$("#table_content input[menu='" + menu + "']").each(function () {
			var sub = $(this).attr("submenu");
			if (sub) submenus.push(sub);
		});
		var data = {
			page: 'smis-administrator',
			action: 'authorization',
			command: "save_all",
			userid: $("#authorization_id").val(),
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
    

    authorization.show = function(){
        showLoading();
        var data={	
                page		: 'smis-administrator',
                action		: 'authorization',
                command		: "show",
                userid		: $("#authorization_id").val()
                };
        $.post(this.getURL(),data,function(res){
            $("#table_content").html(res);
            $("#table_content div").removeClass("well");
            $('#table_content .smis_switch').bootstrapSwitch();
            $('#table_content .smis_switch').on('switch-change', function (e, data) {
                var menu	= $(data.el).attr("menu");
                var submenu	= $(data.el).attr("submenu");
                var enabled	= data.value;
                authorization.activated(menu,submenu,enabled);
            });
            dismissLoading();
        });
    }

    authorization.activated = function(menu,submenu,enabled){
        var value=0;
        if(enabled) value=1;
        var data={	
                page:'smis-administrator',
                action:'authorization',
                command:"save",
                userid:$("#authorization_id").val(),
                menu:menu,
                submenu:submenu,
                value:value
                };
        showLoading();
        $.post(this.getURL(),data,function(res){
            var content=getContent(res);
            dismissLoading();
        });
    }

});



