$(document).ready(function(){
    $("#money_accept_owner").on("click",function(){
        var n = $(this).val();
        $("#money_accept_machine option").each(function(){
            if($(this).data("owner")==n || n==""){
                $(this).show();
            }else{
                $(this).hide();
            }

        });
        $("#money_accept_machine").val("");
    });

    money_accept.truncate = function(){
        var self		= this;
        var del_data	= this.getRegulerData();
        del_data['command'] = "truncate";
        del_data['machine'] = money_accept.get("machine");
        
        bootbox.confirm("Are You Sure want to Remove All the Data ? <br><strong>warning this process cannot be undone, it will clean and clear all the data in database and cannot be restore</strong>", function(result) {
            if(result){
                showLoading();
                 $.post('',del_data,function(res){
                     getContent(res);
                     self.view();
                     dismissLoading();
                 });
            }
         }); 
        
        return this;
    }
});