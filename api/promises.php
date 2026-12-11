<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
try{
 security_headers(); header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
 $rows=query('SELECT id,title,reference,language,topic,verse_text,bytes FROM audio WHERE published=1 ORDER BY created_at DESC,id DESC')->fetchAll();
 echo json_encode(['ok'=>true,'items'=>$rows],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
}catch(Throwable $ex){report_failure($ex);api_error('Recordings are temporarily unavailable. Please try again later.',503);}
