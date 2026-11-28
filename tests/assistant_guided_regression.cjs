const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {spawnSync}=require('node:child_process');
const {chromium}=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

function request(input,state={}){
  const run=spawnSync('C:/xampp/php/php.exe',[path.join(__dirname,'assistant_guided_fixture.php')],{input:JSON.stringify({...state,...input}),encoding:'utf8'});
  assert.equal(run.status,0,run.stderr);
  return {data:JSON.parse(run.stdout),state:JSON.parse(run.stderr)};
}

(async()=>{
  const limited=request({action:'start_consult',permissions:['library','service_desk']});
  assert.deepEqual(limited.data.options.map(option=>option.action),['consult_training','consult_other']);
  assert.equal(request({action:'compare_start',permissions:['library','service_desk']}).data.ok,false);
  const training=request({action:'consult_training'});
  const lesson=request({question:'Como funciona a V Constante no Meteor?',trainingExpected:true},training.state);
  assert.equal(lesson.data.ok,true);
  assert.match(lesson.data.answer,/Treinamento V Constante/);
  assert.equal(lesson.data.action,null);
  const vans=request({action:'compare_type:van'});
  assert.deepEqual(vans.data.selector.options,[{value:'4',label:'Ford'}]);
  const buses=request({action:'compare_type:onibus'});
  assert.deepEqual(buses.data.selector.options,[{value:'2',label:'Scania'}]);
  const invalid=request({action:'compare_brands:6'},vans.state);
  assert.equal(invalid.data.ok,false);
  assert.equal(invalid.state.used,0);
  const openReport=request({action:'start_report'},vans.state);
  assert.equal(openReport.state.session.assistant_comparison,undefined);
  assert.equal(openReport.data.options[0].action,'report_type_falha');
  const direct=request({question:'Comparar VWCO e Scania 6x4 de 540 cv'},vans.state);
  assert.deepEqual(direct.data.action.compare,[11,12]);
  assert.equal(direct.state.session.assistant_comparison,undefined);

  const browser=await chromium.launch({channel:'msedge',headless:true});
  try{
    const page=await browser.newPage({viewport:{width:390,height:820}});
    let state={},last;
    await page.route('https://local.test/**',async route=>{
      if(route.request().method()==='GET')return route.fulfill({contentType:'text/html; charset=utf-8',body:`
        <button type="button" class="assistant-launcher" data-assistant-open>Abrir</button><div class="assistant-backdrop" hidden></div>
        <aside class="assistant-panel" data-assistant-panel data-user-id="42" data-endpoint="/assistente-evento"><header>Assistente Drive Learn</header><div>Consulte com o veículo parado.</div>
        <div class="assistant-messages" data-assistant-messages><button data-assistant-action="start_consult">Consultar o Drive Learn</button></div>
        <form class="assistant-form" data-assistant-form><div data-assistant-status></div><textarea name="pergunta"></textarea><button type="button" data-assistant-mic>Falar</button><input type="checkbox" data-assistant-speak><button type="submit">Enviar</button></form></aside>`});
      const extract=name=>route.request().postData()?.match(new RegExp(`name="${name}"\\r\\n\\r\\n([^\\r\\n]*)`))?.[1]||'';
      last=request({action:extract('assistant_action'),question:extract('pergunta'),brands:[1,2,3,4,5]},state);
      state=last.state;
      await route.fulfill({status:state.status||200,json:last.data});
    });
    await page.goto('https://local.test/');
    const header=fs.readFileSync(path.join(__dirname,'../views/layout/header.php'),'utf8');
    for(const [,file] of header.matchAll(/href="<\?= url\('(public\/assets\/css\/[^']+)'\)/g)){
      if(!file.endsWith('/benchmark.css'))await page.addStyleTag({path:path.join(__dirname,'..',file)});
    }
    await page.addScriptTag({path:path.join(__dirname,'../public/assets/js/assistant.js')});
    const click=action=>page.locator(`[data-assistant-action="${action}"]:enabled`).click();
    const confirm=action=>page.locator(`[data-assistant-selector-submit][data-action="${action}"]:enabled`).click();
    const activeSelect=()=>page.locator('[data-assistant-selector-select]:enabled');
    await page.locator('[data-assistant-open]').click();
    await page.locator('[data-assistant-panel].open').waitFor();
    await click('start_consult');await click('compare_start');
    await activeSelect().selectOption('caminhao');await confirm('compare_type');
    const choices=page.locator('[data-assistant-selector][data-kind=multi]').last();
    assert.equal(await choices.locator('[data-assistant-choice]').count(),4);
    for(const width of [320,390,1024]){
      await page.setViewportSize({width,height:820});
      const layout=await choices.evaluate(selector=>{
        const list=selector.querySelector('.assistant-brand-choices');
        const rows=[...list.querySelectorAll('[data-assistant-choice]')].map(row=>{
          const box=row.querySelector('input').getBoundingClientRect(),text=row.querySelector('span').getBoundingClientRect();
          return {start:box.left,width:box.width,gap:text.left-box.right};
        });
        return {rows,scroll:list.scrollWidth,available:list.clientWidth,right:selector.getBoundingClientRect().right};
      });
      assert.ok(layout.right<=width+1&&layout.scroll<=layout.available+1,`Sem rolagem horizontal em ${width}px.`);
      assert.ok(layout.rows.every(row=>row.width===16&&Math.abs(row.start-layout.rows[0].start)<1&&row.gap>=6&&row.gap<=14),`Checkboxes alinhados junto aos nomes em ${width}px.`);
    }
    await page.setViewportSize({width:390,height:820});
    await choices.locator('[data-assistant-selector-search]').fill('marca inexistente');
    await choices.getByText('Nenhuma marca encontrada.').waitFor();
    await choices.locator('[data-assistant-selector-search]').fill('scani');
    assert.equal(await choices.locator('[data-assistant-choice]:visible').count(),1);
    await choices.getByRole('checkbox',{name:'Scania'}).check();
    await choices.locator('[data-assistant-selector-search]').fill('');
    await choices.getByRole('checkbox',{name:'VWCO'}).check();
    await choices.getByRole('checkbox',{name:'IVECO'}).check();
    assert.equal(await choices.locator('[data-assistant-choice-count]').textContent(),'3 de 5 selecionadas');
    await confirm('compare_brands');
    await activeSelect().selectOption('6x4');await confirm('compare_traction');
    assert.equal(await page.getByRole('radio',{name:'cv',exact:true}).last().evaluate(radio=>radio.getBoundingClientRect().width),16);
    await page.locator('[data-assistant-power]:enabled').fill('530');await confirm('compare_power');
    await click('compare_edit_power');
    assert.equal(await page.locator('[data-assistant-power]:enabled').inputValue(),'530');
    await page.locator('[data-assistant-power]:enabled').fill('540');
    await page.getByRole('radio',{name:'hp',exact:true}).filter({visible:true}).last().check();
    await confirm('compare_power');
    await page.getByText(/Caminhões · VWCO, Scania, IVECO · 6x4 · 540 hp/).waitFor();
    assert.equal(state.used,0,'Montar e editar filtros não deve consumir consulta.');
    await click('compare_run');
    const result=page.getByRole('link',{name:/Abrir no Catálogo Técnico/});
    await result.waitFor();
    assert.equal(new URL(await result.getAttribute('href')).searchParams.get('comparar'),'11,12,13');
    assert.equal(state.used,1);
    assert.equal(last.data.remaining,19);
    assert.match(last.data.answer,/540 hp @ 1.800 rpm/);
    await click('compare_review');await click('compare_edit_power');
    await page.locator('[data-assistant-power]:enabled').fill('999');await confirm('compare_power');await click('compare_run');
    await page.getByText(/Não encontrei modelos que atendam/).waitFor();
    await page.locator('[data-assistant-action="compare_review"]:enabled').waitFor();
    assert.equal(state.used,2);
    console.log('OK: consulta guiada (tela móvel), marcas autorizadas, treinamentos, pergunta livre, filtros editáveis e comparador.');
  }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
