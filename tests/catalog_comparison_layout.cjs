const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
  const header=fs.readFileSync(path.join(__dirname,'../views/layout/header.php'),'utf8');
  const battery='Fornecedor CATL Tipo LFP (Lítio Ferro Fosfato) Tensão nominal 386 V.\nCapacidade da bateria: 77,28 kWh. Referência: configuração do veículo.';
  const htmlFicha='https://www.sinotruk.com.br/modelo/sitrak-c7h-480-6x2';
  const models=[1,2,3,4,5].map(id=>({nome:`Van ${id}`,marca:'Marca',familia:'Furgão',motor:id===1?'M'.repeat(140):'Motor de teste',documento:id===1?'/ficha.pdf':id===2?htmlFicha:null,documento_formato:id===2?'html':'',extras:{Bateria:id===1?battery:id===2?'12 V':'Não informado'}}));
  for(const [width,count] of [[1680,4],[1024,2],[390,5]]){
   const page=await browser.newPage({viewport:{width,height:850}});
   await page.route('https://local.test/**',route=>route.fulfill({contentType:'text/html; charset=utf-8',body:`
    <main data-technical-catalog><form data-catalog-filters><input name="q"><select name="tipo"></select><select name="marca"></select><select name="familia"></select><select name="modelo"></select><button type="button" data-catalog-clear>Limpar</button></form>
    <span data-catalog-result-count></span><div data-catalog-empty></div></main>
    <div data-catalog-compare-bar><div data-catalog-selection></div><button data-catalog-open-comparison>Comparar agora</button></div>
    ${models.map((model,index)=>`<article class="technical-vehicle-card" data-catalog-card data-model-id="${index+1}" data-model='${JSON.stringify(model)}'><div class="technical-vehicle-media"><label class="compare-toggle"><input type="checkbox" data-catalog-select><span>Selecionar ${model.nome}</span></label></div></article>`).join('')}
    <div class="modal catalog-comparison-modal" id="catalog-comparison-modal" aria-hidden="true"><div class="modal-dialog catalog-comparison-dialog"><div class="modal-content"><h2>Comparação de veículos</h2><div class="comparison-table-wrap" data-comparison-table></div><div class="modal-actions"></div></div></div></div>`}));
   await page.goto('https://local.test/catalogo-tecnico?comparar='+models.slice(0,count).map((_,index)=>index+1).join(','));
   for(const [,file] of header.matchAll(/href="<\?= url\('(public\/assets\/css\/[^']+)'\)/g)){
    if(!file.endsWith('/benchmark.css'))await page.addStyleTag({path:path.join(__dirname,'..',file)});
   }
   await page.evaluate(()=>{window.openModal=selector=>{const modal=document.querySelector(selector);modal.classList.add('open');modal.setAttribute('aria-hidden','false');};});
   await page.addScriptTag({path:path.join(__dirname,'../public/assets/js/technical-catalog.js')});
   await page.getByRole('button',{name:'Comparar agora'}).click();
   const wrap=page.locator('[data-comparison-table]'),table=wrap.locator('table');
   await table.waitFor();
   const measure=()=>table.locator('thead th').evaluateAll(columns=>columns.map(column=>column.getBoundingClientRect().width));
   const before=await measure();
   assert.equal(before.length,count+1);
   assert.ok(before.slice(1).every(value=>Math.abs(value-before[1])<1),'Os veículos devem dividir igualmente a largura.');
   const batteryRow=table.getByRole('row').filter({has:page.getByRole('rowheader',{name:'Bateria',exact:true})});
   const details=batteryRow.locator('details');
   const preview=await details.locator('.comparison-value-preview').textContent();
   assert.ok(Array.from(preview).length<=72&&preview.endsWith('…'));
   assert.equal(await batteryRow.locator('td').nth(1).textContent(),'12 V');
   assert.equal(await details.locator('.comparison-value-full').isVisible(),false);
   await details.getByText('Ver completo').click();
   assert.equal(await details.locator('.comparison-value-full').textContent(),battery);
   assert.equal(await details.locator('.comparison-value-full').isVisible(),true);
   assert.deepEqual(await measure(),before,'Abrir o texto não deve mudar a largura das colunas.');
   await details.getByText('Recolher').click();
   assert.equal(await details.locator('.comparison-value-full').isVisible(),false);
   assert.equal(await table.getByRole('link',{name:'Abrir especificações'}).getAttribute('href'),'/ficha.pdf');
   const htmlLink=table.getByRole('link',{name:'Ficha técnica (HTML)'});
   assert.equal(await htmlLink.getAttribute('href'),htmlFicha);
   assert.equal(await htmlLink.getAttribute('target'),'_blank');
   assert.equal(await page.getByRole('button',{name:'Exportar Excel'}).count(),1);
   assert.equal(await page.getByRole('button',{name:'Visualizar HTML'}).count(),1);
   const bounds=await page.evaluate(()=>({viewport:innerWidth,width:document.documentElement.scrollWidth,outer:[...document.body.children].map(node=>[node.className||node.tagName,node.getBoundingClientRect().right,node.scrollWidth])}));
   assert.equal(bounds.width<=bounds.viewport,true,`O comparador não deve alargar a página: ${JSON.stringify(bounds)}`);
   if(width===390)assert.equal(await wrap.evaluate(node=>node.scrollWidth>node.clientWidth),true,'Em tela estreita, só o comparador deve rolar horizontalmente.');
   console.log(`OK: ${count} veículos em ${width}px — prévia, texto completo e colunas estáveis.`);
   await page.close();
  }
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
