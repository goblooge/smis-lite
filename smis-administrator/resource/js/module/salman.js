var salman;
$(document).ready(function(){
	salman=new FileAction("salman","smis-administrator","salman",new Array("oldname","fileowner","filename","filetype","filemode","isold"));
	salman.view();
	salman.openfile=function(file){
		var folder=$("#"+this.prefix+"_folder").val();
		if(folder.slice(-1)=="/"){
			$("#sceditormirror_filename").val(folder+file);
		}else{
			$("#sceditormirror_filename").val(folder+"/"+file);
		}
		activeTab("#source_editor");
		sceditor.scload();		
	};
	
	$("#salman_folder").keypress(function(e){
		if(e.which==13){
			e.preventDefault();
			salman.view();
		}
	});
	
});