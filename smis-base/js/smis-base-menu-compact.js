$(document).ready(function(){
    $.each($("#sidebar>ul.side-nav>li>a"),function(index,value){
        $(this).hover(function(){
            let title = $(this).attr("title");
            if(!$(this).hasClass("collapsed")){
                //asal terbuka akan menutup
                
            }else{
                //asal terttup akan membuka
                $.each($("#sidebar>ul.side-nav>li>a"),function(index,value){
                    let ntitle = $(this).attr("title");
                    if(title!=ntitle){
                        $(this).addClass("collapsed");
                        let tgt = $(this).data("target");
                        $(tgt).removeClass("in");
                        $(tgt).css("height","0px");
                    }
                });
            }
        });        
    });

    $.each($("#sidebar>ul.side-nav>li>ul>li>a"),function(index,value){
        $(this).on("click",function(){
            let x = $(this).parent().parent().parent().children();
            console.log(x[0]);
            $(x[0]).trigger("click");    
        });
    });

    $(".i_container > .smis_content, #sidebar").on("click",function(){
        $.each($("#sidebar>ul.side-nav>li>a"),function(index,value){
            $(this).addClass("collapsed");
            let tgt = $(this).data("target");
            $(tgt).removeClass("in");
            $(tgt).css("height","0px");
        });
    });

    $(".i_container > .smis_content, #sidebar").hover(function(){
        $.each($("#sidebar>ul.side-nav>li>a"),function(index,value){
            $(this).addClass("collapsed");
            let tgt = $(this).data("target");
            $(tgt).removeClass("in");
            $(tgt).css("height","0px");
        });
    });

});