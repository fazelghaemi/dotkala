const {chromium}=require('playwright');
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
(async()=>{
 const out=path.join(process.env.TEMP,'dotkala-review');fs.mkdirSync(out,{recursive:true});
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 try{
 await page.goto('http://localhost/ifusion/wp-login.php');await page.locator('#user_login').fill(process.env.DOTKALA_USER || 'ifusion');await page.locator('#user_pass').fill(process.env.DOTKALA_PASSWORD);await page.locator('#wp-submit').click();await page.waitForLoadState('networkidle');
 for(const width of [1440,768,390]){
 await page.setViewportSize({width,height:1000});
 for(const section of ['', 'design','header','shop','general','footer']){
 await page.goto('http://localhost/ifusion/wp-admin/admin.php?page=dotkala-settings'+(section?'&section='+section:''),{waitUntil:'networkidle'});
 await page.evaluate(()=>document.fonts.ready);
 assert.equal(await page.locator('.dk-admin').count(),1);
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,'overflow '+width+' '+section);
 await page.screenshot({path:path.join(out,(section||'dashboard')+'-'+width+'.png'),fullPage:true});
 }
 }
 await page.setViewportSize({width:1440,height:1000});await page.goto('http://localhost/ifusion/wp-admin/admin.php?page=dotkala-settings&section=header',{waitUntil:'networkidle'});
 const combo=page.locator('#dotkala-header_layout-control');assert.equal(await combo.count(),1);await combo.focus();await page.keyboard.press('Enter');assert.equal(await combo.getAttribute('aria-expanded'),'true');await page.keyboard.press('Escape');assert.equal(await combo.getAttribute('aria-expanded'),'false');
 await page.locator('.dk-admin-options button[type=submit]').click();await page.locator('.dk-admin-ajax-notice.notice-success').waitFor({timeout:20000});
 for(const url of ['http://localhost/ifusion/','http://localhost/ifusion/shop/','http://localhost/ifusion/cart/','http://localhost/ifusion/my-account/']){
 const response=await page.goto(url,{waitUntil:'networkidle'});assert.ok(response.status()<400,'HTTP '+url);console.log('PAGE',url,await page.title());
 await page.screenshot({path:path.join(out,new URL(url).pathname.replaceAll('/','_')+'.png'),fullPage:true});
 }
 console.log('ERRORS',JSON.stringify(errors));assert.deepEqual(errors,[]);console.log('PASS: responsive admin, keyboard select, settings save, storefront routes. Screenshots: '+out);
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
