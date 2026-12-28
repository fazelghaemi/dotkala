const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process'),fs=require('fs');
(async()=>{
 const password=require('crypto').randomUUID()+'-Qa9!',env={...process.env,DOTKALA_DEMO_PASSWORD:password};
 const catalog=JSON.parse(execFileSync('C:/xampp/php/php.exe',[__dirname+'/seed-customer-card-demo.php'],{encoding:'utf8',env}));
 const fixture=JSON.parse(execFileSync('C:/xampp/php/php.exe',[__dirname+'/seed-reference-demo.php'],{encoding:'utf8',env}));
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 const report={cards:[],sliders:[],feedback:{},auth:[],errors:[]};
 const watch=page=>page.on('pageerror',e=>report.errors.push(e.message));
 async function login(user,pass){const p=await browser.newPage();watch(p);await p.goto('http://localhost/ifusion/wp-login.php');await p.locator('#user_login').fill(user);await p.locator('#user_pass').fill(pass);await Promise.all([p.waitForURL(u=>!u.pathname.endsWith('wp-login.php')),p.locator('#wp-submit').click()]);await p.goto(fixture.post,{waitUntil:'networkidle'});return p;}
 async function ajax(p,operation,extra={}){return p.evaluate(async({operation,extra,id})=>{const r=await fetch(dotkalaFeedback.url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'dotkala_feedback',nonce:dotkalaFeedback.nonce,comment_id:id,operation,...extra})});return {status:r.status,data:await r.json()};},{operation,extra,id:fixture.root});}
 try{
  const page=await browser.newPage();watch(page);
  for(const width of [320,360,390,768,1024,1440,1920]){
   await page.setViewportSize({width,height:1000});await page.goto(catalog.gallery,{waitUntil:'networkidle'});
   report.cards.push({width,...await page.locator('[data-dk-card-style]').evaluateAll(nodes=>({count:nodes.length,overflow:document.documentElement.scrollWidth>innerWidth,clipped:nodes.flatMap(n=>{const r=n.getBoundingClientRect();return [...n.querySelectorAll('.dk-card__price,.dk-card__cart')].filter(el=>{const b=el.getBoundingClientRect();return b.width<25||b.height<20||b.left<r.left-1||b.right>r.right+1||b.bottom>r.bottom+1;}).map(el=>n.dataset.dkCardStyle+':'+el.className);})}))});
   await page.locator('.dk-e-section').first().screenshot({path:__dirname+'/reference-cards-'+width+'.png'});
   await page.goto(fixture.home,{waitUntil:'networkidle'});
   const next=page.locator('[data-dk-banner-next]').first();await next.click();const selected=await page.locator('[data-dk-slide-to][aria-pressed=true]').getAttribute('data-dk-slide-to');
   const rail=page.locator('[data-dk-product-rail]').first(),list=rail.locator('.dk-market-rail__products');await rail.locator('[data-dk-rail-next]').click();await page.waitForTimeout(450);
   report.sliders.push({width,selected,scrolled:Math.abs(await list.evaluate(el=>el.scrollLeft))>20,overflow:await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),railCards:await rail.locator('.dk-card').count()});
   await rail.screenshot({path:__dirname+'/reference-rail-'+width+'.png'});
  }
  const customer=await login('dotkala-demo',password),observer=await login('dotkala-feedback-observer',password),admin=await login('ifusion','ifusion');
  const up=await ajax(customer,'vote',{vote:'1'}),undo=await ajax(customer,'vote',{vote:'1'}),down=await ajax(customer,'vote',{vote:'-1'}),replace=await ajax(customer,'vote',{vote:'1'});
  report.feedback.votes=up.data.data.up===1&&undo.data.data.up===0&&down.data.data.selected===-1&&replace.data.data.down===0;
  report.feedback.pinDenied=(await ajax(customer,'pin')).status===403;
  report.feedback.invalidNonce=(await ajax(customer,'vote',{vote:'1',nonce:'invalid-test-nonce'})).status===403;
  report.feedback.pin=(await ajax(admin,'pin')).data.data.pinned===true;
  await admin.reload({waitUntil:'networkidle'});report.feedback.pinnedFirst=await admin.locator('.dk-comments__list>li').first().getAttribute('id')==='li-comment-'+fixture.root;
  const own=await ajax(customer,'private-list'),denied=await ajax(observer,'private-list');report.feedback.privateOwner=own.data.data.replies.some(r=>r.id===fixture.private);report.feedback.privateOtherDenied=denied.status===403;
  report.feedback.privateSendDenied=(await ajax(customer,'private-send',{content:'نباید ذخیره شود'})).status===403;
  const sent=await ajax(admin,'private-send',{content:'پاسخ خصوصی آزمایشی پشتیبانی برای تأیید عملکرد فرم.'});report.feedback.privateSent=sent.status===200&&sent.data.data.replies.length>=2;
  const guest=await browser.newPage();watch(guest);await guest.goto(fixture.post,{waitUntil:'networkidle'});report.feedback.publicHidden=!(await guest.locator('body').innerText()).includes('پاسخ خصوصی نمونه');
  const rest=await guest.request.get('http://localhost/ifusion/wp-json/wp/v2/comments/'+fixture.private);report.feedback.restHidden=![200,201].includes(rest.status())&&!(await rest.text()).includes('اطلاعات این گفتگو');
  report.feedback.guestDenied=(await ajax(guest,'private-list')).status===401;
  await customer.reload({waitUntil:'networkidle'});await customer.locator('.dk-feedback-private-reply').first().waitFor();await customer.locator('#comments').screenshot({path:__dirname+'/reference-feedback-private.png'});
  const auth=await browser.newPage();watch(auth);
  await auth.addInitScript(()=>Object.defineProperty(window,'readyLoginAjax',{configurable:true,get(){return this.__qaAuthConfig;},set(value){value.auto_submit='no';this.__qaAuthConfig=value;}}));
  await auth.route('**/admin-ajax.php',async route=>{const data=new URLSearchParams(route.request().postData()||'');if(data.get('action')==='ready_sms_send_otp')return route.fulfill({json:{success:true,data:{message:'پاسخ سرویس پیامک برای آزمون رابط شبیه‌سازی شده است.'}}});if(data.get('action')==='ready_sms_verify_otp')return route.fulfill({json:{success:false,data:{message:'کد واردشده معتبر نیست.'}}});return route.continue();});
  for(const width of [320,390,768,1440]){await auth.setViewportSize({width,height:950});await auth.goto(fixture.account,{waitUntil:'networkidle'});const form=auth.locator('.readysms-style-bakala').first();await form.screenshot({path:__dirname+'/reference-login-phone-'+width+'.png'});await form.locator('#readysms-phone-number').fill('۰۹۱۲۰۰۰۰۰۰۰');await form.locator('#readysms-send-otp-button').click();await form.locator('#readysms-sms-step2-form').waitFor({state:'visible'});await form.locator('#readysms-otp-code').fill('۱۲۳');await form.screenshot({path:__dirname+'/reference-login-code-'+width+'.png'});report.auth.push({width,boxes:await form.locator('.readysms-otp-boxes span').count(),digits:await form.locator('#readysms-otp-code').inputValue(),timer:await form.locator('#readysms-timer-display').isVisible(),overflow:await auth.evaluate(()=>document.documentElement.scrollWidth>innerWidth)});await form.locator('[data-rs-back]').click();report.auth.at(-1).back=await form.locator('#readysms-sms-step1-form').isVisible();}
  report.passed=report.cards.every(r=>r.count===24&&!r.overflow&&!r.clipped.length)&&report.sliders.every(r=>r.selected==='1'&&r.scrolled&&!r.overflow)&&Object.values(report.feedback).every(Boolean)&&report.auth.every(r=>r.boxes>=4&&r.digits==='123'&&r.timer&&r.back&&!r.overflow)&&!report.errors.length;
  fs.writeFileSync(__dirname+'/reference-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));if(!report.passed)throw new Error('Reference audit failed');
 }finally{fs.writeFileSync(__dirname+'/reference-results.json',JSON.stringify(report,null,2));await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
