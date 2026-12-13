<div id="cover">
	<div class='loading bar'>
		<?php 
			$foto=getLogoLoading(false); 
			$blackie="";
			if(strlen($foto)>=19790){
				$blackie="blackie";
			}
			$foto="<img id='loadinglogo' class=' ".$blackie."' src='".$foto."' >";
			echo $foto;
		?>
	</div>
</div>
<style type="text/css">
	/*LOADING BAR CSS http://www.paulund.co.uk/css-loading-spinners*/
	#cover { display:none; background: no-repeat scroll center center rgba(255,255,255,0.5); position: fixed; top: 0; bottom: 0; left: 0; right: 0; z-index: 100000000000;}
	.loading{ padding:10px; width:100px; height:100px; top:50%; left:50%;  margin-right: -50%; transform: translate(-50%, -50%); position:relative;  border-radius:10px;}
	#loadinglogo{  }
</style>
<script type="text/javascript">
	var SMIS_LOADING_VALUE=0;
	var SMIS_LOADING_STOP=false;
	var SMIS_IS_LOADING=false;
	var SMIS_TOTAL_LOADING=0;
	function showLoading(){
		SMIS_TOTAL_LOADING++;
		if(!SMIS_IS_LOADING){
			$('#cover').fadeIn('fast');
			SMIS_LOADING_STOP=false;
			SMIS_IS_LOADING=true;
		}
	}	
	function dismissLoading(force){
		if (force === true) {
			SMIS_TOTAL_LOADING = 0;
		} else {
			SMIS_TOTAL_LOADING--;	
		}
		if(SMIS_TOTAL_LOADING<=0){
			SMIS_TOTAL_LOADING = 0;
			$('#cover').fadeOut('fast');
			SMIS_IS_LOADING=false;
			stop=true;	
		}
	}
</script>