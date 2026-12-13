var PRINTER_ = "MTP-II";
function print_result(){
    var json = $("#print_summary").html();
    var obj = $.parseJSON(json);
    _smisdroid.putList(obj);
    if($("#printername").val().trim()!=""){
        PRINTER_ = $("#printername").val().trim();
    }
    _smisdroid.commitPrintList(PRINTER_);
}

function get_today(){
    var data = {
        page: "menuman",
        action: "summary",
        prototype_name:"", 
        prototype_slug: "",
        prototype_implement: "", 
        smis_icon: "fa fa-chart-bar",
        smis_title: "Summary"
    };
    showLoading();
    $.post("",data,function(res){
        $("#smis_container").html(res);
        $("#sum_header").html("Today Order's");
        dismissLoading(); 
    });
}

function get_yesterday(){
    var data = {
        page: "menuman",
        action: "summary",
        daypick: "yesterday",
        prototype_name:"", 
        prototype_slug: "",
        prototype_implement: "", 
        smis_icon: "fa fa-chart-bar",
        smis_title: "Summary"
    };
    showLoading();
    $.post("",data,function(res){
        $("#smis_container").html(res);
        $("#sum_header").html("Yesterday Order's");
        dismissLoading(); 
    });
}


periodicReload(0);