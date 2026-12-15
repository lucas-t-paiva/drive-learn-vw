const {chromium}=require('playwright'),fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{const browser=await chromium.launch({channel:'msedge',headless:true});try{
 for(const width of [1440,1024,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  await page.setContent(fs.readFileSync(path.resolve(__dirname,'../.tmp/fipe-catalog-test.html'),'utf8'));
  for(const name of ['main.css','modals.css','buttons.css'])await page.addStyleTag({path:'C:/xampp/htdocs/drive-learn-vw/public/assets/css/'+name});
  const candidate=path.resolve(__dirname,'../.codex-staging-xampp/fipe');
  await page.addStyleTag({path:path.join(fs.existsSync(candidate)?candidate:path.resolve(__dirname,'..'),'public/assets/css/technical-catalog.css')});
  const fits=await page.locator('.vehicle-fipe').evaluateAll(nodes=>nodes.every(el=>el.scrollWidth<=el.clientWidth+1));
  assert.equal(fits,true,'Preço não deve transbordar');
  assert.equal(await page.locator('.vehicle-fipe').count(),4);
  assert.match(await page.locator('.vehicle-fipe').first().textContent(),/700.000,00/);
  console.log('OK: cards FIPE em '+width+'px');await page.close();
 }
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1);});
