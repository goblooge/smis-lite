$(document).ready(function(){
    o_order_history.play = function(){
        try{
            var audio = document.getElementById("beep");
            audio.play();    
        }catch(e){
            console.log(e);
        }
    }

    o_order_history.stop = function(){
        var audio = document.getElementById("beep");
        audio.pause();
    }

    o_order_history.detail=function(id){
        if(id==""){
            return;
        }
        $(".picked-list").removeClass("picked-list");
        $("#order_history_list tr").each(function(){
            if($(this).data("id")==id){
                $(this).addClass("picked-list");
            }
        });

        o_order_history.stop();
        var data=this.getRegulerData();
        data['command']='detail';
        data['id']=id;
        showLoading();
        $.post("",data,function(res){
            var json = getContent(res);
            dismissLoading();
            //showFullWarning("Detail of "+id,json,"half_model");
        });
        return this;
    };

    o_order_history.more_option=function(a){
        o_order_history.view();
    }

    o_order_history.afterview = function(){
        $("#bottom-table").html("");
        $(".bottom-result").each(function(){
            var html = $(this).html();
            $("#bottom-table").append("<tr>"+html+"</tr>");
            $(this).remove();
        });
    }

    o_order_history.reject=function(id){
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Reject";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            o_order_history.view();
            dismissLoading();
        });
    };

    o_order_history.accept=function(id){
        hideWarning();
        var dt = this.getRegulerData();
        dt['id'] = id;
        dt['command'] = "save";
        dt['status'] = "Accept";
        showLoading();
        $.post("",dt,function(res){
            var json = getContent(res);
            o_order_history.afterview = function(){
                $("#bottom-table").html("");
                $(".bottom-result").each(function(){
                    var html = $(this).html();
                    $("#bottom-table").append("<tr>"+html+"</tr>");
                    $(this).remove();
                });
                o_order_history.detail(id);
            };
            o_order_history.view();
            dismissLoading();
        });
        
    };

    o_order_history.check_beep=function(){
        var dt = this.getRegulerData();
        dt['command'] = "check_beep";
        $.post("",dt,function(res){
            var json = getContent(res);
            if(json.total!=0){
                o_order_history.show_beep(json.total,json.html);
                o_order_history.printelement(json.id);
                //order_mini.print(); //automatically print it
                //setTimeout(function(){
                //    order_mini.view();
                //},1000);
            }else{
                setTimeout(function(){
                    o_order_history.check_beep();
                },5000);
            }
            dismissLoading();
        });
        
    };

    o_order_history.show_beep = function(total,html){
        $("#beep_container #detail_beep").html(html)
        $("#total_beep").html(total);
        $("#beep_container").show();
        o_order_history.play();
    }

    o_order_history.hide_beep = function(){
        $("#beep_container").hide();
        o_order_history.stop();
        o_order_history.view();
        setTimeout(function(){
            o_order_history.check_beep();
        },120000);
    }

    o_order_history.check_beep();

    
});