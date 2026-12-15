(()=>{
 const modal=document.querySelector('#library-video-modal');if(!modal)return;
 const player=modal.querySelector('[data-library-player]'),form=modal.querySelector('[data-library-feedback]'),status=modal.querySelector('[data-watch-status]');
 const endpoint=modal.dataset.eventEndpoint;if(!endpoint)return;
 let current=null,youtubePromise;
 const active=session=>current===session&&!session.closed;
 const message=(text,complete=false)=>{status.classList.toggle('complete',complete);status.querySelector('i').className='bi '+(complete?'bi-check-circle':'bi-info-circle');status.querySelector('span').textContent=text;};
 const rating=value=>{form.elements.nota.value=String(value||0);form.querySelectorAll('[data-rating-value]').forEach(b=>{const selected=Number(b.dataset.ratingValue)<=Number(value);b.classList.toggle('active',selected);b.setAttribute('aria-pressed',String(selected));});};
 const request=async data=>{
  data.set('csrf',form.elements.csrf.value);
  const send=()=>fetch(endpoint,{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json','X-Modal-Request':'1','X-Requested-With':'XMLHttpRequest'}});
  let response=await send();
  if(response.status===419){
   const actor=document.querySelector('[data-session-user]');
   if(actor?.dataset.sessionEndpoint){
    const refresh=await fetch(actor.dataset.sessionEndpoint,{credentials:'same-origin',cache:'no-store'});
    const session=await refresh.json().catch(()=>null);
    if(!refresh.ok||!session||Number(session.user_id)!==Number(actor.value)||typeof session.csrf!=='string'||!session.csrf)throw Error('Sua sessão expirou. Entre novamente em outra aba com o mesmo usuário e tente novamente.');
    if(session.csrf!==data.get('csrf')){document.querySelectorAll('input[name="csrf"]').forEach(i=>i.value=session.csrf);data.set('csrf',session.csrf);response=await send();}
   }
  }
  if(response.redirected&&new URL(response.url).pathname.match(/\/login\/?$/))throw Error('Sua sessão expirou. Entre novamente em outra aba para registrar o progresso.');
  const result=await response.json().catch(()=>null);
  if(!result)throw Error('Não foi possível registrar o treinamento (HTTP '+response.status+'). Tente novamente; se persistir, informe ao suporte.');
  if(!response.ok||!result.ok)throw Error(result.message||'Não foi possível registrar o treinamento.');
  return result;
 };
 const markComplete=videoId=>{
  document.querySelectorAll('[data-library-play]').forEach(button=>{
   let data;try{data=JSON.parse(button.dataset.video||'{}');}catch{return;}
   if(String(data.id)!==String(videoId))return;
   data.concluido=true;data.progresso=100;button.dataset.video=JSON.stringify(data);
   const card=button.closest('.training-card');if(!card)return;
   card.classList.add('is-complete');
   let badge=card.querySelector('.training-complete');
   if(!badge){badge=document.createElement('span');badge.className='training-complete';card.querySelector('.training-cover').append(badge);}
   badge.textContent='✓ Já assistido';card.querySelector('.training-card-progress')?.remove();
  });
 };
 const reveal=(session,viewId,feedback)=>{
  if(!active(session)||session.revealed)return;
  session.revealed=true;session.feedbackViewId=viewId;form.hidden=false;modal.querySelector('.training-detail').classList.add('has-feedback');
  form.elements.visualizacao_id.value=viewId;rating(feedback?.nota||0);
  form.elements.comentario.value=feedback?.comentario||'';form.elements.melhorias.value=feedback?.melhorias||'';
 };
 const position=session=>{
  try{if(session.media)return {seconds:Math.floor(session.media.currentTime||0),duration:session.media.duration||session.video.duracao||0};
   if(session.yt?.getCurrentTime)return {seconds:Math.floor(session.yt.getCurrentTime()||0),duration:session.yt.getDuration()||0};
  }catch{}return {seconds:0,duration:0};
 };
 const progress=async(session,ended=false)=>{
  if(!session.viewId){session.pendingEnded ||= ended;return;}
  const pos=position(session),data=new FormData();data.set('action','progress');data.set('video_id',session.video.id);data.set('visualizacao_id',session.viewId);
  data.set('segundos',pos.seconds);data.set('percentual',ended?'100':String(pos.duration>0?Math.min(100,pos.seconds/pos.duration*100):0));if(ended)data.set('concluido','1');
  try{const result=await request(data);if(!active(session))return;
   if(result.completed){markComplete(session.video.id);message('Treinamento concluído. Sua avaliação está disponível abaixo.',true);reveal(session,session.viewId);}
  }catch(error){if(active(session))message(error.message);}
 };
 const tick=session=>{if(!active(session)||Date.now()-session.lastSent<8000)return;session.lastSent=Date.now();progress(session);};
 const loadYoutube=()=>{if(window.YT?.Player)return Promise.resolve();return youtubePromise??=new Promise(resolve=>{const previous=window.onYouTubeIframeAPIReady;window.onYouTubeIframeAPIReady=()=>{previous?.();resolve();};if(!document.querySelector('script[src*="youtube.com/iframe_api"]')){const script=document.createElement('script');script.src='https://www.youtube.com/iframe_api';document.head.append(script);}});};
 const mount=async session=>{
  if(session.video.tipo==='youtube'&&session.video.youtube_id){
   await loadYoutube();if(!active(session))return;
   const box=document.createElement('div');box.id='library-yt-'+session.video.id+'-'+Date.now();player.replaceChildren(box);
   session.yt=new YT.Player(box.id,{videoId:session.video.youtube_id,playerVars:{rel:0,playsinline:1},events:{onReady:e=>{if(active(session))e.target.playVideo();},onStateChange:e=>{if(active(session)&&e.data===YT.PlayerState.ENDED)progress(session,true);}}});
   session.timer=setInterval(()=>tick(session),5000);return;
  }
  const media=document.createElement('video');session.media=media;media.src=session.video.url;media.controls=true;media.autoplay=true;media.playsInline=true;media.preload='metadata';
  media.addEventListener('timeupdate',()=>tick(session));media.addEventListener('ended',()=>{if(active(session))progress(session,true);});player.replaceChildren(media);
 };
 const cleanup=()=>{
  const previous=current;if(!previous)return;
  previous.closed=true;current=null;progress(previous);clearInterval(previous.timer);
  try{previous.yt?.destroy();}catch{}
  if(previous.media){previous.media.pause();previous.media.removeAttribute('src');previous.media.load();}
  player.replaceChildren();
 };
 document.querySelectorAll('[data-library-play]').forEach(button=>button.addEventListener('click',async()=>{
  cleanup();let video;try{video=JSON.parse(button.dataset.video);}catch{return;}
  const session={video,viewId:0,feedbackViewId:0,lastSent:0,closed:false,revealed:false};current=session;
  form.reset();form.hidden=true;modal.querySelector('.training-detail').classList.remove('has-feedback');form.elements.video_id.value=video.id;rating(0);form.querySelector('[data-feedback-message]').textContent='';form.querySelector('[type="submit"]').disabled=false;
  modal.querySelector('[data-library-title]').textContent=video.titulo||'';modal.querySelector('[data-library-description]').textContent=video.descricao||'';modal.querySelector('[data-library-category]').textContent=[video.categoria,video.subcategoria].filter(Boolean).join(' · ');
  message('Preparando o registro da visualização...');modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.style.overflow='hidden';modal.querySelector('.training-player-dialog').scrollTop=0;
  mount(session).catch(()=>{if(active(session))message('Não foi possível carregar o vídeo. Tente abrir novamente.');});
  const data=new FormData();data.set('action','start');data.set('video_id',video.id);
  try{const result=await request(data);session.viewId=result.visualizacao_id;if(!active(session))return;
   message('A visualização está sendo registrada automaticamente.');
   if(result.completed_before){markComplete(video.id);message('Você já assistiu a este treinamento. Pode atualizar sua avaliação.',true);reveal(session,result.feedback_visualizacao_id,result.feedback);}
   if(session.pendingEnded)progress(session,true);
  }catch(error){if(active(session))message(error.message);}
 }));
 modal.querySelectorAll('[data-modal-close]').forEach(b=>b.addEventListener('click',()=>{modal.classList.remove('open');modal.setAttribute('aria-hidden','true');document.body.style.overflow='';cleanup();}));
 new MutationObserver(()=>{if(!modal.classList.contains('open'))cleanup();}).observe(modal,{attributes:true,attributeFilter:['class']});
 form.querySelectorAll('[data-rating-value]').forEach(b=>b.addEventListener('click',()=>rating(b.dataset.ratingValue)));
 form.addEventListener('submit',async e=>{
  e.preventDefault();const session=current;if(!session||session.saving)return;
  const output=form.querySelector('[data-feedback-message]'),button=form.querySelector('[type="submit"]');
  if(!Number(form.elements.nota.value)){output.textContent='Selecione uma nota de 1 a 5 estrelas.';return;}
  session.saving=true;button.disabled=true;output.textContent='Enviando avaliação...';
  const data=new FormData(form);data.set('visualizacao_id',session.feedbackViewId||session.viewId);
  try{const result=await request(data);if(active(session)){output.textContent=result.message;message('Avaliação registrada. Obrigado por contribuir!',true);}}
  catch(error){if(active(session))output.textContent=error.message;}
  finally{session.saving=false;if(active(session))button.disabled=false;}
 });
})();
