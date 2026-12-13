<?php 

if(isset($_POST['command']) && $_POST['command']=="making_key"){

    function genString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }
        return $randomString;
    }
    $rand = genString(1000);
    $keymap = "
    Save this file with name <strong>".md5($_POST['name']).".txt</strong> and fill with this content, put it as same file with <strong>smis-config.txt</strong>
    <pre>".$rand."</pre>";
    $respone = ResponsePackage::getInstance();
    $respone->updateElementHTML("#keymap",null,$keymap);
    $respone->echoJSON();
    return;
}


$uit = new Table(array());
$uit->setName("keymaker");
$uit->addModal("keyname","text","Machine Motherboard","");
$fomr = $uit->getModal()->getForm();

$btn = ButtonGroup::generateButton("","Generate","Key","keymaker()","btn-primary","","fa fa-file");
$fomr->addElement("",$btn);
echo $fomr->getHtml();
echo "<div class='clear'></div>";
echo "<div id='keymap'></div>";
?>

<script>
    function keymaker(){
        var d = {
            page:"kiosk-machine",
            action:"keymaker",
            name:$("#keymaker_keyname").val(),
            command:"making_key"
        };
        showLoading();
        $.post("",d,function(res){
            getContent(res);
            dismissLoading();
        });
    }
</script>
