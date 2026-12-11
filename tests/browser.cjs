const {chromium}=require('playwright');
const {spawn,spawnSync}=require('child_process'); const fs=require('fs');
(async()=>{
 const tmp=fs.mkdtempSync('/tmp/nlf-visual-'); const root=require('path').resolve(__dirname,'..'); const php=process.env.PHP_BIN || 'php';
 fs.writeFileSync(tmp+'/config.php',`<?php return ['app_key'=>'${'b'.repeat(64)}','development'=>true,'storage_path'=>'${tmp}','db_dsn'=>'sqlite:${tmp}/test.sqlite','smtp'=>['host'=>'','password'=>'']];`);
 const env={...process.env,NLF_CONFIG_PATH:tmp+'/config.php'};
 const setup=spawnSync(php,[root+'/tools/setup.php','admin@example.test'],{env,input:'Visual-test-password-729!\n'});if(setup.status)throw Error(setup.stderr.toString());
 const server=spawn(php,['-S','127.0.0.1:8187','-t',root],{env,stdio:'ignore'});
 let browser;
 try{
 browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH ? {executablePath:process.env.CHROMIUM_PATH} : {}),args:['--no-sandbox']});
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const width of [1440,768,390]){
  await page.setViewportSize({width,height:950});
  for(const route of ['index.html','who-we-are.html','contact.html','promises.html']){
   await page.goto('http://127.0.0.1:8187/'+route);await page.waitForLoadState('networkidle');
   if(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth))throw Error('Overflow '+width+' '+route);
   const missing=await page.locator('img').evaluateAll(imgs=>imgs.filter(i=>!i.complete||i.naturalWidth===0).map(i=>i.src));if(missing.length)throw Error('Missing images '+missing);
   if(width===390){await page.getByRole('button',{name:'Menu'}).click();if(await page.locator('.menu-toggle').getAttribute('aria-expanded')!=='true')throw Error('Menu failed');await page.keyboard.press('Escape');}
   if(route==='contact.html'&&!await page.getByRole('button',{name:'Send message'}).isEnabled())throw Error('Form did not initialise');
   if(route==='promises.html')await page.getByText('Audio Bible promises will appear here as they are published.').waitFor();
   await page.screenshot({path:`/tmp/nlf-${width}-${route}.png`,fullPage:true});console.log('PASS public '+width+' '+route);
  }
 }
 await page.goto('http://127.0.0.1:8187/admin/login.php');await page.getByLabel('Email',{exact:true}).fill('admin@example.test');await page.getByLabel('Password',{exact:true}).fill('Visual-test-password-729!');await page.getByRole('button',{name:'Sign in'}).click();await page.waitForURL('**/admin/index.php');
 for(const route of ['index.php','audio.php','messages.php','settings.php','password.php']){await page.goto('http://127.0.0.1:8187/admin/'+route);if(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth))throw Error('Admin overflow '+route);await page.screenshot({path:'/tmp/nlf-admin-'+route+'.png',fullPage:true});console.log('PASS admin mobile '+route);}

 await page.goto('http://127.0.0.1:8187/admin/audio.php');
 const wav=Buffer.alloc(16044);wav.write('RIFF');wav.writeUInt32LE(16036,4);wav.write('WAVEfmt ',8);wav.writeUInt32LE(16,16);wav.writeUInt16LE(1,20);wav.writeUInt16LE(1,22);wav.writeUInt32LE(8000,24);wav.writeUInt32LE(16000,28);wav.writeUInt16LE(2,32);wav.writeUInt16LE(16,34);wav.write('data',36);wav.writeUInt32LE(16000,40);
 await page.getByLabel('Title',{exact:true}).fill('Test hope promise');await page.getByLabel('Bible reference',{exact:true}).fill('Isaiah 41:10');await page.getByLabel('Audio language',{exact:true}).selectOption('Hindi');await page.getByLabel('Audio file',{exact:true}).setInputFiles({name:'test.wav',mimeType:'audio/wav',buffer:wav});await page.getByLabel('Publish on the website',{exact:true}).check();await page.getByRole('button',{name:'Save recording'}).click();await page.getByText('Recording published.',{exact:true}).waitFor();
 await page.goto('http://127.0.0.1:8187/promises.html');await page.getByRole('heading',{name:'Test hope promise'}).waitFor();await page.getByLabel('Audio language',{exact:true}).selectOption('Kannada');await page.getByText('No matching recordings',{exact:true}).waitFor();await page.getByLabel('Audio language',{exact:true}).selectOption('Hindi');await page.getByLabel('Find a promise',{exact:true}).fill('Isaiah');await page.getByRole('heading',{name:'Test hope promise'}).waitFor();
 await page.locator('audio').evaluate(a=>a.play());await page.waitForFunction(()=>document.querySelector('audio').readyState>=2);const downloadPromise=page.waitForEvent('download');await page.getByRole('link',{name:'Download audio'}).click();const download=await downloadPromise;await download.saveAs(tmp+'/download.wav');if(fs.statSync(tmp+'/download.wav').size!==wav.length)throw Error('Download mismatched');console.log('PASS upload/publish/filter/play/download browser flow');
 await page.goto('http://127.0.0.1:8187/contact.html');await page.getByLabel('Your name',{exact:true}).fill('Browser test visitor');await page.getByLabel('Email address',{exact:true}).fill('visitor@example.test');await page.getByLabel('Your message',{exact:true}).fill('Synthetic browser test enquiry.');await page.getByLabel('I agree that the NLF Karwar church team may store this message and use my details to respond.',{exact:true}).check();await page.waitForTimeout(3200);await page.getByRole('button',{name:'Send message'}).click();await page.getByText('Thank you. Your message has been received by the church.',{exact:true}).waitFor();console.log('PASS browser contact submission');
 if(errors.length)throw Error(errors.join('\n'));

 }finally{if(browser)await browser.close();server.kill();}
})().catch(e=>{console.error(e);process.exit(1)});
