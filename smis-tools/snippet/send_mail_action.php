<?php 

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
$dbtable = new DBTable($db,"smis_tools_email");
if($credential!="" && $credential!="-"){
    $mail_credential    = $dbtable ->select(array("foremail"=>$credential,"disable_mail"=>"0"));
    if($mail_credential==null){
        $mail_credential    = $dbtable ->select(array("username"=>$credential,"disable_mail"=>"0"));
    }
}else{
    $mail_credential    = $dbtable ->select(array("is_default"=>1,"disable_mail"=>"0"));
}


if($mail_credential==null){    
    $response = ResponsePackage::getInstance();
    $response ->setAlertVisible(true);
    $response ->setStatus(ResponsePackage::$STATUS_OK);
    $response ->setAlertContent("Email Credential Wrong","Please Tell Your Administrtor to Set E-mail Route Credential");
    echo $response->getJSON();
}else{

    if($mail_credential->model=="Direct"){
        $result = "";
        if($attachment!=""){
            require_once "smis-tools/function/send_mail.php";
            $files = json_decode($attachment,true);
            $from = $mail_credential->foremail;
            $fromname = $mail_credential->fromname;
            $receiver = $to;
            $result = sent_mail_with_attachment($from, $fromname, $receiver,$subject,$content,$files,$cc,$bcc);

            require_once "smis-tools/class/dbtable/MailDBTable.php";
            global $db;
            $mdb = MailDBTable::getInstance($db);
            $mdb->insertMail($receiver,$subject,$credential,$content,$attachment,$cc,$bcc,$is_cronjob);

        }else{
            $eol = "\r\n";
            $email_message = "<html><body>".$content."</body></html>";
            // create email headers
            $headers = "Date: " . date(DATE_RFC2822) . "\r\n";
            $headers .= "From: $mail_credential->fromname <".$mail_credential->foremail.">\r\n";
            if($cc!=""){
                $cc = json_decode($cc,true);
                $headers .= 'CC: '. implode(",", $cc) . $eol;
            }
        
            if($bcc!=""){
                $bcc = json_decode($bcc,true);
                $headers .= 'BCC: '. implode(",", $bcc) . $eol;
            }
            $headers .=  "Content-type: text/html\r\n".
                        'Reply-To: '.$mail_credential->foremail."\r\n" .
                        'X-Mailer: PHP/' . phpversion();
                        
                        

            $result = @mail($to, $subject, $email_message, $headers);  
            if($result){
                $result = "Success to send email to ".$to." >> ".$headers." >> ".$content;
            }else{
                $result = "Failed to send email to ".$to." >> ".$headers." >>> ".$content;
            }

            require_once "smis-tools/class/dbtable/MailDBTable.php";
            global $db;
            $mdb = MailDBTable::getInstance($db);
            $mdb->insertMail($to,$subject,$credential,$content,$attachment,$cc,$bcc,$is_cronjob);
        }



        $response = ResponsePackage::getInstance();
        $response ->setStatus(ResponsePackage::$STATUS_OK);
        $response ->setWarning(true,"Log","<pre>".$result."</pre>");
        echo $response ->getJSON();
    }else {
        ob_start();
        error_reporting(E_ALL); 
        ini_set('display_errors', TRUE); 
        ini_set('display_startup_errors', TRUE);



        require_once 'smis-libs-out/php-mailer/src/Exception.php';
        require_once 'smis-libs-out/php-mailer/src/PHPMailer.php';
        require_once 'smis-libs-out/php-mailer/src/SMTP.php';
        
        

        //require_once ("smis-libs-out/php-mailer/PHPMailerAutoload.php");
    
        $mail = new PHPMailer();
        $mail->IsSMTP(); 
        $mail->Host         = $mail_credential->host;
        $mail->Port         = $mail_credential->port;
        $mail->Username     = $mail_credential->username;

       

        if($mail_credential->encryption!=""){
            $mail->SMTPSecure   = strtolower($mail_credential->encryption);
        }else{
            $mail->SMTPOptions = array(
                'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
                )
                );
        }
        $mail->Password     = $mail_credential->password; 	
        $mail->SMTPAuth     = true; 
        $mail->From         = $mail_credential->foremail;
        $mail->FromName     = $mail_credential->fromname;
        $mail->addReplyTo($mail_credential->reply_to,$mail_credential->reply_name);
        $tomail = explode(",",$to);
        foreach($tomail as $t){
            $mail->AddAddress(trim($t),"");
        }
         // 🔥 THESE THREE LINES ARE CRITICAL
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->IsHTML(true);
        $mail->Subject      = $subject;
        $mail->Body         = $content;
        $mail->SMTPDebug    = $mail_credential->debug_mode*1;

        if($attachment!=""){
            $json = json_decode($attachment,true);
            foreach($json as $j){
                if(trim($j)!=""){
                    if(file_exists("smis-temp/".$j)){
                        $mail->addAttachment("smis-temp/".$j);
                    }else if(file_exists("smis-upload/".$j)){
                        $mail->addAttachment("smis-upload/".$j);
                    }
                }
            }
        }

        if($cc!=""){
            $json = json_decode($cc,true);
            foreach($json as $j){
                if(trim($j)!=""){
                    $mail->addCC($j);
                }
            }
        }

        if($bcc!=""){
            $json = json_decode($bcc,true);
            foreach($json as $j){
                if(trim($j)!=""){
                    $mail->addBCC($j);
                }
            }
        }


        try{
            if($mail->Send()){
                echo "Success Sending EMail To ".$to."</br>";
            }else{
                echo "Success Sending EMail ".$mail->ErrorInfo."</br>";
            }
        }catch(phpmailerException $e){
            echo "Error Sending EMail ".$id." : ".$e->getMessage()."</br>";
        }
    
        $result = ob_get_clean();
        $result .= "\n Host : ".$mail_credential->host;
        $result .= "\n PORT : ".$mail_credential->port;
        $result .= "\n USERNAME : ".$mail_credential->username;
        $result .= "\n PASSWORD : ".$mail_credential->password;
        $result .= "\n FROMEMAIL : ".$mail_credential->foremail;
        $result .= "\n FROMNAME : ".$mail_credential->fromname;
    
        $response = ResponsePackage::getInstance();
        $response ->setStatus(ResponsePackage::$STATUS_OK);
        if($mail_credential->debug_mode*1>0){
            $response ->setWarning(true,"Log","<pre>".$result."</pre>");
        }
        echo $response ->getJSON();

        require_once "smis-tools/class/dbtable/MailDBTable.php";
        global $db;
        $mdb = MailDBTable::getInstance($db);
        $mdb->insertMail($to,$subject,$credential,$content,$attachment,$cc,$bcc,$is_cronjob);
    }

    
}
