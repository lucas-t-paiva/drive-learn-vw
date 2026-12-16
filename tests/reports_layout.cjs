const {chromium}=require('playwright'),fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{const browser=await chromium.launch({channel:'msedge',headless:true});try{
 for(const width of [1440,1024,768,390]){
  const page=await browser.newPage({viewport:{width,height:900}});
  await page.setContent(fs.readFileSync(path.resolve(__dirname,'../.tmp/reports-layout.html'),'utf8'));
  for(const name of ['main.css','tables.css','buttons.css','modals.css'])await page.addStyleTag({path:'C:/xampp/htdocs/drive-learn-vw/public/assets/css/'+name});
  const staging=path.resolve(__dirname,'../.codex-staging-xampp/reports');
  const root=fs.existsSync(staging)?staging:path.resolve(__dirname,'..');
  await page.addStyleTag({path:path.join(root,'public/assets/css/reports.css')});
  await page.addScriptTag({path:path.join(root,'public/assets/js/app.js')});
  await page.waitForFunction(()=>document.querySelector('.report-master-filters select').dataset.searchEnhanced==='1');
  assert.equal(await page.locator('.report-master-filters label').count(),13);
  assert.equal(await page.locator('.report-metrics article').count(),6);
  const fits=await page.locator('.report-master-filters').evaluate(el=>el.scrollWidth<=el.clientWidth+1);
  assert.equal(fits,true,'Filtros transbordam em '+width);
  const bodyFits=await page.locator('body').evaluate(el=>el.scrollWidth<=window.innerWidth+1);
  assert.equal(bodyFits,true,'Pagina transborda em '+width);
  assert.equal(await page.locator('[data-dynamic-table-disabled]').count(),2);
  console.log('OK: relatório em '+width+'px');await page.close();
 }
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exit(1);});
