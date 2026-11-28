const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const path=require('node:path');
const {chromium}=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

(async()=>{
  const html=execFileSync('C:/xampp/php/php.exe',[path.join(__dirname,'user_self_edit_regression.php'),'--render'],{encoding:'utf8'});
  const browser=await chromium.launch({channel:'msedge',headless:true});
  try{
    const page=await browser.newPage();
    await page.route('https://local.test/**',route=>route.fulfill({contentType:'text/html; charset=utf-8',body:html+'<input type="hidden" data-session-user value="7">'}));
    await page.goto('https://local.test/usuarios');
    await page.evaluate(()=>{window.fetch=async(url,config)=>{
      window.sent=Object.fromEntries(config.body.entries());
      return new Response(JSON.stringify({ok:false,message:'Validação simulada'}),{status:422,headers:{'Content-Type':'application/json'}});
    };});
    for(const file of ['modal-validation.js','app.js'])await page.addScriptTag({path:path.join(__dirname,'../public/assets/js',file)});
    await page.getByRole('button',{name:'Editar meus dados',exact:true}).click();
    const form=page.locator('[data-user-form]');
    assert.equal(await page.locator('[data-user-modal-title]').textContent(),'Editar meus dados');
    assert.equal(await form.locator('[name=nome]').inputValue(),'Colaborador VWCO');
    assert.equal(await form.locator('[name=telefone]').inputValue(),'24999990000');
    assert.equal(await form.locator('[name=chapa]').inputValue(),'VW-123');
    assert.equal(await form.locator('[name=senha]').inputValue(),'');
    for(const selector of ['[data-user-company-check]','[data-user-company-profile]','[name=ativo]'])assert.equal(await form.locator(selector).isDisabled(),true);
    await form.locator('[name=senha]').fill('nova-senha-fixture');
    await form.getByRole('button',{name:'Salvar usuário'}).click();
    await form.getByText('Validação simulada').waitFor();
    const payload=await page.evaluate(()=>window.sent);
    assert.equal(payload.id,'7');
    assert.equal(payload.senha,'nova-senha-fixture');
    assert.ok(!Object.keys(payload).some(key=>/empresa|marca|ativo/.test(key)),'Não enviar vínculos administrativos.');
    await page.locator('#user-modal .modal-close').click();
    await page.getByRole('button',{name:'Editar Outra pessoa'}).click();
    assert.equal(await form.locator('[data-user-company-check]').isEnabled(),true);
    console.log('OK: modal pessoal preenche dados, permite senha, bloqueia vínculos e restaura o formulário administrativo.');
  }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
