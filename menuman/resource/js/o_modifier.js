var cur_id = 0;
$(document).ready(function(){
    $("#o_modifier_list").sortable({
        handle: ".handle",
        stop         : function(event,ui){ 
            o_modifier.sorting();        
        }
    });

    o_modifier.sorting = function(){        
        var ls = new Array();
        $("#o_modifier_list tr").each(function(index){
            ls.push({
                id : $(this).data("id"),
                order_number : index
            });
        });
        var d = o_modifier.getRegulerData();
        d['command'] = "sorting";
        d['list']   = ls;
        //showLoading();
        $.post("",d,function(res){
            var json = getContent(res);
            o_modifier.view();
            //dismissLoading();
        });
    }

    o_modifier.edit = function(id){        
        var d = this.getRegulerData();
        d['action'] = "o_modifier_edit";
        d['id'] = id;
        LoadSmisPage(d,true,"#o_modifier");
    }

    o_modifier.show_add_form = function(){
        var d = this.getRegulerData();
        d['action'] = "o_modifier_edit";
        d['id'] = "";
        LoadSmisPage(d,true,"#o_modifier");
   };

    
});