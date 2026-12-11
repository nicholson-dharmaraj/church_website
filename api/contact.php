<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
try {
 session_boot(); header('Content-Type: application/json; charset=utf-8');
 if($_SERVER['REQUEST_METHOD']==='GET') {
   // Retain a small pool so duplicate submissions are idempotent and multiple tabs work.
   $_SESSION['forms']=array_filter($_SESSION['forms']??[],fn($at)=>time()-$at<7200);
   if(count($_SESSION['forms'])>=10)array_shift($_SESSION['forms']);
   $token=bin2hex(random_bytes(32)); $_SESSION['forms'][$token]=time();
   db(); echo json_encode(['ok'=>true,'csrf'=>$_SESSION['csrf'],'token'=>$token]); exit;
 }
 post_only(); check_csrf();
 $token=text_input('token',64); if(!isset($_SESSION['forms'][$token])||time()-$_SESSION['forms'][$token]>7200)throw new DomainException('Refresh this page and try again.');
 if(query('SELECT id FROM messages WHERE token=?',[$token])->fetchColumn()!==false){echo json_encode(['ok'=>true,'message'=>'Your message has already been received.']);exit;}
 if(text_input('website',200,false)!==''||time()-$_SESSION['forms'][$token]<3)throw new DomainException('Please wait a moment and try again.');
 if(!rate_limit('contact',5,3600))api_error('Too many messages. Please try again later or email contact@nlfkarwar.org.',429);
 $name=text_input('name',120);$email=text_input('email',254);$kind=text_input('kind',40);$body=text_input('message',6000);
 if(!email_valid($email))throw new DomainException('Please enter a valid email address.');
 if(!in_array($kind,['General enquiry','Prayer request','Planning a visit'],true))throw new DomainException('Choose a message type.');
 if(($_POST['consent']??'')!=='yes')throw new DomainException('Please confirm that we may receive and respond to your message.');
 $to=setting('recipient','nicholson@nlfkarwar.org'); if(!email_valid($to))throw new RuntimeException('Invalid recipient');
 $recipients=json_encode(['to'=>$to,'cc'=>cc_emails(setting('cc'))],JSON_THROW_ON_ERROR);
 query('INSERT INTO messages(token,name,email,kind,body,created_at,recipients) VALUES (?,?,?,?,?,?,?)',[$token,$name,$email,$kind,$body,time(),$recipients]);
 $id=(int)db()->lastInsertId(); session_write_close();
 require __DIR__.'/../app/notifications.php'; notify_message($id);
 echo json_encode(['ok'=>true,'message'=>'Thank you. Your message has been received by the church.']);
} catch(DomainException $ex) {api_error($ex->getMessage());}
catch(Throwable $ex){report_failure($ex);api_error('The form is unavailable right now. Please email contact@nlfkarwar.org.',503);}
