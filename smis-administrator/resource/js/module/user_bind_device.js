var user_bind_device;
var bind_device_user;
var pending_bind_request = {
    requests: [],
    users: [],
    getURL: function () {
        if (typeof user_bind_device !== "undefined" && user_bind_device) {
            return user_bind_device.getURL();
        }
        return "websocket";
    },
    more_option: function (field) {
        if (field === "approve_bind_target_url" && typeof window.smisOpenTargetUrlPickerModal === "function") {
            window.smisOpenTargetUrlPickerModal("#approve_bind_target_url", this.getURL(), {
                page: "smis-administrator",
                action: "admin_bind_request",
                command: "list_target_urls"
            });
        }
    }
};

function smisBindEscapeHtml(str) {
    return String(str == null ? "" : str)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function smisLoadPendingBindRequests() {
    var $body = $("#pending_bind_requests_body");
    if ($body.length === 0) {
        return;
    }
    $.post(pending_bind_request.getURL(), {
        page: "smis-administrator",
        action: "admin_bind_request",
        command: "list_pending"
    }, function (res) {
        var data = typeof getContent === "function" ? getContent(res) : null;
        if (!data) {
            try {
                var parsed = typeof res === "string" ? JSON.parse(res) : res;
                data = parsed && parsed.content ? parsed.content : null;
            } catch (ex) {
                data = null;
            }
        }
        if (!data) {
            $body.html("<div class='alert alert-warning' style='margin:0;'>Unable to load pending device bind requests.</div>");
            return;
        }

        pending_bind_request.requests = $.isArray(data.requests) ? data.requests : [];
        pending_bind_request.users = $.isArray(data.users) ? data.users : [];
        var count = pending_bind_request.requests.length;
        $("#pending_bind_requests_count").text(count);
        if (count > 0) {
            $("#pending_bind_requests_count").show();
            $("#manage_pending_bind_banner_count").text(count);
        } else {
            $("#pending_bind_requests_count").hide();
            $("#manage_pending_bind_banner").hide();
        }

        if (count === 0) {
            $body.html("<div class='text-muted'><i class='fa fa-check-circle text-success'></i> No pending device bind requests right now. Devices tapping <strong>Bind</strong> will appear here.</div>");
            return;
        }

        var html = "<div class='table-responsive'><table class='table table-bordered table-striped' style='margin:0; background:#fff;'>" +
            "<thead><tr>" +
                "<th>Device</th>" +
                "<th>Pairing Code</th>" +
                "<th>Device ID</th>" +
                "<th>IP Address</th>" +
                "<th>Expires</th>" +
                "<th style='width:180px;'>Action</th>" +
            "</tr></thead><tbody>";

        $.each(pending_bind_request.requests, function (_, req) {
            html += "<tr>" +
                "<td><strong>" + smisBindEscapeHtml(req.device_name || "Android Kiosk") + "</strong></td>" +
                "<td><span class='label label-primary' style='font-size:13px; letter-spacing:1px;'>" + smisBindEscapeHtml(req.pairing_code || "-") + "</span></td>" +
                "<td><code>" + smisBindEscapeHtml(req.device_id || "") + "</code></td>" +
                "<td>" + smisBindEscapeHtml(req.requested_ip || "-") + "</td>" +
                "<td>" + smisBindEscapeHtml(req.expires_in_minutes || 0) + " min</td>" +
                "<td>" +
                    "<button type='button' class='btn btn-xs btn-success smis-approve-bind-btn' data-id='" + smisBindEscapeHtml(req.id) + "' style='margin-right:4px;'>" +
                        "<i class='fa fa-check'></i> Approve &amp; Bind" +
                    "</button>" +
                    "<button type='button' class='btn btn-xs btn-danger smis-reject-bind-btn' data-id='" + smisBindEscapeHtml(req.id) + "'>" +
                        "<i class='fa fa-times'></i> Reject" +
                    "</button>" +
                "</td>" +
            "</tr>";
        });

        html += "</tbody></table></div>";
        $body.html(html);
    });
}

function smisOpenApproveBindModal(reqId) {
    var req = null;
    $.each(pending_bind_request.requests, function (_, item) {
        if (String(item.id) === String(reqId)) {
            req = item;
            return false;
        }
    });
    if (!req) {
        return;
    }

    $("#approve_bind_request_id").val(req.id);
    $("#approve_bind_device_summary").html(
        "<div><strong>Device:</strong> " + smisBindEscapeHtml(req.device_name || "Android Kiosk") +
        " &nbsp;|&nbsp; <strong>Code:</strong> <code>" + smisBindEscapeHtml(req.pairing_code || "") + "</code></div>" +
        "<div style='margin-top:4px;'><strong>Device ID:</strong> <code>" + smisBindEscapeHtml(req.device_id || "") + "</code>" +
        (req.requested_ip ? " &nbsp;|&nbsp; <strong>IP:</strong> " + smisBindEscapeHtml(req.requested_ip) : "") + "</div>"
    );

    var $sel = $("#approve_bind_user_id");
    $sel.empty();
    var currentTargetUid = $("#user_bind_device_id").val() || "";
    $sel.append("<option value=''>-- Select User Account --</option>");
    $.each(pending_bind_request.users, function (_, u) {
        var selectedAttr = (currentTargetUid !== "" && String(currentTargetUid) === String(u.id)) ? " selected" : "";
        var disp = u.username + (u.realname ? " (" + u.realname + ")" : "") + (u.authority ? " [" + u.authority + "]" : "");
        $sel.append("<option value='" + smisBindEscapeHtml(u.id) + "'" + selectedAttr + ">" + smisBindEscapeHtml(disp) + "</option>");
    });

    $("#approve_bind_token_label").val(req.device_name || "Kiosk Device");
    $("#approve_bind_target_url").val("");
    if (typeof $("#smis_approve_bind_modal").smodal === "function") {
        $("#smis_approve_bind_modal").smodal("show");
    } else {
        $("#smis_approve_bind_modal").modal("show");
    }
}

$(document).ready(function () {
    user_bind_device = new TableAction("user_bind_device", "smis-administrator", "user_bind_device");
    user_bind_device.setWSSEnable(true);

    bind_device_user = new TableAction("bind_device_user", "smis-administrator", "user_bind_device");
    bind_device_user.setWSSEnable(true);
    bind_device_user.setSuperCommand("bind_device_user");

    bind_device_user.selected = function (json) {
        $("#user_bind_device_nama").val(json.realname);
        $("#user_bind_device_id").val(json.id);
        $("#user_bind_device_username").val(json.username);
        $("#user_bind_device_authority").val(json.authority);

        $("#bind_device_empty_notice").hide();
        $("#table_content_bind_device").show();

        if (typeof admin_device_token !== "undefined" && admin_device_token) {
            admin_device_token.view();
        }
    };

    $(document)
        .off("click.smisBindReqRefresh", "#btn_refresh_bind_requests")
        .on("click.smisBindReqRefresh", "#btn_refresh_bind_requests", function () {
            smisLoadPendingBindRequests();
        });

    $(document)
        .off("click.smisBindReqApprove", ".smis-approve-bind-btn")
        .on("click.smisBindReqApprove", ".smis-approve-bind-btn", function () {
            smisOpenApproveBindModal($(this).attr("data-id"));
        });

    $(document)
        .off("click.smisBindReqReject", ".smis-reject-bind-btn")
        .on("click.smisBindReqReject", ".smis-reject-bind-btn", function () {
            var reqId = $(this).attr("data-id");
            if (!reqId) {
                return;
            }
            showLoading();
            $.post(pending_bind_request.getURL(), {
                page: "smis-administrator",
                action: "admin_bind_request",
                command: "reject",
                request_id: reqId
            }, function (res) {
                if (typeof getContent === "function") {
                    getContent(res);
                }
                dismissLoading();
                smisLoadPendingBindRequests();
            });
        });

    $(document)
        .off("click.smisBindReqConfirmApprove", "#btn_confirm_approve_bind")
        .on("click.smisBindReqConfirmApprove", "#btn_confirm_approve_bind", function () {
            var reqId = $("#approve_bind_request_id").val();
            var userId = $("#approve_bind_user_id").val();
            var tokenLabel = $.trim($("#approve_bind_token_label").val() || "");
            var targetUrl = $.trim($("#approve_bind_target_url").val() || "");

            if (!userId) {
                if (typeof showWarning === "function") {
                    showWarning("User Required", "Please select the user account to bind this device to.");
                } else {
                    alert("Please select the user account to bind this device to.");
                }
                return;
            }

            showLoading();
            $.post(pending_bind_request.getURL(), {
                page: "smis-administrator",
                action: "admin_bind_request",
                command: "approve",
                request_id: reqId,
                target_user_id: userId,
                token_label: tokenLabel,
                target_url: targetUrl
            }, function (res) {
                var data = typeof getContent === "function" ? getContent(res) : null;
                dismissLoading();
                if (data && data.success === "1") {
                    if (typeof $("#smis_approve_bind_modal").smodal === "function") {
                        $("#smis_approve_bind_modal").smodal("hide");
                    } else {
                        $("#smis_approve_bind_modal").modal("hide");
                    }
                    smisLoadPendingBindRequests();
                    if (data.target_user_id && typeof bind_device_user !== "undefined" && bind_device_user) {
                        bind_device_user.select(data.target_user_id);
                    }
                }
            });
        });

    $(document)
        .off("shown.bs.tab.smisBindTab", "a[href='#binddevicetabs']")
        .on("shown.bs.tab.smisBindTab", "a[href='#binddevicetabs']", function () {
            smisLoadPendingBindRequests();
        });

    smisLoadPendingBindRequests();
});
