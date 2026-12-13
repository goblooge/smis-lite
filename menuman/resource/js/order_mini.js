
var PRINTER_ = "IposPrinter";
var CURRENT_VERSION = 0;
var PRINTER_SIZE = "58";
var beebTimeOut = '';
var check_order = false;
if(typeof (beebTimeOut)==='undefined' ){     
    var beebTimeOut;
}else{
    clearTimeout(beebTimeOut);
    beebTimeOut='';
}
if(typeof (CHECKING_LOCK)==='undefined' ){     
    
}else{
    clearTimeout(CHECKING_LOCK);
    CHECKING_LOCK='';
}
$(document).ready(function(){
    if(typeof (CHECKING_LOCK)==='undefined' ){     
        
    }else{
        clearTimeout(CHECKING_LOCK);
        CHECKING_LOCK='';
    }

    if($("#printername").val().trim()!=""){
        PRINTER_ = $("#printername").val().trim();
    }
    if($("#printersize").val().trim()!=""){
        PRINTER_SIZE = $("#printersize").val().trim();
    }
    order_mini.play = function(){
        try{
            var audio = document.getElementById("beep");
            audio.play();    
        }catch(e){
            console.log(e);
        }
    }

    order_mini.stop = function(){
        try{
            var audio = document.getElementById("beep");
            audio.pause();    
        }catch(e){

        }
    }

    order_mini.detail=function(id){
        if(id==""){
            return;
        }
        $(".picked-list").removeClass("picked-list");
        $("#order_mini_list tr").each(function(){
            if($(this).data("id")==id){
                $(this).addClass("picked-list");
            }
        });

        order_mini.stop();
        var data=this.getRegulerData();
        data['command']='detail';
        data['id']=id;
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            dismissLoading();
            //showFullWarning("Detail of "+id,json,"half_model");
        });
        return this;
    };

    order_mini.more_option=function(a){
        order_mini.view();
    }

    order_mini.view=function(noloading=false,element=null){	

        if(typeof (CHECKING_LOCK)==='undefined' ){     
        
        }else{
            clearTimeout(CHECKING_LOCK);
            CHECKING_LOCK='';
        }

        var self		= this;
        var view_data	= this.getViewData();
        if(view_data==null){
            showWarning("Error",this.view_data_null_message);
            return;
        }
        if(!noloading){
            showLoading();
        }
        $.post('',view_data,function(res){
            var json=getContent(res);
            if(json==null) {
                setTimeout(function(){
                    smis_reload();
                },2500);
            }else{
                if(self.continues_view){
                    $("#"+self.prefix+"_list").append(json.list);
                }else{
                    $("#"+self.prefix+"_list").html(json.list);
                }
                $("#"+self.prefix+"_pagination").html(json.pagination);	
                $("#"+self.prefix+"_number").val(json.number);
                self.initPopover();
            }
            self.afterview(json);
            if(!noloading){
                dismissLoading();
            }
        });
        return this;
    };


    order_mini.afterview = function(){
        $("#bottom-table").html("");
        $(".bottom-result").each(function(){
            var html = $(this).html();
            $("#bottom-table").append("<tr>"+html+"</tr>");
            $(this).remove();
        });
    }

    order_mini.reject=function(id){
        order_mini.stop();
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Reject";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            order_mini.view();
            //order_mini.check_beep();
            dismissLoading();
        });
    };

    order_mini.accept=function(id){
        order_mini.stop();
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Accept";
        showLoading();
        if ($("#print_on_accept_button").val() == "1"){                
            // qty--;  
            order_mini.printelement(id);
            console.log('Order Printed');                               
        }
        $.post("",dt,function(res){
            var json = getContent(res);
            //order_mini.afterview = function(){
            //    order_mini.detail(id);
            //};
            
            order_mini.view();
            //order_mini.check_beep();
            //setTimeout(function(){
            //    order_mini.printelement(id);
            //},1000);
            dismissLoading();
        });
        
    };
    
    // order_mini.del=function(id){
    //     order_history.stop();
    //     hideWarning();
    //     var dt = this.getRegulerData();
    //     dt['id'] = id;
    //     dt['command'] = "del";
    //     showLoading();
    //     $.post("",dt,function(res){
    //         var json = getContent(res);
    //         $("#detail-loader").html("");
    //         order_history.view();
    //         dismissLoading();
    //     });
    // };
    order_mini.postAction = function (id) {
        $("#detail-loader").html("");
    };
    order_mini.retry_receipt = function(id){
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "retry_receipt";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            order_mini.view(true);
            dismissLoading();
        });
    };
    order_mini.check_beep=function(){
        if(typeof (CHECKING_LOCK)==='undefined' ){     
        
        }else{
            clearTimeout(CHECKING_LOCK);
            CHECKING_LOCK='';
        }
        if(typeof (beebTimeOut)==='undefined' ){     
        
        }else{
            clearTimeout(beebTimeOut);
            beebTimeOut='';
        }
        
        if($("#on_order_mini").val()=="1"){
            var dt = this.getRegulerData();
            dt['command'] = "check_beep";
            try {
                
                _droidsmis.periodicCheck(1);
            } catch (error) {
                
            }
            $.post("",dt,function(res){
                try {
                    
                    _droidsmis.periodicCheck(0);
                } catch (error) {
                    
                }
                try{            
                    var json = getContent(res);
                    console.log(res);
                    var cvers = Number(json.vers);
                    if(CURRENT_VERSION==0){
                        CURRENT_VERSION = cvers;
                    }else if(cvers!=0 && CURRENT_VERSION<cvers){
                        smis_clear_cache(cvers);
                    }

                    if(json.total!=0){
                        order_mini.show_beep(json.total,json.html);
                        if(json.printername!=""){
                            PRINTER_ =  json.printername;
                        }
                        if(json.auto_print=="0"){
                            var qty = Number(json.auto_print_qty);
                            if ($("#print_on_accept_button").val() == "0"){
                                if(qty>0){
                                    // qty--;  
                                    order_mini.printelement(json.auto_print_id);
                                    console.log('Order Printed');                          
                                }
                            }
                            // while(qty>0){
                            //     qty--;                            
                            //     order_mini.printelement(json.auto_print_id);
                            // }
                        }
                       
                        //order_mini.print(); //automatically print it
                        beebTimeOut = setTimeout(function(){ 
                            clearTimeout(beebTimeOut);                           
                            order_mini.stop();
                            order_mini.check_beep();
                        },6000);
                        // setTimeout(function(){
                        //     order_mini.stop();
                        //     order_mini.check_beep();
                        // },10000);
                    }else if(json.auto_print_paid!="0"){
                        var id_autopaid = json.auto_print_paid;
                        var number_autopaid = json.auto_print_paid_number;
                        order_mini.printelement_paid(id_autopaid);
                         //todo shout out the number here
                         paid_audio(number_autopaid);
                         beebTimeOut = setTimeout(function(){
                            clearTimeout(beebTimeOut);
                            order_mini.stop();
                            order_mini.check_beep();
                        },6000);
                    }else{
                        beebTimeOut = setTimeout(function(){
                            clearTimeout(beebTimeOut);
                            order_mini.stop();
                            order_mini.check_beep();
                        },6000);
                    }
                    dismissLoading();
                }catch(e){
                    console.log(e);
                    dismissLoading();
                    hideWarning();
                    order_mini.stop();
                    beebTimeOut = setTimeout(function(){
                        clearTimeout(beebTimeOut);
                        order_mini.check_beep();
                    },4000);
                }
            });
            
        }
    };

    order_mini.show_beep = function(total,html){
        $("#beep_container #detail_beep").html(html)
        $("#total_beep").html(total);
        $("#beep_container").show();
        order_mini.play();
    }

    order_mini.hide_beep = function(){
        $("#beep_container").hide();
        $("#beep_container").removeClass("showing");
        order_mini.stop();
        order_mini.view();
        //setTimeout(function(){
        //    order_mini.check_beep();
        //},8000);
    }

    order_mini.printelement=function(id){
        var data		= this.getRegulerData();
        data['command']	= 'print-element';
        data['slug']	= 'print-element';
        data['printersize']	= 80;
        // data['printersize']	= PRINTER_SIZE;
        data['id']		= id;
        $.post("",data,function(res){
            var json	= getContent(res);
            if(json==null) return;
            // _smisdroid.putList(json);
            // _smisdroid.commitPrintList(PRINTER_);
            data['action']='order_mini_section';
                $.post("",data,function(res){
                    var json	= getContent(res);
                    if(json==null) return;                      
                    for(var d of json){
                        _smisdroid.putList(d.data);
                        _smisdroid.commitPrintList(d.printer);
                    }                                  
                });
        });
        return this;
    };

    order_mini.printelement_paid=function(id){
        var data		= this.getRegulerData();
        data['command']	= 'print-element';
        data['slug']	= 'print-element';
        data['printersize']	= PRINTER_SIZE;
        data['id']		= id;
        data['is_paid']	= '1';
        $.post("",data,function(res){
            var json	= getContent(res);
            if(json==null) return;
            _smisdroid.putList(json);
            _smisdroid.commitPrintList(PRINTER_);
            data['action']='order_mini_section';
                $.post("",data,function(res){
                    var json	= getContent(res);
                    if(json==null) return;                      
                    for(var d of json){
                        _smisdroid.putList(d.data);
                        _smisdroid.commitPrintList(d.printer);
                    }                                  
                });
            order_mini.detail(id);
        });
        return this;
    };

    order_mini.print=function(){
        var data		= this.getRegulerData();
        data['command']	= 'print_all';
        $.post("",data,function(res){
            var json	= getContent(res);
            if(json==null) return;
            _smisdroid.putList(json);
            _smisdroid.commitPrintList(PRINTER_);
        });
        return this;
    };

    order_mini.refresh = function(){
        smis_reload();    
    }

    order_mini.check_beep();
    order_mini.reject_it=function(id){this.reject(order_mini.current_id);}
    order_mini.accept_it=function(id){this.accept(order_mini.current_id);}
    order_mini.print_it=function(id){this.printelement(order_mini.current_id);}
    order_mini.retry_receipt_it=function(id){this.retry_receipt(order_mini.current_id);}

    order_mini.current_id = 0;
    order_mini.set_focus = function(id,new_order,e){
        $("#bottom-table .active").removeClass("active");
        $(e).parent().parent().addClass("active");
        order_mini.current_id = id;
        if(new_order==1){
            $("#accept_button").show();
            $("#reject_button").show();
        }else{
            $("#accept_button").hide();
            $("#reject_button").hide();
        }
        $("#print_button").show();
        $("#retry_receipt_button").show();
    }

    $("#accept_button").hide();
    $("#reject_button").hide();
    $("#print_button").hide();
    $("#retry_receipt_button").hide();

    periodicReload(1); //do periodic reload
    
});


function showLoading(){}
