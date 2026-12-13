<?php 

function getResourceURL($url,$smis=true){
    $prefix = "";
	if(function_exists('get_base_url')){
		$prefix = get_base_url();
	}
	$url 	 .= getSession('smis-cache-version');
	if($smis) return $prefix."smis-".$url;
	else 	 return $prefix."".$url;
}

function addCSS($url,$smis=true){
	$prefix = "";
	if(function_exists('get_base_url')){
		$prefix = get_base_url();
	}
	$url 	 .= getSession('smis-cache-version');
	if($smis) return "<link href='".$prefix."smis-".$url."' rel='stylesheet' />";
	else 	 return "<link href='".$prefix."".$url."' rel='stylesheet' />";
}

function addJS($url,$smis=true){
	$prefix = "";
	if(function_exists('get_base_url')){
		$prefix = get_base_url();
	}
	$url 	 .= getSession('smis-cache-version');
	if($smis) return "<script type='text/javascript' src='".$prefix."smis-".$url."' ></script>";
	else 	 return "<script type='text/javascript' src='".$prefix."".$url."' ></script>";
}

function addAudio($url,$id,$smis=false){
    $prefix = "";
	if(function_exists('get_base_url')){
		$prefix = get_base_url();
	}
    $url 	 .= getSession('smis-cache-version');
    if($smis) return '<audio id="'.$id.'"> <source src="'.$prefix.'smis-'.$url.'" type="audio/mpeg"> </audio>'; 
    else 	  return '<audio id="'.$id.'"> <source src="'.$prefix.$url.'" type="audio/mpeg"> </audio>';
}

function addCSSExternal($url){
	return "<link href='".$url."' rel='stylesheet' />";
}

function addJSExternal($url){
	return "<script type='text/javascript' src='".$url."' ></script>";
}