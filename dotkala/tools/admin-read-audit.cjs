/* Reads the local theme settings. Credentials are provided through environment variables. */
const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const fs=require('fs');
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 const page=await browser.newPage({viewport:{width:1440,height:1000}});
 const report={errors:[],checks:[]};
 page.on('pageerror',e=>report.errors.push(e.message));
 try{
  await page.goto('http://localhost/ifusion/wp-login.php');
  await page.locator('#user_login').fill(process.env.DOTKALA_QA_USER);
  await page.locator('#user_pass').fill(process.env.DOTKALA_QA_PASSWORD);
  await Promise.all([page.waitForURL('**/wp-admin/**'),page.locator('#wp-submit').click()]);
  await page.goto('http://localhost/ifusion/wp-admin/admin.php?page=dotkala-settings',{waitUntil:'networkidle'});
  report.dashboard=await page.locator('.dk-admin').innerText();
  report.links=await page.locator('.dk-admin a').evaluateAll(nodes=>nodes.filter(n=>!n.href.includes('_wpnonce')).map(n=>({text:n.textContent.trim(),href:n.href})));
  report.selects=await page.locator('select').count();
  report.controls=await page.locator('[role=combobox]').count();
  await page.screenshot({path:__dirname+'/admin-check.png',fullPage:true});
  for(const width of [1440,390]) {
   await page.setViewportSize({width,height:1000});
   for(const section of (process.env.DOTKALA_QA_SECTIONS||'general,design,header,shop,blog,footer,templates').split(',')) {
    const response=await page.goto('http://localhost/ifusion/wp-admin/admin.php?page=dotkala-settings&section='+section,{waitUntil:'networkidle'});
    const control=page.locator('.dk-admin-options [role=combobox]:visible:enabled').first();
    let keyboard=null;
    if(await control.count()) {
     await control.focus();await control.press('ArrowDown');
     const expanded=await control.getAttribute('aria-expanded');
     await control.press('Escape');
     keyboard=expanded==='true'&&(await control.getAttribute('aria-expanded'))==='false';
    }
    report.checks.push({width,section,status:response.status(),keyboard,...await page.evaluate(()=>({
     overflow:document.documentElement.scrollWidth>innerWidth,
     font:getComputedStyle(document.querySelector('.dk-admin')).fontFamily,
     selects:document.querySelectorAll('.dk-admin-options select').length,
     controls:document.querySelectorAll('.dk-admin-options [role=combobox]').length
    }))});
   }
  }
  await page.emulateMedia({reducedMotion:'reduce'});
  report.reducedMotion=await page.locator('.dkds-select-trigger').first().evaluate(el=>getComputedStyle(el).transitionDuration);
  fs.writeFileSync(__dirname+'/admin-read-results.json',JSON.stringify(report,null,2));
  console.log(JSON.stringify(report,null,2));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
