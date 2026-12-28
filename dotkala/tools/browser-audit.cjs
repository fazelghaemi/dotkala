/* Local read-only rendering audit. Dependencies are installed in the OS temp directory. */
const { chromium } = require(require('path').join(require('os').tmpdir(), 'dotkala-qa/node_modules/playwright'));
const fs = require('fs');
(async () => {
 const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 const page = await browser.newPage();
 const report = {date:new Date().toISOString(),pages:[],errors:[]};
 page.on('pageerror', error => report.errors.push({url:page.url(),message:error.message}));
 try {
  for(const width of [1440,390]) {
   await page.setViewportSize({width,height:1000});
   for(const id of [289,287,288,301,302,303,304,306,308,309,310]) {
    const response=await page.goto('http://localhost/ifusion/?page_id='+id,{waitUntil:'networkidle'});
    report.pages.push({id,width,status:response.status(),...await page.evaluate(()=>({
     overflow:document.documentElement.scrollWidth>innerWidth,
     title:document.title,
     font:getComputedStyle(document.body).fontFamily,
     h1:document.querySelectorAll('h1').length,
     brokenImages:Array.from(document.images).filter(i=>i.complete&&i.naturalWidth===0).map(i=>i.src)
    }))});
    if(id===289) await page.screenshot({path:__dirname+'/home-'+width+'-check.png',fullPage:false});
   }
  }
  fs.writeFileSync(__dirname+'/browser-audit-results.json',JSON.stringify(report,null,2));
  console.log(JSON.stringify({pages:report.pages.length,failures:report.pages.filter(p=>p.status>=400||p.overflow||p.brokenImages.length),errors:report.errors},null,2));
 } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
