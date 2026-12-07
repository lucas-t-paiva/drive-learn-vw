(()=>{
 const login=document.querySelector('.login-card input[name="email"]');
 if(login){login.type='text';login.placeholder='E-mail, telefone ou chapa';login.autocomplete='username';const label=login.closest('label');if(label?.firstChild?.nodeType===Node.TEXT_NODE)label.firstChild.textContent='E-mail, telefone ou chapa';}
 const form=document.querySelector('[data-user-form]');
 if(form){
  const email=form.querySelector('[name="email"]').closest('label');
  for(const [name,title,max] of [['telefone','Telefone com DDD',20],['chapa','Chapa / matrícula',80]]){const label=document.createElement('label');label.textContent=title;const input=document.createElement('input');input.name=name;input.type=name==='telefone'?'tel':'text';input.maxLength=max;label.append(input);email.after(label);}
  let contacts=[];try{contacts=JSON.parse(document.getElementById('user-contacts-data')?.textContent||'[]');}catch{}
  document.addEventListener('click',e=>{const button=e.target.closest('[data-user-edit]');if(!button)return;const data=JSON.parse(button.dataset.user||'{}'),contact=contacts.find(c=>Number(c.id)===Number(data.id));for(const name of ['telefone','chapa'])form.elements[name].value=contact?.[name]||'';});
 }
 const show=(form,message)=>{let box=form.querySelector('[data-modal-error]');if(!box){box=document.createElement('div');box.dataset.modalError='';box.className='alert error';box.setAttribute('role','alert');box.setAttribute('tabindex','-1');form.prepend(box);}box.textContent=message;box.focus();box.scrollIntoView({block:'nearest',behavior:'smooth'});};
 const sizeLabel=bytes=>{
  const scale=bytes>=1048576?1048576:bytes>=1024?1024:1;
  return (bytes/scale).toLocaleString('pt-BR',{maximumFractionDigits:2})+' '+(scale===1048576?'MB':scale===1024?'KB':'bytes');
 };
 const videoUploadError=(form,data)=>{
  const file=data.get('arquivo'),fileLimit=Number(form.dataset.videoFileLimit),postLimit=Number(form.dataset.videoPostLimit);
  if(file instanceof File&&fileLimit>0&&file.size>fileLimit)return 'O vídeo ultrapassa o limite permitido por arquivo ('+sizeLabel(fileLimit)+'). Selecione um arquivo menor ou use um link do YouTube.';
  if(postLimit>0){
   const encoder=new TextEncoder();
   const minimumSize=[...data.values()].reduce((sum,value)=>sum+(value instanceof File?value.size:encoder.encode(value).length),0);
   if(minimumSize>postLimit)return 'O vídeo, a capa e o formulário ultrapassam o limite total do envio ('+sizeLabel(postLimit)+'). Reduza os arquivos ou use um link do YouTube.';
  }
  return '';
 };
 const hostingLimit='A hospedagem recusou o envio pelo tamanho (HTTP 413). Reduza os arquivos e tente novamente. Seus dados foram preservados.';
 document.addEventListener('submit',async e=>{
  const form=e.target;if(e.defaultPrevented||!form.matches('.modal form')||(form.getAttribute('method')||'get').toLowerCase()!=='post'||form.matches('[data-confirm-delete]'))return;
  e.preventDefault();if(form.dataset.modalBusy)return;
  const data=new FormData(form);if(e.submitter?.name)data.set(e.submitter.name,e.submitter.value);
  const currentActor=document.querySelector('[data-session-user]');
  if(form.matches('[data-user-form]')&&data.get('action')==='update'&&currentActor&&String(data.get('id'))===String(currentActor.value)){
   const personal=new Set(['csrf','action','id','nome','email','senha','telefone','chapa','foto']);for(const key of [...data.keys()])if(!personal.has(key))data.delete(key);
  }
  for(const [key,value] of [...data.entries()])if(value instanceof File&&value.size===0&&value.name==='')data.delete(key);
  if(form.matches('[data-video-form]')){
   if(data.get('tipo')==='youtube')data.delete('arquivo');
   const error=videoUploadError(form,data);
   if(error){show(form,error+' Os dados foram preservados.');return;}
  }
  form.dataset.modalBusy='1';const buttons=[...form.querySelectorAll('[type="submit"],button:not([type])')];buttons.forEach(b=>b.disabled=true);form.querySelector('[data-modal-error]')?.remove();
  // A control named "action" shadows form.action; read the HTML attribute instead.
  const action=form.getAttribute('action');
  const endpoint=action?new URL(action,document.baseURI).href:location.href;
  try{const send=()=>{const hasFiles=[...data.values()].some(v=>v instanceof File);return fetch(endpoint,{method:'POST',body:hasFiles?data:new URLSearchParams([...data.entries()]),credentials:'same-origin',headers:{'X-Modal-Request':'1','Accept':'application/json'}});};let response=await send();
   if(response.status===419&&currentActor?.dataset.sessionEndpoint){
    const refresh=await fetch(currentActor.dataset.sessionEndpoint,{credentials:'same-origin',cache:'no-store'});let session;
    try{session=await refresh.json();}catch{throw new Error('Sua sessão expirou. Entre novamente em outra aba e tente salvar. Seus dados foram preservados.');}
    if(!refresh.ok||Number(session.user_id)!==Number(currentActor.value)||typeof session.csrf!=='string'||!session.csrf)throw new Error('A sessão mudou. Entre com o mesmo usuário e tente novamente; o formulário foi preservado.');
    if(session.csrf!==data.get('csrf')){
     data.set('csrf',session.csrf);
     document.querySelectorAll('input[name="csrf"]').forEach(i=>i.value=session.csrf);
     response=await send();
    }
   }
   const json=(response.headers.get('content-type')||'').includes('application/json');
   if(response.status===413){
    const result=json?await response.json().catch(()=>null):null;
    show(form,result?.code==='post_too_large'&&result.message?result.message+' Seus dados foram preservados.':hostingLimit);
    return;
   }
   if(json){const result=await response.json();if(!response.ok||result.ok===false){show(form,result.message||'Confira os campos informados.');return;}}
   else{const html=await response.text();const page=new DOMParser().parseFromString(html,'text/html');if(page.querySelector('body.login-page')){show(form,'Sua sessão expirou. Entre novamente em outra aba e tente salvar. Seus dados continuam neste formulário.');return;}const error=page.querySelector('.alert.error');if(error){show(form,error.textContent.trim());return;}if(!response.ok){const app=response.headers.get('X-Drive-Learn-App')==='1',requestId=response.headers.get('X-Request-ID')||response.headers.get('X-Correlation-ID')||response.headers.get('CF-Ray')||'';const messages={403:app?'O PHP recebeu a requisição, mas recusou o acesso. Confira o perfil e a versão dos arquivos publicados.':'A hospedagem recusou a requisição sem identificação do aplicativo. Peça ao suporte para conferir o log ModSecurity/WAF desta URL e horário; não desative a proteção global.',419:'Não foi possível validar a sessão. Entre novamente em outra aba e tente salvar.',500:'O servidor encontrou um erro ao salvar. Confira o log PHP.'};show(form,(messages[response.status]||'O servidor não confirmou o salvamento.')+' (HTTP '+response.status+'). '+(requestId?'Referência: '+requestId.slice(0,100)+'. ':'')+'Seus dados foram preservados.');return;}}
   location.reload();
  }catch(error){show(form,error.message||'Não foi possível confirmar o salvamento. Verifique a conexão e confira a lista antes de reenviar.');}
  finally{delete form.dataset.modalBusy;buttons.forEach(b=>b.disabled=false);}
 });
})();
