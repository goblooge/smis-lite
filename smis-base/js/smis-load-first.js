$(document).ready(function(){
    var data = {
        "body-loader":1,
        "original":"smis-load-first"
    }
    $.post("",data,function(res){
        $("#body").append(res);
    });
});