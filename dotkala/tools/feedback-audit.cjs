const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
(async()=>{
 const urls=JSON.parse(execFileSync('C:/xampp/php/php.exe',[__dirname+'/seed-feedback-demo.php'],{encoding:'utf8'}));
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});const page=await browser.newPage();const report={checks:[],errors:[],urls};page.on('pageerror',e=>report.errors.push(e.message));
 try{
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:1000});
   for(const [kind,url] of Object.entries(urls)){
    await page.goto(url,{waitUntil:'networkidle'});if(kind==='product')await page.locator('#tab-title-reviews a').click();
    const state=await page.locator('.dk-feedback-layout').evaluate(el=>({comments:el.querySelectorAll('.dk-feedback-comment').length,nested:el.querySelectorAll('.children .children .dk-feedback-comment').length,demoLabels:el.querySelectorAll('.dk-feedback-badge--demo').length,staff:el.querySelectorAll('.dk-feedback-badge--staff').length,overflow:document.documentElement.scrollWidth>innerWidth}));
    const reply=page.locator('.dk-feedback-actions .comment-reply-link').first();await reply.click();state.replyParent=Number(await page.locator('#comment_parent').inputValue())>0;await page.locator('#cancel-comment-reply-link').click();state.cancelReply=(await page.locator('#comment_parent').inputValue())==='0';
    await page.locator('.dk-feedback-layout').screenshot({path:__dirname+'/feedback-'+kind+'-'+width+'.png'});report.checks.push({kind,width,...state});
   }
  }
  await page.goto(urls.post+'?dk_comment_order=newest',{waitUntil:'networkidle'});report.newestFirst=await page.locator('.dk-comments__list>.dk-feedback-item').first().getAttribute('id');
  await page.goto(urls.post+'?dk_comment_order=oldest',{waitUntil:'networkidle'});report.oldestFirst=await page.locator('.dk-comments__list>.dk-feedback-item').first().getAttribute('id');
  report.sortingChangesOrder=report.newestFirst!==report.oldestFirst;
  report.passed=report.checks.every(c=>c.comments===6&&c.nested===1&&c.demoLabels===6&&c.staff===2&&!c.overflow&&c.replyParent&&c.cancelReply)&&report.sortingChangesOrder&&!report.errors.length;
  fs.writeFileSync(__dirname+'/feedback-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));if(!report.passed)throw new Error('Feedback design regression failed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
