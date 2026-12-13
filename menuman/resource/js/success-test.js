$(document).ready(function(){
    setTimeout(function(){
        html2canvas(document.getElementById("shooted"), {
            onrendered: function (canvas) {
                console.log("HOLA");
                var img = canvas.toDataURL("image/png")
                console.log(img);
            }
        });
    },1000);
});