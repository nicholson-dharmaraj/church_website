<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/schema.php';
try{
 migrate();
 $email=strtolower($argv[1]??'nicholson@nlfkarwar.org');if(!email_valid($email))throw new RuntimeException('Use a valid admin email.');
 $exists=query('SELECT id FROM admins WHERE email=?',[$email])->fetchColumn();
 if($exists && !in_array('--reset-password',$argv,true)){fwrite(STDOUT,"Database ready. Admin already exists; no password changed.\n");exit;}
 fwrite(STDOUT,"Enter a new admin password (at least 14 characters): ");
 $tty=function_exists('stream_isatty')&&stream_isatty(STDIN);
 if($tty)system('stty -echo');
 try{$password=rtrim((string)fgets(STDIN),"\r\n");}finally{if($tty)system('stty echo');}
 fwrite(STDOUT,"\n");if(strlen($password)<14)throw new RuntimeException('Use at least 14 characters.');
 $hash=password_hash($password,PASSWORD_DEFAULT);unset($password);
 if($exists)query('UPDATE admins SET password_hash=? WHERE id=?',[$hash,$exists]);else query('INSERT INTO admins(email,password_hash) VALUES(?,?)',[$email,$hash]);
 fwrite(STDOUT,"Admin ready. Sign in at /admin/login.php.\n");
}catch(Throwable $ex){fwrite(STDERR,"Setup could not complete. Check the private config, database and password length.\n");exit(1);}
