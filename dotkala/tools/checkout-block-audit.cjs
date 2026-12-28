const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
const probe=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/checkout-settings-probe.php',mode],{encoding:'utf8'});
(async()=>{
 let browser;let enabled=false;const report={errors:[]};
 try{
  probe('enable');enabled=true;
  report.nativeValidation=probe('validate');
  browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
  const page=await browser.newPage({viewport:{width:390,height:1000}});
  page.on('pageerror',e=>report.errors.push(e.message));
  await page.goto('http://localhost/ifusion/?add-to-cart=106',{waitUntil:'networkidle'});
  await page.goto('http://localhost/ifusion/?page_id=306',{waitUntil:'networkidle'});
  await page.locator('#shipping-city').waitFor();
  report.fields=await page.locator('[id^="shipping-"]').evaluateAll(nodes=>nodes.filter(n=>['INPUT','SELECT'].includes(n.tagName)).map(n=>({id:n.id,required:n.required,ariaRequired:n.getAttribute('aria-required'),visible:!!n.getClientRects().length})));
  await page.screenshot({path:__dirname+'/checkout-fields-mobile.png',fullPage:true});
  const city=report.fields.find(f=>f.id==='shipping-city');
  if(!city||city.required||report.fields.some(f=>f.id==='shipping-address_2'&&f.visible)) throw new Error('Block field visibility/required flags failed.');
  if(report.errors.length) throw new Error('Checkout JavaScript errors.');
  report.passed=true;
 }finally{
  if(browser) await browser.close();
  if(enabled) report.restoration=probe('restore');
  fs.writeFileSync(__dirname+'/checkout-block-results.json',JSON.stringify(report,null,2));
  console.log(JSON.stringify(report,null,2));
 }
})().catch(e=>{console.error(e);process.exitCode=1;});
