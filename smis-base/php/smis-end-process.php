<?php 
/**
 * this is the last processing place 
 * of the system, like running a 
 * pseudo crontab job, close the databse, save the log
 * and etc. 
 * 
 * @author      : Nurul Huda
 * @copyright   : goblooge@gmail.com
 * @since       : 17 Aug 2014
 * @version     : 1.0.2
 * @license     : LGPLv2
 * */	
global $querylog;
global $notification;
global $db;
global $wpdb;

if($querylog!=null) {
	if($notification!=null) {
		$notification->commit();
    }
    $querylog ->save();
    $querylog ->close();
}

try{
    if($db!=null){
        $db->close();
    }else if($wpdb!=null){
        $wpdb->close();        
    }
}catch(Exception $e){
    
}