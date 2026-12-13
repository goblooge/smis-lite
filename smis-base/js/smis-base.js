const WS_CONNECTING = 0;
const WS_OPEN = 1;
const WS_CLOSING = 2;
const WS_CLOSED = 3;

function changeColor() {
    var grayscale = $("#color_grayscale").val() / 100;
    var slider = $("#color_slider").val();
    var invert = $("#color_invert").is(":checked") ? "1" : "0";
    $("body").css('-webkit-filter', ' hue-rotate(' + slider + 'deg)  invert(' + invert + ')  grayscale(' + grayscale + ') ');
}


var CURRENT_SMIS_CHOOSER = null;

function smis_escape_html(value) {
    return $("<div>").text(value == null ? "" : String(value)).html();
}

function report_error(title, problem) {
}

function smis_reload(msgx = "") {
    window.onbeforeunload = function () {

    }
    if (window !== window.top) {
        console.log("Parent Sent Message..." + msgx);
        window.parent.postMessage({
            type: "command",
            level: " -> ",
            message: "reload"
        }, '*');
    } else {
        document.location.reload();
        _smisdroid.reload();
    }


    //console.log("Both System Reloaded...");
}

function smis_clear_cache(ver) {
    //console.log("Sending to android... clear cache... "+ver);
    _smisdroid.clear_cache(ver);
}

function periodicReload(enable) {
    _smisdroid.periodicReload(enable);
}


function smis_navigator_init() {
    $(".smis_action").click(function () {
        const $this = $(this);
        const $parentLi = $this.closest("li");

        // Sidebar adjustments for bottom or phone menus
        if ($("#smis-menu").hasClass("smis_bottom")) {
            $parentLi.children('a').removeClass("collapsed");
            $parentLi.children('ul').removeClass("in").height("0px");
            sidebar();
        } else if ($("#smis-menu").hasClass("phone")) {
            sidebar();
        }
        // Get attributes
        const page = $this.attr("page"),
            action = $this.attr("action"),
            prototype_name = $this.attr("prototype_name"),
            prototype_slug = $this.attr("prototype_slug"),
            prototype_implement = $this.attr("prototype_implement"),
            desc = $this.attr("title"),
            icon = $this.find("i").attr("class");
        // Extract title without icon
        let title = $this.html().replace(/^.*<\/i>\s*/, '').trim();
        $(".smis-title").html(title);
        setBreadcrumb(desc);
        LoadSmisPage({ page, action, prototype_name, prototype_slug, prototype_implement, smis_icon: icon, smis_title: title });
        // Auto-close sidebar if hidden
        if ($(".smis_sidebar").hasClass("menu-hide")) {
            $parentLi.find("a").first().trigger("click");
        }
    });
    // Handle sidebar collapsing when hidden
    $("#sidebar > ul > li > a").on("click", function () {
        if ($(".smis_sidebar").hasClass("menu-hide")) {
            const ttl = $(this).attr("title");
            $("#sidebar > ul > li > a").each(function () {
                if ($(this).attr("title") !== ttl && !$(this).hasClass("collapsed")) {
                    $(this).trigger("click");
                }
            });
        }
    });
}

var current_version = 0, reload_timer_running = false;
function getContent(res) {
    if (!res) return null;
    try {
        var json = (typeof res === "object" && res !== null) ? res : $.parseJSON(res),
            status = json.status,
            alerter = json.alert || {},
            content = json.content,
            warning = json.warning || {},
            email = json.email || {},
            dwln = json.download || {},
            glink = json.link || {},
            doreload = json.reload,
            reload_timeout = Number(json.reload_timeout || 0),
            reload_element = json.reload_element || null,
            elm = json.element || [],
            apd = json.append || [],
            hs = json.show_hide || [],
            tchange = json.tchange || [],
            tclick = json.tclick || [],
            smis_invoker = json.smis_invoker || [],
            curever = Number(json.curver || 0);

        if (current_version === 0 && curever !== -1) current_version = curever;
        else if (curever !== -1 && current_version < curever) smis_clear_cache(curever);

        if (doreload === "1" && !reload_timer_running) {
            reload_timer_running = true;
            if (reload_timeout > 0) {
                var seconds = Math.floor(reload_timeout / 1000);
                (function smis_tick_timeout() {
                    console.log(reload_element + " Ticker..." + seconds);
                    var $timer = reload_element ? $(reload_element) : $();
                    if ($timer.length) {
                        $timer.html(String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0'));
                    }
                    if (seconds-- <= 0) {
                        reload_timer_running = false;
                        return smis_reload("smis-base.js - reload timeout");
                    }
                    setTimeout(smis_tick_timeout, 1000);
                })();
            } else {
                reload_timer_running = false;
                smis_reload("smis-base.js - reload no timeout");
            }
        }

        alerter.status === 'y' && smis_alert(alerter.title, alerter.content, alerter.color);

        if (status === 'unauthorized') dismissLoading(), bootbox.confirm("Your Are Not Authorize to Access This Page , Reload Now ?", r => r && smis_reload("smis-base.js unauthorized"));
        else if (warning.show === 'y') dismissLoading(), showFullWarning(warning.title, warning.content, warning.size, warning.button, warning.is_hide_close);
        else warning.button && showWarningButton(warning.button);

        email.show === 'y' && showMail(email.subject, email.to, email.credential, email.content, email.editable == 1, email.attachment, email.cc, email.bcc, Number(email.autosend || 0));

        dwln.show === 'y' && (_smisdroid.isOnApps() ? _smisdroid.requestDownload(dwln.path) : window.open(dwln.path, '_blank'));

        elm.length && $(elm).each((k, v) => v.val != null ? smis_edit(v.elm, v.val) : $(v.elm).html(v.html));
        apd.length && $(apd).each((k, v) => $(v.elm).append(v.html));
        hs.length && $(hs).each((k, v) => v.hs == 0 ? $(v.elm).hide() : $(v.elm).show());

        tclick.length && $(tclick).each((k, v) => v.delay == 0 ? $(v.elm).trigger("click") : setTimeout(() => $(v.elm).trigger("click"), v.delay));
        tchange.length && $(tchange).each((k, v) => v.delay == 0 ? $(v.elm).trigger("change") : setTimeout(() => $(v.elm).trigger("change"), v.delay));

        if (glink.show === 'y') {
            console.log("[SMIS getContent] link requested", {
                type: glink.type,
                path: String(glink.path || "").replace(/(authtoken=)[^&]*/i, "$1[redacted]"),
                data: glink.data
            });
            glink.type === "href" ? location.href = glink.path :
                glink.type === "get" ? $.get(glink.path, glink.data)
                    .done(function (response) { console.log("[SMIS getContent] link GET success", response); })
                    .fail(function (xhr, status, error) { console.error("[SMIS getContent] link GET failed", { status: status, error: error, httpStatus: xhr && xhr.status }); }) :
                    glink.type === "newtab" ? window.open(glink.path, '_blank', glink.parameters).focus() :
                        glink.type === "newwindow" ? window.open(glink.path, 'newWin', glink.parameters) :
                            glink.type === "form" ? go_to_link(glink.path, glink.data) :
                                glink.type === "post" && $.post(glink.path, glink.data)
                                    .done(function (response) { console.log("[SMIS getContent] link success", response); })
                                    .fail(function (xhr, status, error) { console.error("[SMIS getContent] link failed", { status: status, error: error, httpStatus: xhr && xhr.status }); });
        }

        // Dynamic JS Invoker: Menjalankan pemanggilan JS yang di-request oleh server via ResponsePackage::addSmisInvoker
        if (typeof SmisInvoker === "function") {
            if (Array.isArray(smis_invoker) && smis_invoker.length) {
                smis_invoker.forEach(function (item) {
                    if (item && item.name) {
                        SmisInvoker(item.name, item.value);
                    }
                });
            } else if (typeof smis_invoker === "object" && smis_invoker !== null) {
                Object.keys(smis_invoker).forEach(function (name) {
                    SmisInvoker(name, smis_invoker[name]);
                });
            }
        }

        if (status === 'ok') return content;
        if (status === 'no-install' || status === 'logout') smis_reload("smis-base.js status " + status);

        return null;

    } catch (e) {
        total_loading = 1; stop = false; dismissLoading();
        var safeResponse = smis_escape_html(res),
            safePosting = smis_escape_html(JSON.stringify(_data_post, null, 3)),
            safeJavascript = smis_escape_html(e && e.stack ? e.stack : String(e)),
            problem = "<label class='label label-important'>Server Response</label><pre>" + safeResponse + "</pre><label class='label label-info'>Data Sent</label><pre class='fetreefy'>" + safePosting + "</pre><label class='label label-warning'>Javascript</label><pre>" + safeJavascript + "</pre>",
            title = "<h3><i class='fa fa-warning'></i> Server Communication Error !!</h3>";
        if ($("#smis_debug_enabled").val() == "1") {
            bootbox.dialog({
                title: title,
                message: problem,
                buttons: {
                    reload: {
                        label: "Reload",
                        className: "btn-warning",
                        callback: function () {
                            smis_reload("smis-base.js getContent error");
                            return true;
                        }
                    },
                    cancel: {
                        label: "Cancel",
                        className: "btn-success",
                        callback: function () {
                            return true;
                        }
                    },
                    report: {
                        label: "Report",
                        className: "btn-danger",
                        callback: function () {
                            report_error(title, problem);
                            return true;
                        }
                    }
                }
            });
        }
        try { $(".fetreefy").fetreefy(); } catch (x) { }
        return null;
    }
}



function help(page, action) {
    var data = {
        page: page,
        action: "help/user/" + action,
        smis_help: "help",
        prototype_implement: "",
        prototype_slug: "",
        prototype_name: "",
    };

    $.post('', data, function (res) {
        var action_name = replaceAll("_", " ", action);
        $("#smis-help-modal .modal-body").html(res);
        $("#smis-help-modal .modal-header h3").html(action_name.toUpperCase());
        $("#smis-help-modal").smodal("show");
    });
}

function helptable(page, action, slug, name, implement) {
    var data = {
        page: page,
        action: "help/user/" + action,
        smis_help: "help",
        prototype_implement: implement,
        prototype_slug: slug,
        prototype_name: name,
    };

    $.post('', data, function (res) {
        var action_name = replaceAll("_", " ", action);
        $("#smis-help-modal .modal-body").html(res);
        $("#smis-help-modal .modal-header h3").html(action_name.toUpperCase());
        $("#smis-help-modal").smodal("show");
    });

}

//WRAP HTML
function to_html(id) {
    var x = $(id).wrap('<p/>').parent().html();
    $(id).unwrap();
    return x;
}


function LoadSmisPage(data, use_loading = true, holder = null) {
    if (use_loading)
        showLoading();
    $.post('', data, function (res) {
        try {
            var datax = JSON.parse(res);
            getContent(res);
            return;
        } catch (e) {
            try {
                if (holder != null) {
                    $(holder).html(res);
                } else if ($("#smis-multitab_header").length == 0) {
                    $("#smis_container").html(res);
                } else {
                    let pg = data['page'];
                    let ac = typeof (data['action_tab']) != 'undefined' ? data['action_tab'] : data['action'];
                    let pt = data['prototype_implement'];

                    let ico = typeof (data['smis_icon']) != 'undefined' ? data['smis_icon'] : "";
                    let title = typeof (data['smis_title']) != 'undefined' ? data['smis_title'] : "";
                    if (ico == "" && title == "") {
                        try {
                            var desc = $("#" + pg + "__" + ac).attr("title");
                            ico = $("#" + pg + "__" + ac).find("i").attr("class");
                            title = $("#" + pg + "__" + ac).html();
                            let idx = title.indexOf("</i>");
                            title = title.substr(idx + 4);
                            title = title.trim();
                        } catch (e) {

                        }
                    }

                    if (title == "") {
                        title = pg + "/" + ac;
                    }

                    let ptx = "__" + pt + "__" + pg + "__" + ac;


                    if ($("#" + ptx).length == 0) {
                        var li = "<li class='active'>" +
                            "<a id='" + ptx + "_anchor' href='#" + ptx + "' data-toggle='tab' >" +
                            "<i class='" + ico + "'></i> " +
                            title + "&nbsp;&nbsp;<i style='opacity:0.2;' class='fa fa-times-circle' data-tab-pane='" + ptx + "' onclick='closeTab(this)'>" +
                            "</i>" +
                            "</a>" +
                            "</li>";

                        var tab = "<div class='tab-pane active' id='" + ptx + "'>" + res + "</div>";

                        $("#smis-multitab_header ul.multitab  li.active").removeClass("active");
                        $("#smis-multitab_header ul.multitab ").append(li);
                        $("#smis-multitab_header div.multitab div.active").removeClass("active");
                        $("#smis-multitab_header div.multitab ").append(tab);
                    } else {
                        $("#" + ptx).html(res);
                        activeTab("#" + ptx);
                    }


                }

                if (use_loading)
                    dismissLoading();
            } catch (e) {
                if (use_loading)
                    dismissLoading();

                var rres = replaceAll("<", "&lt;", res);
                rres = replaceAll(">", "&gt;", rres);

                var problem = "";
                problem += " <label class='label label-warning'> Javascript  </label> ";
                problem += "<pre>" + e.stack + "</pre>";
                problem += "</br>";
                problem += "</br>";
                problem += " <label class='label label-info'> Server  </label> ";
                problem += "<pre>" + rres + "</pre>";

                showFullWarning("Error Javascript Loading Page", problem, "full_model");
            } finally {
                if ($("#smis_window_wrapper").is(":hidden")) {
                    $("#smis_window_wrapper").show("fast");
                }
                $("#dropdown-toggle").addClass('collapsed');
                $("#dropdown-target").removeClass("in");
                $("#dropdown-target").height(0);
            }
        }
    });
}





function next(current, next, prevent) {
    $(current).keypress(function (e) {
        if (prevent) e.preventDefault();
        if (e.which == 13)
            $(next).focus();
    });
}

function play_sound() {
    try {
        if ($("#smis_notification").html() != "") {
            document.getElementById('smis_sound_source').play();
        }
    } catch (e) {

    }
}

function replaceAll(find, replace, str) {
    return str.replace(new RegExp(find, 'g'), replace);
}

function stypeahead(id, minlength, table_action, search_name, the_updater) {
    $(id).typeahead({
        minLength: minlength,
        source: function (query, process) {
            var d = new Date();
            var nmilis = d.getTime();
            var should_run = false;
            if (typeof (table_action['delimiter']) == "undefined") {
                /**demilimter kosong, sehingga diisi dengan nilai milis sekarang */
                should_run = true;
                table_action['delimiter'] = nmilis;
            } else {
                /**delimiter ada isinya dan sudah lebih dari 5 detik menunggu */
                var timewait = 10000;//10 seconds;
                if (nmilis > table_action['delimiter'] + timewait) {
                    should_run = true;
                    table_action['delimiter'] = nmilis;
                }
            }
            if (!should_run) {
                return;
            }

            var action_data = table_action.getViewData();
            action_data["kriteria"] = $(id).val();
            var $items = new Array;
            $items = [""];
            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: action_data,
                success: function (res) {
                    table_action['delimiter'] = 0;
                    var json = getContent(res);
                    var the_data_proses = null;
                    if (typeof (json["d"]) != "undefined") {
                        the_data_proses = json.d.data;
                    } else {
                        the_data_proses = json.dbtable.data;
                    }
                    $items = [""];
                    if (the_data_proses != null) {
                        $.map(the_data_proses, function (data) {
                            var group;
                            group = {
                                name: data[search_name],
                                object: data,
                                toString: function () {
                                    return JSON.stringify(this);
                                },
                                toLowerCase: function () {
                                    return this.name.toLowerCase();
                                },
                                indexOf: function (string) {
                                    return String.prototype.indexOf.apply(this.name, arguments);
                                },
                                replace: function (string) {
                                    var value = '';
                                    value += this.name;
                                    if (typeof (this.level) != 'undefined') {
                                        value += ' <span class="pull-right muted">';
                                        value += this.level;
                                        value += '</span>';
                                    }
                                    return String.prototype.replace.apply('<div class="typeaheadiv">' + value + '</div>', arguments);
                                }
                            };
                            $items.push(group);
                        });
                    }
                    process($items);
                }
            });
        },
        updater: function (item) {
            var json = JSON.parse(item);
            the_updater(json.object, id, table_action, search_name);
            return json.name;
        }
    });
}


function activeTab(tab) {
    $('.nav-tabs a[href="' + tab + '"]').tab('show');
};

function postForm(data) {
    if ($('#form_temp').length == 0) {
        $('body').append('<form id="form_temp" method="post" style="display:none"></form>');
    }
    var $form = $('#form_temp');
    $form.empty();
    $.each(data, function (i, val) {
        $('<input type="hidden">').attr('name', i).attr('value', val).appendTo($form);
    });
    $form.submit();
}

/**OVERRIDE JQUERY POST STANDARD*/
var _data_post;
var _smis_post_max_timeout = -1;

(function ($) {
    var originalPostMethod = jQuery.ajax;
    $.post = function (URL, data, fungsi) {
        _data_post = data;
        var tim = _smis_post_max_timeout;

        // WebSocket / WSS target routing
        var isWebWs = (URL === "websocket" || URL === "wss" || (typeof URL === "string" && (URL.startsWith("ws://") || URL.startsWith("wss://"))));
        if (isWebWs) {
            if (typeof WEB_WS_CLIENT !== "undefined" && WEB_WS_CLIENT !== null && typeof WEB_WS_CLIENT.isSocketConnected === "function" && WEB_WS_CLIENT.isSocketConnected()) {
                console.log("WEB WS AJAX POST TO : " + URL + " with timeout " + tim + " , WEB_WS_CLIENT = " + WEB_WS_CLIENT.isSocketConnected());
                var a = {};
                var chainedDone = null;
                var wrappedCallback = function (res, packet, client) {
                    if (typeof fungsi === "function") {
                        try { fungsi(res, packet, client); } catch (e) { console.error("Error in WEB_WS callback:", e); }
                    }
                    if (typeof chainedDone === "function") {
                        try { chainedDone(res, packet, client); } catch (e) { console.error("Error in WEB_WS chained done callback:", e); }
                    }
                };
                if (typeof WEB_WS_CLIENT.sendURL === "function") {
                    WEB_WS_CLIENT.sendURL(URL, data, wrappedCallback);
                } else if (typeof WEB_WS_CLIENT.send === "function") {
                    WEB_WS_CLIENT.send("post", { url: URL, data: data });
                }
                a.error = function (res) { return a; };
                a.fail = function (res) { return a; };
                a.failed = function (res) { return a; };
                a.complete = function (res) { return a; };
                a.always = function (res) { return a; };
                a.done = function (cb) {
                    if (typeof cb === "function") { chainedDone = cb; }
                    return a;
                };
                a.then = function (cb) {
                    if (typeof cb === "function") { chainedDone = cb; }
                    return a;
                };
                return a;
            } else {
                console.log("WEB_WS_CLIENT NOT CONNECTED, FALLBACK POST TO NORMAL AJAX index.php");
                URL = "";
            }
        }

        // Localhost WebSocket / HTTP routing (Local Java Agent / Kiosk Hardware)
        var isLocalWs = (typeof URL === "string" && (URL.includes("://localhost") || URL.includes("://127.0.0.1")));
        if (isLocalWs) {
            if (LOCAL_WS_CLIENT != null && typeof LOCAL_WS_CLIENT.isSocketConnected === "function" && LOCAL_WS_CLIENT.isSocketConnected()) {
                console.log("LOCAL AJAX POST TO WS : " + URL + " with timeout " + tim + " , WS_CLIENT = " + LOCAL_WS_CLIENT.isSocketConnected());
                LOCAL_WS_CLIENT.sendURL(URL, fungsi);
                var a = {};
                a.error = function (res) { return a; };
                a.fail = function (res) { return a; };
                a.failed = function (res) { return a; };
                a.complete = function (res) { return a; };
                a.always = function (res) { return a; };
                a.done = function (res) { return a; };
                a.then = function (res) { return a; };
                return a;
            } else {
                console.log("LOCAL_WS_CLIENT NOT CONNECTED, FALLBACK TO HTTP AJAX LOCALHOST : " + URL);
                // Keep URL as-is so jQuery posts directly to localhost HTTP server (e.g. Java GServerHandler)
            }
        } else if (URL == "") {
            console.log("NORMAL AJAX POST TO SMIS : " + URL + " with timeout " + tim);
            var burl = $("#smis-base-url").val();
            if (burl != "" && burl != undefined) {
                //console.log("BURL : "+burl);
                if (burl.endsWith("/")) {
                    burl += "index.php";
                } else {
                    burl += "/index.php";
                }
                URL = burl;
            } else {
                var cur_url = document.location.href;
                //console.log("CU URL : "+cur_url);
                if (!cur_url.includes("index.php")) {
                    URL = "index.php";
                } else {
                    URL = document.location.href;
                }
            }
        }

        console.log("NOT CONNECTED AJAX POST TO : " + URL + " with timeout " + tim);

        /**Stack Trace */
        //console.log("");
        //console.log("");
        //console.log("");
        //console.log("");
        //console.log("");
        //console.log("");
        //console.log("____________________________________________________________");
        try {
            //console.log("TARGET : "+URL);
            //console.log("DATA : "+JSON.stringify(data));
            //console.log("STACK TRACE");
            e = new Error();
            //console.log(e.stack);                
        } catch (e) {
            //console.log(e.stack);
            //console.log("END TRACE");
        }
        //console.log("###########################################################");


        var settings = {
            type: "POST", //predefine request type to POST
            'url': URL,
            'data': data,
            'success': fungsi
        };
        if (tim != -1) {
            settings['timeout'] = tim;
        }
        var origin_methode = originalPostMethod(settings);
        origin_methode.error(function () {
            smis_alert("<i class='fa fa-plug'></i> Request Time Out", "* Request Taking Too Long to response,</br>* Tooking More Than  (" + tim + " ms). </br>* Perhaps Caused By Network Problem </br>* Please Press F5 to Reload This Page,</br>* and start over again !!", "alert-danger", 10000);
            dismissLoading();
        });

        return origin_methode;
    }
})(jQuery);

function setAjaxTimeOut(timout) {
    _smis_post_max_timeout = timout;
}

function setAjaxTimeOutUnlimited() {
    setAjaxTimeOut(-1);
}

function setAjaxTimeOutDefault() {
    setAjaxTimeOut(Number($("#smis_post_max_timeout").val()));
}

$(document).ready(function () {
    setAjaxTimeOutDefault();
});




MD5 = function (e) {
    function h(a, b) {
        var c, d, e, f, g;
        e = a & 2147483648;
        f = b & 2147483648;
        c = a & 1073741824;
        d = b & 1073741824;
        g = (a & 1073741823) + (b & 1073741823);
        return c & d ? g ^ 2147483648 ^ e ^ f : c | d ? g & 1073741824 ? g ^ 3221225472 ^ e ^ f : g ^ 1073741824 ^ e ^ f : g ^ e ^ f
    }

    function k(a, b, c, d, e, f, g) {
        a = h(a, h(h(b & c | ~b & d, e), g));
        return h(a << f | a >>> 32 - f, b)
    }

    function l(a, b, c, d, e, f, g) {
        a = h(a, h(h(b & d | c & ~d, e), g));
        return h(a << f | a >>> 32 - f, b)
    }

    function m(a, b, d, c, e, f, g) {
        a = h(a, h(h(b ^ d ^ c, e), g));
        return h(a << f | a >>> 32 - f, b)
    }

    function n(a, b, d, c, e, f, g) {
        a = h(a, h(h(d ^ (b | ~c), e), g));
        return h(a << f | a >>> 32 - f, b)
    }

    function p(a) {
        var b = "",
            d = "",
            c;
        for (c = 0; 3 >= c; c++) d = a >>> 8 * c & 255, d = "0" + d.toString(16), b += d.substr(d.length - 2, 2);
        return b
    }
    var f = [],
        q, r, s, t, a, b, c, d;
    e = function (a) {
        a = a.replace(/\r\n/g, "\n");
        for (var b = "", d = 0; d < a.length; d++) {
            var c = a.charCodeAt(d);
            128 > c ? b += String.fromCharCode(c) : (127 < c && 2048 > c ? b += String.fromCharCode(c >> 6 | 192) : (b += String.fromCharCode(c >> 12 | 224), b += String.fromCharCode(c >> 6 & 63 | 128)), b += String.fromCharCode(c & 63 | 128))
        }
        return b
    }(e);
    f = function (b) {
        var a, c = b.length;
        a = c + 8;
        for (var d = 16 * ((a - a % 64) / 64 + 1), e = Array(d - 1), f = 0, g = 0; g < c;) a = (g - g % 4) / 4, f = g % 4 * 8, e[a] |= b.charCodeAt(g) << f, g++;
        a = (g - g % 4) / 4;
        e[a] |= 128 << g % 4 * 8;
        e[d - 2] = c << 3;
        e[d - 1] = c >>> 29;
        return e
    }(e);
    a = 1732584193;
    b = 4023233417;
    c = 2562383102;
    d = 271733878;
    for (e = 0; e < f.length; e += 16) q = a, r = b, s = c, t = d, a = k(a, b, c, d, f[e + 0], 7, 3614090360), d = k(d, a, b, c, f[e + 1], 12, 3905402710), c = k(c, d, a, b, f[e + 2], 17, 606105819), b = k(b, c, d, a, f[e + 3], 22, 3250441966), a = k(a, b, c, d, f[e + 4], 7, 4118548399), d = k(d, a, b, c, f[e + 5], 12, 1200080426), c = k(c, d, a, b, f[e + 6], 17, 2821735955), b = k(b, c, d, a, f[e + 7], 22, 4249261313), a = k(a, b, c, d, f[e + 8], 7, 1770035416), d = k(d, a, b, c, f[e + 9], 12, 2336552879), c = k(c, d, a, b, f[e + 10], 17, 4294925233), b = k(b, c, d, a, f[e + 11], 22, 2304563134), a = k(a, b, c, d, f[e + 12], 7, 1804603682), d = k(d, a, b, c, f[e + 13], 12, 4254626195), c = k(c, d, a, b, f[e + 14], 17, 2792965006), b = k(b, c, d, a, f[e + 15], 22, 1236535329), a = l(a, b, c, d, f[e + 1], 5, 4129170786), d = l(d, a, b, c, f[e + 6], 9, 3225465664), c = l(c, d, a, b, f[e + 11], 14, 643717713), b = l(b, c, d, a, f[e + 0], 20, 3921069994), a = l(a, b, c, d, f[e + 5], 5, 3593408605), d = l(d, a, b, c, f[e + 10], 9, 38016083), c = l(c, d, a, b, f[e + 15], 14, 3634488961), b = l(b, c, d, a, f[e + 4], 20, 3889429448), a = l(a, b, c, d, f[e + 9], 5, 568446438), d = l(d, a, b, c, f[e + 14], 9, 3275163606), c = l(c, d, a, b, f[e + 3], 14, 4107603335), b = l(b, c, d, a, f[e + 8], 20, 1163531501), a = l(a, b, c, d, f[e + 13], 5, 2850285829), d = l(d, a, b, c, f[e + 2], 9, 4243563512), c = l(c, d, a, b, f[e + 7], 14, 1735328473), b = l(b, c, d, a, f[e + 12], 20, 2368359562), a = m(a, b, c, d, f[e + 5], 4, 4294588738), d = m(d, a, b, c, f[e + 8], 11, 2272392833), c = m(c, d, a, b, f[e + 11], 16, 1839030562), b = m(b, c, d, a, f[e + 14], 23, 4259657740), a = m(a, b, c, d, f[e + 1], 4, 2763975236), d = m(d, a, b, c, f[e + 4], 11, 1272893353), c = m(c, d, a, b, f[e + 7], 16, 4139469664), b = m(b, c, d, a, f[e + 10], 23, 3200236656), a = m(a, b, c, d, f[e + 13], 4, 681279174), d = m(d, a, b, c, f[e + 0], 11, 3936430074), c = m(c, d, a, b, f[e + 3], 16, 3572445317), b = m(b, c, d, a, f[e + 6], 23, 76029189), a = m(a, b, c, d, f[e + 9], 4, 3654602809), d = m(d, a, b, c, f[e + 12], 11, 3873151461), c = m(c, d, a, b, f[e + 15], 16, 530742520), b = m(b, c, d, a, f[e + 2], 23, 3299628645), a = n(a, b, c, d, f[e + 0], 6, 4096336452), d = n(d, a, b, c, f[e + 7], 10, 1126891415), c = n(c, d, a, b, f[e + 14], 15, 2878612391), b = n(b, c, d, a, f[e + 5], 21, 4237533241), a = n(a, b, c, d, f[e + 12], 6, 1700485571), d = n(d, a, b, c, f[e + 3], 10, 2399980690), c = n(c, d, a, b, f[e + 10], 15, 4293915773), b = n(b, c, d, a, f[e + 1], 21, 2240044497), a = n(a, b, c, d, f[e + 8], 6, 1873313359), d = n(d, a, b, c, f[e + 15], 10, 4264355552), c = n(c, d, a, b, f[e + 6], 15, 2734768916), b = n(b, c, d, a, f[e + 13], 21, 1309151649), a = n(a, b, c, d, f[e + 4], 6, 4149444226), d = n(d, a, b, c, f[e + 11], 10, 3174756917), c = n(c, d, a, b, f[e + 2], 15, 718787259), b = n(b, c, d, a, f[e + 9], 21, 3951481745), a = h(a, q), b = h(b, r), c = h(c, s), d = h(d, t);
    return (p(a) + p(b) + p(c) + p(d)).toLowerCase()
};


Number.prototype.formatMoney = function (decPlaces, thouSeparator, decSeparator) {
    var n = this,
        decPlaces = isNaN(decPlaces = Math.abs(decPlaces)) ? 2 : decPlaces,
        decSeparator = decSeparator == undefined ? "." : decSeparator,
        thouSeparator = thouSeparator == undefined ? "," : thouSeparator,
        sign = n < 0 ? "-" : "",
        i = parseInt(n = Math.abs(+n || 0).toFixed(decPlaces)) + "",
        j = (j = i.length) > 3 ? j % 3 : 0;
    return sign + (j ? i.substr(0, j) + thouSeparator : "") + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thouSeparator) + (decPlaces ? decSeparator + Math.abs(n - i).toFixed(decPlaces).slice(2) : "");
};

String.prototype.unformatMoney = function () {
    var n = this;
    var sub = n.replace(/[^0-9-,]/g, '');
    var bprice = sub.replace(",", ".");
    var priceVal = parseFloat(bprice);
    return priceVal;
};


function onLocalWSConnectionClosed(event) {
    //override this on client
}

function onLocalWSConnectionStart() {
    //override this on start
}



function getURLParam(name) {
    const query = window.location.search.substring(1); // remove '?'
    const vars = query.split('&');
    for (let i = 0; i < vars.length; i++) {
        const pair = vars[i].split('=');
        const key = decodeURIComponent(pair[0]);
        const value = pair.length > 1 ? decodeURIComponent(pair[1]) : null;
        if (key === name) {
            return value;
        }
    }
    return null;
}

// Usage example
var WEB_WS_CLIENT = null;
var LOCAL_WS_CLIENT = null;
function onLoadBase() {
    if (window.self !== window.top) {
        // iframe check
        console.log(window.location.search);
        let agt = getURLParam('agent');
        if (agt !== null) {
            console.log("Neutralino System....");
            // Load the script via jQuery and call injectNeutralino after it's loaded
            injectNeutralino();
            // return if you don't want to continue until script is loaded
            return;
        }
    }
    console.log("initialize web socket...");
    initializedWS();
    initializedSMISWebWS();
}

function initializedWS() {
    const wsUrl = $("#smis-local-ws-url").val();
    console.log("INITIALIZE WS LOCAL..." + wsUrl);
    if (wsUrl != "" && wsUrl != null) {
        if (LOCAL_WS_CLIENT == null) {
            LOCAL_WS_CLIENT = new WebSocketClient(wsUrl);
            console.log("LOCAL_WS_CLIENT just initialized...." + wsUrl);
        } else {
            console.log("LOCAL_WS_CLIENT already initialized...." + wsUrl);
        }
        if (!LOCAL_WS_CLIENT.isSocketConnected()) {
            LOCAL_WS_CLIENT.connect();
            console.log("LOCAL_WS_CLIENT just connected...." + wsUrl);
        } else {
            console.log("LOCAL_WS_CLIENT already connected...." + wsUrl);
        }
    } else {
        console.log("URL LOCAL WS is empty or undefined or null..." + wsUrl);
    }
}


function initializedSMISWebWS() {
    //nanti dari smis
    const WebwsUrl = $("#smis-web-ws-url").val();
    console.log("INITIALIZE WS SERVER..." + WebwsUrl);
    if (WebwsUrl != "" && WebwsUrl != null) {
        if (WEB_WS_CLIENT == null) {
            WEB_WS_CLIENT = new SMISWebSocketClient(WebwsUrl);
            console.log("WEB_WS_CLIENT just initialized...." + WebwsUrl);
        } else {
            console.log("WEB_WS_CLIENT already initialized...." + WebwsUrl);
        }
        if (!WEB_WS_CLIENT.isSocketConnected()) {
            WEB_WS_CLIENT.connect();
            console.log("WEB_WS_CLIENT just connected...." + WebwsUrl);
        } else {
            console.log("WEB_WS_CLIENT already connected...." + WebwsUrl);
        }
    } else {
        console.log("URL WEB WS is empty or undefined or null..." + WebwsUrl);
    }
}


$(document).ready(function () {
    console.log("DOCUMEN READY CALLED....");
    onLoadBase();
    smis_navigator_init();
    var notif = $("#smis_notification").html();
    if (notif && notif !== "0") play_sound();
    $('#loading').on('hidden', function () { total_loading = 1; stop = false; dismissLoading(); });
    $('#smis-help-modal').on('hidden', function () { $("#smis-help-modal .modal-body").html(""); });
    $("#search_menu_box")
        .keyup(function () {
            var filter = $(this).val().toLowerCase();
            $("div#sidebar > ul > li").each(function () {
                if (!filter) return $(this).removeClass("hide");
                var html = $(this).children().eq(0).html();
                var name = html.slice(html.indexOf("</i>") + 4).trim().toLowerCase();
                $(this).toggleClass("hide", name.lastIndexOf(filter) === -1);
            });
        })
        .focus(function () { $(this).val(""); });
    try {
        $('#summernote').summernote({
            height: 400,
            minHeight: 300,
            onImageUpload: function (files, editor, welEditable) { sendFile(files[0], editor, welEditable); },
            toolbar: [
                ['insert', ['table', 'picture', 'link', 'video', 'hr']],
                ['fontsize', ['fontsize']],
                ['style', ['fontname', 'bold', 'italic', 'underline', 'strikethrough', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['height', ['height']],
                ['misc', ['fullscreen', 'codeview', 'undo', 'redo', 'help']]
            ]
        });
    } catch (e) { }
    try {
        $("#color_slider, #color_grayscale").slider().on('slideStop', changeColor);
        $("#color_invert").on("change", changeColor);
        $("div#navigator .dropdown-toggle").mouseover(function () { $(this).trigger("click"); });
    } catch (e) { }
    setAjaxTimeOutDefault();
});
