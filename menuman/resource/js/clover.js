$(document).ready(function(){
    console.log($("#clover_url").val());
    request_clover();
});

function request_clover(){
    $.ajax({
        url: $("#clover_url").val(),
        data: {},
        type: 'GET',
        crossDomain: true,
        success: function(res) {  
            var json = $.parseJSON(res);
            if(json==null){
                //error url bridge
                showWarning("Clover URL Failed","The Clover Response was NULL when try access this Bridge : "+url+"\n\n with this response "+res);
            }else if(json['clover_ext_id']=="-"){
                //failed create clover id in bridge
                showWarning("Clover External ID Failed",json['message']);
            }else{
                showFullWarning("Proceed to Clover Device for "+$("#clover_amount").val()+" ",
                    "<i class='fa fa-sync-alt fa-spin fa-2x'></i> <font style='font-size:25px;'>  Clover Ext ID : "+$("#clover_ext_id").val()+"</div> <br> <h1 id='count_number'></h1> <br> <div id='progress_result'></div>","normal_model","",true);
                setTimeout(function(){
                    auto_check($("#clover_ext_id").val(),0,0);
                },1000);

            }
            dismissLoading();
        },
        error:function(){
            $(".p_clover_pad").append("<h1>Clover Server Connection Error</h1>");
        }
    });
}

function trysave(){
    //var clover_money = Number($("#clover_money").val());
    //_payment.saveClover(clover_money);
    request_clover();
}

//automatically run this clover check
function auto_check(ext_id,already_on_plus,numloop){

    if($("#clover_ext_id").val()!=ext_id){
        //_payment.logTelegram(numloop+". External ID  "+ext_id+" replaced by ID "+$("#clover_ext_id").val()); 
        console.log(numloop+". External ID  "+ext_id+" replaced by ID "+$("#clover_ext_id").val());
        var clover_money = Number($("#clover_money").val());
        //_payment.saveClover(clover_money,ext_id);  
        return;
    }
    
    if(!$("#warning").hasClass("in") ){
        if(already_on_plus==0){
            already_on_plus=1;
        }else{
            //_payment.logTelegram(numloop+". Clover Warning gone "+ext_id); 
            console.log(numloop+". Clover Warning gone "+ext_id);
            var clover_money = Number($("#clover_money").val());
            //_payment.saveClover(clover_money,ext_id);  
            return;    
        }
    }
    var check_again = true;
    var data            = {
        page:"menuman",
        action:"clover_check",
        prototype_name:"",
        prototype_slug:"",
        prototype_implement:"",
        ext_id:ext_id,
        clover_session:frontpage.getCloverSession()
    };
    //_payment.logTelegram(numloop+". Checking Clover "+ext_id+" and "+_payment.getCloverSession()); 
    $.post("",data,function(res){
        var json = getContent(res);
        if(json=="not-yet"){               
            var clover_money = Number($("#clover_money").val());
            //_payment.logTelegram(numloop+". Clover Not Yet "+ext_id+" "+clover_money);
            
        }else if(json=="failed"){
            var clover_money = Number($("#clover_money").val());
            //_payment.logTelegram(numloop+". Failed  Payment "+ext_id+" "+clover_money);
            check_again = false;
        }else if(json=="partial"){
            var clover_money = Number($("#clover_money").val());
            //_payment.logTelegram(numloop+". Clover Partial "+" "+ext_id+" "+clover_money); 
            check_again = false;
        }else{
            var clover_money = Number($("#clover_money").val());
            //_payment.logTelegram(numloop+". Clover Complete "+" "+ext_id+" "+clover_money); 
            
        }
    }).fail(function(e){
        var clover_money = Number($("#clover_money").val());
        //_payment.logTelegram(numloop+". Clover Failed Request "+" "+ext_id+" "+clover_money); 
    }).always(function(){
        var clover_money = Number($("#clover_money").val());
        //_payment.logTelegram(numloop+". Clover Always "+" "+ext_id+" "+clover_money); 
        var lunas = frontpage.fp_paid_clover(clover_money,ext_id);      
        if(!lunas && check_again){
            setTimeout(function(){
                numloop++;
                if(numloop>=21){
                    //$(".p_clover_pad").html("Time Out.. Click Here to Try Again...<br><a class='' href='#' onclick='request_clover()'>Try Again</a>");
                    //$(".p_clover_pad").html("");
                    hideWarning(); 
                    return;
                }
                if(numloop>=16){
                    frontpage.clear_clover(); 
                }
                //$("#count_number").html( (21-numloop)+" seconds Remaining..." );
                auto_check(ext_id,already_on_plus,numloop);
            },1000);    
        }
    });
};
