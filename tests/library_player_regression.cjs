const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
const {chromium}=require('playwright');
const root=path.resolve(__dirname,'..'),candidate=path.join(root,'.codex-staging-xampp/training-fix');
const stage=process.env.LIBRARY_TEST_STAGE?path.resolve(process.env.LIBRARY_TEST_STAGE):fs.existsSync(candidate)?candidate:root;
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try{
  for(const [width,height] of [[1440,900],[1366,768],[768,1024],[390,844],[844,390]]){
   const page=await browser.newPage({viewport:{width,height}});
   const errors=[];page.on('pageerror',e=>{errors.push(e.message);console.error('Browser:',e.message);});
   await page.route('https://local.test/**',route=>route.fulfill({contentType:'text/html; charset=utf-8',body:`
    <button data-library-play data-video='{"id":1,"titulo":"Treinamento A","tipo":"upload","url":"","duracao":60}'>Abrir A</button>
    <article class="training-card"><button class="training-cover" data-library-play data-video='{"id":2,"titulo":"Treinamento B","tipo":"upload","url":"","duracao":60}'>Abrir B</button></article>
    <div id="library-video-modal" class="modal training-modal" data-event-endpoint="/sistema/biblioteca-evento" aria-hidden="true"><div class="modal-dialog training-player-dialog">
    <button type="button" data-modal-close>Fechar</button><div class="training-player" data-library-player></div>
    <div class="training-detail"><div class="training-copy"><span data-library-category></span><h2 data-library-title></h2><p data-library-description></p><div class="watch-status" data-watch-status><i></i><span></span></div></div>
    <form class="training-feedback" data-library-feedback hidden><input type="hidden" name="csrf" value="token"><input type="hidden" name="action" value="feedback"><input type="hidden" name="video_id"><input type="hidden" name="visualizacao_id"><input type="hidden" name="nota" value="0"><h3>Como foi este treinamento?</h3><div class="rating-buttons">${[1,2,3,4,5].map(n=>`<button type="button" data-rating-value="${n}" aria-label="${n} estrelas">★</button>`).join('')}</div><label>Comentário<textarea name="comentario" rows="3"></textarea></label><label>Sugestões<textarea name="melhorias" rows="3"></textarea></label><button type="submit" class="btn primary">Enviar avaliação</button><div data-feedback-message></div></form>
    </div></div></div>`}));
   await page.goto('https://local.test/sistema/biblioteca/');
   await page.evaluate(()=>{
    HTMLMediaElement.prototype.pause=function(){};HTMLMediaElement.prototype.load=function(){};
    window.sent=[];window.waiting=[];
    window.fetch=async(url,options)=>{
     const data=Object.fromEntries(options.body);window.sent.push({url:String(url),...data});
     const json=(data,status=200)=>new Response(JSON.stringify(data),{status,headers:{'Content-Type':'application/json'}});
     if(data.action==='start')return json({ok:true,visualizacao_id:Number(data.video_id)*100});
     if(data.action==='progress'&&data.video_id==='1')return new Promise(resolve=>window.waiting.push(()=>resolve(json({ok:false,message:'Erro atrasado do vídeo A'},422))));
     if(data.action==='progress')return json({ok:true,completed:data.concluido==='1'});
     return json({ok:true,message:'Avaliação registrada'});
    };
   });
   for(const file of ['main.css','modals.css','library.css'])await page.addStyleTag({path:path.resolve('C:/xampp/htdocs/drive-learn-vw/public/assets/css',file)});
   await page.addStyleTag({path:path.join(stage,'public/assets/css/library-player-controls.css')});
   await page.addScriptTag({path:path.resolve(__dirname,'../public/assets/js/library-player.js')});
   await page.getByRole('button',{name:'Abrir A',exact:true}).click();
   await page.waitForFunction(()=>window.sent.some(s=>s.action==='start'));
   await page.locator('[data-modal-close]').click();
   await page.getByRole('button',{name:'Abrir B',exact:true}).click();
   await page.waitForFunction(()=>window.sent.some(s=>s.action==='start'&&s.video_id==='2'));
   await page.evaluate(()=>window.waiting.splice(0).forEach(resolve=>resolve()));
   assert.equal(await page.locator('[data-library-title]').textContent(),'Treinamento B');
   assert.doesNotMatch(await page.locator('[data-watch-status]').textContent(),/atrasado/);
   await page.locator('video').evaluate(v=>v.dispatchEvent(new Event('ended')));
   await page.locator('[data-library-feedback]').waitFor({state:'visible'});
   assert.equal(await page.locator('.training-complete').textContent(),'✓ Já assistido');
   await page.locator('[name=comentario]').fill('Ótimo treinamento');
   await page.getByRole('button',{name:'5 estrelas',exact:true}).click();
   assert.equal(await page.locator('[data-library-feedback]').isVisible(),true,await page.locator('#library-video-modal').innerHTML());
   await page.locator('[data-library-feedback] [type=submit]').click();
   await page.waitForFunction(()=>document.querySelector('[data-feedback-message]').textContent==='Avaliação registrada');
   const state=await page.evaluate(()=>({sent:window.sent,bounds:[...document.querySelectorAll('.training-detail,.training-feedback,textarea')].map(el=>{const r=el.getBoundingClientRect();return {left:r.left,right:r.right,width:r.width};}),width:innerWidth}));
   assert.ok(state.sent.every(s=>s.url==='/sistema/biblioteca-evento'));
   assert.ok(state.bounds.every(r=>r.left>=0&&r.right<=state.width+1),'Conteúdo deve caber na largura');
   assert.ok(state.sent.some(s=>s.action==='feedback'&&s.video_id==='2'&&s.visualizacao_id==='200'));
   if(width===1366||width===390){const dir=path.resolve(__dirname,'../.tmp/library-qa');fs.mkdirSync(dir,{recursive:true});await page.screenshot({path:path.join(dir,`evaluation-${width}.png`)});}
   assert.deepEqual(errors,[]);
   console.log(`OK ${width}x${height}: troca de vídeo, resposta tardia, conclusão, selo, avaliação e largura.`);
   await page.close();
  }
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
