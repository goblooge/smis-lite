<?php

if(!function_exists('smis_secret_parse_type')){
	require_once 'smis-base/functions/smis-libs-function-secret.php';
}

function smis_store_canvas_image($data){
	if(!is_string($data) || !preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=\r\n]+)$#', $data, $match)) return false;
	$binary = base64_decode($match[2], true);
	if($binary === false || strlen($binary) === 0 || strlen($binary) > 20 * 1024 * 1024) return false;
	$info = @getimagesizefromstring($binary);
	if($info === false || !in_array($info['mime'], array('image/png', 'image/jpeg', 'image/webp'), true)) return false;
	if(!is_dir('smis-upload') && !@mkdir('smis-upload', 0775, true)) return false;
	if(!is_writable('smis-upload')) return false;
	try{ $random = bin2hex(random_bytes(16)); }
	catch(Exception $e){ $random = hash('sha256', uniqid('camera', true)); }
	$extension = $info['mime'] === 'image/jpeg' ? 'jpg' : ($info['mime'] === 'image/webp' ? 'webp' : 'png');
	$file = 'camera_took_'.$random.'.'.$extension;
	return file_put_contents('smis-upload/'.$file, $binary, LOCK_EX) === false ? false : $file;
}

function smis_canvas_response($file, $failure_message){
	$response = ResponsePackage::getInstance();
	if($file === false){
		$response->setStatus(ResponsePackage::$STATUS_FAIL);
		$response->setContent($failure_message);
	}else{
		$response->setStatus(ResponsePackage::$STATUS_OK);
		$response->setContent($file);
	}
	echo json_encode($response->getPackage());
}

$command = isset($_POST['command']) ? $_POST['command'] : '';
if($command === 'upload-camera' || $command === 'upload-crop'){
	$request_token = isset($_POST['smis_upload_token']) ? (string)$_POST['smis_upload_token'] : '';
	$session_token = issetSession('smis-upload-token') ? (string)getSession('smis-upload-token') : '';
	if($request_token === '' || $session_token === '' || !hash_equals($session_token, $request_token)){
		smis_canvas_response(false, 'Upload token is invalid. Please reopen the uploader.');
		return;
	}
	$rulesMap = isset($_SESSION['smis-upload-rules']) && is_array($_SESSION['smis-upload-rules']) ? $_SESSION['smis-upload-rules'] : array();
	if(isset($rulesMap[$request_token]) && !empty($rulesMap[$request_token]['is_secret'])){
		smis_canvas_response(false, 'Camera and crop uploads are not allowed for secret files.');
		return;
	}
	$file = smis_store_canvas_image(isset($_POST['photo']) ? $_POST['photo'] : '');
	smis_canvas_response($file, $command === 'upload-crop' ? 'Cropped image is invalid or cannot be stored' : 'Camera image is invalid or cannot be stored');
	return;
}

global $db;
$modal = isset($_POST['modal']) ? $_POST['modal'] : '';
$element = isset($_POST['element']) ? $_POST['element'] : '';
$model = isset($_POST['model']) ? $_POST['model'] : 'single';
$filetype = isset($_POST['filetype']) ? strtolower(trim((string)$_POST['filetype'])) : 'all';
$curval = isset($_POST['curval']) ? $_POST['curval'] : '';
$crop_ratio = isset($_POST['crop_ratio']) ? trim($_POST['crop_ratio']) : '';
$secret_rule = isset($_POST['secret_rule']) ? trim((string)$_POST['secret_rule']) : '';
$multisite = is_multisite() ? MULTISITE : '';
if(!preg_match('/^[1-9][0-9]*x[1-9][0-9]*$/', $crop_ratio)) $crop_ratio = '';

$is_secret = ($filetype === 'secret');
$secret_spec = array('is_secret' => false, 'pa' => '', 'patron' => '', 'user' => '');
$secret_folder_error = '';
if($is_secret){
	$model = 'single';
	$parsed_secret = smis_secret_parse_type($secret_rule !== '' ? $secret_rule : 'file-secret');
	if($parsed_secret === null && $secret_rule !== ''){
		$parsed_secret = smis_secret_parse_type('file-secret-' . ltrim($secret_rule, '-'));
	}
	if($parsed_secret === null){
		$parsed_secret = array('is_secret' => true, 'pa' => '', 'patron' => '', 'user' => '');
	}
	$secret_spec = $parsed_secret;
	$secret_status = smis_secret_folder_status(true);
	if(!$secret_status['ok']){
		$secret_folder_error = $secret_status['error'];
	}
}

if(!issetSession('smis-upload-token') || getSession('smis-upload-token') === ''){
	try{ setSession('smis-upload-token', bin2hex(random_bytes(32))); }
	catch(Exception $e){ setSession('smis-upload-token', hash('sha256', uniqid('upload', true))); }
}
$upload_token = getSession('smis-upload-token');
if(!isset($_SESSION['smis-upload-rules']) || !is_array($_SESSION['smis-upload-rules'])){
	$_SESSION['smis-upload-rules'] = array();
}
$_SESSION['smis-upload-rules'][$upload_token] = $secret_spec;

$icon = 'fa ';
switch($filetype){
	case 'secret': $icon .= 'fa-lock'; break;
	case 'compress': $icon .= 'fa-file-zip'; break;
	case 'image': $icon .= 'fa-file-image'; break;
	case 'camera': $icon .= 'fa-camera'; break;
	case 'video': $icon .= 'fa-file-video'; break;
	case 'audio': $icon .= 'fa-file-audio'; break;
	case 'archive': $icon .= 'fa-file-archive'; break;
	case 'code': $icon .= 'fa-file-code'; break;
	case 'document': case 'pdf': $icon .= 'fa-file-pdf'; break;
	default: $icon .= 'fa-file'; break;
}

$btn_class = $is_secret ? 'btn btn-warning' : ('btn btn-'.($model === 'multiple' ? 'primary' : 'info'));
$name_title = $is_secret ? ' Upload Secret File (Non-Script)' : (' Upload '.ucwords($model).' File'.($model === 'single' ? '' : 's').' of '.ucwords($filetype).' File');
$tpl = '';
$cv = $is_secret ? null : json_decode($curval, true);
if(is_array($cv)){
	foreach($cv as $file){
		$filename = file_name_upload($file);
		$id = str_replace('.', '_smis_', $filename);
		$path = 'smis-upload/'.$file;
		$size = is_file($path) ? upload_filesize($path) : 'File missing';
		$tpl .= '<li id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'" nfile="'.htmlspecialchars($file, ENT_QUOTES, 'UTF-8').'"><i class="fa fa-upload fa-3x"></i><input type="text" value="0" data-width="48" data-height="48" data-fgColor="#0788a5" data-readOnly="1" data-bgColor="#3e4043"><p>'.htmlspecialchars($filename, ENT_QUOTES, 'UTF-8').' <i>'.htmlspecialchars($size, ENT_QUOTES, 'UTF-8').'</i></p><span class="rmfile"></span></li>';
	}
}else if($curval !== ''){
	if($is_secret){
		$record = smis_secret_fetch_record($db, $curval);
		if($record !== null){
			$filename = isset($record->namefile) && $record->namefile !== '' ? $record->namefile : ('Secret File #'.$record->id);
			$secretPath = smis_secret_resolve_path($record->linkfile);
			$size = $secretPath !== null ? upload_filesize($secretPath) : 'File missing or secret folder unavailable';
			$nfileVal = (string)$record->id;
		}else{
			$filename = 'Secret File #'.$curval;
			$size = 'Record missing or removed';
			$nfileVal = (string)$curval;
		}
		$id = 'secret_smis_'.preg_replace('/[^a-zA-Z0-9_]/', '_', $nfileVal);
		$tpl .= '<li id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'" nfile="'.htmlspecialchars($nfileVal, ENT_QUOTES, 'UTF-8').'"><i class="fa fa-lock fa-3x"></i><input type="text" value="0" data-width="48" data-height="48" data-fgColor="#0788a5" data-readOnly="1" data-bgColor="#3e4043"><p>'.htmlspecialchars($filename, ENT_QUOTES, 'UTF-8').' <i>'.htmlspecialchars($size, ENT_QUOTES, 'UTF-8').'</i></p><span class="rmfile"></span></li>';
	}else{
		$filename = file_name_upload($curval);
		$id = str_replace('.', '_smis_', $filename);
		$path = strpos($curval, 'smis-upload/') === 0 ? $curval : 'smis-upload/'.$curval;
		$size = is_file($path) ? upload_filesize($path) : 'External or missing file';
		$tpl .= '<li id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'" nfile="'.htmlspecialchars($curval, ENT_QUOTES, 'UTF-8').'"><i class="fa fa-upload fa-3x"></i><input type="text" value="0" data-width="48" data-height="48" data-fgColor="#0788a5" data-readOnly="1" data-bgColor="#3e4043"><p>'.htmlspecialchars($filename, ENT_QUOTES, 'UTF-8').' <i>'.htmlspecialchars($size, ENT_QUOTES, 'UTF-8').'</i></p><span class="rmfile"></span></li>';
	}
}

loadLibrary('smis-libs-function-javascript');
if($filetype !== 'image' && $filetype !== 'camera') echo '<style>#smis_camera_button,#smis_crop_button{display:none!important}</style>';
?>

<form id="upload" method="post" action="index.php" enctype="multipart/form-data">
	<?php if($secret_folder_error !== ''){ ?>
	<div class="alert alert-danger" style="margin-bottom:10px;"><?php echo htmlspecialchars($secret_folder_error, ENT_QUOTES, 'UTF-8'); ?></div>
	<?php } ?>
	<div class="supload" id="drop">
		<a class="<?php echo $btn_class; ?>" data-toggle="popover" data-content="<?php echo htmlspecialchars($name_title, ENT_QUOTES, 'UTF-8'); ?>"><i class="<?php echo $icon; ?>"></i><?php echo htmlspecialchars($name_title, ENT_QUOTES, 'UTF-8'); ?></a>
		<input type="file" name="upl">
		<input type="hidden" id="element_upload" value="<?php echo htmlspecialchars($element, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="multisite" value="<?php echo htmlspecialchars($multisite, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="element_upload_value" value="<?php echo $model === 'single' ? htmlspecialchars($curval, ENT_QUOTES, 'UTF-8') : ''; ?>">
		<input type="hidden" id="element_upload_model" value="<?php echo htmlspecialchars($model, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="element_upload_filetype" value="<?php echo htmlspecialchars($filetype, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="element_upload_crop_ratio" value="<?php echo htmlspecialchars($crop_ratio, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="element_upload_secret_rule" value="<?php echo htmlspecialchars($secret_rule, ENT_QUOTES, 'UTF-8'); ?>">
		<input type="hidden" id="smis_upload_token" value="<?php echo htmlspecialchars($upload_token, ENT_QUOTES, 'UTF-8'); ?>">
	</div>
	<ul class="supload"><?php echo $tpl; ?></ul>
	<?php if($filetype === 'image' || $filetype === 'camera'){ ?>
	<div id="photo-took" class="hide">
		<div class="smis-camera-source"><label for="camera_source">Camera</label><select id="camera_source" class="form-control"></select></div>
		<video id="s-video" autoplay playsinline></video>
		<canvas id="s-canvas" class="hide"></canvas>
	</div>
	<div id="smis-crop-editor" class="hide">
		<div class="smis-crop-heading"><strong>Crop Image</strong><span id="smis-crop-ratio-label"></span></div>
		<div class="smis-crop-stage"><canvas id="smis-crop-canvas" draggable="false"></canvas></div>
		<div class="smis-crop-actions">
			<button type="button" class="btn btn-default" onclick="resetCropEditor()"><i class="fa fa-sync-alt"></i> Reset</button>
			<button type="button" class="btn btn-default" onclick="cancelCropEditor()">Cancel</button>
			<button type="button" class="btn btn-success" onclick="applyCropEditor()"><i class="fa fa-crop"></i> Apply Crop</button>
		</div>
		<p class="help-block">Drag inside the box to move it. Drag the lower-right handle to resize.</p>
	</div>
	<?php } ?>
</form>

<script type="text/javascript">
<?php echo arrayToJSVar('var array', is_array($cv) ? $cv : array(), false); ?>
var scanvas=null,scontext=null,svideo=null,sstream=null;
var cameraModeActive=false,cameraSelectionMade=false,cameraPendingFile="";
var smisCrop={image:null,canvas:null,context:null,box:null,ratio:null,drag:null,start:null,source:""};
var smisCropPendingRemove=[],smisCropGenerated=[],smisCropCommitted=false;

function smisUploaderMessage(message){
	if(window.bootbox&&bootbox.alert) bootbox.alert(message); else window.alert(message);
}
function smisCanvasResponseResult(response){
	try{
		var parsed=typeof response==="string"?JSON.parse(response):response;
		if(parsed&&typeof parsed==="object"&&parsed.status){
			if(parsed.status==="ok"&&parsed.content) return {ok:true,file:String(parsed.content)};
			return {ok:false,error:String(parsed.msg||parsed.content||"")};
		}
	}catch(e){}
	try{
		var content=getContent(response);
		if(content) return {ok:true,file:String(content)};
	}catch(e){}
	return {ok:false,error:""};
}
function smisIsLocalUpload(value){return !!value&&!/^(https?:)?\/\//i.test(value)&&value.indexOf('data:')!==0&&value.charAt(0)!=='/';}
function smisCropSource(value){
	if(!value) return "";
	if(/^(https?:)?\/\//i.test(value)||value.indexOf('data:image/')===0||value.charAt(0)==='/'||(value.indexOf('/')!==-1&&value.indexOf('../')===-1)) return value;
	return value.indexOf('smis-upload/')===0?value:'smis-upload/'+value;
}
function setCropAvailable(available){
	if(available) $('#smis_crop_button').removeClass('hide').show(); else $('#smis_crop_button').addClass('hide').hide();
}
function stopCameraStream(){
	if(sstream&&sstream.getTracks) sstream.getTracks().forEach(function(track){track.stop();});
	if(svideo) svideo.srcObject=null;
	sstream=null;
}
function cameraErrorMessage(error){
	var name=error&&error.name?error.name:'';
	if(name==='NotAllowedError'||name==='SecurityError') return 'Camera permission was denied. Allow camera access and use HTTPS or localhost.';
	if(name==='NotFoundError'||name==='DevicesNotFoundError') return 'No camera was found on this device.';
	if(name==='NotReadableError'||name==='TrackStartError') return 'The camera is being used by another application or cannot be opened.';
	if(name==='OverconstrainedError'||name==='ConstraintNotSatisfiedError') return 'The selected camera is no longer available.';
	return 'Unable to open the camera.';
}
function refreshCameraSources(activeDeviceId){
	if(!navigator.mediaDevices||!navigator.mediaDevices.enumerateDevices) return Promise.resolve();
	return navigator.mediaDevices.enumerateDevices().then(function(devices){
		var select=document.getElementById('camera_source'),previous=activeDeviceId||select.value;
		select.innerHTML='';
		var count=0;
		devices.forEach(function(device){
			if(device.kind!=='videoinput') return;
			count++;
			var option=document.createElement('option');option.value=device.deviceId;option.text=device.label||('Camera '+count);select.appendChild(option);
		});
		if(previous) select.value=previous;
	}).catch(function(){ /* getUserMedia gives the actionable error */ });
}
function openCamera(selectedDeviceId){
	if(!navigator.mediaDevices||!navigator.mediaDevices.getUserMedia){smisUploaderMessage('This browser does not support the Camera API.');return Promise.reject(new Error('Camera API unavailable'));}
	stopCameraStream();
	var videoConstraint=selectedDeviceId?{deviceId:{exact:selectedDeviceId}}:{facingMode:{ideal:'environment'}};
	return navigator.mediaDevices.getUserMedia({video:videoConstraint,audio:false}).then(function(stream){
		sstream=stream;svideo=document.getElementById('s-video');svideo.srcObject=stream;
		return svideo.play().then(function(){
			var settings=stream.getVideoTracks()[0].getSettings?stream.getVideoTracks()[0].getSettings():{};
			return refreshCameraSources(settings.deviceId||selectedDeviceId);
		});
	}).catch(function(error){stopCameraStream();smisUploaderMessage(cameraErrorMessage(error));throw error;});
}
function switchCamera(){
	cameraModeActive=true;scanvas=document.getElementById('s-canvas');scontext=scanvas.getContext('2d');svideo=document.getElementById('s-video');
	$('#smis_uploader_button').show();$('#smis_camera_button').hide();$('.supload').hide();$('#photo-took').show();$('#upload_button').hide();
	$('#s-snap,#s-switch').show();$('#s-try,#s-success').hide();$('#smis-crop-editor').hide();setCropAvailable(false);
	openCamera(cameraSelectionMade?$('#camera_source').val():'').catch(function(){});
}
function switchUploader(){
	cameraModeActive=false;stopCameraStream();$('#smis_uploader_button').hide();$('#smis_camera_button').show();$('.supload').show();$('#photo-took,#smis-crop-editor').hide();$('#upload_button').show();
	$('#s-snap,#s-switch,#s-try,#s-success').hide();setCropAvailable(!!$('#element_upload_value').val());
}
function cameraCanvasSize(){
	var width=svideo.videoWidth||480,height=svideo.videoHeight||360,max=1920,scale=Math.min(1,max/Math.max(width,height));
	return {width:Math.max(1,Math.round(width*scale)),height:Math.max(1,Math.round(height*scale))};
}
function snapPhoto(){
	if(!svideo||!svideo.videoWidth){smisUploaderMessage('Camera is not ready yet.');return;}
	var size=cameraCanvasSize();scanvas.width=size.width;scanvas.height=size.height;scontext.drawImage(svideo,0,0,size.width,size.height);
	$('#s-video,#s-snap,#s-switch').hide();$('#s-try,#s-canvas,#s-success').show();setCropAvailable(true);
}
function tryShootAgain(){
	cameraPendingFile='';$('#s-video,#s-snap,#s-switch').show();$('#s-try,#s-canvas,#s-success').hide();setCropAvailable(false);
}
function finishCameraFile(file){
	var old=$('#element_upload_value').val();if(old&&old!==file&&smisIsLocalUpload(old)) addRemoveFile(old);
	$('#element_upload_value').val(file);commitCropRemovals();smis_edit('#'+$('#element_upload').val(),file);remove_file_array(file);
	$('#smis-upload-modal').smodal('hide');after_upload_done(file);stopCameraStream();dismissLoading();
}
function saveShootPhoto(){
	if(cameraPendingFile){finishCameraFile(cameraPendingFile);return;}
	if(!scanvas||!scanvas.width){smisUploaderMessage('Take a photo before saving.');return;}
	showLoading();$.post('',{page:'smis-base',action:'smis-upload-form',command:'upload-camera',smis_upload_token:$('#smis_upload_token').val(),photo:scanvas.toDataURL('image/png')},function(res){
		var result=smisCanvasResponseResult(res);if(!result.ok){dismissLoading();smisUploaderMessage(result.error||'Camera image could not be saved.');return;}finishCameraFile(result.file);
	}).fail(function(){dismissLoading();smisUploaderMessage('Camera image could not be saved.');});
}
function removeFile(prt){
	$('#smis-upload-modal').modal('hide');bootbox.confirm('Are you sure? This process cannot be undone.',function(result){
		if(result){var nfile=$(prt).attr('nfile'),index=array.indexOf(nfile);if(index>-1){array.splice(index,1);$('#element_upload_value').val(JSON.stringify(array));}else if($('#element_upload_model').val()==='single'&&$('#element_upload_value').val()==nfile){$('#element_upload_value').val('');}remove_file(nfile);$(prt).fadeOut(function(){prt.remove();$('#smis-upload-modal').smodal('show');});}
		else $('#smis-upload-modal').modal('show');
	});
}
function addRemoveFile(fname){if(fname&&_removed_file.indexOf(fname)<0)_removed_file.push(fname);}
function commitCropRemovals(){
	smisCropPendingRemove.forEach(addRemoveFile);smisCropPendingRemove=[];smisCropCommitted=true;
}

function openCropEditor(){
	var source='';
	if(cameraModeActive&&!$('#s-canvas').hasClass('hide')&&scanvas&&scanvas.width) source=scanvas.toDataURL('image/png');
	else source=smisCropSource($('#element_upload_value').val());
	if(!source){smisUploaderMessage('Choose or take an image before cropping.');return;}
	var image=new Image();
	if(/^(https?:)?\/\//i.test(source)){
		try{if(new URL(source,window.location.href).origin!==window.location.origin) image.crossOrigin='anonymous';}
		catch(e){image.crossOrigin='anonymous';}
	}
	image.onload=function(){
		smisCrop.image=image;smisCrop.source=source;smisCrop.canvas=document.getElementById('smis-crop-canvas');smisCrop.context=smisCrop.canvas.getContext('2d');
		var editorWidth=$('#smis-crop-editor').width()||$('#smis-upload-modal .modal-body').width()||760;
		var maxWidth=Math.min(760,Math.max(280,editorWidth)),maxHeight=520,scale=Math.min(1,maxWidth/image.naturalWidth,maxHeight/image.naturalHeight);
		smisCrop.canvas.width=Math.max(1,Math.round(image.naturalWidth*scale));smisCrop.canvas.height=Math.max(1,Math.round(image.naturalHeight*scale));
		var ratioText=$('#element_upload_crop_ratio').val(),parts=ratioText.split('x');smisCrop.ratio=parts.length===2?(Number(parts[0])/Number(parts[1])):null;
		$('#smis-crop-ratio-label').text(smisCrop.ratio?'Locked ratio '+ratioText:'Free ratio');
		$('#photo-took,.supload').hide();$('#smis-crop-editor').show();$('#upload_button,#s-snap,#s-try,#s-success').hide();
		resetCropEditor();bindCropCanvas();
	};
	image.onerror=function(){smisUploaderMessage('This image cannot be opened for cropping. External images must allow CORS.');};image.src=source;
}
function resetCropEditor(){
	if(!smisCrop.canvas)return;var w=smisCrop.canvas.width*.8,h=smisCrop.canvas.height*.8;
	if(smisCrop.ratio){if(w/h>smisCrop.ratio)w=h*smisCrop.ratio;else h=w/smisCrop.ratio;}
	smisCrop.box={x:(smisCrop.canvas.width-w)/2,y:(smisCrop.canvas.height-h)/2,w:w,h:h};drawCropEditor();
}
function drawCropEditor(){
	var c=smisCrop.canvas,ctx=smisCrop.context,b=smisCrop.box;if(!c||!b)return;ctx.clearRect(0,0,c.width,c.height);ctx.drawImage(smisCrop.image,0,0,c.width,c.height);
	ctx.fillStyle='rgba(0,0,0,.55)';ctx.fillRect(0,0,c.width,b.y);ctx.fillRect(0,b.y,b.x,b.h);ctx.fillRect(b.x+b.w,b.y,c.width-b.x-b.w,b.h);ctx.fillRect(0,b.y+b.h,c.width,c.height-b.y-b.h);
	ctx.strokeStyle='#fff';ctx.lineWidth=2;ctx.strokeRect(b.x,b.y,b.w,b.h);
	ctx.fillStyle='#ffc107';ctx.fillRect(b.x+b.w-10,b.y+b.h-10,20,20);
	ctx.strokeStyle='#111';ctx.lineWidth=1.5;ctx.strokeRect(b.x+b.w-10,b.y+b.h-10,20,20);
}
function cropPointerPosition(event){
	var original=event.originalEvent||event,rect=smisCrop.canvas.getBoundingClientRect();
	var point=original;
	if(original.touches&&original.touches.length) point=original.touches[0];
	else if(original.changedTouches&&original.changedTouches.length) point=original.changedTouches[0];
	var rw=rect.width||smisCrop.canvas.width||1,rh=rect.height||smisCrop.canvas.height||1;
	var sx=smisCrop.canvas.width/rw,sy=smisCrop.canvas.height/rh;
	return{x:Math.max(0,Math.min(smisCrop.canvas.width,(point.clientX-rect.left)*sx)),y:Math.max(0,Math.min(smisCrop.canvas.height,(point.clientY-rect.top)*sy)),scale:Math.max(sx,sy)};
}
function cropIsOverHandle(p,b){
	var hit=Math.max(24,24*(p.scale||1));
	return Math.abs(p.x-(b.x+b.w))<=hit&&Math.abs(p.y-(b.y+b.h))<=hit;
}
function cropPointerDown(event){
	if(!smisCrop.box||!smisCrop.canvas)return;
	if(typeof event.button==='number'&&event.button!==0)return;
	event.preventDefault();
	var p=cropPointerPosition(event),b=smisCrop.box;
	if(cropIsOverHandle(p,b))smisCrop.drag='resize';
	else if(p.x>=b.x&&p.x<=b.x+b.w&&p.y>=b.y&&p.y<=b.y+b.h)smisCrop.drag='move';
	else if(!smisCrop.ratio){smisCrop.drag='new';smisCrop.box={x:p.x,y:p.y,w:20,h:20};}
	else return;
	smisCrop.start={point:p,box:{x:smisCrop.box.x,y:smisCrop.box.y,w:smisCrop.box.w,h:smisCrop.box.h}};
	if(event.pointerId!==undefined&&smisCrop.canvas.setPointerCapture){try{smisCrop.canvas.setPointerCapture(event.pointerId);}catch(e){}}
}
function cropPointerMove(event){
	if(!smisCrop.canvas||!smisCrop.box)return;
	var p=cropPointerPosition(event);
	if(!smisCrop.drag||!smisCrop.start){
		if(event.target===smisCrop.canvas){
			var bHover=smisCrop.box;
			if(cropIsOverHandle(p,bHover)) smisCrop.canvas.style.cursor='nwse-resize';
			else if(p.x>=bHover.x&&p.x<=bHover.x+bHover.w&&p.y>=bHover.y&&p.y<=bHover.y+bHover.h) smisCrop.canvas.style.cursor='move';
			else smisCrop.canvas.style.cursor='crosshair';
		}
		return;
	}
	event.preventDefault();
	var dx=p.x-smisCrop.start.point.x,dy=p.y-smisCrop.start.point.y,b=smisCrop.start.box,c=smisCrop.canvas,min=20;
	if(smisCrop.drag==='move'){
		smisCrop.box.x=Math.max(0,Math.min(c.width-b.w,b.x+dx));
		smisCrop.box.y=Math.max(0,Math.min(c.height-b.h,b.y+dy));
	}else if(smisCrop.drag==='new'){
		var nx=Math.min(smisCrop.start.point.x,p.x),ny=Math.min(smisCrop.start.point.y,p.y);
		var nw=Math.max(min,Math.abs(p.x-smisCrop.start.point.x)),nh=Math.max(min,Math.abs(p.y-smisCrop.start.point.y));
		if(nx+nw>c.width) nw=c.width-nx;
		if(ny+nh>c.height) nh=c.height-ny;
		smisCrop.box={x:nx,y:ny,w:Math.max(min,nw),h:Math.max(min,nh)};
	}else{
		var maxW=c.width-b.x,maxH=c.height-b.y;
		var w=Math.max(min,Math.min(maxW,b.w+dx)),h=Math.max(min,Math.min(maxH,b.h+dy));
		if(smisCrop.ratio){
			h=w/smisCrop.ratio;
			if(h>maxH){h=maxH;w=h*smisCrop.ratio;}
			if(w>maxW){w=maxW;h=w/smisCrop.ratio;}
		}
		smisCrop.box.w=w;smisCrop.box.h=h;
	}
	drawCropEditor();
}
function cropPointerUp(event){
	if(!smisCrop.drag)return;
	if(event&&event.pointerId!==undefined&&smisCrop.canvas&&smisCrop.canvas.releasePointerCapture){try{smisCrop.canvas.releasePointerCapture(event.pointerId);}catch(e){}}
	smisCrop.drag=null;smisCrop.start=null;
}
function bindCropCanvas(){
	var cropCanvas=document.getElementById('smis-crop-canvas');
	if(!cropCanvas)return;
	smisCrop.canvas=cropCanvas;
	if(cropCanvas.__smisCropBound)return;
	cropCanvas.__smisCropBound=true;
	if(window.PointerEvent){
		cropCanvas.addEventListener('pointerdown',cropPointerDown);
		cropCanvas.addEventListener('pointermove',cropPointerMove);
		window.removeEventListener('pointermove',window.__smisCropMoveHandler||cropPointerMove);
		window.removeEventListener('pointerup',window.__smisCropUpHandler||cropPointerUp);
		window.removeEventListener('pointercancel',window.__smisCropUpHandler||cropPointerUp);
		window.__smisCropMoveHandler=cropPointerMove;
		window.__smisCropUpHandler=cropPointerUp;
		window.addEventListener('pointermove',cropPointerMove);
		window.addEventListener('pointerup',cropPointerUp);
		window.addEventListener('pointercancel',cropPointerUp);
	}else{
		cropCanvas.addEventListener('mousedown',cropPointerDown);
		cropCanvas.addEventListener('mousemove',cropPointerMove);
		cropCanvas.addEventListener('touchstart',cropPointerDown,{passive:false});
		window.removeEventListener('mousemove',window.__smisCropMoveHandler||cropPointerMove);
		window.removeEventListener('mouseup',window.__smisCropUpHandler||cropPointerUp);
		window.removeEventListener('touchmove',window.__smisCropTouchMoveHandler||cropPointerMove);
		window.removeEventListener('touchend',window.__smisCropUpHandler||cropPointerUp);
		window.__smisCropMoveHandler=cropPointerMove;
		window.__smisCropTouchMoveHandler=cropPointerMove;
		window.__smisCropUpHandler=cropPointerUp;
		window.addEventListener('mousemove',cropPointerMove);
		window.addEventListener('mouseup',cropPointerUp);
		window.addEventListener('touchmove',cropPointerMove,{passive:false});
		window.addEventListener('touchend',cropPointerUp);
	}
}
function cancelCropEditor(){
	smisCrop.drag=null;smisCrop.start=null;
	$('#smis-crop-editor').hide();if(cameraModeActive){$('#photo-took').show();$('#s-canvas').show();$('#s-try,#s-success').show();}else{$('.supload').show();$('#upload_button').show();}setCropAvailable(true);
}
function applyCropEditor(){
	var image=smisCrop.image,b=smisCrop.box,c=smisCrop.canvas;if(!image||!b||!c)return;
	var sx=b.x*(image.naturalWidth/c.width),sy=b.y*(image.naturalHeight/c.height),sw=b.w*(image.naturalWidth/c.width),sh=b.h*(image.naturalHeight/c.height),max=2400,scale=Math.min(1,max/Math.max(sw,sh));
	var output=document.createElement('canvas');output.width=Math.max(1,Math.round(sw*scale));output.height=Math.max(1,Math.round(sh*scale));output.getContext('2d').drawImage(image,sx,sy,sw,sh,0,0,output.width,output.height);
	showLoading();$.post('',{page:'smis-base',action:'smis-upload-form',command:'upload-crop',smis_upload_token:$('#smis_upload_token').val(),photo:output.toDataURL('image/png')},function(res){
		var result=smisCanvasResponseResult(res);if(!result.ok){dismissLoading();smisUploaderMessage(result.error||'Cropped image could not be saved.');return;}
		var file=result.file;
		var old=$('#element_upload_value').val();if(old&&old!==file&&smisIsLocalUpload(old)&&smisCropPendingRemove.indexOf(old)<0)smisCropPendingRemove.push(old);smisCropGenerated.push(file);$('#element_upload_value').val(file);cameraPendingFile=cameraModeActive?file:'';
		if(cameraModeActive){
			var cropped=new Image();cropped.onload=function(){scanvas.width=cropped.naturalWidth;scanvas.height=cropped.naturalHeight;scontext.drawImage(cropped,0,0);};cropped.src='smis-upload/'+file;
		}else{
			var $ul=$('#upload ul');
			if($ul.length){
				var $li=$('<li>').attr('nfile',file).append('<i class="fa fa-crop fa-3x"></i><p>Cropped Image<i>Ready to save</i></p><span class="rmfile"></span>');
				$ul.empty().append($li);
				$li.find('span').click(function(){removeFile($(this).parent());});
			}
		}
		cancelCropEditor();dismissLoading();
	}).fail(function(){dismissLoading();smisUploaderMessage('Cropped image could not be saved.');});
}

$(document).ready(function(){
	var ul=$('#upload ul');$('#upload ul li span').click(function(){removeFile($(this).parent());});
	$('#drop a').click(function(){$(this).parent().find('input[type=file]').click();});
	$('#upload').fileupload({
		dropZone:$('#drop'),
		add:function(e,data){var id=MD5(data.files[0].name),tpl=$('<li id="'+id+'" nfile="" class="working"><input type="text" value="0" data-width="48" data-height="48" data-fgColor="#0788a5" data-readOnly="1" data-bgColor="#3e4043"><p></p><span class="rmfile"></span></li>');tpl.find('p').text(data.files[0].name).append('<i>'+formatFileSize(data.files[0].size)+'</i><div id="e_msg"></div>');data.context=tpl.appendTo(ul);tpl.find('input').knob();var jqXHR=data.submit();tpl.find('span').click(function(){if(tpl.hasClass('working'))jqXHR.abort();else if(!tpl.hasClass('error'))removeFile(tpl);});},
		done:function(e,data){var result=data._response.result,json;try{json=$.parseJSON(result);}catch(error){json={status:'error',msg:'Invalid upload response'};}var id=MD5(data.files[0].name);if(json.status!=='error'){
			var storedVal=($('#element_upload_filetype').val()==='secret'&&json.id)?String(json.id):json.file;
			if($('#element_upload_model').val()==='single')$('.rmfile').each(function(){addRemoveFile($(this).parent().attr('nfile'));});
			if($('#element_upload_model').val()==='single')$('#element_upload_value').val(storedVal);else{array.push(storedVal);$('#element_upload_value').val(JSON.stringify(array));}
			$('#'+id).attr('nfile',storedVal);$('#'+id+' #e_msg').html('');one_file_done(json);if($('#element_upload_model').val()==='single'&&($('#element_upload_filetype').val()==='image'||$('#element_upload_filetype').val()==='camera'))setCropAvailable(true);
		}else{data.context.addClass('reject');$('#'+id+' #e_msg').text(json.msg||'Upload rejected');}},
		progress:function(e,data){var progress=parseInt(data.loaded/data.total*100,10);data.context.find('input').val(progress).change();if(progress===100)data.context.removeClass('working');},
		fail:function(e,data){data.context.addClass('error');}
	}).bind('fileuploadsubmit',function(e,data){data.formData={filetype:$('#element_upload_filetype').val(),multisite:$('#multisite').val(),smis_upload_token:$('#smis_upload_token').val(),secret_rule:$('#element_upload_secret_rule').val()};});
	$(document).on('drop dragover',function(e){e.preventDefault();});
	function formatFileSize(bytes){if(typeof bytes!=='number')return '';if(bytes>=1000000000)return(bytes/1000000000).toFixed(2)+' GB';if(bytes>=1000000)return(bytes/1000000).toFixed(2)+' MB';return(bytes/1000).toFixed(2)+' KB';}
	$('[data-toggle="popover"]').popover({trigger:'hover',placement:'top'});
	if($('#element_upload_filetype').val()==='image'||$('#element_upload_filetype').val()==='camera'){refreshCameraSources('');}
	$('#camera_source').off('change.smisCamera').on('change.smisCamera',function(){cameraSelectionMade=true;if(cameraModeActive)openCamera($(this).val()).catch(function(){});});
	bindCropCanvas();
	$('#smis-upload-modal').off('hidden.bs.modal.smisCamera hidden.smisCamera').on('hidden.bs.modal.smisCamera hidden.smisCamera',function(){
		stopCameraStream();cameraModeActive=false;smisCrop.drag=null;smisCrop.start=null;
		if(!$('#smis-upload-modal').is(':visible')){
			smisCrop.image=null;
			if(!smisCropCommitted)smisCropGenerated.forEach(function(file){if(file)remove_file(file);});
			smisCropPendingRemove=[];smisCropGenerated=[];
		}
	});
	setCropAvailable(!!$('#element_upload_value').val()&&($('#element_upload_filetype').val()==='image'||$('#element_upload_filetype').val()==='camera'));
	if($('#element_upload_filetype').val()==='camera')setTimeout(switchCamera,300);
});
</script>

<style type="text/css">
#upload #drop{text-align:center;font-family:'PT Sans Narrow',sans-serif;height:100px;border:dashed 2px #eee;padding:10px}#drop a{padding:12px 26px;cursor:pointer;display:inline-block;margin-top:30px;line-height:1}#upload #drop input[type=file]{display:none}#upload ul{list-style:none;margin:20px 0 0}#upload ul li{background:#f6f6f6;border:1px solid #efefef;height:52px;padding:15px;position:relative;margin-top:2px}#upload ul li input{display:none}#upload ul li p{overflow:hidden;white-space:nowrap;color:#000;font-size:12px;font-weight:bold;position:absolute;top:20px;left:100px}#upload ul li i{font-weight:normal;font-style:normal;color:#7f7f7f;display:block}#upload ul li span{width:15px;height:12px;background:url('smis-framework/bootstrap/img/icons.png') no-repeat 0 -12px;position:absolute;top:34px;right:33px;cursor:pointer}#upload ul li.working span{height:16px;background-position:0 0}#upload ul li.reject p{color:red}
#photo-took{text-align:center}#s-video,#s-canvas{display:block;max-width:100%;height:auto;margin:0 auto;background:#111}.smis-camera-source{max-width:480px;margin:0 auto 10px;text-align:left}.smis-camera-source label{display:block;font-weight:bold}
#smis-crop-editor{max-width:800px;margin:0 auto}.smis-crop-heading{display:flex;justify-content:space-between;margin-bottom:8px}.smis-crop-stage{overflow:auto;text-align:center;background:#252525;padding:8px;touch-action:none;user-select:none;-webkit-user-select:none}.smis-crop-stage canvas{display:block;max-width:100%;height:auto;margin:0 auto;cursor:crosshair;touch-action:none;user-select:none;-webkit-user-select:none}.smis-crop-actions{text-align:right;margin-top:10px}.smis-crop-actions .btn{margin-left:5px}#smis-crop-ratio-label{font-weight:bold;color:#777}
@media(max-width:600px){.smis-crop-actions{text-align:center}.smis-crop-actions .btn{margin:3px 1px}.smis-crop-heading{display:block;text-align:center}#smis-crop-ratio-label{display:block}}
</style>
