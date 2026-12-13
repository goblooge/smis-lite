function download_file(filename){
    var h="<form target='downloadFrame' method='POST' action='index.php' id='form_download'>"+
          "<input type='hidden' name='smis_download' value='"+filename+"'></form>"+
          "<iframe name='downloadFrame' style='display:none'></iframe>";
    $("#printing_area").html(h);
    if(/(iPad|iPhone|iPod|android)/i.test(navigator.userAgent)) $("#form_download").attr("target","_blank");
    $("#form_download").submit();
}
function download_file_dv(e){ download_file($(e).data("dv")); }

function download(data){
    var h="<form target='downloadFrame' method='POST' action='index.php' id='form_download'>";
    for(var k in data){
        if(typeof data[k]!="object") h+="<input type='hidden' name='"+k+"' value='"+data[k]+"'>";
        else for(var x in data[k]){
            if(typeof data[k][x]!="object") h+="<input type='hidden' name='"+x+"[]' value='"+data[k][x]+"'>";
            else for(var y in data[k][x])
                h+="<input type='hidden' name='"+k+"["+x+"]["+y+"]' value=\""+data[k][x][y]+"\">";
        }
    }
    h+="<input type='hidden' name='download_token' value='download_token'></form>"+
       "<iframe name='downloadFrame' style='display:none'></iframe>";
    $("#printing_area").html(h);
    if(/(iPad|iPhone|iPod|android)/i.test(navigator.userAgent)) $("#form_download").attr("target","_blank");
    $("#form_download").submit();
}

function go_to_link(url,data){
    var h="<form target='downloadFrame' method='GET' action='"+url+"' id='form_download'>";
    for(var k in data) h+="<input type='hidden' name='"+k+"' value='"+data[k]+"'>";
    h+="<input type='hidden' name='download_token' value='download_token'></form>"+
       "<iframe name='downloadFrame' style='display:none'></iframe>";
    $("#printing_area").html(h);
    if(/(iPad|iPhone|iPod|android)/i.test(navigator.userAgent)) $("#form_download").attr("target","_blank");
    $("#form_download").submit();
}

var _removed_file=[];
function remove_file(f){ $.post("",{page:"smis-base",action:"smis-remove-file",filename:f}); }

function remove_file_array(skip){
    if(!_removed_file.length) return;
    var dt=_removed_file.filter(v=>v&&v!=skip);
    $.post("",{page:"smis-base",action:"smis-remove-file",is_array:"yes",filename:dt},()=>_removed_file=[]);
}

function showImage(url){
    $("#smis-image-modal .modal-body").html("<img src='"+url+"' class='img-modal-item'>");
    $("#smis-image-modal").smodal("show");
}

function uploadfile(modal,element,model,filetype,cropRatio,secretRule){
    $.post("",{
        page:"smis-base",action:"smis-upload-form",
        modal,element,model,filetype,
        crop_ratio:cropRatio||"",
        secret_rule:secretRule||"",
        curval:smis_get_data("#"+element)
    },function(res){
        $("#smis-upload-modal .modal-body").html(res);
        $("#smis-upload-modal").smodal("show");
    });
}

function uploadDone(){
    var e=$("#element_upload").val(),v=$("#element_upload_value").val();
    if(typeof commitCropRemovals==="function") commitCropRemovals();
    remove_file_array(v);
    smis_edit("#"+e,v);
    $("#smis-upload-modal").smodal("hide");
    after_upload_done(v);
}

function after_upload_done(v){}
function one_file_done(j){}
