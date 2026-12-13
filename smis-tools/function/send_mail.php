<?php 

/**
 * @brief this function used to sent email using base system
 * @param string $to is the email ex. gobooge@gmail.com, huda890@gmail.com separated with comma
 * @param string subject is the subject of email that sent
 * @param string content is the content
 * @param string attachement is string JSON of the attachment  
 * 
 */

function send_mail($to,$subject,$credential,$content,$attachement="",$cc="",$bcc=""){
    /**keep the old data post */
    $old_post = $_POST;

    $_POST['to'] = $to;
    $_POST['subject'] = $subject;
    $_POST['credential'] = $credential;
    $_POST['content'] = $content;
    $_POST['attachment'] = $attachement;
    $_POST['cc'] = $cc;
    $_POST['bcc'] = $bcc;

    
    ob_start();
    require "smis-tools/snippet/send_mail.php";
    $clean = ob_get_clean();

    /**put he old data post back */
    $_POST = $old_post;
    return $clean;
}



function sent_mail_with_attachment($from, $fromname, $receiver,$subject,$message,$files,$cc,$bcc){
    $message = "<html><body>".$message."</body></html>";
    $eol = "\r\n";

    $semi_rand = md5(time()); 
    $mime_boundary = "==Multipart_Boundary_x{$semi_rand}x"; 
    
    $headers = "Date: " . date(DATE_RFC2822) . $eol;
    $headers .= "From: $fromname <$from>" . $eol;
    if($cc!=""){
        $cc = json_decode($cc,true);
        $headers .= 'CC: '. implode(",", $cc) . $eol;
    }

    if($bcc!=""){
        $bcc = json_decode($bcc,true);
        $headers .= 'BCC: '. implode(",", $bcc) . $eol;
    }
    
    $headers .= "MIME-Version: 1.0" . $eol;
    $headers .= "Content-Type:  multipart/mixed; boundary=\"" . $mime_boundary . "\"" . $eol;
    $headers .= "Content-Transfer-Encoding: 7bit" . $eol;
    $headers .= "This is a MIME encoded message." . $eol;
   
 
     $message = "\n\n" . "--{$mime_boundary}\n" . "Content-Type: text/html; charset=\"iso-8859-1\"\n" . "Content-Transfer-Encoding: 7bit\n\n" . $message . "\n\n"; 
     $message .= "--{$mime_boundary}\n";
    
    if(is_array($files)){
        foreach($files as $f){
            $filename = "smis-temp/".$f;
            if(!file_exists($filename)){
                $filename = "smis-upload/".$f;
            }

            $file = fopen($filename,"rb");
            $data = fread($file,filesize($filename));
            fclose($file);
            $data = chunk_split(base64_encode($data));
            $message .= "Content-Type: {\"application/octet-stream\"};\n" . " name=\"$f\"\n" . 
            "Content-Disposition: attachment;\n" . " filename=\"$f\"\n" . 
            "Content-Transfer-Encoding: base64\n\n" . $data . "\n\n";
            $message .= "--{$mime_boundary}\n";
        }
    }

    if (mail($receiver, $subject, $message, $headers)) {
        return "OK"; 
    } else {
        return error_get_last();
    }
}
