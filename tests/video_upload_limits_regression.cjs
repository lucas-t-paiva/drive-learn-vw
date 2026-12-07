const assert=require('node:assert/strict');
const path=require('node:path');
const {chromium}=require('C:/Program Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/playwright');

(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
  for(const scenario of [
   {id:'file-limit',file:1600,fileMax:1500,postMax:3000,calls:0,message:/limite permitido por arquivo/},
   {id:'post-limit',file:1700,cover:600,fileMax:2500,postMax:2000,calls:0,message:/limite total do envio/},
   {id:'php-413',file:800,calls:1,message:/O envio inteiro ultrapassa/},
   {id:'host-413',file:800,calls:1,message:/hospedagem recusou.*HTTP 413/},
   {id:'unchanged-token',file:800,calls:2,message:/Não foi possível validar a sessão/},
   {id:'youtube',file:1600,fileMax:1500,postMax:1000,calls:1,message:/Validação de teste/}
  ]){
   const page=await browser.newPage();
   await page.setContent(`
    <div class="modal"><form method="post" data-video-form data-video-file-limit="${scenario.fileMax??3000}" data-video-post-limit="${scenario.postMax??4000}" action="https://local.test/videos">
     <input name="csrf" value="current"><input name="titulo" value="Vídeo de teste">
     <input name="tipo" value="${scenario.id==='youtube'?'youtube':'upload'}">
     <textarea name="transcricao">Texto que não pode ser perdido.</textarea>
     <input type="file" name="arquivo"><input type="file" name="thumbnail"><button>Salvar vídeo</button>
    </form></div><input data-session-user value="1" data-session-endpoint="https://local.test/sessao-status">
   `);
   await page.evaluate(id=>{
    window.calls=[];
    const json=(status,value)=>new Response(JSON.stringify(value),{status,headers:{'Content-Type':'application/json'}});
    window.fetch=async(url,options)=>{
     window.calls.push({method:options.method??'GET',hasVideo:options.body?.has('arquivo')??false});
     if(id==='php-413')return json(413,{ok:false,code:'post_too_large',message:'O envio inteiro ultrapassa o limite do servidor.'});
     if(id==='host-413')return new Response('<div class="alert error">Payload Too Large</div>',{status:413,headers:{'Content-Type':'text/html'}});
     if(id==='unchanged-token')return options.method==='POST'
      ?json(419,{ok:false,code:'csrf_invalid',message:'Não foi possível validar a sessão. Os dados do formulário foram preservados.'})
      :json(200,{user_id:1,csrf:'current'});
     return json(422,{ok:false,message:'Validação de teste'});
    };
   },scenario.id);
   await page.addScriptTag({path:path.join(__dirname,'../public/assets/js/modal-validation.js')});
   await page.setInputFiles('[name=arquivo]',{name:'video.mp4',mimeType:'video/mp4',buffer:Buffer.alloc(scenario.file)});
   if(scenario.cover)await page.setInputFiles('[name=thumbnail]',{name:'capa.jpg',mimeType:'image/jpeg',buffer:Buffer.alloc(scenario.cover)});
   await page.getByRole('button',{name:'Salvar vídeo'}).click();
   const alert=page.getByRole('alert');
   await alert.waitFor();
   assert.match(await alert.textContent(),scenario.message,scenario.id);
   const calls=await page.evaluate(()=>window.calls);
   assert.equal(calls.length,scenario.calls,scenario.id);
   if(scenario.id==='youtube')assert.equal(calls[0].hasVideo,false);
   if(scenario.id==='unchanged-token')assert.deepEqual(calls.map(call=>call.method),['POST','GET']);
   assert.equal(await page.inputValue('[name=transcricao]'),'Texto que não pode ser perdido.');
   assert.equal(await page.locator('[name=arquivo]').evaluate(input=>input.files.length),1);
   await page.close();
   console.log('OK: '+scenario.id);
  }
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
