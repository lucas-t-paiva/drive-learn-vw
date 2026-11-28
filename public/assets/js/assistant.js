(()=>{
 const panel=document.querySelector('[data-assistant-panel]');if(!panel)return;
 const backdrop=document.querySelector('.assistant-backdrop'),form=panel.querySelector('[data-assistant-form]'),messages=panel.querySelector('[data-assistant-messages]'),status=panel.querySelector('[data-assistant-status]'),mic=panel.querySelector('[data-assistant-mic]'),textarea=form.querySelector('textarea'),speak=form.querySelector('[data-assistant-speak]'),fileInput=form.querySelector('[data-assistant-files]'),fileLabel=form.querySelector('[data-assistant-file-label]');
 let recorder=null,recognition=null,chunks=[],startedAt=0,limitTimer=null,conversationClosed=false,audioGeneration=0;
 const greeting=[...messages.children].map(item=>item.cloneNode(true)),initialStatus=status.textContent;
 const composerControls=[textarea,mic,fileInput,form.querySelector('[type="submit"]')].filter(Boolean);
 let availableStatus=initialStatus;
 const conversationKey=`drive-learn-assistant-v3-${panel.dataset.userId||'0'}`;
 const persistConversation=()=>{if(conversationClosed)return;try{sessionStorage.setItem(conversationKey,JSON.stringify({html:messages.innerHTML,savedAt:Date.now()}))}catch{}};
 const clearConversation=()=>{try{sessionStorage.removeItem(conversationKey)}catch{}};
 try{const saved=JSON.parse(sessionStorage.getItem(conversationKey)||'null');if(saved?.html&&Date.now()-(Number(saved.savedAt)||0)<86400000)messages.innerHTML=saved.html;else if(saved)clearConversation()}catch{clearConversation()}
 new MutationObserver(persistConversation).observe(messages,{childList:true,subtree:true});
 const focusComposer=()=>{const target=conversationClosed?messages.querySelector('[data-assistant-action="new_conversation"]'):textarea;target?.focus()};
 const open=()=>{panel.classList.add('open');panel.setAttribute('aria-hidden','false');backdrop.hidden=false;document.body.style.overflow='hidden';setTimeout(focusComposer,220)};
 const close=()=>{panel.classList.remove('open');panel.setAttribute('aria-hidden','true');backdrop.hidden=true;document.body.style.overflow='';window.speechSynthesis?.cancel()};
 document.querySelectorAll('[data-assistant-open]').forEach(button=>button.addEventListener('click',open));document.querySelectorAll('[data-assistant-close]').forEach(button=>button.addEventListener('click',close));
 const esc=value=>String(value).replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
 const actionUrl=action=>{const url=new URL(location.href);url.search='';url.searchParams.set('route',action.route||'catalogo-tecnico');Object.entries(action.query||{}).forEach(([key,value])=>{if(value)url.searchParams.set(key,value)});if(action.compare?.length){url.searchParams.set('comparar',action.compare.join(','));url.searchParams.set('abrir_comparacao','1')}return url.toString()};
 const optionsHtml=options=>(options||[]).length?`<div class="assistant-options">${options.map(option=>`<button type="button" data-assistant-action="${esc(option.action)}"><i class="bi ${esc(option.icon||'bi-chevron-right')}"></i> ${esc(option.label)}</button>`).join('')}</div>`:'';
 const selectorHtml=selector=>{
   if(!selector)return'';
   const kind=selector.kind||'single',label=esc(selector.label||'Selecione uma opção');
   const selected=new Set((selector.selected||[]).map(String));
   const confirm=`<button type="button" data-assistant-selector-submit data-action="${esc(selector.action)}"><i class="bi bi-check2"></i> Confirmar ${kind==='power'?'potência':'seleção'}</button>`;
   if(kind==='power')return `<div class="assistant-vehicle-selector" data-assistant-selector data-kind="power"><label>${label}<input type="text" inputmode="decimal" maxlength="7" data-assistant-power aria-label="Valor da potência" placeholder="Ex.: 540" value="${esc(selector.value??'')}"></label><div class="assistant-power-units" role="group" aria-label="Unidade da potência"><label><input type="radio" name="power_${messages.children.length}" value="cv" ${selector.unit==='hp'?'':'checked'}> cv</label><label><input type="radio" name="power_${messages.children.length}" value="hp" ${selector.unit==='hp'?'checked':''}> hp</label></div>${confirm}</div>`;
   if(!selector.options?.length)return'';
   const search=`<div class="assistant-selector-search"><i class="bi bi-search"></i><input type="search" data-assistant-selector-search aria-label="Pesquisar opções" placeholder="${esc(selector.placeholder||'Pesquisar...')}" autocomplete="off"></div>`;
   const choices=kind==='multi'
     ? `<div class="assistant-brand-choices" role="group" aria-label="${label}">${selector.options.map(option=>`<label data-assistant-choice><input type="checkbox" value="${esc(option.value)}" ${selected.has(String(option.value))?'checked':''}><span>${esc(option.label)}</span></label>`).join('')}<span class="assistant-choice-empty" data-assistant-choice-empty hidden>Nenhuma marca encontrada.</span></div>`
     : `<select data-assistant-selector-select aria-label="${label}"><option value="">${esc(selector.empty_label||'Selecione')}</option>${selector.options.map(option=>`<option value="${esc(option.value)}" ${selected.has(String(option.value))?'selected':''}>${esc(option.label)}</option>`).join('')}</select>`;
   const heading=kind==='multi'?`<div class="assistant-selector-meta"><span class="assistant-selector-title">${label}</span><span class="assistant-selection-count" data-assistant-choice-count>${selected.size} de 5 selecionadas</span></div>`:`<label>${label}</label>`;
   return `<div class="assistant-vehicle-selector" data-assistant-selector data-kind="${kind==='multi'?'multi':'single'}">${heading}${search}${choices}${confirm}<small><i class="bi bi-mic"></i> ${esc(selector.hint||'Se preferir, diga ou digite o nome no campo de mensagem.')}</small></div>`;
 };
 const addMessage=(text,type='bot',sources=null,cached=false,action=null,options=[],askClose=false,selector=null)=>{const item=document.createElement('article');item.className=`assistant-message ${type}`;const icon=type==='user'?'bi-person':'bi-stars';let extras='';if(sources){const entries=[...(sources.videos||[]).map(source=>`<a href="index.php?route=biblioteca" title="Abrir treinamentos"><i class="bi bi-play-circle"></i> ${esc(source.titulo)}</a>`),...(sources.modelos||[]).map(source=>`<a href="index.php?route=catalogo-tecnico"><i class="bi bi-truck-front"></i> ${esc(source.nome)}</a>`),...(sources.analises||[]).map(source=>`<span><i class="bi bi-bar-chart"></i> ${esc(source.titulo)}</span>`)];if(entries.length)extras=`<div class="assistant-sources">${entries.join('')}</div>`}if(action){const catalog=action.type==='technical_catalog',report=action.type==='service_report';const title=report?'Acompanhar no Service Desk':catalog?'Abrir no Catálogo Técnico':'Abrir Minha Frota';const iconName=report?'bi-headset':catalog?'bi-columns-gap':'bi-truck';extras+=`<a class="assistant-action" href="${esc(actionUrl(action))}"><i class="bi ${iconName}"></i><span><strong>${title}</strong><small>${esc(action.label||'Visualizar dados consultados')}</small></span><i class="bi bi-arrow-right"></i></a>`}if(cached)extras+='<small class="assistant-cache"><i class="bi bi-database-check"></i>&nbsp; Resposta reutilizada da base aprovada</small>';extras+=selectorHtml(selector);extras+=optionsHtml(options);if(askClose)extras+='<div class="assistant-close-question"><strong>Podemos encerrar por aqui?</strong><div class="assistant-options"><button type="button" data-assistant-action="close_yes"><i class="bi bi-check2"></i> Sim</button><button type="button" data-assistant-action="close_no"><i class="bi bi-arrow-return-left"></i> Não, quero continuar</button></div></div>';item.innerHTML=`<span><i class="bi ${icon}"></i></span><div>${esc(text).replace(/\n/g,'<br>')}${extras}</div>`;messages.appendChild(item);messages.scrollTop=messages.scrollHeight};
 const read=text=>{if(!speak.checked||!('speechSynthesis'in window))return;speechSynthesis.cancel();const utterance=new SpeechSynthesisUtterance(text);utterance.lang='pt-BR';utterance.rate=.97;speechSynthesis.speak(utterance)};
 const clearComposer=()=>{textarea.value='';if(fileInput){fileInput.value='';fileLabel.textContent='Anexar evidência'}};
 const startConversation=()=>{
   if(!conversationClosed||form.classList.contains('busy'))return;
   window.speechSynthesis?.cancel();clearComposer();clearConversation();conversationClosed=false;
   composerControls.forEach(control=>control.disabled=false);
   messages.replaceChildren(...greeting.map(item=>item.cloneNode(true)));messages.scrollTop=0;
   status.textContent=availableStatus;messages.querySelector('[data-assistant-action]')?.focus();persistConversation();
 };
 const send=async(blob=null,duration=0,browserVoice=false,assistantAction='',actionLabel='')=>{
   if(conversationClosed||form.classList.contains('busy'))return;
   const question=assistantAction?actionLabel:textarea.value.trim(),hasFiles=(fileInput?.files?.length||0)>0;
   if(!assistantAction&&!blob&&!hasFiles&&question.length<4){textarea.focus();return}
   const previousOptions=[...messages.querySelectorAll('[data-assistant-selector] :is(input,select,button):enabled,[data-assistant-action]:enabled')];
   previousOptions.forEach(item=>item.disabled=true);
   form.classList.add('busy');
   status.textContent=blob?'Enviando e transcrevendo o áudio...':hasFiles?'Enviando relato e evidências...':assistantAction?'Organizando o atendimento...':'Consultando treinamentos e dados técnicos...';
   if(question)addMessage(question,'user');else if(blob)addMessage('Pergunta enviada por voz','user');else if(hasFiles)addMessage('Evidência anexada ao relato','user');
   const body=new FormData(form);
   if(assistantAction){body.set('assistant_action',assistantAction);body.set('pergunta',question||assistantAction)}
   if(browserVoice){body.append('entrada','voz');body.append('transcricao_local','1');body.append('audio_segundos',String(Math.min(60,Math.max(1,duration))))}
   if(blob){body.delete('pergunta');body.append('audio',blob,'pergunta.webm');body.append('audio_segundos',String(Math.min(60,Math.max(1,duration))))}
   try{
     const response=await fetch(panel.dataset.endpoint,{method:'POST',body,headers:{'X-Requested-With':'XMLHttpRequest'}}),data=await response.json();
     if(!response.ok||!data.ok)throw new Error(data.message||'Não foi possível consultar o assistente.');
     const options=data.closed?[{action:'new_conversation',label:'Iniciar nova conversa',icon:'bi-chat-dots'}]:data.options||[];
     if(Number.isInteger(data.remaining))availableStatus=`${data.remaining} consulta(s) disponíveis hoje${data.local?' · modo local':''}`;
     if(data.closed){
       conversationClosed=true;audioGeneration++;try{stopRecording()}catch{}resetMic();
       composerControls.forEach(control=>control.disabled=true);
     }
     addMessage(data.answer,'bot',data.sources,data.cached,data.action,options,!data.closed&&Boolean(data.ask_close),data.closed?null:data.selector||null);
     read(data.answer);clearComposer();
     status.textContent=data.closed?'Atendimento encerrado.':availableStatus+(data.cached?' · resposta recuperada do histórico':'');
     if(data.closed)clearConversation();else persistConversation();
   }catch(error){
     previousOptions.forEach(item=>item.disabled=false);
     addMessage(error.message||'O assistente está indisponível no momento.','error');status.textContent='Você pode tentar novamente ou procurar a assistência técnica.';
   }finally{form.classList.remove('busy');if(panel.classList.contains('open'))focusComposer()}
 };
 fileInput?.addEventListener('change',()=>{const count=fileInput.files.length;fileLabel.textContent=count?`${count} anexo${count===1?'':'s'} selecionado${count===1?'':'s'}`:'Anexar evidência'});
 form.addEventListener('submit',event=>{event.preventDefault();send()});textarea.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();form.requestSubmit()}});
 const normalizeChoice=value=>value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
 panel.addEventListener('input',event=>{
   const search=event.target.closest('[data-assistant-selector-search]');if(!search)return;
   const wrapper=search.closest('[data-assistant-selector]'),term=normalizeChoice(search.value),select=wrapper.querySelector('[data-assistant-selector-select]');
   if(select){[...select.options].forEach((option,index)=>{option.hidden=index>0&&!normalizeChoice(option.textContent).includes(term)});if(select.selectedOptions[0]?.hidden)select.value=''}
   else{
     let visible=0;
     wrapper.querySelectorAll('[data-assistant-choice]').forEach(choice=>{choice.hidden=!normalizeChoice(choice.textContent).includes(term);if(!choice.hidden)visible++});
     const empty=wrapper.querySelector('[data-assistant-choice-empty]');if(empty)empty.hidden=visible>0;
   }
 });
 panel.addEventListener('change',event=>{
   const input=event.target.closest('[data-assistant-choice] input[type="checkbox"]');if(!input)return;
   const wrapper=input.closest('[data-assistant-selector]');
   let count=wrapper.querySelectorAll('[data-assistant-choice] input:checked').length;
   if(count>5){input.checked=false;count--;status.textContent='Selecione até cinco marcas para comparar.'}
   input.toggleAttribute('checked',input.checked);
   const label=wrapper.querySelector('[data-assistant-choice-count]');if(label)label.textContent=`${count} de 5 selecionadas`;
 });
 panel.addEventListener('click',event=>{
   if(form.classList.contains('busy'))return;
   const button=event.target.closest('[data-assistant-action]');
   if(button?.dataset.assistantAction==='new_conversation'){startConversation();return}
   if(conversationClosed)return;
   const selectorButton=event.target.closest('[data-assistant-selector-submit]');
   if(selectorButton){
     const wrapper=selectorButton.closest('[data-assistant-selector]');
     if(wrapper.dataset.kind==='multi'){
       const chosen=[...wrapper.querySelectorAll('[data-assistant-choice] input:checked')];
       if(!chosen.length||chosen.length>5){status.textContent='Selecione de uma a cinco marcas ou escolha “Qualquer marca”.';return}
       send(null,0,false,`${selectorButton.dataset.action}:${chosen.map(input=>input.value).join(',')}`,chosen.map(input=>input.closest('label').textContent.trim()).join(', '));return;
     }
     if(wrapper.dataset.kind==='power'){
       const input=wrapper.querySelector('[data-assistant-power]'),value=input.value.trim(),unit=wrapper.querySelector('input[type="radio"]:checked')?.value||'cv';
       if(!/^[1-9]\d{1,3}(?:[.,]\d{1,2})?$/.test(value)){input.focus();status.textContent='Informe a potência, por exemplo 540, ou escolha “Qualquer potência”.';return}
       send(null,0,false,`${selectorButton.dataset.action}:${value}${unit}`,`${value} ${unit}`);return;
     }
     const select=wrapper.querySelector('[data-assistant-selector-select]'),value=select?.value||'';
     if(!value){select?.focus();status.textContent='Selecione uma opção da lista ou informe por texto/voz.';return}
     send(null,0,false,`${selectorButton.dataset.action}:${value}`,select.selectedOptions[0]?.textContent.trim()||'');return;
   }
   if(button)send(null,0,false,button.dataset.assistantAction||'',button.textContent.trim());
 });
 const resetMic=()=>{clearTimeout(limitTimer);mic.classList.remove('recording');mic.innerHTML='<i class="bi bi-mic"></i><span>Falar</span>'};
 const stopRecording=()=>{if(recognition){recognition.stop();return}if(recorder?.state==='recording')recorder.stop()};
 mic.addEventListener('click',async()=>{
   if(conversationClosed||form.classList.contains('busy'))return;
   if(recognition||recorder?.state==='recording'){stopRecording();return}
   const generation=audioGeneration;
   const SpeechRecognition=window.SpeechRecognition||window.webkitSpeechRecognition;
   if(SpeechRecognition){
     recognition=new SpeechRecognition();recognition.lang='pt-BR';recognition.continuous=true;recognition.interimResults=true;let finalText='';startedAt=Date.now();textarea.value='';
     recognition.onresult=event=>{if(generation!==audioGeneration)return;let interim='';for(let i=event.resultIndex;i<event.results.length;i++){const text=event.results[i][0].transcript;if(event.results[i].isFinal)finalText+=`${text} `;else interim+=text}textarea.value=(finalText+interim).trim()};
     recognition.onerror=event=>{if(generation===audioGeneration&&event.error!=='no-speech')addMessage('Não foi possível reconhecer a fala. Você pode digitar a pergunta ou tentar novamente.','error')};
     recognition.onend=()=>{const seconds=Math.ceil((Date.now()-startedAt)/1000);recognition=null;resetMic();if(generation!==audioGeneration)return;if(textarea.value.trim().length>=4)send(null,seconds,true);else status.textContent='Não consegui compreender a fala. Tente novamente.'};
     recognition.start();mic.classList.add('recording');mic.innerHTML='<i class="bi bi-stop-fill"></i><span>Parar</span>';status.textContent='Ouvindo... a fala será convertida em texto pelo navegador.';limitTimer=setTimeout(stopRecording,60000);return;
   }
   if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){addMessage('Este navegador não oferece reconhecimento ou gravação de áudio. Digite sua pergunta.','error');return}
   try{const stream=await navigator.mediaDevices.getUserMedia({audio:true});if(generation!==audioGeneration||form.classList.contains('busy')){stream.getTracks().forEach(track=>track.stop());return}chunks=[];startedAt=Date.now();recorder=new MediaRecorder(stream);recorder.addEventListener('dataavailable',event=>{if(generation===audioGeneration&&event.data.size)chunks.push(event.data)});recorder.addEventListener('stop',()=>{resetMic();stream.getTracks().forEach(track=>track.stop());const seconds=Math.ceil((Date.now()-startedAt)/1000);if(generation===audioGeneration&&chunks.length)send(new Blob(chunks,{type:recorder.mimeType||'audio/webm'}),seconds)});recorder.start();mic.classList.add('recording');mic.innerHTML='<i class="bi bi-stop-fill"></i><span>Parar</span>';status.textContent='Gravando... fale por até 1 minuto.';limitTimer=setTimeout(stopRecording,60000)}catch{if(generation===audioGeneration)addMessage('Não foi possível acessar o microfone. Verifique a permissão do navegador.','error')}
 });
})();
