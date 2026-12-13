<?php 

class MailDBTable extends DBTable{

    /**@var MailDBTable */ 
    private static $instance;

    public static function getInstance(Database $db){
        if(self::$instance==null){
            self::$instance = new MailDBTable($db);
        }
        return self::$instance;
    }

    private function __construct($db){
        parent::__construct($db,"smis_tools_mail");    
    }

    public function insertMail($to,$subject,$credential,$content,$attachment,$cc,$bcc,$is_cronjob){
        $in['ctime'] = date("Y-m-d H:i:s");
        $in['to'] = is_array($to)?json_encode($to):$to;
        $in['subject'] = is_array($subject)?json_encode($subject):$subject;
        $in['credential'] = is_array($credential)?json_encode($credential):$credential;
        $in['content'] = is_array($content)?json_encode($content):$content;
        $in['attachment'] = is_array($attachment)?json_encode($attachment):$attachment;
        $in['cc'] = is_array($cc)?json_encode($cc):$cc;
        $in['bcc'] = is_array($bcc)?json_encode($bcc):$bcc;
        $in['is_cronjob'] = $is_cronjob;
        $this->insert($in);
    }

    public function getOneMailCronJob(){
        $query = "SELECT * FROM smis_tools_mail WHERE is_cronjob ORDER BY id ASC ";
        $db = self::$instance->get_db();
        $mail = $db->get_row($query);
        return $mail;
    }

    public function setMailCronJobDone($id){
        $query = "UPDATE smis_tools_mail set is_cronjob=0 , cron_time='".date("Y-m-d H:i:s")."'where id = '$id'  ";
        $db = self::$instance->get_db();
        $db->query($query);
    }

}