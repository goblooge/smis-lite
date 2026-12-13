function order_progress_retry_receipt(id) {
    if (typeof order_progress === "undefined" || order_progress == null) {
        return;
    }
    if (id == "") {
        return;
    }
    var data = order_progress.getRegulerData();
    data['command'] = 'retry_receipt';
    data['id'] = id;
    showLoading();
    $.post("", data, function (res) {
        var json = getContent(res);
        dismissLoading();
    });
}

$(document).ready(function () {
    order_progress.setContinuesView(true);

    order_progress.detail = function (id) {
        if (id == "") {
            return;
        }
        var data = this.getRegulerData();
        data['command'] = 'detail';
        data['id'] = id;
        showLoading();
        $.post("", data, function (res) {
            var json = getContent(res);
            dismissLoading();
        });
        return this;
    };

    order_progress.change_status = function (id, button) {
        var wrapper = $(button).closest(".order-progress-status-form");
        var status_id = wrapper.find(".order-progress-status-select").val();
        if (status_id == "") {
            showWarning("Status Missing", "Please choose a status first.");
            return;
        }

        var data = this.getRegulerData();
        data['command'] = 'change_status';
        data['id'] = id;
        data['status_id'] = status_id;
        showLoading();
        $.post("", data, function (res) {
            var json = getContent(res);
            order_progress.view(true);
            dismissLoading();
        });
    };

    order_progress.view = function (noloading = false, element = null) {
        var self = this;
        var view_data = this.getViewData();
        if (view_data == null) {
            showWarning("Error", this.view_data_null_message);
            return;
        }
        if (!noloading) {
            showLoading();
        }
        $.post('', view_data, function (res) {
            var json = getContent(res);
            if (json != null) {
                $("#" + self.prefix + "_list").html(json.list);
                $("#" + self.prefix + "_pagination").html(json.pagination);
                $("#" + self.prefix + "_number").val(json.number);
                self.initPopover();
            }
            if (!noloading) {
                dismissLoading();
            }
        });
        return this;
    };

    order_progress.view();
});
