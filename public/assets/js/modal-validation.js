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
 document.addEventListener('submit',async e=>{
  const form=e.target;if(e.defaultPrevented||!form.matches('.modal form')||(form.getAttribute('method')||'get').toLowerCase()!=='post'||form.matches('[data-confirm-delete]')||form.dataset.modalBusy)return;
  e.preventDefault();const data=new FormData(form);if(e.submitter?.name)data.set(e.submitter.name,e.submitter.value);
  const currentActor=document.querySelector('[data-session-user]');
  if(form.matches('[data-user-form]')&&data.get('action')==='update'&&currentActor&&String(data.get('id'))===String(currentActor.value)){
   const personal=new Set(['csrf','action','id','nome','email','senha','telefone','chapa','foto']);for(const key of [...data.keys()])if(!personal.has(key))data.delete(key);
  }
  for(const [key,value] of [...data.entries()])if(value instanceof File&&value.size===0&&value.name==='')data.delete(key);
  form.dataset.modalBusy='1';const buttons=[...form.querySelectorAll('[type="submit"],button:not([type])')];buttons.forEach(b=>b.disabled=true);form.querySelector('[data-modal-error]')?.remove();
  // A control named "action" shadows form.action; read the HTML attribute instead.
  const action=form.getAttribute('action');
  const endpoint=action?new URL(action,document.baseURI).href:location.href;
  try{const send=()=>{const hasFiles=[...data.values()].some(v=>v instanceof File);return fetch(endpoint,{method:'POST',body:hasFiles?data:new URLSearchParams([...data.entries()]),credentials:'same-origin',headers:{'X-Modal-Request':'1','Accept':'application/json'}});};let response=await send();
   if(response.status===419){const actor=document.querySelector('[data-session-user]');if(actor){const refresh=await fetch(actor.dataset.sessionEndpoint,{credentials:'same-origin',cache:'no-store'});let session;try{session=await refresh.json();}catch{throw new Error('Sua sessão expirou. Entre novamente em outra aba e tente salvar.');}if(!refresh.ok||Number(session.user_id)!==Number(actor.value)||!session.csrf)throw new Error('A sessão mudou. Entre com o mesmo usuário e tente novamente; o formulário foi preservado.');data.set('csrf',session.csrf);document.querySelectorAll('input[name="csrf"]').forEach(i=>i.value=session.csrf);response=await send();}}
   if((response.headers.get('content-type')||'').includes('application/json')){const result=await response.json();if(!response.ok||result.ok===false){show(form,result.message||'Confira os campos informados.');return;}}
   else{const html=await response.text();const page=new DOMParser().parseFromString(html,'text/html');if(page.querySelector('body.login-page')){show(form,'Sua sessão expirou. Entre novamente em outra aba e tente salvar. Seus dados continuam neste formulário.');return;}const error=page.querySelector('.alert.error');if(error){show(form,error.textContent.trim());return;}if(!response.ok){const app=response.headers.get('X-Drive-Learn-App')==='1',requestId=response.headers.get('X-Request-ID')||response.headers.get('X-Correlation-ID')||response.headers.get('CF-Ray')||'';const messages={403:app?'O PHP recebeu a requisição, mas recusou o acesso. Confira o perfil e a versão dos arquivos publicados.':'A hospedagem recusou a requisição sem identificação do aplicativo. Peça ao suporte para conferir o log ModSecurity/WAF desta URL e horário; não desative a proteção global.',419:'O token de segurança expirou. Entre novamente para renovar a sessão.',500:'O servidor encontrou um erro ao salvar. Confira o log PHP e se a migration 043 foi importada.'};show(form,(messages[response.status]||'O servidor não confirmou o salvamento.')+' (HTTP '+response.status+'). '+(requestId?'Referência: '+requestId.slice(0,100)+'. ':'')+'Seus dados foram preservados.');return;}}
   location.reload();
  }catch(error){show(form,error.message||'Não foi possível confirmar o salvamento. Verifique a conexão e confira a lista antes de reenviar.');}
  finally{delete form.dataset.modalBusy;buttons.forEach(b=>b.disabled=false);}
 });
})();
