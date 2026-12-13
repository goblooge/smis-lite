<h3>Setup Pengaturan smis-config.php</h3>

<pre style="min-width:1024px;">
SMIS_SERVER                -> ip address of the database system that want to connect
SMIS_USERNAME              -> username of the database that want to be connected
SMIS_PASSWORD              -> password of the database that will be connected
SMIS_DATABASE              -> name of the database
SMIS_PORT                  -> port of the database
SMIS_PHP_MODE              -> this was connection model of php, there were two model, 'mysql' and 'mysql' 
                              for PHP 5, it must be  'mysqli' because 'mysql' had been erased 
SMIS_SESSION_PREFIX        -> this is the name of session prefix for the system. so if two smis installed on same server will no
                              overlapped. this usefull if your server have two smis website.
LOG_SAVE_ONFILE            -> this is usefull if the log save not at the datbaase instead save it to a file
                              0 mean log save in database
                              1 mean log save in file
LOG_LEVEL                  -> indicate what need to be logging, where several log mean : 
                              LOG_LEVEL_SYSTEM         = 1     (log all activity request, like savem edit etc)
                              LOG_LEVEL_REQUEST        = 2     (log service request)
                              LOG_LEVEL_SERVERBUS      = 4     (log serverbus request and response)
                              LOG_LEVEL_RESPONSE       = 8     (log response in autonomouse level )
                              LOG_LEVEL_SERVICE        = 16    (log response in entity level)
                              LOG_LEVEL_USER           = 32    (log user activity)
                              LOG_LEVEL_CRONJOB        = 64    (loc cronjob exexution)
                              LOG_LEVEL_SYNCH_CONSUMER = 128   (log synchronizing at server synch consumer - local)
                              LOG_LEVEL_SYNCH_PROVIDER = 256   (log synchronizing at server synch provider - cloud)
                              LOG_LEVEL_SERVICE_API    = 512   (log direct/API service request and response)

                              supposed want to use 2 or more log in this LOG_LEVEL, if want to make 
                              LOG_LEVEL_REQUEST (code 1) and LOG_LEVEL_RESPONSE (code 8)
                              then simply add it (1 + 8 = 9), and if you want did not active at all then simply set as 0, 
                              default was active all 1023
                           
LOG_TABLE_SEPARATED        -> this indicate that LOG_LEVEL_USER will save in one single table or many table.
                              0 LOG_LEVEL_USER will save in 1 single table 
                              1 LOG_LEVEL_USER will save in separated table based on year.
SMIS_SQL_MODE              -> disabled and enabled sql mode. so it will fix many problem with sql mode in database.
                              0 will make sql mode follow database default 
                              1 sql mode will set as nothing aka ''
                              in many case this setting was failed so the settings cannot override by smis
SMIS_ENCRYPT               -> indicate you want service communication ecnrypted or not
                              0 without ecncryption.
                              1 with encryption.
                              untuk PHP >= 7.2  must without encrypt (0) 
                              cause php_mycrypt have been get rid of php 7.2
SMIS_SERVICE_CACHE         -> activate cache on smis service, in many cache sometime cache fix value on the system would help
                              increase the speed.
SMIS_MEMCACHED_ENABLE      -> activate memcache or memcached system. (if there have memcache or memcached server) 
SMIS_MEMCACHED_PORT        -> setup port memcached default 11211
SMIS_MEMCACHED_SEVER       -> server memcached that used, default localhost
SMIS_MACHINE               -> name this machine autonomous
SMIS_DEVICE                -> client device access (phone,tablet,desktop)
SMIS_TERMINAL_USERNAME     -> terminal access username, was username for terminal emulator
SMIS_TERMINAL_PASSWORD     -> terminal emulator password access.
SMIS_BASE_URL              -> was the basic url of the system.
SMIS_HTACCESS              -> activate htaccess overriding, for frontpage smis 
                              0 no htaccess.
                              1 with htaccess.
SMIS_THOUSAND_SEPARATOR    -> thousand separator. example (,) or (.) or empty string ('')
SMIS_DECIMAL_SEPARATOR     -> decimal separator. example (,) or (.) or empty string ('')
SMIS_DATE_FORMAT           -> date format in date format chooser default yyyy-mm-dd
SMIS_DATETIME_FORMAT       -> date and time format when pick a date and time , default yyyy-mm-dd HH:ii:ss
SMIS_TIME_FORMAT           -> time format when pic a time , default HH:ii:ss
SMIS_CURRENCY              -> was the currency system, default was Rp.
SMIS_CURRENCY_PRECISION    -> was the currency precision, default was 2
SMIS_TBOMB                 -> was the time bomb when system gonna disabled all its function , format YYYY-MM-DD
SMIS_LANGUAGE              -> enabled smis language system, 1 enabled 0 disabled, default disabled
</pre>
<h4>Example How to Use SMIS Settings</h4>

<pre>
&lt;?php 
         define('SMIS_SERVER','localhost');
         define('SMIS_USERNAME','myuser');
         define('SMIS_PASSWORD','mypass');
         define('SMIS_DATABASE','mydb'); 
         define('SMIS_PHP_MODE','mysqli');
         define('SMIS_SESSION_PREFIX','mysession');
         define('LOG_SAVE_ONFILE','0');
         define('LOG_TABLE_SEPARATED',1);
         define('SMIS_SQL_MODE',1);
         define('SMIS_ENCRYPT',0);
         define('SMIS_SERVICE_CACHE',0);
         define('LOG_LEVEL',1023);
         define('SMIS_SQL_MODE',1);
         define('SMIS_MACHINE','MACHINE_1');
         define('SMIS_CURRENCY_PRECISION',2);
         define('SMIS_CURRENCY',"Rp.");
         define('SMIS_LANGUAGE',1);

?&gt;
</pre>
