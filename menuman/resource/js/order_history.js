var CURRENT_VERSION = 0;
var PRINTER_ = "IposPrinter";
var PRINTER_SIZE = "58";
var check_order = false;
// if(beebTimeOut){
//     clearTimeout(beebTimeOut);
// }
// var print_done = true;
if (typeof (beebTimeOut) === 'undefined') {
    var beebTimeOut;
} else {
    clearTimeout(beebTimeOut);
    beebTimeOut = '';
}
if (typeof (CHECKING_LOCK) === 'undefined') {

} else {
    clearTimeout(CHECKING_LOCK);
    CHECKING_LOCK = '';
}
$(document).ready(function () {
    order_history.play = function () {
        try {
            var audio = document.getElementById("beep");
            audio.play();
        } catch (e) {
            console.log(e);
        }
    }

    order_history.view = function (noloading = false, element = null) {
        var self = this;
        var view_data = this.getViewData();
        view_data['in_summary'] = $("#in_summary").val();
        view_data['in_summary_yesterday'] = $("#in_summary_yesterday").val();
        if (view_data == null) {
            showWarning("Error", this.view_data_null_message);
            return;
        }
        if (!noloading) {
            showLoading();
        }
        $.post('', view_data, function (res) {
            var json = getContent(res);
            if (json == null) {
                setTimeout(function () {
                    smis_reload();
                }, 2500);
            } else {
                if (self.continues_view) {
                    $("#" + self.prefix + "_list").append(json.list);
                } else {
                    $("#" + self.prefix + "_list").html(json.list);
                }
                $("#" + self.prefix + "_pagination").html(json.pagination);
                $("#" + self.prefix + "_number").val(json.number);
                self.initPopover();
            }
            self.afterview(json);
            if (!noloading) {
                dismissLoading();
            }
        });
        return this;
    };

    order_history.stop = function () {
        try {
            var audio = document.getElementById("beep");
            audio.pause();
        } catch (e) {

        }
    }

    order_history.detail = function (id) {
        if (id == "") {
            return;
        }
        $(".picked-list").removeClass("picked-list");
        $("#order_history_list tr").each(function () {
            if ($(this).data("id") == id) {
                $(this).addClass("picked-list");
            }
        });

        order_history.stop();
        var data = this.getRegulerData();
        data['command'] = 'detail';
        data['id'] = id;
        showLoading();
        $.post("", data, function (res) {
            var json = getContent(res);
            dismissLoading();
            //showFullWarning("Detail of "+id,json,"half_model");
        });
        return this;
    };

    order_history.more_option = function (a) {
        order_history.view();
    }

    order_history.afterview = function () {
        $("#bottom-table").html("");
        $(".bottom-result").each(function () {
            var html = $(this).html();
            $("#bottom-table").append("<tr>" + html + "</tr>");
            $(this).remove();
        });
    }

    order_history.reject = function (id) {
        order_history.stop();
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Reject";
        showLoading();
        $.post("", dt, function (res) {
            var json = getContent(res);
            order_history.view();
            dismissLoading();
        });
    };
    order_history.postAction = function (id) {
        $("#detail-loader").html("");
    };
    order_history.retry_receipt = function (id) {
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "retry_receipt";
        showLoading();
        $.post("", dt, function (res) {
            var json = getContent(res);
            dismissLoading();
            if (id) {
                order_history.detail(id);
            }
            order_history.view(true);
        });
    };
    // order_history.del = function (id) {
    //     order_history.stop();
    //     hideWarning();
    //     var dt = this.getRegulerData();
    //     dt['id'] = id;
    //     dt['command'] = "del";
    //     showLoading();
    //     $.post("", dt, function (res) {
    //         var json = getContent(res);
    //         $("#detail-loader").html("");
    //         order_history.view();
    //         dismissLoading();
    //     });
    // };

    order_history.accept = function (id) {
        hideWarning();
        order_history.stop();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Accept";
        $("#beep_container").hide();
        showLoading();
        if ($("#print_on_accept_button").val() == "1"){
            console.log('printing data');
            order_history.printelement(id);                   
        } 
        $.post("", dt, function (res) {
            var json = getContent(res);
            order_history.afterview = function () {
                $("#bottom-table").html("");
                $(".bottom-result").each(function () {
                    var html = $(this).html();
                    $("#bottom-table").append("<tr>" + html + "</tr>");
                    $(this).remove();
                });

                order_history.detail(id);
                /**saleh suggest only when click accept button it will print */
                // order_history.printelement(id);
            };
            
            order_history.view();
            dismissLoading();
        });

    };

    order_history.check_beep = function () {
        if ($("#in_summary").val() == "1") {
            return;
        }
        if (beebTimeOut) {
            clearTimeout(beebTimeOut);
            beebTimeOut = '';
        }
        if ($("#on_order_history").val() == "1") {
            var dt = this.getRegulerData();
            dt['command'] = "check_beep";
            try {
                
                _droidsmis.periodicCheck(1);
            } catch (error) {
                
            }
            $.post("", dt, function (res) {
                try {
                    
                    _droidsmis.periodicCheck(0);
                } catch (error) {
                    
                }
                try {
                    var json = getContent(res);
                    var cvers = Number(json.vers);
                    if (CURRENT_VERSION == 0) {
                        CURRENT_VERSION = cvers;
                    } else if (cvers != 0 && CURRENT_VERSION < cvers) {
                        smis_clear_cache(cvers);
                    }
                    if (json.total != 0) {
                        order_history.show_beep(json.total, json.html);
                        if (json.auto_print == "0") {
                            var qty = Number(json.auto_print_qty);
                            // console.log(qty, '##');
                            /*

                            Saleh : Test megapos kitchen
                            Nurul : test megapos kitchen

                            while(qty>0){
                                qty--;                            
                                order_history.printelement(json.auto_print_id);
                            }*/

                            /** comment this to print automatically without accept */
                            if ($("#print_on_accept_button").val() == "0"){

                                if (qty > 0) {
                                    order_history.printelement(json.auto_print_id);
                                }
                            }

                            //order_history.printelement(json.auto_print_id);
                            //order_history.printelement(json.id);
                        }

                        beebTimeOut = setTimeout(function () {
                            clearTimeout(beebTimeOut);
                            order_history.stop();
                            order_history.check_beep();
                        }, 6000);
                    } else if (json.auto_print_paid != "0") {
                        var id_autopaid = json.auto_print_paid;
                        var number_autopaid = json.auto_print_paid_number;
                        order_history.printelement_paid(id_autopaid);
                        //todo shout out the number here
                        paid_audio(number_autopaid);
                        beebTimeOut = setTimeout(function () {
                            clearTimeout(beebTimeOut);
                            order_history.stop();
                            order_history.check_beep();
                        }, 6000);
                    } else {
                        order_history.stop();
                        beebTimeOut = setTimeout(function () {
                            clearTimeout(beebTimeOut);
                            order_history.check_beep();
                        }, 6000);
                    }
                    dismissLoading();
                } catch (e) {
                    dismissLoading();
                    hideWarning();
                    order_history.stop();
                    beebTimeOut = setTimeout(function () {
                        clearTimeout(beebTimeOut);
                        order_history.check_beep();
                    }, 4000);

                }
            });


        }
    };

    order_history.show_beep = function (total, html) {
        console.log('beeeeeeeeeeeeeeeeeeeeeep');
        $("#beep_container #detail_beep").html(html)
        $("#total_beep").html(total);
        $("#beep_container").show();
        order_history.play();
    }

    order_history.hide_beep = function () {
        $("#beep_container").hide();
        order_history.stop();
        order_history.view();
        beebTimeOut = setTimeout(function () {
            if (beebTimeOut) {
                clearTimeout(beebTimeOut);
            }
            order_history.check_beep();
        }, 8000);
    }

    order_history.check_beep();
    // if (_smisdroid.isOnApps()) {
    if (true) {
        if ($("#printername").val().trim() != "") {
            PRINTER_ = $("#printername").val().trim();
        }
        if ($("#printersize").val().trim() != "") {
            PRINTER_SIZE = $("#printersize").val().trim();
        }
        order_history.printelement = function (id) {
            var data = this.getRegulerData();
            data['command'] = 'print-element';
            data['action'] = 'order_mini';
            data['printersize'] = 80;
            // data['printersize'] = PRINTER_SIZE;
            data['slug'] = 'print-element';
            data['id'] = id;
            $.post("", data, function (res) {

                var json = getContent(res);
                if (json == null) return;
                // _smisdroid.putList(json);
                // _smisdroid.commitPrintList(PRINTER_);
                data['action'] = 'order_mini_section';
                $.post("", data, function (res) {
                    var json = getContent(res);
                    if (json == null) return;
                    for (var d of json) {
                        _smisdroid.putList(d.data);
                        _smisdroid.commitPrintList(d.printer);
                    }
                });

            });
            return this;
        };


        order_history.printelement_paid = function (id) {
            var data = this.getRegulerData();
            data['command'] = 'print-element';
            data['is_paid'] = '1';
            data['action'] = 'order_mini';
            data['printersize'] = PRINTER_SIZE;
            data['slug'] = 'print-element';
            data['id'] = id;
            $.post("", data, function (res) {
                var json = getContent(res);
                if (json == null) return;
                _smisdroid.putList(json);
                _smisdroid.commitPrintList(PRINTER_);
                data['action'] = 'order_mini_section';
                $.post("", data, function (res) {
                    var json = getContent(res);
                    if (json == null) return;
                    for (var d of json) {
                        _smisdroid.putList(d.data);
                        _smisdroid.commitPrintList(d.printer);
                    }
                });
                order_history.detail(id);
            });
            return this;
        };
    } else {
        order_history.printelement = function (id) {
            var data = this.getRegulerData();
            data['command'] = 'print-element';
            data['slug'] = 'print-element';
            data['id'] = id;
            $.post("", data, function (res) {
                var json = getContent(res);
            });
        }

        order_history.printelement_paid = function (id) {
            var data = this.getRegulerData();
            data['command'] = 'print-element';
            data['slug'] = 'print-element';
            data['id'] = id;
            data['is_paid'] = '1';
            $.post("", data, function (res) {
                var json = getContent(res);
            });
        }
    }
    order_history.view();

});


function on_no_connectivity() {
    periodicReload(0);
    $("#no-connectivity").show();
}

function on_online() {
    reload_page();
}

function on_offline() {
    on_no_connectivity();
}

function showLoading() { }
