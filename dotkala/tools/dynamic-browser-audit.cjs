const {chromium}=require(require('path').join(require('os').tmpdir(),'dotkala-qa/node_modules/playwright'));
const fs=require('fs');
const fixture=JSON.parse(fs.readFileSync(__dirname+'/dynamic-fixtures.json','utf8').replace(/^\uFEFF/,''));
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 const page=await browser.newPage();const report={pages:[],errors:[]};
 page.on('pageerror',e=>report.errors.push({url:page.url(),message:e.message}));
 try{
  for(const width of [1440,390]){
   await page.setViewportSize({width,height:1000});
   for(const item of [{url:fixture.shop,kind:'shop'},...fixture.products.slice(0,2).map(p=>({...p,kind:'product'})),...fixture.posts.map(p=>({...p,kind:'post'}))]){
    const response=await page.goto(item.url,{waitUntil:'networkidle'});
    const state=await page.evaluate(()=>({
     template:document.querySelector('[data-dk-builder-template]')?.getAttribute('data-dk-builder-template'),
     headings:Array.from(document.querySelectorAll('h1')).map(n=>n.textContent.trim()),
     overflow:document.documentElement.scrollWidth>innerWidth,
     cartForms:document.querySelectorAll('form.cart').length,
     products:document.querySelectorAll('.dk-card').length,
     styleLoaded:!!Array.from(document.styleSheets).find(s=>s.href?.includes('elementor-widgets.css')),
     grid:document.querySelector('.dk-builder-product-grid')?getComputedStyle(document.querySelector('.dk-builder-product-grid')).gridTemplateColumns:null
    }));
    const normalized=s=>s.replace(/[–—]/g,'-');
    report.pages.push({kind:item.kind,width,status:response.status(),correctTitle:!item.title||state.headings.map(normalized).includes(normalized(item.title)),...state});
    if(width===390) await page.screenshot({path:__dirname+'/dynamic-'+item.kind+'-mobile.png',fullPage:false});
   }
  }
  await page.goto(fixture.shop,{waitUntil:'networkidle'});
  const sorting=page.waitForResponse(r=>r.url().includes('/dotkala/v1/shop')&&r.request().method()==='GET');
  await page.locator('[data-dk-orderby]').selectOption('price');
  report.sorting={status:(await sorting).status()};
  await page.waitForLoadState('networkidle');
  report.sorting.products=await page.locator('[data-dk-shop-results] .dk-card').count();
  await page.goto(fixture.products[0].url,{waitUntil:'networkidle'});
  await page.locator('form.cart .single_add_to_cart_button').click();
  await page.waitForLoadState('networkidle');
  const cart=await page.request.get('http://localhost/ifusion/wp-json/wc/store/v1/cart');
  const cartData=await cart.json();
  report.addToCart={status:cart.status(),containsExpectedProduct:cartData.items?.some(i=>i.id===fixture.products[0].id)};
  fs.writeFileSync(__dirname+'/dynamic-browser-results.json',JSON.stringify(report,null,2));
  console.log(JSON.stringify(report,null,2));
  if(report.errors.length||report.pages.some(p=>p.status!==200||!p.template||!p.correctTitle||p.overflow||!p.styleLoaded)||report.sorting.status!==200||!report.addToCart.containsExpectedProduct) throw new Error('Dynamic layout regression failed; inspect the report.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
