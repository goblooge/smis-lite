


var idleTime = 0;
function startDetector(){
    var idleInterval = setInterval(timerIncrement, 50000); // 60000 1 minute
    $(this).mousemove(function (e) {
        console.log("Reset Mouse Move");
        idleTime = 0;
    });
    $(this).keypress(function (e) {
        console.log("Reset KeyPress");
        idleTime = 0;
    });
    $(this).click(function (e) {
        console.log("Mouse Click");
        idleTime = 0;
    });

    $(this).on('touchstart', function(event){
        console.log("Touch Start");
        idleTime = 0;
    });
}

function timerIncrement() {
    idleTime = idleTime + 1;
    if(idleTime>5){
        front_reload();
    }
    //else if (idleTime > 2) { // 20 minutes
    //    $("#fp-masker").show();
    //}
}

function continuity(){
    idleTime = 0;
    $("#fp-masker").hide();
}

function hide_and_start(){
    //$(".screensaver").hide();
    startDetector();
}

startDetector();
