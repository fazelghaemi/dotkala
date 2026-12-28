const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const {execFileSync}=require('child_process');const fs=require('fs');
const fixtureCommand=mode=>execFileSync('C:/xampp/php/php.exe',[__dirname+'/variable-product-fixtures.php',mode],{encoding:'utf8'});
(async()=>{
 let created=false,browser;const report={errors:[]};
 try{
  const fixture=JSON.parse(fixtureCommand('create'));created=true;
  browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
  const page=await browser.newPage({viewport:{width:390,height:1000}});page.on('pageerror',e=>report.errors.push(e.message));
  await page.goto(fixture.url,{waitUntil:'networkidle'});
  report.builder=await page.locator('[data-dk-builder-template]').count();
  const select=page.locator('form.variations_form select[name="attribute_size"]');
  await select.selectOption('Small');await page.waitForFunction(id=>document.querySelector('input.variation_id')?.value===String(id),fixture.variations.Small);
  report.selectedVariation=await page.locator('input.variation_id').inputValue();
  report.quantityMax=await page.locator('form.cart input.qty').getAttribute('max');
  await page.locator('.reset_variations').click();
  await page.waitForFunction(()=>!document.querySelector('input.variation_id')?.value||document.querySelector('input.variation_id').value==='0');
  report.resetDisabled=await page.locator('form.cart .single_add_to_cart_button').evaluate(el=>el.classList.contains('disabled')||el.disabled);
  await select.selectOption('Small');await page.waitForFunction(id=>document.querySelector('input.variation_id')?.value===String(id),fixture.variations.Small);
  await page.waitForFunction(()=>{const b=document.querySelector('form.cart .single_add_to_cart_button');return b&&!b.disabled&&!b.classList.contains('disabled');});
  report.form=await page.locator('form.cart').evaluate(el=>Array.from(new FormData(el).entries()).filter(([key])=>!key.includes('nonce')));
  report.posts=[];page.on('request',r=>{if(r.method()==='POST')report.posts.push(new URL(r.url()).pathname);});
  await page.locator('form.cart .single_add_to_cart_button').click();await page.waitForLoadState('networkidle');
  const cart=await(await page.request.get('http://localhost/ifusion/wp-json/wc/store/v1/cart')).json();
  report.cartItems=cart.items?.map(i=>({id:i.id,name:i.name,quantity:i.quantity,variation:i.variation}));
  report.notices=await page.locator('.woocommerce-error,.woocommerce-message,.dk-toast').allTextContents();
  report.cartVariation=cart.items?.find(i=>i.id===fixture.variations.Small);
  if(!report.cartVariation)throw new Error('Selected variation was not added.');
  delete report.cartVariation.images;delete report.cartVariation.permalink;
  const excess=await page.request.post(fixture.url,{form:{'add-to-cart':String(fixture.variable),product_id:String(fixture.variable),variation_id:String(fixture.variations.Small),attribute_size:'Small',quantity:'3'}});
  report.excessRejected=(await excess.text()).includes('woocommerce-error');
  const after=await(await page.request.get('http://localhost/ifusion/wp-json/wc/store/v1/cart')).json();
  report.quantityAfterRejected=after.items?.find(i=>i.id===fixture.variations.Small)?.quantity;
  await page.goto(fixture.url,{waitUntil:'networkidle'});
  const large=page.locator('select[name="attribute_size"] option[value="Large"]');
  if(await large.count()&&!(await large.isDisabled())){
   await page.locator('select[name="attribute_size"]').selectOption('Large');await page.waitForLoadState('networkidle');
   report.unavailableVariationBlocked=await page.locator('form.cart .single_add_to_cart_button').evaluate(el=>el.disabled||el.classList.contains('disabled'));
  }else report.unavailableVariationBlocked=true;
  await page.goto(fixture.unavailableUrl,{waitUntil:'networkidle'});
  report.unavailableSimpleBlocked=await page.locator('form.cart .single_add_to_cart_button').count()===0;
  report.passed=report.builder===1&&report.quantityMax==='2'&&report.resetDisabled&&report.excessRejected&&report.quantityAfterRejected===1&&report.unavailableVariationBlocked&&report.unavailableSimpleBlocked&&!report.errors.length;
  if(!report.passed)throw new Error('Variable/stock regression failed.');
 }finally{
  if(browser)await browser.close();
  if(created)report.cleanup=fixtureCommand('cleanup');
  fs.writeFileSync(__dirname+'/variable-product-results.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));
 }
})().catch(e=>{console.error(e);process.exitCode=1;});
