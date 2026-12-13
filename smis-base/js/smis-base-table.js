/** get data so its always in correct format */
function smis_image_source(value) {
    value = (value === null || typeof value === "undefined") ? "" : String(value).trim();
    if (!value) return "smis-framework/smis/image/upload-image.png";
    if (/^(https?:)?\/\//i.test(value) || /^data:image\/(png|jpeg|gif|webp);base64,/i.test(value) || value.charAt(0) === "/" || (value.indexOf("/") !== -1 && value.indexOf("../") === -1) || value.indexOf("smis-upload/") === 0) return value;
    return "smis-upload/" + value;
}

function smis_get_data(the_id) {
    var val = null, $el = $(the_id), typical = $el.attr('typical'), type = $el.attr('type'), tag = $el.prop("tagName");
    if ($el.hasClass("smis-radio-group")) {
        val = $(the_id + " div.div-radio input:checked").val();
    } else if (typical == "money") {
        try {
            val = $el.maskMoney('unmasked')[0];
            if ($el.data("precision") == "0") {
                val = $el.val().replace($el.data("prefix"), "").split($el.data("thousands")).join('');
            }
        } catch (e) { }
    } else if (type == "text" && $el.hasClass("mydate")) {
        if (!$el.val() || $el.val() == "0000-00-00") return "";
        try {
            var dtpicker = $el.data("datetimepicker");
            if (dtpicker && typeof dtpicker.getDate === "function") {
                var d = dtpicker.getDate(), m = ("0" + (d.getMonth() + 1)).slice(-2), dt = ("0" + d.getDate()).slice(-2);
                return d.getFullYear() + "-" + m + "-" + dt;
            }
        } catch (e) { }
        return $el.val().trim();
    } else if (type == "text" && $el.hasClass("mydatetime")) {
        if (!$el.val()) return "";
        try {
            var dtpicker = $el.data("datetimepicker");
            if (dtpicker && typeof dtpicker.getDate === "function") {
                var d = dtpicker.getDate();
                return d.getFullYear() + "-" + ("0" + (d.getMonth() + 1)).slice(-2) + "-" + ("0" + d.getDate()).slice(-2) + " " + ("0" + d.getHours()).slice(-2) + ":" + ("0" + d.getMinutes()).slice(-2) + ":" + ("0" + d.getSeconds()).slice(-2);
            }
        } catch (e) { }
        return $el.val().trim();
    } else if (type == "text" && $el.hasClass("mytime")) {
        if (!$el.val()) return "";
        try {
            var dtpicker = $el.data("datetimepicker");
            if (dtpicker && typeof dtpicker.getDate === "function") {
                var d = dtpicker.getDate();
                return ("0" + d.getHours()).slice(-2) + ":" + ("0" + d.getMinutes()).slice(-2) + ":" + ("0" + d.getSeconds()).slice(-2);
            }
        } catch (e) { }
        return $el.val().trim();
    } else if (type == "checkbox") {
        val = $el.is(':checked') ? 1 : 0;
    } else if ($el.hasClass("typehead") || $el.hasClass("typeheadsource")) {
        val = $el.tagsinput('items');
    } else if (tag == "IMG") {
        if (typeof $el.attr("data-upload-value") !== "undefined") val = $el.attr("data-upload-value");
        else { val = $el.attr('src'); val = (val == "smis-framework/smis/image/upload-image.png") ? "" : val.substring(12); }
    } else if (tag == "CANVAS") {
        val = document.getElementById(the_id.substring(1)).toDataURL();
    } else {
        var v = $(the_id).val();
        val = (typeof v === "string") ? v.trim().replace(/\s\s+/g, " ") : v;
    }
    return val;
}
/** set data so its always in correct format */
function smis_edit(the_id, the_val) {
    var $el = $(the_id), typical = $el.attr('typical'), type = $el.attr('type'), tag = $el.prop("tagName");
    var isEmptyValue = (the_val === "" || the_val === null || typeof the_val === "undefined");
    function smis_sync_multicheck_values(values) {
        var lookup = {};
        $.each(values || [], function (_, value) {
            lookup[String(value)] = true;
        });
        $(".multicheck_of_" + the_id.replace("#", '')).prop("checked", false).each(function () {
            var current = String($(this).data("value"));
            if (lookup[current]) {
                $(this).prop("checked", true);
            }
        });
    }

    if ($el.hasClass("smis-radio-group")) {
        $el.find("div.div-radio input").each(function () { $(this).prop("checked", $(this).val() == the_val); });
    } else if (typical == "money") {
        try { $el.maskMoney('mask', Number(the_val)); } catch (e) { }
    } else if (type == "select") {
        var multi = $el.attr('multiple') !== undefined;
        if (multi) {
            try {
                var v = $.isArray(the_val) ? the_val : $.parseJSON(the_val);
                if (!$.isArray(v)) v = [v];
                $el.val(v);
                if ($el.hasClass("select2-offscreen")) $el.select2("val", v);
                if ($el.hasClass("multicheck")) {
                    smis_sync_multicheck_values(v);
                }
                $el.trigger("change");
                return;
            } catch (e) {
                $el.val("");
                if ($el.hasClass("multicheck")) smis_sync_multicheck_values([]);
            }
        } else {
            $el.val(the_val);
            if ($el.hasClass("multicheck")) {
                smis_sync_multicheck_values([the_val]);
            }
        }
        if ($el.hasClass("select2-offscreen")) $el.select2("val", the_val);
        $el.trigger("change");
    } else if (type == "checkbox") {
        $el.prop('checked', the_val == "1").change();
    } else if (type == "text" && $el.hasClass("mydate")) {
        if (isEmptyValue || the_val == "0000-00-00") {
            $el.val("");
            try { $el.datetimepicker("update", ""); } catch (e) { }
            return;
        }
        var dateVal = (the_val instanceof Date) ? the_val : new Date(String(the_val).replace(/-/g, '/'));
        try { $el.datetimepicker("update", dateVal); } catch (e) { }
    } else if (type == "text" && $el.hasClass("mytime")) {
        if (isEmptyValue || the_val == "00:00:00") {
            $el.val("");
            try { $el.datetimepicker("update", ""); } catch (e) { }
            return;
        }
        var s = the_val.split(":"), d = new Date(); d.setHours(s[0], s[1], s[2]);
        try { $el.datetimepicker("update", d); } catch (e) { }
    } else if (type == "text" && $el.hasClass("mydatetime")) {
        if (isEmptyValue || the_val == "0000-00-00 00:00:00") {
            $el.val("");
            try { $el.datetimepicker("update", ""); } catch (e) { }
            return;
        }
        var datetimeVal = (the_val instanceof Date) ? the_val : new Date(String(the_val).replace(/-/g, '/'));
        try { $el.datetimepicker("update", datetimeVal); } catch (e) { }
    } else if ($el.hasClass("typehead") || $el.hasClass("typeheadsource")) {
        $el.tagsinput('removeAll');
        try { $.each($.parseJSON("[" + the_val + "]")[0], (_, v) => $el.tagsinput('add', v)); } catch (e) { }
    } else if ($el.hasClass("smis-slider")) {
        try { $el.slider('setValue', Number(the_val)); } catch (e) { }
    } else if (tag == "IMG") {
        $el.attr("data-upload-value", the_val || "");
        $el.attr("src", smis_image_source(the_val));
    } else $el.val(the_val);
}


function smis_format(cols, prefix) {
    if (!cols) return;
    cols.forEach(n => {
        var id = "#" + prefix + n, $el = $(id), type = $el.attr('type'), t = $el.attr('typical');
        if (type !== 'text' && type !== 'textarea') return;

        if (t === "money") {
            try { $el.maskMoney({ allowNegative: true }).maskMoney('mask', Number($el.val())); } catch (e) { }
        } else if (t === "numeric" || t === "numeric-only") {
            $el.keypress(e => {
                if (e.keyCode === 32 && t === "numeric-only") e.preventDefault();
                if (e.which !== 8 && isNaN(String.fromCharCode(e.which))) e.preventDefault();
            });
        } else if (t === "alpha" || t === "alpha-only") {
            $el.keypress(e => {
                if (e.keyCode === 32 && t === "alpha-only") e.preventDefault();
                var c = e.keyCode; if (!((c > 64 && c < 91) || (c > 96 && c < 123) || c === 8)) e.preventDefault();
            });
        } else if (t === "alphanumeric" || t === "alphanumeric-only") {
            $el.keypress(e => {
                if (e.keyCode === 32 && t === "alphanumeric-only") e.preventDefault();
                var c = e.keyCode, n = !(e.which !== 8 && isNaN(String.fromCharCode(e.which)));
                if (!n && !((c > 64 && c < 91) || (c > 96 && c < 123) || c === 8)) e.preventDefault();
            });
        } else if ($el.hasClass("typehead")) {
            var free = $el.attr("freeinput") === "y", sc = [], lbl = "label label-info";
            try { sc = $.parseJSON($el.attr("dv")); lbl = free ? "label label-success" : "label label-default"; }
            catch (e) { lbl = free ? "label label-warning" : "label label-danger label-important"; }
            $el.tagsinput({ tagClass: lbl, typeahead: { source: sc }, freeInput: free });
        } else if ($el.hasClass("typeheadsource")) {
            var free = $el.attr("freeinput") === "y", src = $el.data("source"), val = $el.data("value");
            $el.tagsinput({
                tagClass: "label label-info",
                typeahead: { source: q => { var t = window[src]; t.setTypeAhead(val); return t.getTypeAhead(q); } },
                freeInput: free
            });
        } else if ($el.hasClass("mydate")) {
            try {
                if (typeof $el.datetimepicker === "function") {
                    var fmt = $el.attr("data-date-format") || "yyyy-mm-dd";
                    $el.datetimepicker({
                        startView: 'month',
                        minView: 'month',
                        format: fmt,
                        autoclose: true,
                        todayBtn: true,
                        todayHighlight: true
                    });
                }
            } catch (e) { }
        } else if ($el.hasClass("mydatetime")) {
            try {
                if (typeof $el.datetimepicker === "function") {
                    var fmt = $el.attr("data-date-format") || "yyyy-mm-dd hh:ii";
                    $el.datetimepicker({
                        minuteStep: 1,
                        format: fmt,
                        autoclose: true,
                        todayBtn: true,
                        todayHighlight: true
                    });
                }
            } catch (e) { }
        } else if ($el.hasClass("mytime")) {
            try {
                if (typeof $el.datetimepicker === "function") {
                    var fmt = $el.attr("data-date-format") || "hh:ii";
                    $el.datetimepicker({
                        minuteStep: 1,
                        startView: 'day',
                        maxView: 'day',
                        format: fmt,
                        autoclose: true
                    });
                }
            } catch (e) { }
        }
    });
}

function smis_get_data_ux(the_id) {
    var val = null,
        typical = $(the_id).attr('typical'),
        type = $(the_id).attr('type'),
        tag = $(the_id).prop("tagName");
    if ($(the_id).hasClass("smis-radio-group")) {
        val = $(the_id + " div.div-radio input:checked").val();
    } else if (typical === "money") {
        try {
            val = $(the_id).maskMoney('unmasked')[0];
            var prsc = $(the_id).data("precision");
            if (prsc == "0") {
                var prefix = $(the_id).data("prefix"),
                    ths = $(the_id).data("thousands"),
                    v = $(the_id).val();
                val = v.replace(prefix, "").split(ths).join('');
            }
        } catch (e) { }
    } else if (type === "text") {
        var v = $(the_id).val();
        val = (typeof v === "string") ? v.trim().replace(/\s\s+/g, " ") : v;
    } else if (type === "select") {
        val = $(the_id + " option:selected").text();
    } else if (type === "checkbox") {
        val = $(the_id).is(':checked') ? "Checked" : "Un Checked";
    } else if ($(the_id).hasClass("typehead") || $(the_id).hasClass("typeheadsource")) {
        val = $(the_id).tagsinput('items');
    } else if (tag === "IMG") {
        val = $(the_id).attr('src');
        val = (val === "smis-framework/smis/image/upload-image.png") ? "" : val.substring(12);
    } else {
        var v = $(the_id).val();
        val = (typeof v === "string") ? v.trim().replace(/\s\s+/g, " ") : v;
    }
    return val;
}

/** clear data */
function smis_clear(the_id) {
    var $el = $(the_id), tag = $el.prop("tagName"), dv = $el.attr("dv");
    if ($el.hasClass("smis-radio-group")) {
        $el.find("div.div-radio input").each(function () { $(this).prop("checked", $(this).val() == dv); });
    } else if ($el.is(':checkbox')) {
        $el.prop('checked', dv == "1").change();
    } else if ($el.attr('typical') == "money") {
        try { $el.maskMoney('mask', Number(dv)); } catch (e) { }
    } else if ($el.hasClass("typehead") || $el.hasClass("typeheadsource")) {
        $el.tagsinput('removeAll');
    } else if (tag == "IMG") {
        $el.attr("src", "smis-framework/smis/image/upload-image.png");
    } else if (tag == "CANVAS") {
        var c = document.getElementById(the_id.replace("#", "")).getContext('2d'); c.clearRect(0, 0, c.canvas.width, c.canvas.height);
    } else if ($el.hasClass('smis-slider')) {
        $el.slider('setValue', Number(dv));
    } else smis_edit(the_id, dv);
}


(function ($) {
    var sfixheadlist = new Array();
    $.fn.sfixhead = function (action) {
        id = this.attr("id");
        $("#smis_container").unbind("scroll");
        sfixheadlist.push(id);
        $.each(sfixheadlist, function (a, val) {
            if ($("#" + val).length > 0) {
                fixTableHead(val);
            } else {
                sfixheadlist.splice(a, 1);
            }
        });
        return this;
    };
}(jQuery));

function fixTableHead(id) {
    $("#smis_container").scroll(function () {
        var width = $("#" + id).width();
        var clas = $("#" + id).attr("class");
        var thead = $("#" + id).find("thead");
        var tfixelement = "";
        $.each(thead.children(), function (a) {
            var tag = this.nodeName;
            var cclas = $(this).attr("class");
            tfixelement += "<" + tag + " class='" + cclas + "' >";
            $.each(this.children, function (e) {
                var ctag = this.nodeName;
                var html = $(this).html();
                var cwidth = $(this).width();
                tfixelement += "<" + ctag + " style='width:" + cwidth + "px !important;'>";
                tfixelement += html;
                tfixelement += "</" + ctag + ">";
            });
            tfixelement += "</" + tag + ">";
        });
        var tfix = "<table style='z-index:300; width:" + width + "px !important;' class='" + clas + "'><thead>" + tfixelement + "</thead></table>";
        if (!thead.visible()) {
            $("#fix_" + id).html(tfix);
        } else {
            $("#fix_" + id).html("");
        }
    });
}

function next_focus(current, next, savefocus, prevent, prefix) {
    if ($(next).is(":disabled") || !$(next).is(":visible") || $(next).attr('type') == 'hidden' || $(next).is('[readonly]')) {
        var new_nxt = $(next).attr('data-next-enter');
        if (new_nxt == "undefined") {
            return;
        }
        next_focus(current, "#" + prefix + "_" + new_nxt, savefocus, prevent, prefix);
    } else {
        $(next).focus();
        return;
    }
}

function next_focus(cur, next, save, prevent, prefix) {
    var $n = $(next);
    if ($n.is(":disabled") || !$n.is(":visible") || $n.attr("type") === "hidden" || $n.is("[readonly]")) {
        var nn = $n.attr("data-next-enter");
        if (nn === "undefined") return;
        return next_focus(cur, "#" + prefix + "_" + nn, save, prevent, prefix);
    }
    $n.focus();
}

function next_enter(cur, next, save, prevent, prefix) {
    var $c = $(cur);
    if (!prevent) {
        if ($c.hasClass("smis-one-option-input") || $c.hasClass("smis-two-option-input")) return;
        $c.keyup(e => {
            if (e.keyCode !== 13) return;
            if (e.ctrlKey && save) $(save).focus();
            else next === save ? $(save).trigger("click") : next_focus(cur, next, save, prevent, prefix);
        });
    } else if (prevent === "select") {
        $c.keypress(e => e.preventDefault()).keyup(e => {
            if (e.keyCode !== 13) return;
            if (e.ctrlKey && save) $(save).focus();
            else next === save ? $(save).trigger("click") : next_focus(cur, next, save, prevent, prefix);
        });
    } else if (prevent === "textarea") {
        $c.keyup(e => {
            if (e.keyCode !== 13) return;
            if (e.shiftKey !== true) {
                e.preventDefault(); e.stopPropagation();
                next === save ? $(save).trigger("click") : next_focus(cur, next, save, prevent, prefix);
            } else if (e.ctrlKey && save) {
                e.preventDefault(); e.stopPropagation(); $(save).focus();
            }
        });
    }
}

function multicheck(e) {
    var $e = $(e), vl = $e.data("value") + "", tgt = $e.data("target"), cur = $(tgt).val() || [];
    if ($e.is(":checked")) cur.push(vl);
    else while (cur.indexOf(vl) !== -1) cur.splice(cur.indexOf(vl), 1);
    console.log("[smis-base-table.js - multicheck]", cur);
    $(tgt).val(cur).trigger("change");
}

function singlecheck(e) {
    var $e = $(e), vl = $e.data("value") + "", tgt = $e.data("target"), cur = $(tgt).val(), cls = $e.attr("class");
    $e.parent().find(".checkbox input[type=checkbox]").prop("checked", false);

    if (cur == vl) { $e.find("input[type=checkbox]").prop("checked", false); $(tgt).val(""); }
    else { $e.find("input[type=checkbox]").prop("checked", true); $(tgt).val(vl); }

    $("." + cls).each(function () { if ($(this).data("value") != vl) $(this).prop("checked", false); });
    $(tgt).trigger("change");
}
