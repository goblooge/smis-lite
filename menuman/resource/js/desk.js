function show_desk_qr(id){
    var data = {
        prototype_slug : "",
        prototype_name : "",
        prototype_implement : "",
        page : "menuman",
        action : "desk_qr",
        id : id
    };
    showLoading();
    $.post("",data,function(res){
        getContent(res);
        dismissLoading();
    });
}

function print_desk_qr(url,deskCode){
    var printer = window.open("", "_blank", "width=480,height=640");
    if(!printer){
        return;
    }
    printer.document.write("<html><head><title>"+deskCode+"</title></head><body style='text-align:center;font-family:Arial,sans-serif;padding:30px;'><h1>"+deskCode+"</h1><img src='"+url+"' style='max-width:320px;width:100%;height:auto;' /><div style='margin-top:20px;'>Scan to open frontpage for "+deskCode+"</div></body></html>");
    printer.document.close();
    printer.focus();
    setTimeout(function(){
        printer.print();
    },300);
}
