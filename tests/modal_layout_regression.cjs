const fs=require('fs'),path=require('path');
const {chromium}=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');
const root=path.resolve(__dirname,'..');
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const css=['main','modals','access','video-modal-fix','benchmark'].map(f=>fs.readFileSync(path.join(root,'public/assets/css',f+'.css'),'utf8')).join('\n');
 const long='Volkswagen Caminhões e Ônibus — Configuração de veículo com nome extenso para verificar a seleção múltipla';
 const options=Array.from({length:20},(_,i)=>`<option value="${i}">${long} ${i}</option>`).join('');
 const checks=Array.from({length:20},(_,i)=>`<label><input type="checkbox"><span><strong>${long} ${i}</strong></span></label>`).join('');
 for(const kind of ['access-dialog','video-form-dialog','benchmark'])for(const width of [1366,768,390,320]){
  await page.setViewportSize({width,height:768});
  await page.setContent(`<style>${css}</style><div class="modal open"><div class="modal-dialog access-dialog"><div class="modal-content"><h2>Teste local de seleções</h2><form><div class="form-grid"><label class="full">Configurações<select name="configuracoes[]" multiple size="5">${options}</select></label><fieldset class="full link-fieldset"><legend>Marcas / famílias</legend><div class="selection-grid">${checks}</div></fieldset><div class="membership-editor full"><label class="membership-option"><span class="membership-check"><input type="checkbox"><strong>${long}</strong></span><select><option>${long}</option></select></label></div><div class="full service-workflow"><label>Status<select name="status"><option value="1">Novo</option><option value="2">Em atendimento</option><option value="3">Finalizado</option></select></label></div></div><div class="modal-actions"><button type="button">Salvar</button></div></form></div></div></div>`);
  await page.locator('.modal-dialog').evaluate((e,kind)=>{e.classList.remove('access-dialog');if(kind==='benchmark'){e.classList.add('modal-wide');e.closest('.modal').classList.add('benchmark-modal');}else e.classList.add(kind);},kind);
  await page.addScriptTag({path:path.join(root,'public/assets/js/app.js')});
  await page.waitForSelector('.multiselect-search');
  await page.selectOption('select[multiple]',['1','2']);
  await page.fill('.multiselect-search','19');
  const selection=await page.locator('select[multiple]').evaluate(s=>[...s.selectedOptions].map(o=>o.value));
  if(selection.join(',')!=='1,2')throw new Error('A busca perdeu as seleções');
  if(await page.locator('select[multiple]').evaluate(s=>[...s.options].filter(o=>!o.hidden).length)!==1)throw new Error('Busca múltipla incorreta');
  await page.fill('.multiselect-search','');
  const overflow=await page.locator('.modal-content').evaluate(e=>e.scrollWidth>e.clientWidth+1);
  if(overflow)throw new Error(`Overflow horizontal em ${width}px`);
  const field=page.locator('.service-workflow .searchable-select-input');await field.scrollIntoViewIfNeeded();await field.click();
  const count=await page.locator('.service-workflow .searchable-select-options button').count();if(count!==3)throw new Error('Opções ocultadas pela seleção atual');
  const box=await page.locator('.service-workflow .searchable-select-options').boundingBox();
  if(!box||box.x<0||box.x+box.width>width+1||box.y<0||box.y+box.height>769)throw new Error('Dropdown fora do viewport');
  const output=path.join(root,'storage/test-artifacts');fs.mkdirSync(output,{recursive:true});await page.screenshot({path:path.join(output,`modal-${kind}-${width}.png`)});
  console.log(`OK ${kind} ${width}px: sem overflow; seleção preservada; opções dentro da tela`);
 }
 if(errors.length)throw new Error(errors.join('\n'));
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
