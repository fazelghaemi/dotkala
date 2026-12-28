const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
const fixtureCommand=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/shop-scope-fixtures.php',mode],{encoding:'utf8'});
(async()=>{
 let browser,created=false;const report={errors:[]};
 try{
  const fixture=JSON.parse(fixtureCommand('create'));created=true;
  browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});const page=await browser.newPage({viewport:{width:1440,height:1000}});page.on('pageerror',e=>report.errors.push(e.message));
  const ids=p=>p.locator('[data-dk-shop-results] li.dk-card').evaluateAll(nodes=>nodes.map(n=>Number(n.className.match(/\bpost-(\d+)\b/)?.[1])));
  const filteredUrl=fixture.categoryUrl+'?on_sale=1&min_price=14&max_price=16';
  await page.goto(filteredUrl,{waitUntil:'networkidle'});report.nativeFiltered=JSON.stringify(await ids(page))===JSON.stringify([fixture.ids.a]);
  report.formRestored=await page.locator('[name=on_sale]').isChecked()&&(await page.locator('#dk-min-price').inputValue())==='14'&&(await page.locator('#dk-max-price').inputValue())==='16';
  const response=page.waitForResponse(r=>r.url().includes('/dotkala/v1/shop?'));await page.locator('.dk-filters__reset').click();await response;await page.waitForFunction(()=>!document.querySelector('[data-dk-shop-results]').classList.contains('is-loading'));
  report.resetCleared=!(await page.locator('[name=on_sale]').isChecked())&&!(await page.locator('#dk-min-price').inputValue())&&!(new URL(page.url()).searchParams.has('on_sale'))&&(await ids(page)).length===3;
  await page.goBack();await page.waitForFunction(id=>document.querySelectorAll('[data-dk-shop-results] li.dk-card').length===1&&document.querySelector('[data-dk-shop-results] li.dk-card').classList.contains('post-'+id),fixture.ids.a);
  report.backRestored=await page.locator('[name=on_sale]').isChecked()&&(await page.locator('#dk-min-price').inputValue())==='14';
  await page.reload({waitUntil:'networkidle'});report.reloadPreserved=JSON.stringify(await ids(page))===JSON.stringify([fixture.ids.a]);
  const categoryResponse=await page.goto('http://localhost/ifusion/shop/?dk_categories='+fixture.categoryId+'&on_sale=1',{waitUntil:'networkidle'});report.nativeCategoryStatus=categoryResponse.status();report.nativeCategoryTitle=await page.title();report.nativeCategoryIds=await ids(page);report.nativeCategoryFilter=JSON.stringify(report.nativeCategoryIds)===JSON.stringify([fixture.ids.a]);report.nativeCategoryBody=await page.locator('main').first().innerText().catch(()=>'no main');
  const plain=await browser.newContext({javaScriptEnabled:false});const nojs=await plain.newPage();await nojs.goto(filteredUrl,{waitUntil:'networkidle'});report.noJsFiltered=JSON.stringify(await ids(nojs))===JSON.stringify([fixture.ids.a]);
  report.passed=report.nativeFiltered&&report.formRestored&&report.resetCleared&&report.backRestored&&report.reloadPreserved&&report.nativeCategoryFilter&&report.noJsFiltered&&!report.errors.length;
  if(!report.passed)throw new Error('Filter history regression failed.');
 }finally{
  if(browser)await browser.close();if(created)report.cleanup=fixtureCommand('cleanup');fs.writeFileSync(__dirname+'/filter-history-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }
})().catch(e=>{console.error(e);process.exitCode=1;});
