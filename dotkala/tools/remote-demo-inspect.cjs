const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
(async()=>{const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true}); const page=await browser.newPage({viewport:{width:1440,height:1000}}); try {
await page.goto('https://nextmenu.ir/FAFA/wp-login.php',{waitUntil:'domcontentloaded',timeout:45000});
await page.locator('#user_login').fill(process.env.DK_REMOTE_USER); await page.locator('#user_pass').fill(process.env.DK_REMOTE_PASS);
await Promise.all([page.waitForURL(/wp-admin|wp-login/,{timeout:45000}),page.locator('#wp-submit').click()]); await page.waitForLoadState('domcontentloaded');
console.log('admin',page.url(),(await page.title())); console.log('menu',JSON.stringify(await page.locator('#adminmenu a').evaluateAll(a=>a.map(x=>({t:x.textContent.trim(),h:x.getAttribute('href')})).filter(x=>x.t))));
await page.goto('https://nextmenu.ir/FAFA/wp-admin/themes.php',{waitUntil:'domcontentloaded'}); console.log('theme',await page.locator('.theme.active').innerText().catch(()=>''));
await page.goto('https://nextmenu.ir/FAFA/',{waitUntil:'domcontentloaded'}); await page.waitForTimeout(1500); console.log('front',await page.title(),(await page.locator('body').innerText()).slice(0,2400)); console.log('links',JSON.stringify(await page.locator('header a').evaluateAll(a=>a.slice(0,30).map(x=>({t:x.textContent.trim().slice(0,60),h:x.getAttribute('href')}))))); await page.screenshot({path:__dirname+'/remote-before.png',fullPage:false});
}finally{await browser.close()}})().catch(e=>{console.error(e.message);process.exitCode=1});
