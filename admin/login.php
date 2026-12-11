<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/admin-view.php';
try {session_boot();db();}catch(Throwable $ex){report_failure($ex);http_response_code(503);exit('Admin setup is not complete. Follow the deployment guide to configure the site.');}
$error=null;
if($_SERVER['REQUEST_METHOD']==='POST')try{
 check_csrf();if(!rate_limit('login',10,900))throw new DomainException('Too many attempts. Try again in 15 minutes.');
 $email=strtolower(text_input('email',254));$password=text_input('password',1024);
 $admin=query('SELECT * FROM admins WHERE email=?',[$email])->fetch();
 $hash=$admin['password_hash']??'$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
 $valid=password_verify($password,$hash);
 if(!$admin||!$valid)throw new DomainException('The email or password is incorrect.');
 session_regenerate_id(true);$_SESSION=['admin_id'=>(int)$admin['id'],'auth_version'=>hash('sha256',$admin['password_hash']),'login_at'=>time(),'last_seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];redirect('admin/index.php');
}catch(Throwable $ex){$error=$ex;}
admin_header('Welcome back');if($error)admin_error($error);?>
<p>Sign in to manage Bible Promises and church messages.</p><form method="post" class="panel narrow"><?=csrf_field()?><label>Email<input type="email" name="email" autocomplete="username" required maxlength="254"></label><label>Password<input type="password" name="password" autocomplete="current-password" required maxlength="1024"></label><button class="button">Sign in →</button></form><p class="note">For password recovery, the hosting administrator can run the password reset command in the deployment guide.</p><?php admin_footer(); ?>
