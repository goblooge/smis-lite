$(document).ready(function(){

    kiosk_box.periodic_view = function(){
        console.log("Periodic view");
        var self		= this;
        var view_data	= this.getViewData();
        $.post('',view_data,function(res){
            var json=getContent(res);
            if(json==null) {

            }else{
                if(self.continues_view){
                    $("#"+self.prefix+"_list").append(json.list);
                }else{
                    $("#"+self.prefix+"_list").html(json.list);
                }
                $("#"+self.prefix+"_pagination").html(json.pagination);	
                $("#"+self.prefix+"_number").val(json.number);
                self.initPopover();
            }
            setTimeout(function(){
                if($("#machine_div").html()!=""){
                    kiosk_box.periodic_view();
                }
            },8000);
           
            self.afterview(json);  
        });
        return this;
    };
    kiosk_box.periodic_view();

});
