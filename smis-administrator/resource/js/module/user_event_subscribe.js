var user_event_subscribe;
var event_subscribe_user;

$(document).ready(function () {
    $("#table_content_event_subscribe").removeClass("well");

    user_event_subscribe = new TableAction("user_event_subscribe", "smis-administrator", "user_event_subscribe");
    user_event_subscribe.setWSSEnable(true);
    event_subscribe_user = new TableAction("event_subscribe_user", "smis-administrator", "user_event_subscribe");
    event_subscribe_user.setWSSEnable(true);
    event_subscribe_user.setSuperCommand("event_subscribe_user");
    event_subscribe_user.selected = function (json) {
        $("#user_event_subscribe_nama").val(json.realname);
        $("#user_event_subscribe_id").val(json.id);
        $("#user_event_subscribe_username").val(json.username);
        $("#user_event_subscribe_authority").val(json.authority);
        user_event_subscribe.show();
    };

    user_event_subscribe.onall = function (moduleName) {
        $("#table_content_event_subscribe input[menu='" + moduleName + "']").each(function () {
            $(this).bootstrapSwitch('setState', true, true);
        });
        user_event_subscribe.activatedAll(moduleName, true);
    };

    user_event_subscribe.ofall = function (moduleName) {
        $("#table_content_event_subscribe input[menu='" + moduleName + "']").each(function () {
            $(this).bootstrapSwitch('setState', false, true);
        });
        user_event_subscribe.activatedAll(moduleName, false);
    };

    user_event_subscribe.show = function () {
        showLoading();
        var data = {
            page: 'smis-administrator',
            action: 'user_event_subscribe',
            command: "show",
            userid: $("#user_event_subscribe_id").val()
        };
        $.post(this.getURL(), data, function (res) {
            $("#table_content_event_subscribe").html(res);
            $("#table_content_event_subscribe div").removeClass("well");
            $('#table_content_event_subscribe .smis_switch').bootstrapSwitch();
            $('#table_content_event_subscribe .smis_switch').on('switch-change', function (e, data) {
                var menu = $(data.el).attr("menu");
                var submenu = $(data.el).attr("submenu");
                var enabled = data.value;
                user_event_subscribe.activated(menu, submenu, enabled);
            });
            dismissLoading();
        });
    };

    user_event_subscribe.activated = function (menu, submenu, enabled) {
        var value = enabled ? 1 : 0;
        var data = {
            page: 'smis-administrator',
            action: 'user_event_subscribe',
            command: "save",
            userid: $("#user_event_subscribe_id").val(),
            menu: menu,
            submenu: submenu,
            value: value
        };
        showLoading();
        $.post(this.getURL(), data, function (res) {
            getContent(res);
            dismissLoading();
        });
    };

    user_event_subscribe.activatedAll = function (menu, enabled) {
        var value = enabled ? 1 : 0;
        var data = {
            page: 'smis-administrator',
            action: 'user_event_subscribe',
            command: "save_all",
            userid: $("#user_event_subscribe_id").val(),
            menu: menu,
            value: value
        };
        showLoading();
        $.post(this.getURL(), data, function (res) {
            getContent(res);
            dismissLoading();
        });
    };
});

