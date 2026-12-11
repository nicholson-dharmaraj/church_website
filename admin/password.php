<?php
require __DIR__.'/../app/bootstrap.php';require_admin();require __DIR__.'/../app/admin-view.php';$error=null;
if($_SERVER['REQUEST_METHOD']==='POST')try{
 check_csrf();if(!rate_limit('password',10,900))throw new DomainException('Please try again later.');
 $hash=query('SELECT password_hash FROM admins WHERE id=?',[$_SESSION['admin_id']])->fetchColumn();
 if(!password_verify(text_input('current',1024),$hash))throw new DomainException('Your current password is incorrect.');
 $new=text_input('password',1024);if(strlen($new)<14||$new!==text_input('confirm',1024))throw new DomainException('Use at least 14 characters and ensure both new passwords match.');
 $hash=password_hash($new,PASSWORD_DEFAULT);query('UPDATE admins SET password_hash=? WHERE id=?',[$hash,$_SESSION['admin_id']]);$_SESSION['auth_version']=hash('sha256',$hash);session_regenerate_id(true);flash('Password changed. Other sessions will be signed out.');redirect('admin/password.php');
}catch(Throwable $ex){$error=$ex;}
admin_header('Change password');if($error)admin_error($error);?>
<form method="post" class="panel narrow"><?=csrf_field()?><label>Current password<input type="password" name="current" autocomplete="current-password" required></label><label>New password<input type="password" name="password" autocomplete="new-password" minlength="14" required></label><label>Confirm new password<input type="password" name="confirm" autocomplete="new-password" minlength="14" required></label><button class="button">Change password</button></form><?php admin_footer(); ?>
