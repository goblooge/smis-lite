$(document).ready(function(){
	loginfail.clean=function(){
		var data=this.getRegulerData();
		data['command']="clean";
		$.post(this.getURL(),data,function(res){
			loginfail.view();
		});
	};
});
