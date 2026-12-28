const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
(async()=>{
 const password=require('crypto').randomUUID()+'-Qa9!';
 const fixture=JSON.parse(execFileSync('C:/xampp/php/php.exe',[__dirname+'/seed-customer-card-demo.php'],{encoding:'utf8',env:{...process.env,DOTKALA_DEMO_PASSWORD:password}}));
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});const report={account:[],cards:[],errors:[],gallery:fixture.gallery};
 const page=await browser.newPage();page.on('pageerror',e=>report.errors.push(e.message));
 try{
  await page.goto('http://localhost/ifusion/wp-login.php?redirect_to='+encodeURIComponent(fixture.account));await page.locator('#user_login').fill('dotkala-demo');await page.locator('#user_pass').fill(password);await Promise.all([page.waitForURL(fixture.account),page.locator('#wp-submit').click()]);
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:1000});await page.goto(fixture.account,{waitUntil:'networkidle'});
   report.account.push({width,...await page.evaluate(()=>({stats:Array.from(document.querySelectorAll('.dk-account-stat strong')).slice(0,3).map(n=>n.textContent.trim()),orders:document.querySelectorAll('.dk-account-order').length,overflow:document.documentElement.scrollWidth>innerWidth,profile:document.querySelector('.dk-account-profile strong')?.textContent,navDisplay:getComputedStyle(document.querySelector('.dk-account-navigation li a')).display,navHeight:document.querySelector('.dk-account-navigation li a').getBoundingClientRect().height,layoutWidth:document.querySelector('.dk-account-layout').getBoundingClientRect().width}))});
   await page.screenshot({path:__dirname+'/account-dashboard-'+width+'.png',fullPage:true});
  }
  await page.setViewportSize({width:1440,height:1000});await page.locator('.dk-account-menu>summary').click();report.headerOpened=await page.locator('.dk-account-menu').evaluate(el=>el.open);await page.keyboard.press('Escape');report.headerClosed=await page.locator('.dk-account-menu').evaluate(el=>!el.open);
  const address=await page.locator('.dk-account-navigation a').filter({hasText:/آدرس|نشانی/}).first().getAttribute('href').catch(()=>null);report.addressLink=address;
  const addressUrl=fixture.account.replace(/\/?$/,'/')+'edit-address/';await page.goto(addressUrl,{waitUntil:'networkidle'});report.addressVisible=(await page.locator('.woocommerce-MyAccount-content').innerText()).includes('نشانی نمایشی');await page.screenshot({path:__dirname+'/account-addresses.png',fullPage:true});
  report.orders=[];
  for(const width of [1440,390]){await page.setViewportSize({width,height:1000});await page.goto(fixture.account.replace(/\/?$/,'/')+'orders/',{waitUntil:'networkidle'});report.orders.push({width,count:await page.locator('.dk-order-card').count(),overflow:await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth)});await page.screenshot({path:__dirname+'/account-orders-'+width+'.png',fullPage:true});}
  await page.locator('.dk-account-order-tabs a').filter({hasText:'تکمیل‌شده'}).click();await page.waitForLoadState('networkidle');report.completedFilter=await page.locator('.dk-order-card').count()===1;
  const walletLink=page.locator('.dk-account-navigation a').filter({hasText:/کیف پول|Wallet/i}).first();report.walletLink=await walletLink.getAttribute('href');await walletLink.click();await page.waitForLoadState('networkidle');report.walletVisible=await page.locator('.woo-wallet-my-wallet-container').count()===1;report.walletOverflow=await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth);await page.screenshot({path:__dirname+'/account-wallet-390.png',fullPage:true});
  report.wallet=[];
  const walletBase=report.walletLink.replace(/\/?$/,'/');
  for(const width of [1440,768,390]){
   await page.setViewportSize({width,height:1000});
   for(const action of ['', 'add', 'transfer', 'statement']){
    const response=await page.goto(walletBase+action,{waitUntil:'networkidle'});
    const result={width,action:action||'dashboard',status:response.status(),overflow:await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth)};
    if(!action){result.balance=(await page.locator('.woo-wallet-price').innerText()).replace(/\D/g,'');result.sampleVisible=(await page.locator('.woo-wallet-content-area').innerText()).includes('اعتبار آزمایشی دات');}
    if(action==='add') result.nonce=!!await page.locator('[name=woo_wallet_topup]').getAttribute('value');
    if(action==='transfer') result.nonce=!!await page.locator('[name=woo_wallet_transfer]').getAttribute('value');
    if(action==='statement') result.statement=await page.locator('.woo-wallet-statement').count()===1;
    report.wallet.push(result);await page.screenshot({path:__dirname+'/account-wallet-'+(action||'dashboard')+'-'+width+'.png',fullPage:true});
   }
  }
  const guest=await browser.newPage();await guest.goto(walletBase,{waitUntil:'networkidle'});report.walletGuestPrivate=await guest.locator('.woo-wallet-my-wallet-container').count()===0&&!(await guest.locator('body').innerText()).includes('اعتبار آزمایشی دات');await guest.close();
  const cards=await browser.newPage();cards.on('pageerror',e=>report.errors.push(e.message));
  for(const width of [1440,390]){
   await cards.setViewportSize({width,height:1000});await cards.goto(fixture.gallery,{waitUntil:'networkidle'});
   report.cards.push({width,...await cards.evaluate(()=>({styles:Array.from(new Set(Array.from(document.querySelectorAll('[data-dk-card-style]')).map(n=>n.dataset.dkCardStyle))),cards:document.querySelectorAll('[data-dk-card-style]').length,overflow:document.documentElement.scrollWidth>innerWidth,brokenImages:Array.from(document.images).filter(i=>i.complete&&!i.naturalWidth).length}))});
   report.cards.at(-1).clipped=await cards.locator('[data-dk-card-style]').evaluateAll(nodes=>nodes.filter(n=>{const r=n.getBoundingClientRect();return [...n.querySelectorAll('.dk-card__price,.dk-card__cart')].some(el=>{const b=el.getBoundingClientRect();return b.width<30||b.height<20||b.left<r.left-1||b.right>r.right+1||b.bottom>r.bottom+1;});}).map(n=>n.dataset.dkCardStyle));
   await cards.screenshot({path:__dirname+'/product-cards-'+width+'.png',fullPage:true});
  }
  const favorite=cards.locator('.dk-wishlist').first();await favorite.click();report.wishlist=await favorite.getAttribute('aria-pressed');
  report.passed=report.account.every(c=>c.orders===3&&!c.overflow&&c.navDisplay==='flex'&&c.navHeight<=60)&&report.headerOpened&&report.headerClosed&&report.addressVisible&&report.orders.every(c=>c.count===3&&!c.overflow)&&report.completedFilter&&report.walletVisible&&!report.walletOverflow&&report.wallet.every(w=>w.status===200&&!w.overflow&&(w.action!=='dashboard'||w.balance==='250000'&&w.sampleVisible)&&(!['add','transfer'].includes(w.action)||w.nonce)&&(w.action!=='statement'||w.statement))&&report.walletGuestPrivate&&report.cards.every(c=>c.styles.length===6&&c.cards===24&&!c.overflow&&!c.brokenImages&&!c.clipped.length)&&report.wishlist==='true'&&!report.errors.length;
  fs.writeFileSync(__dirname+'/customer-card-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));if(!report.passed)throw new Error('Account/card design regression failed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
