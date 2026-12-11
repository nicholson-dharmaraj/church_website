<?php
require __DIR__.'/../app/bootstrap.php';require_admin();require __DIR__.'/../app/admin-view.php';$error=null;
if($_SERVER['REQUEST_METHOD']==='POST')try{
 check_csrf();if(!rate_limit('settings',10,900))throw new DomainException('Please try again later.');
 $a=query('SELECT password_hash FROM admins WHERE id=?',[$_SESSION['admin_id']])->fetchColumn();
 if(!password_verify(text_input('password',1024),$a))throw new DomainException('Your current password is incorrect.');
 $to=strtolower(text_input('recipient',254));if(!email_valid($to))throw new DomainException('Enter a valid primary email address.');
 $cc=array_values(array_diff(cc_emails(text_input('cc',3000,false)),[$to]));
 db()->beginTransaction();save_setting('recipient',$to);save_setting('cc',implode("\n",$cc));db()->commit();
 flash('Email recipients updated. These settings apply to new messages.');redirect('admin/settings.php');
}catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();$error=$ex;}
admin_header('Email settings');if($error)admin_error($error);?>
<p>Choose who receives new website enquiries and prayer requests.</p><form method="post" class="panel narrow"><?=csrf_field()?><label>Primary recipient<input type="email" name="recipient" required maxlength="254" value="<?=e(setting('recipient'))?>"></label><label>CC recipients<textarea name="cc" rows="5" maxlength="3000" placeholder="One email address per line"><?=e(setting('cc'))?></textarea></label><p class="note">Up to 10 CC recipients. Everyone listed will receive the full message, including prayer requests, and can see the other email recipients. Only add people authorised to handle these messages. Existing messages retain their original recipient list.</p><label>Confirm your current password<input type="password" name="password" autocomplete="current-password" required></label><button class="button">Save recipients</button></form><div class="panel narrow"><h2>Sending account</h2><p>contact@nlfkarwar.org</p><p>SMTP credentials are stored in the private server configuration, never in GitHub or this page. Replies go to the visitor’s email address.</p></div><?php admin_footer(); ?>
