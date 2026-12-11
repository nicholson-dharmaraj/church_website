"""Exercise PHPMailer against a local TLS SMTP fixture; sends no internet email.
Requires PHP (PDO SQLite + OpenSSL) and openssl CLI. PHP_BIN may override php.
"""
import email, json, os, socket, ssl, subprocess, tempfile, threading
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]; PHP=os.environ.get('PHP_BIN','php')
with tempfile.TemporaryDirectory(prefix='nlf-smtp-') as td:
 p=Path(td); captured=[]
 subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-keyout',str(p/'key.pem'),'-out',str(p/'cert.pem'),'-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost'],check=True,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
 listener=socket.socket();listener.bind(('127.0.0.1',0));listener.listen(1);listener.settimeout(20);port=listener.getsockname()[1]
 context=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER);context.load_cert_chain(p/'cert.pem',p/'key.pem')
 def smtp():
  raw,_=listener.accept()
  with context.wrap_socket(raw,server_side=True) as conn:
   conn.settimeout(20);r=conn.makefile('rb');conn.sendall(b'220 localhost ESMTP\r\n');auth=0
   while True:
    line=r.readline()
    if not line:break
    command=line.decode().strip()
    if auth:auth-=1;conn.sendall(b'334 UGFzc3dvcmQ6\r\n' if auth else b'235 Authenticated\r\n');continue
    if command.startswith('EHLO'):conn.sendall(b'250-localhost\r\n250 AUTH LOGIN\r\n')
    elif command.startswith('AUTH LOGIN'):auth=2;conn.sendall(b'334 VXNlcm5hbWU6\r\n')
    elif command.startswith(('MAIL FROM','RCPT TO')):captured.append(command);conn.sendall(b'250 OK\r\n')
    elif command=='DATA':
     conn.sendall(b'354 End with dot\r\n');body=b''
     while True:
      line=r.readline()
      if line==b'.\r\n':break
      body+=line
     captured.append(body);conn.sendall(b'250 Accepted\r\n')
    elif command=='QUIT':conn.sendall(b'221 Bye\r\n');break
    else:conn.sendall(b'250 OK\r\n')
 thread=threading.Thread(target=smtp);thread.start()
 config="<?php return ['app_key'=>'"+'c'*64+"','development'=>true,'storage_path'=>'"+td+"','db_dsn'=>'sqlite:"+td+"/test.sqlite','smtp'=>['host'=>'localhost','port'=>"+str(port)+",'encryption'=>'ssl','username'=>'sender@example.test','password'=>'test-only']];"
 (p/'config.php').write_text(config)
 code="""<?php
require %s; require %s; require %s; migrate();
$r=json_encode(['to'=>'pastor@example.test','cc'=>['helper@example.test']]);
query('INSERT INTO messages(token,name,email,kind,body,created_at,recipients) VALUES (?,?,?,?,?,?,?)',[str_repeat('d',64),'Test Visitor','visitor@example.test','Prayer request','Synthetic test message',time(),$r]);
$id=(int)db()->lastInsertId();if(!notify_message($id))exit(2);
if(query('SELECT mail_status FROM messages WHERE id=?',[$id])->fetchColumn()!=='sent')exit(3);
if(notify_message($id))exit(4);
echo 'PASS TLS SMTP notification, sent status, duplicate send prevention';
""" % tuple("'"+str(ROOT/x)+"'" for x in ['app/bootstrap.php','app/schema.php','app/notifications.php'])
 (p/'run.php').write_text(code)
 result=subprocess.run([PHP,'-d','openssl.cafile='+str(p/'cert.pem'),str(p/'run.php')],env={**os.environ,'NLF_CONFIG_PATH':str(p/'config.php')},capture_output=True,text=True,timeout=30)
 thread.join(timeout=5);listener.close()
 assert result.returncode==0,result.stderr
 raw=next(item for item in captured if isinstance(item,bytes));message=email.message_from_bytes(raw)
 assert 'contact@nlfkarwar.org' in message['From']
 assert 'visitor@example.test' in message['Reply-To']
 assert 'helper@example.test' in message['Cc']
 assert any('pastor@example.test' in x for x in captured if isinstance(x,str))
 assert any('helper@example.test' in x for x in captured if isinstance(x,str))
 print(result.stdout);print('PASS sender, primary recipient, CC, and visitor Reply-To')
