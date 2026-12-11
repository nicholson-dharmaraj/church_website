"""Isolated HTTP integration suite. Uses PHP + SQLite; never contacts a live mailbox.
Run: PHP_BIN=php python3 tests/integration.py
"""
import http.cookiejar, io, json, os, re, socket, sqlite3, subprocess, tempfile, time, unittest, urllib.error, urllib.parse, urllib.request, wave
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
PHP=os.environ.get('PHP_BIN','php')
PASSWORD='Only-for-isolated-tests-729!'
class Client:
 def __init__(self,base): self.base=base; self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
 def request(self,path,data=None,headers=None):
  if isinstance(data,dict):data=urllib.parse.urlencode(data).encode()
  req=urllib.request.Request(self.base+path,data=data,headers=headers or {})
  try:r=self.opener.open(req,timeout=30)
  except urllib.error.HTTPError as ex:r=ex
  return r.status,r.read(),dict(r.headers),r.url
 def csrf(self,path):
  status,body,_,_=self.request(path);assert status==200
  return re.search(rb'name="csrf" value="([a-f0-9]+)"',body)[1].decode()
 def upload(self,fields,content,name='test.wav'):
  boundary='NLFTestBoundary293044'
  parts=[]
  for k,v in fields.items():parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode())
  parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="audio"; filename="{name}"\r\nContent-Type: audio/wav\r\n\r\n'.encode()+content+b'\r\n')
  parts.append(f'--{boundary}--\r\n'.encode())
  return self.request('/admin/audio.php',b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
class Integration(unittest.TestCase):
 @classmethod
 def setUpClass(cls):
  cls.tmp=tempfile.TemporaryDirectory(prefix='nlf-test-');cls.private=Path(cls.tmp.name); cls.db=cls.private/'test.sqlite'
  cls.config=cls.private/'config.php';cls.config.write_text("<?php return "+"['app_key'=>'"+('a'*64)+"','development'=>true,'base_path'=>'','storage_path'=>'"+str(cls.private)+"','db_dsn'=>'sqlite:"+str(cls.db)+"','smtp'=>['host'=>'','password'=>'']];")
  cls.env={**os.environ,'NLF_CONFIG_PATH':str(cls.config)}
  subprocess.run([PHP,str(ROOT/'tools/setup.php'),'admin@example.test'],input=PASSWORD+'\n',text=True,env=cls.env,check=True,stdout=subprocess.DEVNULL)
  s=socket.socket();s.bind(('127.0.0.1',0));port=s.getsockname()[1];s.close();cls.base=f'http://127.0.0.1:{port}'
  cls.log=open(cls.private/'server.log','w');cls.server=subprocess.Popen([PHP,'-S',f'127.0.0.1:{port}','-t',str(ROOT)],env=cls.env,stdout=cls.log,stderr=cls.log)
  for _ in range(50):
   try:urllib.request.urlopen(cls.base+'/index.html');break
   except Exception:time.sleep(.1)
  cls.admin=Client(cls.base);csrf=cls.admin.csrf('/admin/login.php');status,body,_,url=cls.admin.request('/admin/login.php',{'csrf':csrf,'email':'admin@example.test','password':PASSWORD});assert '/admin/index.php' in url,(status,body[:200])
 @classmethod
 def tearDownClass(cls):cls.server.terminate();cls.server.wait(timeout=5);cls.log.close();cls.tmp.cleanup()
 def sql(self,sql,params=()):
  with sqlite3.connect(self.db) as c:return c.execute(sql,params).fetchall()
 def test_01_access_and_csrf(self):
  guest=Client(self.base);_,_,_,url=guest.request('/admin/messages.php');self.assertIn('/admin/login.php',url)
  _,body,_,_=self.admin.request('/admin/settings.php',{'recipient':'bad@example.test','password':PASSWORD});self.assertIn(b'session expired',body)
  self.assertEqual(self.sql("SELECT value FROM settings WHERE name='recipient'")[0][0],'nicholson@nlfkarwar.org')
 def test_02_cc_settings(self):
  csrf=self.admin.csrf('/admin/settings.php')
  _,body,_,_=self.admin.request('/admin/settings.php',{'csrf':csrf,'recipient':'pastor@example.test','cc':'team@example.test\nTEAM@example.test;helper@example.test','password':PASSWORD})
  self.assertIn(b'Email recipients updated',body)
  self.assertEqual(self.sql("SELECT value FROM settings WHERE name='cc'")[0][0],'team@example.test\nhelper@example.test')
  _,body,_,_=self.admin.request('/admin/settings.php',{'csrf':csrf,'recipient':'pastor@example.test','cc':'invalid-address','password':PASSWORD});self.assertIn(b'valid CC',body)
 def test_03_contact_validation_persistence_and_idempotency(self):
  visitor=Client(self.base);status,body,headers,_=visitor.request('/api/contact.php');data=json.loads(body);self.assertTrue(data['ok']);self.assertIn('HttpOnly',headers.get('Set-Cookie',''))
  fields={'csrf':data['csrf'],'token':data['token'],'name':'Test visitor <script>','email':'visitor@example.test','kind':'Prayer request','message':'A private test message.','consent':'yes','website':''}
  time.sleep(3.1)
  status,body,_,_=visitor.request('/api/contact.php',{**fields,'consent':''});self.assertEqual(status,400)
  status,body,_,_=visitor.request('/api/contact.php',fields);self.assertEqual(status,200);self.assertTrue(json.loads(body)['ok'])
  rows=self.sql('SELECT mail_status,recipients,body FROM messages');self.assertEqual(len(rows),1);self.assertEqual(rows[0][0],'failed');self.assertEqual(json.loads(rows[0][1])['cc'],['team@example.test','helper@example.test'])
  visitor.request('/api/contact.php',fields);self.assertEqual(len(self.sql('SELECT id FROM messages')),1)
  _,body,_,_=self.admin.request('/admin/messages.php');self.assertIn(b'&lt;script&gt;',body);self.assertNotIn(b'<script>',body)
 def test_04_audio_lifecycle_and_ranges(self):
  buf=io.BytesIO()
  with wave.open(buf,'wb') as wav:wav.setnchannels(1);wav.setsampwidth(2);wav.setframerate(8000);wav.writeframes(b'\x00\x00'*8000)
  audio=buf.getvalue();csrf=self.admin.csrf('/admin/audio.php');fields={'csrf':csrf,'action':'create','title':'Hope <script>','reference':'Isaiah 41:10','language':'Kannada','topic':'Hope','verse_text':'ಪರೀಕ್ಷೆ'}
  _,body,_,_=self.admin.upload(fields,b'<?php echo "bad"; ?>','fake.mp3');self.assertIn(b'Only genuine',body);self.assertEqual(self.sql('SELECT id FROM audio'),[])
  _,body,_,_=self.admin.upload(fields,audio);self.assertIn(b'saved as a draft',body)
  id=self.sql('SELECT id FROM audio')[0][0];guest=Client(self.base)
  self.assertEqual(json.loads(guest.request('/api/promises.php')[1])['items'],[])
  self.assertIn('/admin/login.php',guest.request(f'/media.php?id={id}')[3])
  fields.update(action='update',id=id,published='on');self.admin.request('/admin/audio.php',fields)
  self.assertEqual(len(json.loads(guest.request('/api/promises.php')[1])['items']),1)
  status,data,headers,_=guest.request(f'/media.php?id={id}',headers={'Range':'bytes=0-43'});self.assertEqual(status,206);self.assertEqual(data,audio[:44]);self.assertEqual(headers['Content-Range'],f'bytes 0-43/{len(audio)}')
  status,data,_,_=guest.request(f'/media.php?id={id}',headers={'Range':'bytes=-20'});self.assertEqual(data,audio[-20:])
  self.assertEqual(guest.request(f'/media.php?id={id}',headers={'Range':'bytes=999999-'} )[0],416)
  status,data,headers,_=guest.request(f'/media.php?id={id}&download=1');self.assertEqual(data,audio);self.assertIn('attachment',headers['Content-Disposition'])
  del fields['published'];self.admin.request('/admin/audio.php',fields);self.assertIn('/admin/login.php',guest.request(f'/media.php?id={id}')[3])
  self.admin.request('/admin/audio.php',{'csrf':csrf,'action':'delete','id':id,'confirm_delete':'yes'});self.assertEqual(self.sql('SELECT id FROM audio'),[]);self.assertEqual(list((self.private/'audio').iterdir()),[])
 def test_05_recipient_snapshot_and_message_controls(self):
  csrf=self.admin.csrf('/admin/settings.php');self.admin.request('/admin/settings.php',{'csrf':csrf,'recipient':'new@example.test','cc':'','password':PASSWORD})
  self.assertEqual(json.loads(self.sql('SELECT recipients FROM messages')[0][0])['to'],'pastor@example.test')
  csrf=self.admin.csrf('/admin/messages.php');id=self.sql('SELECT id FROM messages')[0][0]
  self.admin.request('/admin/messages.php',{'csrf':csrf,'id':id,'action':'read'});self.assertEqual(self.sql('SELECT is_read FROM messages')[0][0],1)
  self.admin.request('/admin/messages.php',{'csrf':csrf,'id':id,'action':'delete','confirm_delete':'yes'});self.assertEqual(self.sql('SELECT id FROM messages'),[])
 def test_06_honeypot_and_login_rate_limit(self):
  visitor=Client(self.base);d=json.loads(visitor.request('/api/contact.php')[1]);status,_,_,_=visitor.request('/api/contact.php',{'csrf':d['csrf'],'token':d['token'],'website':'spam'});self.assertEqual(status,400)
  guest=Client(self.base);csrf=guest.csrf('/admin/login.php')
  for _ in range(11):_,body,_,_=guest.request('/admin/login.php',{'csrf':csrf,'email':'admin@example.test','password':'incorrect'})
  self.assertIn(b'Too many attempts',body)
if __name__=='__main__':unittest.main(verbosity=2)
