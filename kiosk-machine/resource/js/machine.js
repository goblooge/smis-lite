var cur_id = 0;
$(document).ready(function(){
    machine.extra = function(id){
        cur_id = id;
        machine.chooser('machine','machine','extra',extra,'Extra','half_model');
    };
    extra.addRegulerData = function(x){
        x['id_machine'] = cur_id;
        return x;
    }

    machine.refill = function(id){
        var j = this.getRegulerData();
        j['action'] = "refill_payment";
        j['command'] = "refill";
        j['id_machine'] = id;
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.payment = function(id){
        var j = this.getRegulerData();
        j['action'] = "refill_payment";
        j['command'] = "payment";
        j['id_machine'] = id;
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.qrcode = function(id){
        var j = this.getRegulerData();
        j['action'] = "show_qrcode";
        j['id_machine'] = id;
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.generate_token = function(id){
        var j = this.getRegulerData();
        j['action'] = "generate_token";
        j['id_machine'] = id;
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.confirm_dispatch = function(id, command, params, onExecute){
        var mode = $("#kiosk_dispatch_mode").val() || "ask";
        var machineName = $("#machine_name_active").val() || ("Kiosk #" + id);

        if (mode === "wss") {
            return onExecute(1);
        }
        if (mode === "http") {
            return onExecute(0);
        }

        var isWsConnected = (typeof WEB_WS_CLIENT !== "undefined" && WEB_WS_CLIENT !== null && typeof WEB_WS_CLIENT.isSocketConnected === "function" && WEB_WS_CLIENT.isSocketConnected());
        var wsStatusBadge = isWsConnected 
            ? "<span class='label label-success' style='font-size:11px;'><i class='fa fa-check-circle'></i> WSS Online</span>" 
            : "<span class='label label-info' style='font-size:11px;'><i class='fa fa-bolt'></i> Event Ready</span>";

        var dialogHtml = "<div style='font-size:13px; line-height:1.5; text-align:left;'>"
            + "<div style='margin-bottom:12px; padding:10px; background:#f8fafc; border-left:4px solid #0284c7; border-radius:3px;'>"
            + "<div>Perintah: <strong style='font-size:14px; color:#1e293b;'><code>" + command + "</code></strong></div>"
            + "<div>Target Mesin: <strong>" + machineName + "</strong> &nbsp;" + wsStatusBadge + "</div>"
            + (params ? "<div style='margin-top:4px; color:#64748b; font-size:12px; word-break:break-all;'>Param: <code>" + params + "</code></div>" : "")
            + "</div>"
            + "<p style='margin-bottom:8px; font-weight:600; color:#334155;'>Mau dikirim via WSS (Real-Time Event)?</p>"
            + "<div style='display:flex; flex-direction:column; gap:8px; margin-bottom:5px;'>"
            + "<div style='padding:8px 12px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:5px; font-size:12px;'>"
            + "<strong style='color:#15803d;'><i class='fa fa-bolt'></i> Kirim via WSS (Event):</strong><br>"
            + "<span style='color:#166534;'>Data dikirim langsung melalui event <code>machine-event-" + machineName + "</code>. Mesin kiosk menerima perintah seketika tanpa jeda polling.</span>"
            + "</div>"
            + "<div style='padding:8px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:5px; font-size:12px;'>"
            + "<strong style='color:#475569;'><i class='fa fa-clock'></i> Kirim Biasa (HTTP Polling):</strong><br>"
            + "<span style='color:#64748b;'>Disimpan ke antrean database perintah (<code>kiosk_command</code>) untuk di-fetch saat polling berikutnya.</span>"
            + "</div>"
            + "</div>"
            + "</div>";

        if (typeof bootbox !== "undefined" && typeof bootbox.dialog === "function") {
            bootbox.dialog({
                title: "<i class='fa fa-paper-plane text-primary'></i> Konfirmasi Pengiriman Perintah",
                message: dialogHtml,
                buttons: {
                    wss: {
                        label: "<i class='fa fa-bolt'></i> Kirim via WSS (Event)",
                        className: "btn-success",
                        callback: function() {
                            onExecute(1);
                        }
                    },
                    standard: {
                        label: "<i class='fa fa-clock'></i> Kirim Biasa (Polling)",
                        className: "btn-info",
                        callback: function() {
                            onExecute(0);
                        }
                    },
                    cancel: {
                        label: "Batal",
                        className: "btn-default"
                    }
                }
            });
        } else {
            var useWss = confirm("Kirim perintah '" + command + "' via WSS Real-Time Event?\n\n[OK] = Kirim via WSS Event\n[Cancel] = Kirim Biasa (Polling)");
            onExecute(useWss ? 1 : 0);
        }
    };

    machine.gourl = function(id){
        var self = this;
        bootbox.prompt("Put URL here", function(result){ 
            if(result !=null && result!=""){
                self.confirm_dispatch(id, "url", result, function(viaWss){
                    var j = self.getRegulerData();
                    j['action'] = "add_command";
                    j['id_machine'] = id;
                    j['command'] = "url";
                    j['params'] = result;
                    j['via_wss'] = viaWss;
                    showLoading();
                    $.post("",j,function(res){
                        getContent(res);
                        dismissLoading();
                    });        
                });
            }
        });
    }

    machine.add_command = function(id, command, params, forceWss){
        var self = this;
        var p = (typeof params !== "undefined" && params !== null) ? params : '';

        var doSend = function(viaWss) {
            var j = self.getRegulerData();
            j['action'] = "add_command";
            j['id_machine'] = id;
            j['command'] = command;
            j['params'] = p;
            j['via_wss'] = viaWss;
            showLoading();
            $.post("", j, function(res){
                getContent(res);
                dismissLoading();
            });        
        };

        if (typeof forceWss !== "undefined" && forceWss !== null) {
            doSend(forceWss ? 1 : 0);
        } else {
            self.confirm_dispatch(id, command, p, doSend);
        }
    }

    machine.see_settings = function(){
        if($("#setting_see").hasClass("hide")){
            $("#setting_see").removeClass("hide");
        }else{
            $("#setting_see").addClass("hide");
        }
    }

    machine.add_command_asking_param = function(id,command,asking_title){
        var self = this;
        $("#warning").smodal("hide");
        bootbox.prompt({
            title: asking_title, 
            centerVertical: true,
            callback: function(result){ 
                if(result !== null && result !== ""){
                    self.confirm_dispatch(id, command, result, function(viaWss){
                        var j = self.getRegulerData();
                        j['action'] = "add_command";
                        j['id_machine'] = id;
                        j['command'] = command;
                        j['params'] = result;
                        j['via_wss'] = viaWss;
                        showLoading();
                        $.post("",j,function(res){
                            getContent(res);
                            dismissLoading();
                        });  
                    });
                }
                $("#warning").smodal("show");
            }
        }); 
    }

    machine.add_command_id_param_html = function(id,command,id_param){
        var self = this;
        var p = $("#"+id_param).html().replace(/&amp;/g, "&");
        self.confirm_dispatch(id, command, "(HTML Settings)", function(viaWss){
            var j = self.getRegulerData();
            j['action'] = "add_command";
            j['id_machine'] = id;
            j['command'] = command;
            j['params'] = p;
            j['via_wss'] = viaWss;
            showLoading();
            $.post("",j,function(res){
                getContent(res);
                dismissLoading();
            });
        });
    }

    machine.add_command_id_param_val = function(id,command,id_param){
        var self = this;
        var p = $("#"+id_param).val();
        self.confirm_dispatch(id, command, p, function(viaWss){
            var j = self.getRegulerData();
            j['action'] = "add_command";
            j['id_machine'] = id;
            j['command'] = command;
            j['params'] = p;
            j['via_wss'] = viaWss;
            showLoading();
            $.post("",j,function(res){
                getContent(res);
                dismissLoading();
            });
        });
    }

    machine.clear_cashbox = function(id){
        var self = this;
        var machineName = $("#machine_name_active").val() || ("Kiosk #" + id);
        bootbox.confirm("Apakah Anda yakin ingin mengosongkan status Cash Box untuk mesin <strong>" + machineName + "</strong>?", function(confirmed){
            if (confirmed) {
                var j = self.getRegulerData();
                j['action'] = "clear_cashbox";
                j['id_machine'] = id;
                showLoading();
                $.post("",j,function(res){
                    getContent(res);
                    dismissLoading();
                });
            }
        });        
    }

    machine.back = function(){
        $("#print_table_machine").show();
        $("#machine_div_container").hide();
        $("#machine_div").html("");
    }

    machine.detail = function(id){
        var data=this.getRegulerData();
        data['command']='detail';
        data['id']=id;
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            $("#print_table_machine").hide();
            $("#machine_div").html(json);
            $("#machine_div_container").show();
            dismissLoading();
        });
        return this; 
    }

    /** 
    machine.restart = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "restart";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.shutdown = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "shutdown";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }



    machine.shutdown = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "ThreeMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.mins3 = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "ThreeMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.mins6 = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "SixMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.mins8 = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "EightMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.mins10 = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "TenMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }

    machine.mins15 = function(id){
        var j = this.getRegulerData();
        j['action'] = "add_command";
        j['id_machine'] = id;
        j['params'] = "FiveteenMinutes";
        showLoading();
        $.post("",j,function(res){
            getContent(res);
            dismissLoading();
        });        
    }*/

});