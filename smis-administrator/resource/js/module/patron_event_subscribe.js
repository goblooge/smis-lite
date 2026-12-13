var patron_event_subscribe;
var patron_event_user;

$(document).ready(function () {
    $("#table_content_patron_event_subscribe").removeClass("well");

    patron_event_subscribe = new TableAction("patron_event_subscribe", "smis-administrator", "patron_event_subscribe");
    patron_event_subscribe.setWSSEnable(true);

    patron_event_user = new TableAction("patron_event_user", "smis-administrator", "patron_event_subscribe");
    patron_event_user.setWSSEnable(true);
    patron_event_user.setSuperCommand("patron_event_user");

    patron_event_user.selected = function (json) {
        $("#patron_event_subscribe_name").val(json.name);
        $("#patron_event_subscribe_id").val(json.id);
        $("#patron_event_subscribe_is_predefined").val(json.is_predefined);
        patron_event_subscribe.show();
    };

    patron_event_subscribe.onall = function (moduleName) {
        if ($("#patron_event_subscribe_is_predefined").val() == "1") {
            smis_alert("Error", "Predefined Access Template Cannot be Changed, Saving Failed", "alert-danger");
            return;
        }
        $("#table_content_patron_event_subscribe input[menu='" + moduleName + "']").each(function () {
            $(this).bootstrapSwitch('setState', true, true);
        });
        patron_event_subscribe.activatedAll(moduleName, true);
    };

    patron_event_subscribe.ofall = function (moduleName) {
        if ($("#patron_event_subscribe_is_predefined").val() == "1") {
            smis_alert("Error", "Predefined Access Template Cannot be Changed, Saving Failed", "alert-danger");
            return;
        }
        $("#table_content_patron_event_subscribe input[menu='" + moduleName + "']").each(function () {
            $(this).bootstrapSwitch('setState', false, true);
        });
        patron_event_subscribe.activatedAll(moduleName, false);
    };

    patron_event_subscribe.show = function () {
        showLoading();
        var data = {
            page: 'smis-administrator',
            action: 'patron_event_subscribe',
            command: "show",
            patron_id: $("#patron_event_subscribe_id").val()
        };
        $.post(this.getURL(), data, function (res) {
            $("#table_content_patron_event_subscribe").html(res);
            $("#table_content_patron_event_subscribe div").removeClass("well");
            $('#table_content_patron_event_subscribe .smis_switch').bootstrapSwitch();
            $('#table_content_patron_event_subscribe .smis_switch').on('switch-change', function (e, data) {
                if ($("#patron_event_subscribe_is_predefined").val() == "1") {
                    smis_alert("Error", "Predefined Access Template Cannot be Changed, Saving Failed", "alert-danger");
                } else {
                    var menu = $(data.el).attr("menu");
                    var submenu = $(data.el).attr("submenu");
                    var enabled = data.value;
                    patron_event_subscribe.activated(menu, submenu, enabled);
                }
            });
            dismissLoading();
        });
    };

    patron_event_subscribe.activated = function (menu, submenu, enabled) {
        var value = enabled ? 1 : 0;
        var data = {
            page: 'smis-administrator',
            action: 'patron_event_subscribe',
            command: "save",
            patron_id: $("#patron_event_subscribe_id").val(),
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

    patron_event_subscribe.activatedAll = function (menu, enabled) {
        var value = enabled ? 1 : 0;
        var data = {
            page: 'smis-administrator',
            action: 'patron_event_subscribe',
            command: "save_all",
            patron_id: $("#patron_event_subscribe_id").val(),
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
