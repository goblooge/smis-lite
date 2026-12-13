var _smisdroid = {};
_smisdroid.callback_camera = null;
_smisdroid.onBackPressed = function(){
    if(this.backPressed()){
        try{
            _droidsmis.finish("");
        }catch(e){
            
        }
    }
}

_smisdroid.doClose = function(){
    try{
        _droidsmis.finish("");
    }catch(e){
        
    }
}

_smisdroid.periodicReload=function(number){
    try{
        _droidsmis.periodicReload(number+"");
    }catch(e){
        
    }
    
}

_smisdroid.alert = function(a){
    smis_alert("Alert From Android",a,"alert-success");
}

_smisdroid.toast = function(a){
    if(typeof(_droidsmis)!="undefined"){
        _droidsmis.toast(a);
    }else{
        smis_alert("Warning",a,"alert-warning");
    }
}

_smisdroid.nfcard = function(a){
    smis_alert("NFC Card Readed","Override _smisdroid.nfcard here to see the result");
}


_smisdroid.backPressed = function(){
    return true;
}

_smisdroid.reload = function(){
    try{
        _droidsmis.reload("");
    }catch(e){
        location.reload();
    }
}

_smisdroid.clear_cache = function(str){
    try{
        _droidsmis.clear_cache(str);
    }catch(e){
        location.reload();
    }
}



_smisdroid.print = function(printdata,printermachine){
     var x = {
        'printdata' : printdata,
        'printer' : printermachine,
        'type' : 'text',
    }
    var str = JSON.stringify(x);
    try{
        smis_alert("Trial","Trying","alert-warning");
        _droidsmis.smisdroid_print(str);
        smis_alert("Trial","Success","alert-success");
    }catch(e){
        smis_alert("Error",e,"alert-error");
    }
}

_smisdroid.printCustom = function(printdata,printermachine,font_size,align){
    var x = {
       'printdata' : printdata,
       'printer' : printermachine,
       'type' : 'custom',
       'font_size' : Number(font_size),
       'align' : Number(align)
   }
   var str = JSON.stringify(x);
   try{
       smis_alert("Trial","Trying","alert-warning");
       _droidsmis.smisdroid_print(str);
       smis_alert("Trial","Success","alert-success");
   }catch(e){
       smis_alert("Error",e,"alert-error");
   }
}

_smisdroid.printBitmap = function(printdata,printermachine){
    var x = {
       'printdata' : printdata,
       'printer' : printermachine,
       'type' : 'bitmap'
   }
   var str = JSON.stringify(x);
   try{
       smis_alert("Trial","Trying","alert-warning");
       _droidsmis.smisdroid_print(str);
       smis_alert("Trial","Success","alert-success");
   }catch(e){
       smis_alert("Error",e,"alert-error");
   }
}

_smisdroid.printNewLine = function(printermachine){
    var x = {
       'printdata' : '',
       'printer' : printermachine,
       'type' : 'newline'
   }
   var str = JSON.stringify(x);
   try{
       smis_alert("Trial","Trying","alert-warning");
       _droidsmis.smisdroid_print(str);
       smis_alert("Trial","Success","alert-success");
   }catch(e){
       smis_alert("Error",e,"alert-error");
   }
}

_smisdroid.printclose=function(){
    try{
        _droidsmis.smisdroid_print_close(str);
    }catch(e){
        smis_alert("Error",e,"alert-error");
    }
}

_smisdroid.goLink = function(e){
    var link = $(e).attr("href");
    var tgt  = $(e).attr("target");
    try{
        _droidsmis.golink(link);
    }catch(e){
        window.open(link,tgt);
    }
}

_smisdroid.gotMac=function(mac){
    showWarning("Mac Address",mac);
};

_smisdroid.getMac=function(){
    try{
        showWarning("Trying Mac","Trying Mac Address");
        _droidsmis.getDeviceMacAddress("");
    }catch(e){
        showWarning("Trying Mac",e);
    }
};

_smisdroid.isOnApps = function(a){
    if (typeof _droidsmis !== 'undefined') {
        return true;
    }else{
        return false;
    }
};

_smisdroid.requestDownload=function(url){
    try{
        _droidsmis.requestDownload(url);
    }catch(e){
        
    }
};

_smisdroid.getCameraPermission = function(myfunc){
    _smisdroid.callback_camera = myfunc;
    _droidsmis.checkRequestCamera("");
};

_smisdroid.cameraPermission = function(campermission){
    if(campermission=="y"){
        if(typeof _smisdroid.callback_camera == 'function' ){
            _smisdroid.callback_camera();
        }else{
            smis_alert("No Callback Defined : ",campermission,"alert-warning");
        }
    }else{
        smis_alert("Camera Permission","Camera Request Permission have been denied","alert-error");
    }
};

_smisdroid.setAmountOnBillAcceptor = function(amount){
    try{
        //_droidsmis.setAmountOnBillAcceptor(amount);
    }catch(e){
        smis_alert("Error Set Amount",e.toString(),"alert-error");
    }
};

_smisdroid.getBillAcceptorMachine = function(){
    try{
        _droidsmis.getBillAcceptorMachine("");
    }catch(e){
        smis_alert("Error Get Machine",e.toString(),"alert-error");
    }
};

_smisdroid.getBillAcceptorMachineCallback = function(machine){
    setWarning("Override it","override _smisdroid.getBillAcceptorMachineCallback machine_name is "+machine);
};


_smisdroid.printList = [];
_smisdroid.addPrintList = function(text,size,align){
    _smisdroid.printList.push({t:text,s:size,a:align});
    _smisdroid.printListCount += 1;
}

/**@param json is JSON Object */
_smisdroid.putList = function(json){
    _smisdroid.printList = json;
}
_smisdroid.commitPrintList = function(printermachine){
    var x = {
        'printdata' : _smisdroid.printList,
        'printer' : printermachine,
        'type' : 'array'
    }
    var str = JSON.stringify(x);
    console.log(str);
    try{
        //smis_alert("Trial","Trying","alert-warning");
        _droidsmis.smisdroid_print(str);
        //smis_alert("Trial","Success","alert-success");
    }catch(e){
        smis_alert("Error",e,"alert-error");
    }
    _smisdroid.printList = [];
}


