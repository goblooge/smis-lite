$(document).ready(function(){
    scheduled.run_alive = false;
    scheduled.run_total = 0;
    scheduled.open_settings = function(){
        var data        = this.getRegulerData();
        data['command'] = "open_settings";
        showLoading();
        $.post("",data,function(res){
            getContent(res);
            dismissLoading();
        });
    };
    scheduled.run_test = function(id){
        var data        = this.getRegulerData();
        data['command'] = "run_test";
        data['id']      = id;
        showLoading();
        $.post("",data,function(res){
            showWarning("Result","<pre>"+res+"</pre>");
            dismissLoading();
        });
    };

    scheduled.stopjob = function(){
        scheduled.run_alive = false;
        $("#warning .modal-header h3").html("Stopping...."+scheduled.run_total);
    }
    scheduled.runjob = function(){
        button = '<a style="" onclick=" scheduled.stopjob() " id="" class="input btn btn btn-danger "> <i class=" fa fa-stop"> </i> Stop Job   </a>';
        showFullWarning("Progress","<pre id='process_text'></pre>","half_model",button);
        scheduled.run_alive = true;
        scheduled.run_total = 0;
        scheduled.loopjob();
    }
    scheduled.loopjob = function(){
        $("#warning .modal-header h3").html("Running...."+this.run_total);
        var curlenght = 0;        
        xhr = new XMLHttpRequest();
        xhr.open("POST", "", true);
        var params = 'page=smis-administrator&action=scheduled&command=runjob';
        xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
        xhr.onprogress = function(e) {
            var str =  e.currentTarget.responseText;
            var str_show = str.substring(curlenght);
            $("#process_text").html(str_show);
            curlenght = str.length;
        }
        xhr.onreadystatechange = function() {
          if (xhr.readyState == 4) {
                if(scheduled.run_alive){
                    scheduled.run_total++;
                    var delayed = Number(scheduled.get("delayed"));
                    $("#warning .modal-header h3").html("Preparing...."+scheduled.run_total);
                    setTimeout(function(){
                        scheduled.loopjob();
                    },delayed);
                }else{
                    hideWarning();
                }
          }
        }
        xhr.send(params);
    };
});