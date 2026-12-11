<?php
declare(strict_types=1);
require_once __DIR__.'/mail/Exception.php';
require_once __DIR__.'/mail/PHPMailer.php';
require_once __DIR__.'/mail/SMTP.php';
function notify_message(int $id): bool {
    // Atomically claim the message; never automatically retry an uncertain SMTP result.
    $claimed=query("UPDATE messages SET mail_status='sending',mail_attempted_at=? WHERE id=? AND mail_status IN ('pending','failed')",[time(),$id]);
    if($claimed->rowCount()!==1)return false;
    $m=query('SELECT * FROM messages WHERE id=?',[$id])->fetch();
    try {
        $c=config(); $smtp=$c['smtp'];
        if(empty($smtp['password'])||empty($smtp['host']))throw new RuntimeException('SMTP not configured');
        $recipients=json_decode($m['recipients'],true,512,JSON_THROW_ON_ERROR);
        $mail=new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP(); $mail->Host=$smtp['host']; $mail->Port=(int)($smtp['port']??465);
        $mail->SMTPAuth=true; $mail->Username=$smtp['username']; $mail->Password=$smtp['password'];
        $mail->SMTPSecure=($smtp['encryption']??'ssl')==='tls'?PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS:PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Timeout=15; $mail->CharSet='UTF-8';
        $mail->setFrom('contact@nlfkarwar.org','NLF Karwar');
        $mail->addAddress($recipients['to']); foreach($recipients['cc'] as $cc)$mail->addCC($cc);
        $mail->addReplyTo($m['email'],$m['name']);
        $mail->Subject='NLF Karwar — '.$m['kind'].' #'.$id;
        $mail->Body="New website message #$id\n\nName: {$m['name']}\nEmail: {$m['email']}\nType: {$m['kind']}\n\n{$m['body']}\n\nPlease handle this message privately. Reply to this email to respond to the visitor.";
        $mail->send(); query("UPDATE messages SET mail_status='sent' WHERE id=?",[$id]); return true;
    } catch(Throwable $ex) { report_failure($ex); query("UPDATE messages SET mail_status='failed' WHERE id=?",[$id]);return false; }
}
