const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
const fixtureCommand=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/shop-scope-fixtures.php',mode],{encoding:'utf8'});
(async()=>{
 let browser,created=false;const report={checks:[],errors:[]};
 try{
  const fixture=JSON.parse(fixtureCommand('create'));created=true;
  browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});const page=await browser.newPage();page.on('pageerror',e=>report.errors.push(e.message));
  const ids=()=>page.locator('[data-dk-shop-results] li.dk-card').evaluateAll(nodes=>nodes.map(n=>Number(n.className.match(/\bpost-(\d+)\b/)?.[1])));
  const equal=(a,b)=>JSON.stringify([...a].sort((x,y)=>x-y))===JSON.stringify([...b].sort((x,y)=>x-y));
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:1000});
   for(const [kind,url,expected] of [['category',fixture.categoryUrl,[fixture.ids.a,fixture.ids.other,fixture.ids.catalog]],['tag',fixture.tagUrl,[fixture.ids.a,fixture.ids.b]],['search','http://localhost/ifusion/?post_type=product&s='+fixture.search,[fixture.ids.a,fixture.ids.b,fixture.ids.search]]]){
    await page.goto(url,{waitUntil:'networkidle'});const initial=await ids();
    const response=page.waitForResponse(r=>r.url().includes('/dotkala/v1/shop?'));await page.locator('[data-dk-orderby]').selectOption('price');const result=await response;await page.waitForFunction(()=>!document.querySelector('[data-dk-shop-results]').classList.contains('is-loading'));
    const sorted=await ids();report.checks.push({width,kind,status:result.status(),initial,sorted,initialCorrect:equal(initial,expected),sortedCorrect:equal(sorted,expected),request:new URL(result.url()).search,overflow:await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth)});
   }
  }
  await page.goto(fixture.categoryUrl,{waitUntil:'networkidle'});
  await page.route('**/dotkala/v1/shop?**',async route=>{const response=await route.fetch();if(new URL(route.request().url()).searchParams.get('orderby')==='price')await new Promise(resolve=>setTimeout(resolve,350));try{await route.fulfill({response});}catch{}});
  await page.locator('[data-dk-orderby]').selectOption('price');await page.locator('[data-dk-orderby]').selectOption('price-desc');await page.waitForFunction(()=>!document.querySelector('[data-dk-shop-results]').classList.contains('is-loading'));await page.waitForTimeout(500);
  report.latestIds=await ids();
  report.latestRequestWins=JSON.stringify(await ids())===JSON.stringify([fixture.ids.catalog,fixture.ids.other,fixture.ids.a]);
  await page.unroute('**/dotkala/v1/shop?**');
  const before=await ids();await page.route('**/dotkala/v1/shop?**',route=>route.fulfill({status:503,contentType:'application/json',body:'{"error":"QA"}'}));await page.locator('[data-dk-orderby]').selectOption('price');await page.waitForFunction(()=>!document.querySelector('[data-dk-shop-results]').classList.contains('is-loading'));
  report.httpErrorPreservesResults=JSON.stringify(before)===JSON.stringify(await ids());
  const invalid=await page.request.get('http://localhost/ifusion/wp-json/dotkala/v1/shop?context_taxonomy=product_visibility&context_term=1');report.invalidInternalContextRejected=invalid.status()===400;
  report.passed=report.checks.length===6&&report.checks.every(c=>c.status===200&&c.initialCorrect&&c.sortedCorrect&&!c.overflow)&&report.latestRequestWins&&report.httpErrorPreservesResults&&report.invalidInternalContextRejected&&!report.errors.length;
  if(!report.passed)throw new Error('Shop scope regression failed.');
 }finally{
  if(browser)await browser.close();if(created)report.cleanup=fixtureCommand('cleanup');fs.writeFileSync(__dirname+'/shop-scope-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }
})().catch(e=>{console.error(e);process.exitCode=1;});
