$(document).ready(function(){
    setTimeout(function(){
        takeit();
    },3000);
   
});

function takeit(){
    html2canvas(document.querySelector("#print_receipt")).then(canvas => {
        //$("#canvas-area").html(canvas);
        var rawimage = canvas.toDataURL("image/jpeg");
        var dt = {};
        dt['page'] = "menuman";
        dt['action'] = "nb-save-receipt";
        dt['image'] = rawimage;
        dt['id_receipt'] = $("#id_receipt").val();
        dt['action'] = "nb-save-receipt";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            dismissLoading();
        });
    });
}