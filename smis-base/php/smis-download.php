<?php 
/** 
 * this used for downloading the file
 * from server, even file that have same name
 * will be write as different namefile in
 * the server, so when there another file that have
 * same name will not be overwriten. this download function 
 * used for rename the filename to it's original name
 * 
 * @since       : 14 Aug 2015
 * @version     : 1.0.2
 * @author      : Nurul Huda
 * @copyright   : goblooge@gmail.com
 * @license     : LGPLv2
 * 
 */

if (!isset($_POST['smis_download']) || empty($_POST['smis_download'])) {
    http_response_code(400);
    exit('Invalid file download request.');
}

require_once ("smis-base/functions/smis-libs-function-string.php");
$filename = basename((string)$_POST['smis_download']);
$upload_dir = realpath(__DIR__ . '/../../smis-upload');
$actual_file_name = $upload_dir ? ($upload_dir . DIRECTORY_SEPARATOR . $filename) : ("smis-upload/" . $filename);

if (!$upload_dir || !file_exists($actual_file_name) || !is_file($actual_file_name) || strpos(realpath($actual_file_name), $upload_dir) !== 0) {
    http_response_code(404);
    exit('File not found.');
}

$download_file_name = file_name_upload($filename);
$mime = 'application/octet-stream';

header('Pragma: public');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Cache-Control: private', false);
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="'. $download_file_name .'"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . filesize($actual_file_name));
header('Connection: close');
readfile($actual_file_name);
exit();

?>