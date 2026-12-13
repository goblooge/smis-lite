
function Payment(){
	this.initialize();
};

Payment.prototype.initialize = function(){
    this.reset();
};

Payment.prototype.reset = function(){
    this.p_cost             = 0;
    this.p_left             = 0;
    this.p_cash             = 0;
    
    this.p_online           = 0;
    this.p_cash_process     = false;
    this.p_online_process   = false;
    
    this.p_payment          = 0;
    this.p_machine          = "";
    this.p_online_tid       = "";
    this.p_manual           = 0;
    this.p_change           = 0;
    this.p_membership       = "";
    this.p_pin              = "";
    this.p_deposit          = 0;
    this.p_payout           = 0; //cash payout
    this.t_page             = "";
    this.p_callback         = null;
    this.repaint();
}

Payment.prototype.setPage = function(tpage){
    this.t_page       = tpage;
}

Payment.prototype.setMebership = function(bcode){
    this.p_membership       = bcode;
}

Payment.prototype.getPaymentLeft = function(){
    return this.p_left;
}

Payment.prototype.doPayout = function(amount){
    if(_smisdroid.isOnApps()){
        this.doPaymentOnAndroid(amount);
    }else{
        this.doPaymentOnWeb(amount);
    }   
}

Payment.prototype.doPaymentOnAndroid = function(amount){
    _smisdroid.setAmountOnBillAcceptor(amount);
}

Payment.prototype.doPaymentOnWeb = function(amount){
    amount = amount.toFixed(2);
    var self = this;
    var d = new Date();
    var month = d.getMonth()+1;
    if(month<10){
        month = "0"+month;
    }

    var dte = d.getDate();
    if(dte<10){
        dte = "0"+dte;
    }

    var hour = d.getHours();
    if(hour<10){
        hour = "0"+hour;
    }

    var min = d.getMinutes();
    if(min<10){
        min = "0"+min;
    }

    var sec = d.getSeconds();
    if(sec<10){
        sec = "0"+sec;
    }

    var timestamp1 = d.getFullYear()+"-"+month+"-"+dte+"%20"+hour+"%3A"+min+"%3A"+sec;
    var timestamp2 = d.getFullYear()+"-"+month+"-"+dte+" "+hour+":"+min+":"+sec;

    var tk = MD5(timestamp2+"#"+_code);
    var xxurl =  "http://"+_kiosk_url+":"+_port+"/?authdate="+timestamp1+"&&authtoken="+tk+"&&request=payout&&payout_value="+amount;
    showLoading();
    
    /*$.ajax({
        url: xxurl,
        data: {},
        type: 'GET',
        crossDomain: true,
        timeout:5000,
        success: function(res) {  
            var json = $.parseJSON(res);
        },
        complete : function(res){
            dismissLoading();
        }        
    });*/

    $.post(xxurl,{},
        function(res) {
            var json = $.parseJSON(res);
             dismissLoading();
        }
    );
}

Payment.prototype.get_acceptor = function(){
    var self = this;
    console.log("[KIOSK PAYMENT] get_acceptor start", {
        app: _smisdroid.isOnApps(),
        url: typeof _kiosk_url === "undefined" ? undefined : _kiosk_url,
        port: typeof _port === "undefined" ? undefined : _port,
        codePresent: typeof _code !== "undefined" && !!_code
    });
    if(_smisdroid.isOnApps()){
        _smisdroid.getBillAcceptorMachineCallback = function(__machine){
            self.setMachine(__machine);
            if(self.p_machine==""){
                $(".btn-cash").addClass("hide");
            }else{
                $(".btn-cash").removeClass("hide");
            }
            $("#fp-payment").show("fast");
        };
        _smisdroid.getBillAcceptorMachine();
        return;
    } 
    var d = new Date();
    var month = d.getMonth()+1;
    if(month<10){
        month = "0"+month;
    }

    var dte = d.getDate();
    if(dte<10){
        dte = "0"+dte;
    }

    var hour = d.getHours();
    if(hour<10){
        hour = "0"+hour;
    }

    var min = d.getMinutes();
    if(min<10){
        min = "0"+min;
    }

    var sec = d.getSeconds();
    if(sec<10){
        sec = "0"+sec;
    }

    var timestamp1 = d.getFullYear()+"-"+month+"-"+dte+"%20"+hour+"%3A"+min+"%3A"+sec;
    var timestamp2 = d.getFullYear()+"-"+month+"-"+dte+" "+hour+":"+min+":"+sec;

    var tk = MD5(timestamp2+"#"+_code);
    var xxurl =  "http://"+_kiosk_url+":"+_port+"/?authdate="+timestamp1+"&&authtoken="+tk+"&&request=run_machine&&from=payment.js";
    console.log("[KIOSK PAYMENT] run_machine request", { endpoint: "http://"+_kiosk_url+":"+_port+"/", request: "run_machine" });
    console.log("[KIOSK PAYMENT] run_machine full URL (copy for local test)", xxurl);
    //showLoading();
    
    /*$.ajax({
        url: xxurl,
        data: {},
        type: 'GET',
        crossDomain: true,
        timeout:500000,
        success: function(res) {  
            var json = $.parseJSON(res);
            var detectedMachine = json && typeof json.machine === "string" ? json.machine.trim() : "";
            if(!json || json.status !== "ok" || detectedMachine === ""){
                self.setMachine("");
                console.warn("[KIOSK PAYMENT] machine detection rejected", {
                    status: json && json.status,
                    machine: detectedMachine,
                    response: json
                });
            }else{
                self.setMachine(detectedMachine);
            }
        },
        fail : function(res){
            self.setMachine("");
        },
        error : function(){
            self.setMachine("");
        },
        complete : function(res){
            if(self.p_machine==""){
                $(".btn-cash").addClass("hide");
            }else{
                $(".btn-cash").removeClass("hide");
            }
            $("#fp-payment").show("fast");
            //dismissLoading();
        }        
    });*/

    self.setMachine("");
    $.ajax({
        url: xxurl,
        type: "GET",
        crossDomain: true,
        timeout: 5000,
        dataType: "text"
    }).done(function(res) {
           console.log("[KIOSK PAYMENT] run_machine raw response", res);
           var json;
           try {
               json = typeof res === "string" ? JSON.parse(res) : res;
           } catch(parseError) {
               console.error("[KIOSK PAYMENT] run_machine response is not valid JSON", parseError);
               self.setMachine("");
               return;
           }
           console.log("[KIOSK PAYMENT] run_machine response", json);
            if(json==null){
                //no bridging
            }else if(json['machine']==""){
                //connect but failed
                //showWarning("Machine System Failed",json['message']);
            }else{
               self.setMachine(json['machine']);
            }

            if(self.p_machine==""){
                console.warn("[KIOSK PAYMENT] machine name empty; cash polling not started");
                $(".btn-cash").addClass("hide");
            }else{
                $(".btn-cash").removeClass("hide");
                console.log("[KIOSK PAYMENT] machine detected; starting cash polling", self.p_machine);
                self.runCashProcess();
            }
            $("#fp-payment").show("fast");
    }).fail(function(xhr, status, error){
        console.error("[KIOSK PAYMENT] run_machine request failed", {status: status, error: error, httpStatus: xhr && xhr.status});
    });

};



Payment.prototype.addManual =  function(value){
    value = Number(value);
    if(value==-1){
        value = this.p_cost;
        this.p_manual += Number(value);
    }else if(value==-2){
        var self = this;
        virtual_money($("#"));
        set_virtual_money_callback(function(num){
            self.addManual(num);
        });
    }else{
        this.p_manual += Number(value);
    }
    this.calculate();
    return this;
};

Payment.prototype.clearManual =  function(){
    this.p_manual = 0;
    this.calculate();
    return this;
};


Payment.prototype.setMachine =  function(machine){
    this.p_machine = machine;
    console.log(this.p_machine+" set as machine");
    return this;
};


Payment.prototype.setCost =  function(cost){
    console.log("Set Cost "+cost);
    this.p_cost = cost;
    return this;
};
/*
Payment.prototype.showtab = function(){
    this.runCashProcess();
  
    $(".p_pad").hide();
    $(".p_"+pym+"_pad").show('fast');

    $(".bgh-big-button").removeClass("active");
    $(e).addClass("active");
    if(pym=="cash"){
        if(this.p_machine==""){
            $(".btn-cash").addClass("hide");
        }else{
            $(".btn-cash").removeClass("hide");
            this.runCashProcess();
        }
    }else if(pym=="online"){
        this.calculate();
        this.runOnlineProcess();
    }else if(pym=="paypal"){
        this.showPaypal();
    }
};*/

Payment.prototype.spin = function(){
    if(this.p_cash_process || this.p_online_process){
        $("#spinner").addClass("fa-spin");
    }else{
        $("#spinner").removeClass("fa-spin");
    }
};

Payment.prototype.setCallBack =  function(callback){
    this.p_callback = callback;
    return this;
};

Payment.prototype.repaint = function(){
    this.p_change = 0;
    if(this.p_left<0){
        this.p_change = Math.abs(this.p_left);
        this.p_left = 0;
    }

    $("#p_cost").html(Number(this.p_cost).toFixed(2));
    $("#p_left").html(Number(this.p_left).toFixed(2));
    $("#p_cash").html(Number(this.p_cash).toFixed(2));
    $("#p_payment").html(Number(this.p_payment-this.p_change).toFixed(2));
    $("#fix-cost").html(Number(this.p_cost).toFixed(2));
    $("#change").html(Number(this.p_change).toFixed(2));
    return this;
};


Payment.prototype.calculate = function(){
    this.p_payment  = this.p_cash + this.p_online + this.p_manual + this.p_deposit;
    this.p_left     = this.p_cost - this.p_payment;
    this.repaint();
    return this;
};

Payment.prototype.show = function(){
    this.calculate();    
    this.get_acceptor();
    return this;
}

Payment.prototype.hide = function(){
    $("#fp-payment").hide();
    this.p_online_process = false;
    this.p_cash_process = false;
    return this;
}

Payment.prototype.addData = function(name,value){
    this.p_data[name] = value;
    return this;
};

Payment.prototype.isPaid = function(){
    console.log("IS_PAID "+this.p_cost+" == "+this.p_payment);
    if(this.p_cost==0){
        return false;
    }
    if(this.p_cost==this.p_payment){
        return true;
    }
    if(this.p_cost<this.p_payment){
        this.p_payout = this.p_payment-this.p_cost;
        return true;
    }
    return false;
}

Payment.prototype.runCashProcess = function(){
    console.log("Run Cash Process "+this.p_cash_process);
    if(typeof this.p_machine !== "string" || this.p_machine.trim() === ""){
        console.error("[KIOSK PAYMENT] cash polling blocked: machine name is missing");
        this.p_cash_process = false;
        return;
    }
    if(this.p_cash_process==false){
        this.p_cash_process = true;
        this.p_online_process = false;
        this.cashProcess();
        this.spin();
    }
}

Payment.prototype.runManualProcess = function(){
    this.p_cash_process = false;
    this.p_online_process = false;
}

Payment.prototype.stopCashProcess = function(){
    this.p_cash_process = false;
}


Payment.prototype.credit_card = function(){
    var data            = this.getRegulerData();
    data['machine']     = this.p_machine;
    data['action']      = "pay_online";
    data['amount']      = this.p_left;
    data['c_number']    = $("#cc_number").val();
    data['c_expired']   = $("#cc_year").val()+"-"+$("#cc_month").val();
    data['c_cvc']       = $("#cc_cvc").val(); 
    data['desc']        = getDescription();
    
    var self        = this;
    showLoading();
    $.post("",data,function(res){
        var json        = getContent(res);
        if(json.status=="1"){
            self.p_online = self.p_left;
            self.p_left   = 0;            
            $("#cc_number").val("");
            $("#cc_year").val("");
            $("#cc_month").val("");
            $("#cc_cvc").val(""); 
            self.p_online_tid =  json.tid;
            self.paymentDone();
        }
        dismissLoading();
    });
}

Payment.prototype.runOnlineProcess = function(){
    if(this.p_online_process==false){
        this.p_online_process = true;
        this.p_cash_process = false;
    }
}

Payment.prototype.stopOnlineProcess = function(){
    this.p_online_process = false;
}

Payment.prototype.cashProcess = function(){
    if(this.p_cash_process==false){
        this.spin();
        return;
    }
    var data        = this.getRegulerData();
    data['machine']  = this.p_machine;
    data['action']  = "bill_acceptor_check";
    var self        = this;
    console.log("[KIOSK PAYMENT] bill_acceptor_check request", {
        machine: self.p_machine,
        cost: self.p_cost,
        payment: self.p_payment,
        left: self.p_left
    });
    //showLoading();    
    $.post("",data,function(res){
        var json        = getContent(res);
        var money_get   = Number(json.money);
        console.log("[KIOSK PAYMENT] bill_acceptor_check response", {
            machine: self.p_machine,
            money: money_get,
            cost: self.p_cost,
            payment: self.p_payment
        });
        var cur_insert  = self.p_payment;
        var total       = self.p_cost;
        
        if(cur_insert<money_get){
            self.setCash(money_get);
            play_sound();
        }
        //dismissLoading();
        if(self.isPaid()){
            if(self.p_payout>0){
                self.doPayout(self.p_payout);
            }
            self.paymentDone();
        }else{
            setTimeout(function(){
                self.cashProcess();
            },self.getDelay() );
        }
    }).fail(function(xhr, status, error){
        console.error("[KIOSK PAYMENT] bill_acceptor_check failed", {
            status: status,
            error: error,
            httpStatus: xhr && xhr.status
        });
        if(self.p_cash_process){
            setTimeout(function(){ self.cashProcess(); }, self.getDelay());
        }
    });
};

Payment.prototype.getDelay = function(){
    var delay = 3000;//Number($("#delay-bill-acceptor").val())*1000;
    return delay;
};

Payment.prototype.processRun = function(){
    $("#spinner").addClass("fa-spin");
};

Payment.prototype.processStop = function(){
    $("#spinner").removeClass("fa-spin");
};

Payment.prototype.getRegulerData = function(){
    var data = {
        page               : this.t_page,
        prototype_implement: "",
        prototype_slug     : "",
        prototype_name     : ""
    }
    return data;    
};

Payment.prototype.getPaymentResume = function(){
    var data = {};
    data['cost']            = this.p_cost;
    data['cash']            = this.p_cash;
    data['online']          = this.p_online;
    data['online_tid']      = this.p_online_tid;
    data['machine']         = this.p_machine;
    data['manual']          = this.p_manual;
    data['paid_change']     = this.p_change;
    data['membership']      = this.p_membership;
    data['pin']             = this.p_pin;
    data['deposit']         = this.p_deposit;
     
    data['callback']        = 0;
    if(this.going_to_link==1){
        data['callback']        = 1;    
    }
    return data;
};

Payment.prototype.getRegulerData = function(){
    var data = {
        page               : this.t_page,
        prototype_implement: "",
        prototype_slug     : "",
        prototype_name     : ""
    }
    return data;
}

Payment.prototype.getDeposit = function(){
    var self = this;
    var data            = this.getRegulerData();
    data['action']      = "check_deposit";
    data['membership']  = this.p_membership;
    data['pin']         = $("#pin_deposit").val();
    showLoading();
    $.post("",data,function(res){
        var res = getContent(res);
        if(res!=null){
            let total_deposit = Number(res);
            self.p_deposit = 0;
            if(self.p_left<=total_deposit){
                self.p_deposit = self.p_left;
                $("#total_deposit").val(total_deposit);
                $("#deposit_used").val(self.p_left);
                $("#deposit_balance").val(total_deposit-self.p_left);
                self.p_pin = data['pin'];
                self.calculate();
                self.paymentDone();
            }else{
                self.p_deposit = total_deposit;
                $("#total_deposit").val(total_deposit);
                $("#deposit_used").val(total_deposit);
                $("#deposit_balance").val(0);
                self.p_pin = data['pin'];
                self.calculate();
            }
        }
        dismissLoading();
    });
};

Payment.prototype.paymentDone = function(){
    if(typeof this.p_callback === "function" ){
        var data = this.getPaymentResume();        
        this.p_callback(data);
        this.hide();
    }
    console.log("Call Back : "+this.p_callback);
};

Payment.prototype.saveManual = function(){
    this.paymentDone();
}


Payment.prototype.setCash = function(cash){
    this.p_cash = cash;
    this.calculate();
};

Payment.prototype.paypal = function(){
    /**do paypal thing here */
    self.p_online = self.p_left;
    self.p_left   = 0;
    self.calculate();
    self.paymentDone();
};

Payment.prototype.getCurrency=function(machine_name){
    var self = this;
    var data            = this.getRegulerData();
    data['action']      = "get_machine_currency";
    data['machine']     = machine_name;
    showLoading();
    $.post("",data,function(ress){
        var res = getContent(ress);
        if(res!=null){
            if(typeof self.p_callback === "function" ){  
                self.p_callback(machine_name,res);
                hideWarning();
            }
        }
        dismissLoading();
    });
}

Payment.prototype.detectMachineName = function(){
    var self = this;
    if(_smisdroid.isOnApps()){
        _smisdroid.getBillAcceptorMachineCallback = function(__machine){
            self.setMachine(__machine);
            if(self.p_machine==""){
                showWarning("Machine Detector Failed","the machine name empty")
            }else{
                self.getCurrency(__machine);
            }
        };
        _smisdroid.getBillAcceptorMachine();
        return;
    } 
    var d = new Date();
    var month = d.getMonth()+1;
    if(month<10){
        month = "0"+month;
    }

    var dte = d.getDate();
    if(dte<10){
        dte = "0"+dte;
    }

    var hour = d.getHours();
    if(hour<10){
        hour = "0"+hour;
    }

    var min = d.getMinutes();
    if(min<10){
        min = "0"+min;
    }

    var sec = d.getSeconds();
    if(sec<10){
        sec = "0"+sec;
    }

    var timestamp1 = d.getFullYear()+"-"+month+"-"+dte+"%20"+hour+"%3A"+min+"%3A"+sec;
    var timestamp2 = d.getFullYear()+"-"+month+"-"+dte+" "+hour+":"+min+":"+sec;

    var tk = MD5(timestamp2+"#"+_code);
    var xxurl =  "http://"+_kiosk_url+":"+_port+"/?authdate="+timestamp1+"&&authtoken="+tk+"&&request=get_machine";
    //showLoading();
    
    /*$.ajax({
        url: xxurl,
        data: {},
        type: 'GET',
        crossDomain: true,
        timeout:5000,
        success: function(res) {  
            var json = $.parseJSON(res);
            if(json==null){
                //no bridging
                showWarning("Machine Detector Failed","No Bridging Detected");
            }else if(json['machine']==""){
                showWarning("Machine Name Empty","Machine name was not set ");
            }else{
               self.setMachine(json['machine']);
               self.getCurrency(json['machine']);
            }
        },
        fail : function(res){
            self.setMachine("");
            showWarning("Failed Detect Machine","we failed to connect with machine");
        },
        error : function(){
            self.setMachine("");
            showWarning("Error Detect Machine","we get error to connect with machine");
        },
        complete : function(res){
            //dismissLoading();
        }        
    });*/

     self.setMachine("");
     $.post(xxurl,{},
        function(res) {
            var json = $.parseJSON(res);
            if(json==null){
                //no bridging
                showWarning("Machine Detector Failed","No Bridging Detected");
            }else if(json['machine']==""){
                showWarning("Machine Name Empty","Machine name was not set ");
            }else{
               self.setMachine(json['machine']);
               self.getCurrency(json['machine']);
            }
        }
    );

};

/*
Payment.prototype.showPaypal = function(){
    var self = this;
    $("#paypal-container").html("<div id='paypal-button' ></div>");    
    $.getScript( "https://www.paypalobjects.com/api/checkout.js", function( data, textStatus, jqxhr ) {
        paypal.Button.render({
            // Configure environment
            env: 'sandbox',
            client: {
              sandbox: $("#boba-paypal-client-sandbox").val(),
              production: $("#boba-paypal-client-production").val()
            },
            // Customize button (optional)
            locale: 'en_US',
            style: {
              size: 'responsive',
              color: 'white',
              shape: 'pill',
            },
        
            // Enable Pay Now checkout flow (optional)
            commit: true,
        
            // Set up a payment
            payment: function(data, actions) {
              return actions.payment.create({
                transactions: [{
                  amount: {
                    total: ""+self.getPaymentLeft(),
                    currency: $("#boba-paypal-currency").val()
                  }
                }]
              });
            },
            // Execute the payment
            onAuthorize: function(data, actions) {
                console.log(data);
              return actions.payment.execute().then(function() {
                // Show a confirmation message to the buyer
                //window.alert('Thank you for your purchase!');
                _payment.paypal();
              });
            }
          }, '#paypal-button');
    });    
};*/
