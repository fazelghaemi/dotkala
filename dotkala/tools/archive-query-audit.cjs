const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
const fixtureCommand=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/archive-query-fixtures.php',mode],{encoding:'utf8'});
(async()=>{
 let browser,created=false;const report={pages:[],errors:[]};
 try{
  const fixture=JSON.parse(fixtureCommand('create'));created=true;
  browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
  const page=await browser.newPage();page.on('pageerror',e=>report.errors.push(e.message));
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:1000});
   for(const [query,expected] of [[`cat=${fixture.category}`,fixture.ids.A2],[`cat=${fixture.category}&paged=2`,fixture.ids.A1],[`s=${fixture.search}`,fixture.ids.B1],[`s=${fixture.search}&paged=2`,fixture.ids.A2],[`s=${fixture.search}absent`,null]]){
    const response=await page.goto('http://localhost/ifusion/?'+query,{waitUntil:'networkidle'});
    const state=await page.evaluate(()=>({template:document.querySelector('[data-dk-builder-template]')?.getAttribute('data-dk-builder-template'),ids:Array.from(document.querySelectorAll('[data-dk-current-results] article')).map(n=>Number(n.id.replace('post-',''))),empty:!!document.querySelector('.dk-empty-state'),h1:document.querySelectorAll('h1').length,overflow:document.documentElement.scrollWidth>innerWidth}));
    report.pages.push({width,query,status:response.status(),correctResults:expected?state.ids.length===1&&state.ids[0]===expected:state.ids.length===0&&state.empty,...state});
   }
  }
  await page.goto('http://localhost/ifusion/?s='+encodeURIComponent('<img src=x onerror="window.qaInjected=1">'),{waitUntil:'networkidle'});
  report.searchEscaped=await page.locator('h1').evaluate(el=>!el.querySelector('img')&&el.textContent.includes('<img'));
  report.passed=report.pages.every(p=>p.status===200&&p.template&&p.h1===1&&p.correctResults&&!p.overflow)&&report.searchEscaped&&!report.errors.length;
  if(!report.passed)throw new Error('Archive query regression failed.');
 }finally{
  if(browser)await browser.close();
  if(created)report.cleanup=fixtureCommand('cleanup');
  fs.writeFileSync(__dirname+'/archive-query-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }
})().catch(e=>{console.error(e);process.exitCode=1;});
