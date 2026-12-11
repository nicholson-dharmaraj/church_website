<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';require __DIR__.'/app/audio.php';
try{
 security_headers();
 if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){header('Allow: GET, HEAD');http_response_code(405);exit;}
 $id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!$id){http_response_code(404);exit;}
 $a=query('SELECT * FROM audio WHERE id=?',[$id])->fetch();if(!$a){http_response_code(404);exit;}
 if(!(int)$a['published']){require_admin();session_write_close();}
 if(!preg_match('/^[a-f0-9]{48}\.(mp3|wav)$/',$a['filename']))throw new RuntimeException('Invalid media path');
 $path=config()['storage_path'].'/audio/'.$a['filename'];if(!is_file($path)){http_response_code(404);exit;}
 $size=filesize($path);
 try{[$start,$end,$partial]=audio_range($_SERVER['HTTP_RANGE']??null,$size);}catch(DomainException){header("Content-Range: bytes */$size");http_response_code(416);exit;}
 header('Accept-Ranges: bytes');header('Content-Type: '.$a['mime']);header('Cache-Control: private, no-store');
 if($partial){http_response_code(206);header("Content-Range: bytes $start-$end/$size");}
 header('Content-Length: '.($end-$start+1));
 if(isset($_GET['download'])){ $ext=pathinfo($a['filename'],PATHINFO_EXTENSION);header('Content-Disposition: attachment; filename="nlf-promise-'.$id.'.'.$ext.'"'); }
 if($_SERVER['REQUEST_METHOD']==='HEAD')exit;
 $f=fopen($path,'rb');fseek($f,$start);$remaining=$end-$start+1;
 while($remaining>0&&!feof($f)&&!connection_aborted()){$chunk=fread($f,min(65536,$remaining));if($chunk===false||$chunk==='')break;echo $chunk;$remaining-=strlen($chunk);}
 fclose($f);
}catch(Throwable $ex){report_failure($ex);if(!headers_sent())http_response_code(503);}
