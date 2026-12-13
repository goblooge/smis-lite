var current_audio_0;
var current_audio;
var keep_play = true;
function paid_audio(id){
    if(current_audio!=null){
        console.log(current_audio);
        try{
            keep_play = false;
            loopCounter = 20;
            current_audio.pause();
            current_audio.currentTime = 0; 
            current_audio_0.pause();
            current_audio_0.currentTime = 0; 
        }catch(e){  
            console.log(e);
        }
    }
    var loopLimit = 2;
    var loopCounter = 0;
    console.log("HORAS "+'bt-o'+id);
    current_audio = document.getElementById('bt-o'+id);
    current_audio.addEventListener('ended', function(){
        if (loopCounter < loopLimit && keep_play){
            this.currentTime = 0;
            this.play();
            loopCounter++;
        }
    }, false);

    current_audio_0 = document.getElementById('bt-o0');
    current_audio_0.addEventListener('ended', function(){
        current_audio.play();
    }, false);

    
    setTimeout(function(){
        keep_play = true;
        current_audio_0.play();
    },500);
}