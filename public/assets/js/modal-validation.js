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
  const form=e.target;if(e.defaultPrevented||!form.matches('.modal form')||form.method.toLowerCase()!=='post'||form.matches('[data-confirm-delete]')||form.dataset.modalBusy)return;
  e.preventDefault();const data=new FormData(form);if(e.submitter?.name)data.set(e.submitter.name,e.submitter.value);
  form.dataset.modalBusy='1';const buttons=[...form.querySelectorAll('[type="submit"],button:not([type])')];buttons.forEach(b=>b.disabled=true);form.querySelector('[data-modal-error]')?.remove();
  try{const response=await fetch(form.action||location.href,{method:'POST',body:data,headers:{'X-Modal-Request':'1'}});
   if((response.headers.get('content-type')||'').includes('application/json')){const result=await response.json();if(!response.ok||result.ok===false){show(form,result.message||'Confira os campos informados.');return;}}
   else{const html=await response.text();const page=new DOMParser().parseFromString(html,'text/html');if(page.querySelector('body.login-page')){show(form,'Sua sessão expirou. Entre novamente em outra aba e tente salvar. Seus dados continuam neste formulário.');return;}const error=page.querySelector('.alert.error');if(error){show(form,error.textContent.trim());return;}if(!response.ok){show(form,'Não foi possível salvar. Confira sua sessão e tente novamente.');return;}}
   location.reload();
  }catch{show(form,'Não foi possível confirmar o salvamento. Verifique a conexão e confira a lista antes de reenviar.');}
  finally{delete form.dataset.modalBusy;buttons.forEach(b=>b.disabled=false);}
 });
})();
