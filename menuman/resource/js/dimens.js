setTimeout(function(){
    var w = screen.width;
    var h = screen.height;    
    document.getElementById("dimens").innerHTML = " (W * H) = (" +w+"px * "+h+"px)" ;
},100);


function reload_this(){
    console.log("Reloading");
    setTimeout(function(){
        try{
            window.onbeforeunload = function () {

            }
            document.location.reload();
            _smisdroid.reload();
        }catch(e){
            console.log(e);
        }
    },5000);
}

reload_this();