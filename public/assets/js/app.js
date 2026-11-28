;(async()=>{
await (window.driveLearnTablesReady||Promise.resolve());
const sidebar=document.querySelector('#sidebar'),sidebarBackdrop=document.querySelector('.sidebar-backdrop'),menuButton=document.querySelector('.hamburger');
const isMobileMenu=()=>window.matchMedia('(max-width: 800px)').matches;
const savedSidebarState=()=>{try{return localStorage.getItem('driveLearnSidebarCollapsed')==='1'}catch{return false}};
const setDesktopSidebar=collapsed=>{
 document.body.classList.toggle('sidebar-collapsed',collapsed);
 menuButton?.setAttribute('aria-expanded',collapsed?'false':'true');
 try{localStorage.setItem('driveLearnSidebarCollapsed',collapsed?'1':'0')}catch{}
};
const syncSidebarToViewport=()=>{
 sidebar?.classList.remove('open');sidebarBackdrop?.classList.remove('open');
 document.body.classList.toggle('sidebar-collapsed',!isMobileMenu()&&savedSidebarState());
 menuButton?.setAttribute('aria-expanded','false');
};
syncSidebarToViewport();
document.querySelectorAll('[data-menu]').forEach(element=>element.addEventListener('click',()=>{
 if(isMobileMenu()){
  const open=!sidebar?.classList.contains('open');
  sidebar?.classList.toggle('open',open);sidebarBackdrop?.classList.toggle('open',open);
  menuButton?.setAttribute('aria-expanded',open?'true':'false');
  return;
 }
 setDesktopSidebar(!document.body.classList.contains('sidebar-collapsed'));
}));
window.addEventListener('resize',syncSidebarToViewport);

const sidebarNav=document.querySelector('.sidebar .nav');
if(sidebarNav){
 const labels=Array.from(sidebarNav.children).filter(element=>element.classList.contains('nav-label'));
 const groupKey=value=>(value||'grupo').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
 labels.forEach(label=>{
  const items=[];let cursor=label.nextElementSibling;
  while(cursor&&!cursor.classList.contains('nav-label')){const next=cursor.nextElementSibling;items.push(cursor);cursor=next}
  if(!items.length)return;
  const key=groupKey(label.textContent),group=document.createElement('section'),button=document.createElement('button'),content=document.createElement('div');
  group.className='nav-group';group.dataset.navGroup=key;
  button.type='button';button.className='nav-group-toggle';button.innerHTML=`<span>${label.textContent.trim()}</span><i class="bi bi-chevron-down" aria-hidden="true"></i>`;
  button.setAttribute('aria-controls',`nav-group-${key}`);
  content.className='nav-group-items';content.id=`nav-group-${key}`;
  label.before(group);label.remove();items.forEach(item=>content.append(item));group.append(button,content);
  let collapsed=false;
  try{collapsed=localStorage.getItem(`driveLearnNavGroup:${key}`)==='1'}catch{}
  if(content.querySelector('a.active'))collapsed=false;
  const apply=value=>{
   group.classList.toggle('collapsed',value);button.setAttribute('aria-expanded',value?'false':'true');
   try{localStorage.setItem(`driveLearnNavGroup:${key}`,value?'1':'0')}catch{}
  };
  apply(collapsed);button.addEventListener('click',()=>apply(!group.classList.contains('collapsed')));
 });
}
document.querySelector('[data-user-menu]')?.addEventListener('click',()=>document.querySelector('.user-dropdown')?.classList.toggle('open'));
document.querySelectorAll('[data-toggle-password]').forEach(button=>button.addEventListener('click',e=>{const i=e.currentTarget.parentElement.querySelector('input');const icon=e.currentTarget.querySelector('i');i.type=i.type==='password'?'text':'password';icon?.classList.toggle('bi-eye');icon?.classList.toggle('bi-eye-slash')}));
document.querySelectorAll('[data-code-countdown]').forEach(counter=>{let remaining=Math.max(0,Number(counter.dataset.seconds)||120);const container=counter.closest('.code-expiration');const render=()=>{counter.textContent=`${String(Math.floor(remaining/60)).padStart(2,'0')}:${String(remaining%60).padStart(2,'0')}`;if(remaining<=0){container?.classList.add('expired');container?.querySelector('span')&&(container.querySelector('span').textContent='Código expirado');clearInterval(timer)}remaining--};const timer=setInterval(render,1000);render()});
const closeSearchableDropdowns=except=>document.querySelectorAll('.searchable-select.open').forEach(wrapper=>{if(wrapper!==except)wrapper.classList.remove('open')});
const openModal=id=>{const m=document.querySelector(id);if(m){closeSearchableDropdowns();m.classList.add('open');m.setAttribute('aria-hidden','false');document.body.style.overflow='hidden'}};
const closeModal=m=>{closeSearchableDropdowns();m.classList.remove('open');m.setAttribute('aria-hidden','true');document.body.style.overflow=''};
window.openModal=openModal;window.closeModal=closeModal;
document.querySelectorAll('[data-open-form]').forEach(b=>b.addEventListener('click',()=>openModal('#form-modal')));
document.querySelectorAll('[data-video-title]').forEach(b=>b.addEventListener('click',()=>{document.querySelector('#modal-video-title').textContent=b.dataset.videoTitle;openModal('#video-modal')}));
document.querySelectorAll('[data-modal-close]').forEach(b=>b.addEventListener('click',()=>closeModal(b.closest('.modal'))));
document.querySelectorAll('.modal').forEach(m=>m.addEventListener('click',e=>{if(e.target===m)closeModal(m)}));
const globalConfirmModal=document.querySelector('#global-confirm-modal');
if(globalConfirmModal){
 const title=globalConfirmModal.querySelector('[data-global-confirm-title]'),message=globalConfirmModal.querySelector('[data-global-confirm-message]'),confirmButton=globalConfirmModal.querySelector('[data-global-confirm-submit]'),confirmLabel=confirmButton.querySelector('span');
 const approvedForms=new WeakSet();let pendingForm=null,pendingSubmitter=null;
 const destructiveAction=/^(delete(?:_|$)|remove(?:_|$)|unlink(?:_|$)|destroy(?:_|$)|deactivate(?:_|$)|archive(?:_|$))/i;
 const closeConfirmation=()=>{closeModal(globalConfirmModal);pendingForm=null;pendingSubmitter=null};
 const confirmationCopy=(action,label)=>{
  if(/^unlink/i.test(action))return ['Desvincular registro?',`${label||'Este vínculo'} será removido. Os históricos existentes serão preservados.`,'Desvincular','bi-link-45deg'];
  if(/^remove/i.test(action))return ['Remover registro?',`${label||'Este registro'} será removido. Confirme para continuar.`,'Remover','bi-trash'];
  if(/^archive|^deactivate/i.test(action))return ['Desativar registro?',`${label||'Este registro'} deixará de ficar disponível, mas seu histórico será preservado.`,'Desativar','bi-archive'];
  return ['Excluir registro?',`${label||'Este registro'} será excluído. Confirme somente se deseja realmente continuar.`,'Excluir','bi-trash'];
 };
 document.addEventListener('submit',event=>{
  const form=event.target;if(!(form instanceof HTMLFormElement)||form.closest('.confirm-dialog'))return;
  if(approvedForms.has(form)){approvedForms.delete(form);return}
  const submitter=event.submitter,action=String((submitter?.name==='action'?submitter.value:form.querySelector('[name="action"]')?.value)||'');
  if(!destructiveAction.test(action))return;
  event.preventDefault();event.stopImmediatePropagation();pendingForm=form;pendingSubmitter=submitter;
  const accessibleLabel=submitter?.getAttribute('aria-label')||submitter?.getAttribute('title')||submitter?.textContent?.trim()||'';
  const [heading,copy,buttonText,icon]=confirmationCopy(action,accessibleLabel);
  title.textContent=heading;message.textContent=copy;confirmLabel.textContent=buttonText;confirmButton.querySelector('i').className=`bi ${icon}`;openModal('#global-confirm-modal');
 },true);
 globalConfirmModal.querySelectorAll('[data-global-confirm-close]').forEach(button=>button.addEventListener('click',closeConfirmation));
 confirmButton.addEventListener('click',()=>{
  if(!pendingForm)return;
  const form=pendingForm,submitter=pendingSubmitter;approvedForms.add(form);closeModal(globalConfirmModal);pendingForm=null;pendingSubmitter=null;
  if(submitter&&submitter.form===form)form.requestSubmit(submitter);else form.requestSubmit();
 });
}
document.querySelector('[data-table-search]')?.addEventListener('input',e=>{if(document.querySelector('[data-status-filter]'))return applyFamilyFilters();const q=e.target.value.toLowerCase();document.querySelectorAll('[data-search-row]').forEach(r=>r.style.display=r.textContent.toLowerCase().includes(q)?'':'none')});
document.querySelectorAll('[data-demo-form]').forEach(f=>f.addEventListener('submit',e=>{e.preventDefault();const t=document.querySelector('#toast');t.textContent='Cadastro salvo com sucesso no modo demonstração.';t.classList.add('show');closeModal(f.closest('.modal'));setTimeout(()=>t.classList.remove('show'),3000)}));
document.querySelectorAll('.stars button').forEach((b,i,all)=>b.addEventListener('click',()=>{all.forEach((x,j)=>x.style.opacity=j<=i?'1':'.25')}));

const familyModal=document.querySelector('#family-modal');
const familyForm=document.querySelector('[data-family-form]');
const resetFamilyForm=()=>{if(!familyForm)return;familyForm.reset();familyForm.querySelector('[name="action"]').value='create';familyForm.querySelector('[name="id"]').value='';familyForm.querySelector('[name="tipo_veiculo"]').value='caminhao';familyForm.querySelector('[name="ativo"]').checked=true;familyForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-family-modal-title]').textContent='Nova família';document.querySelector('[data-image-preview]').innerHTML='<i class="bi bi-image"></i>'};
document.querySelector('[data-family-create]')?.addEventListener('click',()=>{resetFamilyForm();openModal('#family-modal')});
document.querySelectorAll('[data-family-edit]').forEach(button=>button.addEventListener('click',()=>{resetFamilyForm();familyForm.querySelector('[name="action"]').value='update';familyForm.querySelector('[name="id"]').value=button.dataset.id;familyForm.querySelector('[name="marca_id"]').value=button.dataset.brand||'';familyForm.querySelector('[name="tipo_veiculo"]').value=button.dataset.type||'caminhao';familyForm.querySelector('[name="nome"]').value=button.dataset.name;familyForm.querySelector('[name="descricao"]').value=button.dataset.description;familyForm.querySelector('[name="ativo"]').checked=button.dataset.active==='1';familyForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-family-modal-title]').textContent='Editar família';if(button.dataset.image)document.querySelector('[data-image-preview]').innerHTML=`<img src="${button.dataset.image}" alt="Pré-visualização">`;openModal('#family-modal')}));
document.querySelectorAll('[data-family-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-family-id]').value=button.dataset.id;document.querySelector('[data-delete-family-name]').textContent=button.dataset.name;openModal('#delete-family-modal')}));
document.querySelector('[data-image-input]')?.addEventListener('change',event=>{const file=event.target.files[0];if(!file)return;const preview=document.querySelector('[data-image-preview]');const reader=new FileReader();reader.onload=()=>preview.innerHTML=`<img src="${reader.result}" alt="Pré-visualização">`;reader.readAsDataURL(file)});
const applyFamilyFilters=()=>{const q=(document.querySelector('[data-table-search]')?.value||'').toLowerCase();const status=document.querySelector('[data-status-filter]')?.value||'';document.querySelectorAll('[data-search-row]').forEach(row=>row.style.display=row.textContent.toLowerCase().includes(q)&&(!status||row.dataset.status===status)?'':'none')};
document.querySelector('[data-status-filter]')?.addEventListener('change',applyFamilyFilters);

const modelForm=document.querySelector('[data-model-form]');
const modelFields={family:'familia_id',name:'nome',description:'descricao',engine:'motor',power:'potencia',torque:'torque',transmission:'transmissao',pbt:'pbt',pbtc:'pbtc',reduction:'relacao_reducao',wheelbase:'entre_eixos',vehicleType:'tipo_veiculo',energy:'energia',configuration:'configuracao',bodyType:'tipo_carroceria',emissions:'emissoes',battery:'bateria',range:'autonomia',passengerCapacity:'capacidade_passageiros',length:'comprimento',charging:'carregamento',market:'mercado'};
const resetModelForm=()=>{if(!modelForm)return;modelForm.reset();modelForm.querySelector('[name="action"]').value='create';modelForm.querySelector('[name="id"]').value='';modelForm.querySelector('[name="ativo"]').checked=true;document.querySelector('[data-model-modal-title]').textContent='Novo modelo';document.querySelector('[data-model-image-preview]').innerHTML='<i class="bi bi-image"></i>';modelForm.querySelector('[data-ficha-current]').textContent='Nenhum arquivo selecionado';modelForm.querySelector('[data-diretriz-current]').textContent='Nenhum arquivo selecionado'};
document.querySelector('[data-model-create]')?.addEventListener('click',()=>{resetModelForm();openModal('#model-modal')});
document.querySelector('[data-model-import-open]')?.addEventListener('click',()=>openModal('#model-import-modal'));
document.querySelectorAll('[data-model-edit]').forEach(button=>button.addEventListener('click',()=>{resetModelForm();modelForm.querySelector('[name="action"]').value='update';modelForm.querySelector('[name="id"]').value=button.dataset.id;Object.entries(modelFields).forEach(([dataKey,inputName])=>modelForm.querySelector(`[name="${inputName}"]`).value=button.dataset[dataKey]||'');modelForm.querySelector('[name="ficha_url"]').value=button.dataset.fichaUrl||'';modelForm.querySelector('[name="diretriz_url"]').value=button.dataset.diretrizUrl||'';modelForm.querySelector('[data-ficha-current]').textContent=button.dataset.fichaName?`Arquivo atual: ${button.dataset.fichaName}`:'Nenhum PDF local';modelForm.querySelector('[data-diretriz-current]').textContent=button.dataset.diretrizName?`Arquivo atual: ${button.dataset.diretrizName}`:'Nenhum PDF local';modelForm.querySelector('[name="ativo"]').checked=button.dataset.active==='1';document.querySelector('[data-model-modal-title]').textContent='Editar modelo';if(button.dataset.image)document.querySelector('[data-model-image-preview]').innerHTML=`<img src="${button.dataset.image}" alt="Pré-visualização">`;openModal('#model-modal')}));
document.querySelectorAll('[data-model-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-model-id]').value=button.dataset.id;document.querySelector('[data-delete-model-name]').textContent=button.dataset.name;openModal('#delete-model-modal')}));
document.querySelector('[data-model-image-input]')?.addEventListener('change',event=>{const file=event.target.files[0];if(!file)return;const reader=new FileReader();reader.onload=()=>document.querySelector('[data-model-image-preview]').innerHTML=`<img src="${reader.result}" alt="Pré-visualização">`;reader.readAsDataURL(file)});

const modelSelections=Array.from(document.querySelectorAll('[data-model-select]'));
if(modelSelections.length){
 const selectAll=document.querySelector('[data-model-select-all]'),selectionBar=document.querySelector('[data-model-selection-bar]'),countLabel=document.querySelector('[data-model-selected-count]'),bulkOpen=document.querySelector('[data-model-bulk-open]'),bulkForm=document.querySelector('[data-model-bulk-form]'),operation=bulkForm?.querySelector('[data-model-bulk-operation]');
 const selectedModels=()=>modelSelections.filter(input=>input.checked);
 const refreshModelSelection=()=>{const selected=selectedModels(),count=selected.length;countLabel.textContent=String(count);selectionBar.hidden=count===0;if(bulkOpen)bulkOpen.disabled=count===0;if(selectAll){selectAll.checked=count===modelSelections.length;selectAll.indeterminate=count>0&&count<modelSelections.length}};
 modelSelections.forEach(input=>input.addEventListener('change',refreshModelSelection));
 selectAll?.addEventListener('change',()=>{modelSelections.forEach(input=>input.checked=selectAll.checked);refreshModelSelection()});
 document.querySelector('[data-model-clear-selection]')?.addEventListener('click',()=>{modelSelections.forEach(input=>input.checked=false);refreshModelSelection()});
 const showBulkPanel=value=>bulkForm?.querySelectorAll('[data-bulk-panel]').forEach(panel=>panel.hidden=panel.dataset.bulkPanel!==value);
 operation?.addEventListener('change',()=>showBulkPanel(operation.value));
 bulkOpen?.addEventListener('click',()=>{const selected=selectedModels();if(!selected.length)return;bulkForm.reset();showBulkPanel('');const idBox=bulkForm.querySelector('[data-model-bulk-ids]'),images=bulkForm.querySelector('[data-model-bulk-images]');idBox.innerHTML='';images.innerHTML='';selected.forEach(input=>{const hidden=document.createElement('input');hidden.type='hidden';hidden.name='model_ids[]';hidden.value=input.value;idBox.append(hidden);const row=document.createElement('label');row.className='bulk-image-row';let media;if(input.dataset.image){media=document.createElement('img');media.src=input.dataset.image;media.alt=''}else{media=document.createElement('span');media.innerHTML='<i class="bi bi-truck-front"></i>'}const name=document.createElement('strong');name.textContent=input.dataset.name;const file=document.createElement('input');file.type='file';file.name=`imagens[${input.value}]`;file.accept='image/jpeg,image/png,image/webp';const help=document.createElement('small');help.textContent='JPG, PNG ou WEBP · até 5 MB';row.append(media,name,file,help);images.append(row)});bulkForm.querySelector('[data-model-bulk-total]').textContent=String(selected.length);bulkForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());openModal('#bulk-model-modal')});
 refreshModelSelection();
}

const notificationButton=document.querySelector('[data-notification-toggle]'),notificationPanel=document.querySelector('[data-notification-panel]');
notificationButton?.addEventListener('click',event=>{event.stopPropagation();const open=notificationPanel.classList.toggle('open');notificationButton.setAttribute('aria-expanded',open?'true':'false')});
document.addEventListener('click',event=>{if(notificationPanel?.classList.contains('open')&&!notificationPanel.contains(event.target)&&!notificationButton?.contains(event.target)){notificationPanel.classList.remove('open');notificationButton.setAttribute('aria-expanded','false')}});

const bindContentCrud=(type,fields)=>{
 const form=document.querySelector(`[data-${type}-form]`); if(!form)return;
 const title=document.querySelector(`[data-${type}-modal-title]`),preview=document.querySelector(`[data-${type}-image-preview]`);
 const reset=()=>{form.reset();form.querySelector('[name="action"]').value='create';form.querySelector('[name="id"]').value='';form.querySelector('[name="ativo"]').checked=true;title.textContent=type==='category'?'Nova categoria':'Nova subcategoria';preview.innerHTML='<i class="bi bi-image"></i>'};
 document.querySelector(`[data-${type}-create]`)?.addEventListener('click',()=>{reset();openModal(`#${type}-modal`)});
 document.querySelectorAll(`[data-${type}-edit]`).forEach(button=>button.addEventListener('click',()=>{reset();form.querySelector('[name="action"]').value='update';form.querySelector('[name="id"]').value=button.dataset.id;Object.entries(fields).forEach(([key,name])=>form.querySelector(`[name="${name}"]`).value=button.dataset[key]||'');form.querySelector('[name="ativo"]').checked=button.dataset.active==='1';title.textContent=type==='category'?'Editar categoria':'Editar subcategoria';if(button.dataset.image)preview.innerHTML=`<img src="${button.dataset.image}" alt="Pré-visualização">`;openModal(`#${type}-modal`)}));
 document.querySelectorAll(`[data-${type}-delete]`).forEach(button=>button.addEventListener('click',()=>{document.querySelector(`[data-delete-${type}-id]`).value=button.dataset.id;document.querySelector(`[data-delete-${type}-name]`).textContent=button.dataset.name;openModal(`#delete-${type}-modal`)}));
 document.querySelector(`[data-${type}-image-input]`)?.addEventListener('change',event=>{const file=event.target.files[0];if(!file)return;const reader=new FileReader();reader.onload=()=>preview.innerHTML=`<img src="${reader.result}" alt="Pré-visualização">`;reader.readAsDataURL(file)});
};
bindContentCrud('category',{name:'nome',description:'descricao',icon:'icone',order:'ordem'});
bindContentCrud('subcategory',{category:'categoria_id',name:'nome',description:'descricao',order:'ordem'});

const reportCategoryForm=document.querySelector('[data-report-category-form]');
if(reportCategoryForm){
 const reset=()=>{reportCategoryForm.reset();reportCategoryForm.querySelector('[name="action"]').value='create';reportCategoryForm.querySelector('[name="id"]').value='';reportCategoryForm.querySelector('[name="ativo"]').checked=true;document.querySelector('[data-report-category-title]').textContent='Nova categoria';reportCategoryForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.())};
 document.querySelector('[data-report-category-create]')?.addEventListener('click',()=>{reset();openModal('#report-category-modal')});
 document.querySelectorAll('[data-report-category-edit]').forEach(button=>button.addEventListener('click',()=>{reset();const row=JSON.parse(button.dataset.row||'{}');reportCategoryForm.querySelector('[name="action"]').value='update';Object.entries(row).forEach(([name,value])=>{const field=reportCategoryForm.querySelector(`[name="${name}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!Number(value);else field.value=value??''});reportCategoryForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-report-category-title]').textContent='Editar categoria';openModal('#report-category-modal')}));
 document.querySelectorAll('[data-report-category-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-report-category-id]').value=button.dataset.id;document.querySelector('[data-delete-report-category-name]').textContent=button.dataset.name;openModal('#delete-report-category-modal')}));
}
const reportTermForm=document.querySelector('[data-report-term-form]');
if(reportTermForm){
 const reset=()=>{reportTermForm.reset();reportTermForm.querySelector('[name="action"]').value='create';reportTermForm.querySelector('[name="id"]').value='';reportTermForm.querySelector('[name="ativo"]').checked=true;document.querySelector('[data-report-term-title]').textContent='Novo termo';reportTermForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.())};
 document.querySelector('[data-report-term-create]')?.addEventListener('click',()=>{reset();openModal('#report-term-modal')});
 document.querySelectorAll('[data-report-term-edit]').forEach(button=>button.addEventListener('click',()=>{reset();const row=JSON.parse(button.dataset.row||'{}');reportTermForm.querySelector('[name="action"]').value='update';Object.entries(row).forEach(([name,value])=>{const field=reportTermForm.querySelector(`[name="${name}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!Number(value);else field.value=value??''});reportTermForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-report-term-title]').textContent='Editar termo';openModal('#report-term-modal')}));
 document.querySelectorAll('[data-report-term-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-report-term-id]').value=button.dataset.id;document.querySelector('[data-delete-report-term-name]').textContent=button.dataset.name;openModal('#delete-report-term-modal')}));
}

const priorityForm=document.querySelector('[data-priority-form]');
if(priorityForm){
 const reset=()=>{priorityForm.reset();priorityForm.querySelector('[name="action"]').value='create';priorityForm.querySelector('[name="id"]').value='';priorityForm.querySelector('[name="ordem"]').value='3';priorityForm.querySelector('[name="cor"]').value='#64748b';priorityForm.querySelector('[name="sla_primeira_interacao_minutos"]').value='240';priorityForm.querySelector('[name="sla_resolucao_minutos"]').value='1440';priorityForm.querySelector('[name="ativo"]').checked=true;document.querySelector('[data-priority-title]').textContent='Nova prioridade'};
 document.querySelector('[data-priority-create]')?.addEventListener('click',()=>{reset();openModal('#priority-modal')});
 document.querySelectorAll('[data-priority-edit]').forEach(button=>button.addEventListener('click',()=>{reset();const row=JSON.parse(button.dataset.row||'{}');priorityForm.querySelector('[name="action"]').value='update';Object.entries(row).forEach(([name,value])=>{const field=priorityForm.querySelector(`[name="${name}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!Number(value);else field.value=value??''});document.querySelector('[data-priority-title]').textContent='Editar prioridade';openModal('#priority-modal')}));
 document.querySelectorAll('[data-priority-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-priority-id]').value=button.dataset.id;document.querySelector('[data-delete-priority-name]').textContent=button.dataset.name;openModal('#delete-priority-modal')}));
}

const videoForm=document.querySelector('[data-video-form]');
if(videoForm){
 const videoCategory=videoForm.querySelector('[data-video-category]'),videoSubcategory=videoForm.querySelector('[data-video-subcategory]');
 const videoModalContent=videoForm.closest('.modal-content');
 const brandGrid=videoForm.querySelector('[data-brand-selection]'),familyGrid=videoForm.querySelector('[data-family-selection]'),modelGrid=videoForm.querySelector('[data-model-selection]');
 const filterModelsByFamily=(clearHidden=false)=>{const brands=new Set(Array.from(brandGrid.querySelectorAll('input:checked')).map(input=>input.value)),families=new Set(Array.from(familyGrid.querySelectorAll('input:checked')).map(input=>input.value));modelGrid.querySelectorAll('[data-model-label]').forEach(label=>{const hidden=!brands.has(label.dataset.brandId)||!families.has(label.dataset.familyId);label.classList.toggle('family-filtered',hidden);if(hidden&&clearHidden)label.querySelector('input').checked=false})};
 const filterFamiliesByBrand=(clearHidden=false)=>{const selected=new Set(Array.from(brandGrid.querySelectorAll('input:checked')).map(input=>input.value));familyGrid.querySelectorAll('[data-family-label]').forEach(label=>{const hidden=!selected.has(label.dataset.brandId);label.classList.toggle('brand-filtered',hidden);if(hidden&&clearHidden)label.querySelector('input').checked=false});filterModelsByFamily(clearHidden)};
 const addSelectionActions=(grid,onChange)=>{const actions=document.createElement('div');actions.className='selection-actions';actions.innerHTML='<button type="button" class="selection-action" data-select-visible><i class="bi bi-check2-all"></i> Selecionar todos os visíveis</button><button type="button" class="selection-action" data-clear-selection><i class="bi bi-x-circle"></i> Limpar seleção</button>';grid.before(actions);actions.querySelector('[data-select-visible]').addEventListener('click',()=>{grid.querySelectorAll('label:not(.selection-filtered):not(.family-filtered):not(.brand-filtered) input[type="checkbox"]').forEach(input=>input.checked=true);onChange?.()});actions.querySelector('[data-clear-selection]').addEventListener('click',()=>{grid.querySelectorAll('input[type="checkbox"]').forEach(input=>input.checked=false);onChange?.()})};
 addSelectionActions(brandGrid,()=>filterFamiliesByBrand(true));
 addSelectionActions(familyGrid,()=>filterModelsByFamily(true));
 addSelectionActions(modelGrid);
 brandGrid.addEventListener('change',()=>filterFamiliesByBrand(true));
 familyGrid.addEventListener('change',()=>filterModelsByFamily(true));
 videoForm.querySelectorAll('[data-brand-selection],[data-family-selection],[data-model-selection]').forEach(grid=>{let outerScroll=0,innerScroll=0;grid.addEventListener('pointerdown',()=>{outerScroll=videoModalContent.scrollTop;innerScroll=grid.scrollTop},{capture:true});grid.addEventListener('change',()=>{const restore=()=>{videoModalContent.scrollTop=outerScroll;grid.scrollTop=innerScroll};requestAnimationFrame(()=>{restore();requestAnimationFrame(restore)})})});
 const setVideoSource=type=>{videoForm.querySelector(`[name="tipo"][value="${type}"]`).checked=true;videoForm.querySelector('[data-upload-panel]').hidden=type!=='upload';videoForm.querySelector('[data-youtube-panel]').hidden=type!=='youtube'};
 const filterVideoSubcategories=(selected='')=>{const category=videoCategory.value;Array.from(videoSubcategory.options).forEach(option=>{if(!option.value)return;option.hidden=option.dataset.category!==category});videoSubcategory.value=selected&&videoSubcategory.querySelector(`option[value="${selected}"]:not([hidden])`)?selected:'';videoSubcategory._refreshSearchable?.()};
 const resetVideoForm=()=>{videoForm.reset();videoForm.querySelector('[name="action"]').value='create';videoForm.querySelector('[name="id"]').value='';videoForm.querySelectorAll('[data-brand-selection-search],[data-family-selection-search],[data-model-selection-search]').forEach(input=>{input.value='';input.dispatchEvent(new Event('input',{bubbles:true}))});filterFamiliesByBrand();document.querySelector('[data-video-modal-title]').textContent='Novo vídeo';document.querySelector('[data-video-thumbnail-preview]').innerHTML='<i class="bi bi-image"></i>';setVideoSource('upload');filterVideoSubcategories()};
 document.querySelector('[data-video-create]')?.addEventListener('click',()=>{resetVideoForm();openModal('#video-form-modal')});
 videoForm.querySelectorAll('[data-video-source]').forEach(input=>input.addEventListener('change',()=>setVideoSource(input.value)));
 videoCategory.addEventListener('change',()=>filterVideoSubcategories());
 document.querySelectorAll('[data-video-edit]').forEach(button=>button.addEventListener('click',()=>{resetVideoForm();videoForm.querySelector('[name="action"]').value='update';videoForm.querySelector('[name="id"]').value=button.dataset.id;videoForm.querySelector('[name="titulo"]').value=button.dataset.title||'';videoForm.querySelector('[name="descricao"]').value=button.dataset.description||'';const transcript=document.querySelector(`[data-video-transcript="${button.dataset.id}"]`);videoForm.querySelector('[name="transcricao"]').value=transcript?.content?.textContent||'';videoCategory.value=button.dataset.category||'';filterVideoSubcategories(button.dataset.subcategory||'');setVideoSource(button.dataset.type);videoForm.querySelector('[name="youtube_url"]').value=button.dataset.youtube||'';videoForm.querySelector('[name="duracao_minutos"]').value=button.dataset.duration||'';videoForm.querySelector('[name="status"]').value=button.dataset.status||'rascunho';const brands=JSON.parse(button.dataset.brands||'[]').map(String),families=JSON.parse(button.dataset.families||'[]').map(String),models=JSON.parse(button.dataset.models||'[]').map(String);videoForm.querySelectorAll('[name="marcas[]"]').forEach(input=>input.checked=brands.includes(input.value));filterFamiliesByBrand();videoForm.querySelectorAll('[name="familias[]"]').forEach(input=>input.checked=families.includes(input.value));filterModelsByFamily();videoForm.querySelectorAll('[name="modelos[]"]').forEach(input=>input.checked=models.includes(input.value));if(button.dataset.thumbnail)document.querySelector('[data-video-thumbnail-preview]').innerHTML=`<img src="${button.dataset.thumbnail}" alt="Capa do vídeo">`;document.querySelector('[data-video-modal-title]').textContent='Editar vídeo';openModal('#video-form-modal')}));
 document.querySelector('[data-video-thumbnail-input]')?.addEventListener('change',event=>{const file=event.target.files[0];if(!file)return;const reader=new FileReader();reader.onload=()=>document.querySelector('[data-video-thumbnail-preview]').innerHTML=`<img src="${reader.result}" alt="Pré-visualização">`;reader.readAsDataURL(file)});
}
document.querySelectorAll('[data-video-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-video-id]').value=button.dataset.id;document.querySelector('[data-delete-video-name]').textContent=button.dataset.name;openModal('#delete-video-modal')}));
document.querySelectorAll('[data-video-preview]').forEach(button=>button.addEventListener('click',()=>{const player=document.querySelector('[data-video-player]');document.querySelector('[data-video-preview-title]').textContent=button.dataset.title;if(button.dataset.type==='youtube'){const match=button.dataset.url.match(/(?:v=|youtu\.be\/|shorts\/|embed\/)([A-Za-z0-9_-]{11})/);player.innerHTML=match?`<iframe src="https://www.youtube-nocookie.com/embed/${match[1]}" title="${button.dataset.title}" allow="accelerometer; autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`:'<p>Link do YouTube inválido.</p>'}else player.innerHTML=`<video src="${button.dataset.url}" controls preload="metadata"></video>`;openModal('#video-preview-modal')}));
document.querySelectorAll('#video-preview-modal [data-modal-close]').forEach(button=>button.addEventListener('click',()=>document.querySelector('[data-video-player]').innerHTML=''));

const searchableTargets=[
 ['.benchmark-page select[data-searchable]','Pesquisar...'],
 ['[data-model-form] select[name="familia_id"]','Pesquisar família...'],
 ['[data-model-bulk-form] select[name="bulk_family_id"]','Pesquisar família...'],
 ['[data-family-form] select[name="marca_id"]','Pesquisar marca...'],
 ['[data-family-form] select[name="tipo_veiculo"]','Pesquisar tipo de veículo...'],
 ['[data-fleet-form] select[name="marca_id"]','Pesquisar marca...'],
 ['[data-fleet-form] select[name="tipo_veiculo"]','Pesquisar tipo de veículo...'],
 ['[data-subcategory-form] select[name="categoria_id"]','Pesquisar categoria...'],
 ['[data-report-category-form] select[name="setor_padrao_id"]','Pesquisar setor...'],
 ['[data-report-category-form] select[name="prioridade_padrao_id"]','Pesquisar prioridade...'],
 ['[data-report-term-form] select[name="categoria_id"]','Pesquisar categoria de relato...'],
 ['.sector-filters select[name="empresa"]','Pesquisar organização...'],
 ['.sector-filters select[name="status"]','Pesquisar situação...'],
 ['[data-sector-form] select[name="empresa_id"]','Pesquisar organização...'],
 ['[data-sector-member-form] select[name="usuario_id"]','Pesquisar usuário...'],
 ['.table-filters select[name="categoria"]','Pesquisar categoria...'],
 ['.settings-form select[name="empresa_id"]','Pesquisar empresa...'],
 ['[data-video-form] select[name="categoria_id"]','Pesquisar categoria...'],
 ['[data-video-form] select[name="subcategoria_id"]','Pesquisar subcategoria...'],
 ['[data-company-form] select[name="estado_id"]','Pesquisar estado...'],
 ['[data-company-form] select[name="empresa_pai_id"]','Pesquisar empresa principal...'],
 ['[data-profile-form] select[name="empresa_id"]','Pesquisar empresa...'],
 ['[data-fleet-form] select[name="cliente_empresa_id"]','Pesquisar cliente...'],
 ['[data-fleet-form] select[name="familia_id"]','Pesquisar família...'],
 ['[data-fleet-form] select[name="modelo_id"]','Pesquisar modelo...'],
 ['[data-fleet-form] select[name="norma_emissao_id"]','Pesquisar norma de emissões...'],
 ['.learning-filters select[name="categoria"]','Pesquisar categoria...'],
 ['.learning-filters select[name="marca"]','Pesquisar marca...'],
 ['.learning-filters select[name="familia"]','Pesquisar família...'],
 ['.learning-filters select[name="modelo"]','Pesquisar modelo...'],
 ['.catalog-filters select[name="marca"]','Pesquisar marca...'],
 ['.catalog-filters select[name="tipo"]','Pesquisar tipo de veículo...'],
 ['.catalog-filters select[name="familia"]','Pesquisar família...'],
 ['.catalog-filters select[name="modelo"]','Pesquisar modelo...'],
 ['.report-filters select[name="cliente"]','Pesquisar cliente...'],
 ['.report-filters select[name="categoria"]','Pesquisar categoria...'],
 ['.report-filters select[name="video"]','Pesquisar treinamento...'],
 ['.family-table-filters select[name="tipo"]','Pesquisar tipo de veículo...'],
 ['.family-table-filters select[name="marca"]','Pesquisar marca...'],
 ['.family-table-filters select[name="status"]','Pesquisar situação...'],
 ['.model-table-filters select[name="tipo"]','Pesquisar tipo de veículo...'],
 ['.model-table-filters select[name="marca"]','Pesquisar marca...'],
 ['.model-table-filters select[name="familia"]','Pesquisar família...'],
 ['.model-table-filters select[name="status"]','Pesquisar situação...'],
 ['.model-table-filters select[name="ficha"]','Pesquisar ficha...'],
 ['.video-filters select[name="marca"]','Pesquisar marca...'],
 ['.video-filters select[name="familia"]','Pesquisar família...'],
 ['.video-filters select[name="modelo"]','Pesquisar modelo...'],
 ['.fleet-filters select[name="cliente"]','Pesquisar cliente...'],
 ['.fleet-filters select[name="tipo"]','Pesquisar tipo de veículo...'],
 ['.fleet-filters select[name="marca"]','Pesquisar marca...'],
 ['.fleet-filters select[name="familia"]','Pesquisar família...'],
 ['.fleet-filters select[name="norma"]','Pesquisar norma...']
 ,['.service-filters select[name="status"]','Pesquisar status...']
 ,['.service-filters select[name="prioridade"]','Pesquisar prioridade...']
 ,['.service-filters select[name="grupo"]','Pesquisar grupo...']
 ,['.service-filters select[name="categoria"]','Pesquisar categoria...']
 ,['.service-filters select[name="setor"]','Pesquisar setor...']
 ,['.service-filters select[name="tipo"]','Pesquisar tipo...']
 ,['.service-workflow select[name="tipo"]','Pesquisar tipo...']
 ,['.service-workflow select[name="prioridade_id"]','Pesquisar prioridade...']
 ,['.service-workflow select[name="categoria_id"]','Pesquisar categoria...']
 ,['.service-workflow select[name="status"]','Pesquisar status...']
 ,['.service-workflow select[name="setor_id"]','Pesquisar setor...']
 ,['.service-workflow select[name="responsavel_id"]','Pesquisar responsável...']
 ,['.service-workflow select[name="ticket_pai_id"]','Pesquisar ticket pai...']
 ,['.service-create-form select[name="empresa_id"]','Pesquisar empresa...']
 ,['.service-create-form select[name="tipo_veiculo"]','Pesquisar tipo...']
 ,['.service-create-form select[name="marca_id"]','Pesquisar marca...']
 ,['.service-create-form select[name="familia_id"]','Pesquisar família...']
 ,['.service-create-form select[name="modelo_id"]','Pesquisar modelo...']
 ,['[data-service-detail] select','Pesquisar opção...']
 ,['[data-priority-form] select','Pesquisar opção...']
 ,['.table-filters select','Pesquisar filtro...']
];
const normalizeSearch=value=>(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]/g,'');
const enhanceSearchableSelect=(select,placeholder)=>{
 if(!select||select.multiple||select.dataset.searchEnhanced)return;select.dataset.searchEnhanced='1';
 const wrapper=document.createElement('div'),input=document.createElement('input'),dropdown=document.createElement('div');
 wrapper.className='searchable-select';input.type='search';input.autocomplete='off';input.placeholder=placeholder;input.className='searchable-select-input';input.setAttribute('aria-label',placeholder);dropdown.className='searchable-select-options';
 select.parentNode.insertBefore(wrapper,select);wrapper.append(input,select,dropdown);select.classList.add('searchable-select-native');
 const available=()=>Array.from(select.options).filter(option=>!option.hidden&&!option.disabled);
 const close=()=>{wrapper.classList.remove('open');const option=select.selectedOptions[0];input.value=option?.value?option.textContent.trim():'';};
 const choose=option=>{select.value=option.value;input.value=option.value?option.textContent.trim():'';select.dispatchEvent(new Event('change',{bubbles:true}));close()};
 const render=(term='')=>{const query=normalizeSearch(term),options=available().filter(option=>!query||normalizeSearch(option.textContent).includes(query));dropdown.innerHTML='';if(!options.length){const empty=document.createElement('span');empty.className='searchable-empty';empty.textContent='Nenhum resultado encontrado';dropdown.append(empty);return}options.forEach(option=>{const button=document.createElement('button');button.type='button';button.dataset.value=option.value;if(option.dataset.icon){const icon=document.createElement('i');icon.className=`bi ${option.dataset.icon}`;icon.setAttribute('aria-hidden','true');button.append(icon)}button.append(document.createTextNode(option.textContent.trim()));if(option.value===select.value)button.classList.add('selected');button.addEventListener('click',()=>choose(option));dropdown.append(button)})};
 const sync=()=>{const selected=select.selectedOptions[0];input.value=selected&&selected.value?selected.textContent.trim():'';render()};
 const positionDropdown=()=>{if(!wrapper.classList.contains('open')||!wrapper.closest('.modal'))return;const rect=input.getBoundingClientRect(),below=window.innerHeight-rect.bottom-12,above=rect.top-12,up=below<160&&above>below,height=Math.max(60,Math.min(230,up?above:below));dropdown.style.position='fixed';dropdown.style.left=Math.max(8,rect.left)+'px';dropdown.style.right='auto';dropdown.style.width=Math.min(rect.width,window.innerWidth-16)+'px';dropdown.style.maxHeight=height+'px';dropdown.style.top=up?'auto':rect.bottom+5+'px';dropdown.style.bottom=up?window.innerHeight-rect.top+5+'px':'auto';dropdown.style.zIndex='120';};
  const open=(term='')=>{closeSearchableDropdowns(wrapper);render(term);wrapper.classList.add('open');positionDropdown()};
 window.addEventListener('resize',positionDropdown);document.addEventListener('scroll',event=>{if(!dropdown.contains(event.target))positionDropdown();},true);
 input.addEventListener('focus',()=>{input.select();open()});input.addEventListener('click',()=>{if(!wrapper.classList.contains('open'))open()});input.addEventListener('input',()=>open(input.value));input.addEventListener('keydown',event=>{if(event.key==='Escape')close();if(event.key==='Enter'){const button=dropdown.querySelector('button');if(button){event.preventDefault();button.click()}}});
 select.addEventListener('change',sync);select.addEventListener('invalid',event=>{event.preventDefault();input.focus();open()});select.form?.addEventListener('reset',()=>setTimeout(sync));document.addEventListener('click',event=>{if(!wrapper.contains(event.target))close()});select._refreshSearchable=sync;sync();
};
const labelFilters=()=>{
 const labels={q:'Busca geral',tipo:'Segmento / tipo',marca:'Marca',familia:'Família',modelo:'Modelo',status:'Situação',prioridade:'Prioridade',categoria:'Categoria',setor:'Setor',grupo:'Grupo',empresa:'Empresa',cliente:'Cliente',ficha:'Ficha técnica',tipo_ficha:'Ficha técnica',per_page:'Itens por página'};
 document.querySelectorAll('.table-filters select,.catalog-filters select').forEach(select=>{if(!select.closest('label')){const label=document.createElement('label');label.className='filter-field';const caption=document.createElement('span');caption.className='filter-label';caption.textContent=labels[select.name]||select.getAttribute('aria-label')||select.options[0]?.textContent||'Filtro';select.before(label);label.append(caption,select);}enhanceSearchableSelect(select,'Pesquisar opções...');});
 document.querySelectorAll('.table-filters .search,.catalog-filters .catalog-search').forEach(search=>{if(search.closest('label'))return;const label=document.createElement('label');label.className='filter-field filter-search-field';const caption=document.createElement('span');caption.className='filter-label';caption.textContent='Busca geral';search.before(label);label.append(caption,search);});
};
labelFilters();
document.querySelectorAll('.modal select[multiple]').forEach(select=>{
 const search=document.createElement('input'),status=document.createElement('small');search.type='search';search.placeholder='Pesquisar opções desta lista...';search.className='multiselect-search';search.setAttribute('aria-label','Pesquisar opções da seleção múltipla');status.className='multiselect-status';status.setAttribute('aria-live','polite');select.before(search);select.after(status);
 const sync=()=>{status.textContent=`${select.selectedOptions.length} opção(ões) selecionada(s). Use Ctrl/Command para selecionar várias, ou o seletor nativo no celular.`;};
 search.addEventListener('input',()=>{const query=normalizeSearch(search.value);[...select.options].forEach(option=>option.hidden=!!query&&!normalizeSearch(option.textContent).includes(query));});
 select.addEventListener('change',sync);select.form?.addEventListener('reset',()=>setTimeout(()=>{search.value='';[...select.options].forEach(option=>option.hidden=false);sync();}));select._refreshSearchable=sync;sync();
});
searchableTargets.forEach(([selector,placeholder])=>document.querySelectorAll(selector).forEach(select=>enhanceSearchableSelect(select,placeholder)));
let filterRefresh;new MutationObserver(records=>{if(!records.some(r=>[...r.addedNodes].some(n=>n.nodeType===1&&(n.matches?.('form,.panel,.table-filters')||n.querySelector?.('.table-filters')))))return;clearTimeout(filterRefresh);filterRefresh=setTimeout(labelFilters,0);}).observe(document.querySelector('main')||document.body,{childList:true,subtree:true});
document.addEventListener('click',event=>{if(event.target.closest('[data-model-create],[data-model-edit],[data-subcategory-create],[data-subcategory-edit],[data-video-create],[data-video-edit]'))setTimeout(()=>document.querySelectorAll('.searchable-select-native').forEach(select=>select._refreshSearchable?.()))});

const sectorForm=document.querySelector('[data-sector-form]');
if(sectorForm){
 const sectorTitle=document.querySelector('[data-sector-modal-title]'),sectorCompany=sectorForm.querySelector('[name="empresa_id"]');
 const resetSector=()=>{sectorForm.reset();sectorForm.querySelector('[name="action"]').value='create';sectorForm.querySelector('[name="id"]').value='';sectorForm.querySelector('[name="ativo"]').checked=true;sectorTitle.textContent='Novo setor';sectorCompany._refreshSearchable?.()};
 document.querySelector('[data-sector-create]')?.addEventListener('click',()=>{resetSector();openModal('#sector-modal')});
 document.querySelectorAll('[data-sector-edit]').forEach(button=>button.addEventListener('click',()=>{resetSector();const data=JSON.parse(button.dataset.sector||'{}');sectorForm.querySelector('[name="action"]').value='update';Object.entries(data).forEach(([name,value])=>{const field=sectorForm.querySelector(`[name="${name}"]`);if(!field)return;if(field.type==='checkbox')field.checked=!!Number(value);else field.value=value??''});sectorCompany._refreshSearchable?.();sectorTitle.textContent='Editar setor';openModal('#sector-modal')}));
}
const sectorMemberForm=document.querySelector('[data-sector-member-form]');
if(sectorMemberForm){
 const memberSector=sectorMemberForm.querySelector('[name="setor_id"]'),memberUser=sectorMemberForm.querySelector('[name="usuario_id"]'),memberList=document.querySelector('[data-sector-members-list]'),memberTitle=document.querySelector('[data-sector-members-title]');
 document.querySelectorAll('[data-sector-members]').forEach(button=>button.addEventListener('click',()=>{
  const sectorId=button.dataset.id,companyId=button.dataset.company||'0';sectorMemberForm.reset();memberSector.value=sectorId;memberTitle.textContent=button.dataset.name||'setor';
  Array.from(memberUser.options).forEach(option=>{if(!option.value)return;option.hidden=companyId!=='0'&&!String(option.dataset.companies||'').includes(`,${companyId},`)});
  memberUser.value='';memberUser._refreshSearchable?.();memberList.innerHTML='';const template=document.querySelector(`[data-sector-members-template="${sectorId}"]`);if(template)memberList.append(template.content.cloneNode(true));openModal('#sector-members-modal');
 }));
}

document.querySelectorAll('[data-brand-family-filters]').forEach(container=>{
 const type=container.querySelector('[data-filter-type]'),brand=container.querySelector('[data-filter-brand]'),family=container.querySelector('[data-filter-family]'),model=container.querySelector('[data-filter-model]');if(!brand||!family)return;
 const sync=()=>{const typeId=type?.value||'',brandId=brand.value,familyId=family.value;Array.from(family.options).forEach(option=>{if(option.value)option.hidden=(!!typeId&&option.dataset.type!==typeId)||(!!brandId&&option.dataset.brand!==brandId)});if(family.selectedOptions[0]?.hidden)family.value='';if(model){Array.from(model.options).forEach(option=>{if(option.value)option.hidden=(!!typeId&&option.dataset.type!==typeId)||(!!brandId&&option.dataset.brand!==brandId)||(!!family.value&&option.dataset.family!==family.value)});if(model.selectedOptions[0]?.hidden)model.value=''}family._refreshSearchable?.();model?._refreshSearchable?.()};
 type?.addEventListener('change',()=>{family.value='';if(model)model.value='';sync()});brand.addEventListener('change',()=>{family.value='';if(model)model.value='';sync()});family.addEventListener('change',sync);sync();
});

const bindSelectionSearch=(input,grid,itemSelector)=>{
 if(!input||!grid)return;
 const filter=()=>{const query=normalizeSearch(input.value);grid.querySelectorAll(itemSelector).forEach(item=>item.classList.toggle('selection-filtered',!!query&&!normalizeSearch(item.textContent).includes(query)))};
 input.addEventListener('input',filter);
 input.addEventListener('search',filter);
 input.addEventListener('keydown',event=>{
  if(event.key==='Enter'){event.preventDefault();event.stopPropagation();filter()}
  if(event.key==='Escape'){event.preventDefault();input.value='';filter()}
 });
 filter();
};
bindSelectionSearch(document.querySelector('[data-brand-selection-search]'),document.querySelector('[data-brand-selection]'),'label');
bindSelectionSearch(document.querySelector('[data-family-selection-search]'),document.querySelector('[data-family-selection]'),'label');
bindSelectionSearch(document.querySelector('[data-model-selection-search]'),document.querySelector('[data-model-selection]'),'[data-model-label]');
bindSelectionSearch(document.querySelector('[data-partner-selection-search]'),document.querySelector('[data-partner-selection]'),'[data-partner-label]');
bindSelectionSearch(document.querySelector('[data-user-brand-search]'),document.querySelector('[data-user-brand-list]'),'label');

const companyForm=document.querySelector('[data-company-form]');
if(companyForm){
 const companyPreview=companyForm.querySelector('[data-company-logo-preview]');
 const showCompanyLogo=url=>{companyPreview.innerHTML=url?`<img src="${url}" alt="Pré-visualização do logotipo">`:'<i class="bi bi-building"></i>'};
 const resetCompany=()=>{companyForm.reset();showCompanyLogo('');companyForm.querySelector('[name="action"]').value='create';companyForm.querySelector('[name="id"]').value='';companyForm.querySelector('[name="ativo"]').checked=true;companyForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());companyForm.querySelectorAll('[name="empresas_vw[]"]').forEach(input=>input.checked=false);document.querySelector('[data-company-modal-title]').textContent=document.querySelector('[data-company-create]')?.textContent.includes('cliente')?'Novo cliente':'Nova empresa'};
 companyForm.querySelector('[data-company-logo]')?.addEventListener('change',event=>{const file=event.target.files?.[0];if(file)showCompanyLogo(URL.createObjectURL(file))});
 document.querySelector('[data-company-create]')?.addEventListener('click',()=>{resetCompany();openModal('#company-modal')});
 document.querySelectorAll('[data-company-edit]').forEach(button=>button.addEventListener('click',()=>{resetCompany();const data=JSON.parse(button.dataset.company||'{}');companyForm.querySelector('[name="action"]').value='update';Object.entries(data).forEach(([name,value])=>{const field=companyForm.querySelector(`[name="${name}"]`);if(field&&name!=='parceiros'){if(field.type==='checkbox')field.checked=!!Number(value);else field.value=value??''}});showCompanyLogo(data.logo_url||'');const partners=(data.parceiros||[]).map(String);companyForm.querySelectorAll('[name="empresas_vw[]"]').forEach(input=>input.checked=partners.includes(input.value));companyForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-company-modal-title]').textContent='Editar empresa';openModal('#company-modal')}));
 document.querySelectorAll('[data-company-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-company-id]').value=button.dataset.id;document.querySelector('[data-delete-company-name]').textContent=button.dataset.name;openModal('#delete-company-modal')}));
}

const userAccessForm=document.querySelector('[data-user-form]');
if(userAccessForm){
 const userPreview=userAccessForm.querySelector('[data-user-photo-preview]');
 const showUserPhoto=url=>{userPreview.innerHTML=url?`<img src="${url}" alt="Pré-visualização da foto">`:'<i class="bi bi-person"></i>'};
 const typeFilter=userAccessForm.querySelector('[data-user-type-filter]');
 const selfNote=userAccessForm.querySelector('[data-user-self-note]'),activeInput=userAccessForm.querySelector('[name="ativo"]');
 const companyGroup=row=>row.dataset.companyType==='cliente'?'cliente':'volkswagen';
 const syncMembership=row=>{const check=row.querySelector('[data-user-company-check]'),select=row.querySelector('[data-user-company-profile]'),companyType=row.dataset.companyType;select.disabled=!check.checked;select.required=check.checked;Array.from(select.options).forEach(option=>{if(!option.value)return;const type=option.dataset.profileType;option.hidden=type!=='qualquer'&&type!==companyType&&!(type==='vwco'&&companyType==='concessionaria')});if(check.checked&&select.selectedOptions[0]?.hidden)select.value=''};
 const applyUserTypeFilter=(clearHidden=false)=>{const selected=typeFilter?.value||'todos';userAccessForm.querySelectorAll('[data-user-company]').forEach(row=>{const hidden=selected!=='todos'&&companyGroup(row)!==selected;row.classList.toggle('type-filtered',hidden);if(hidden&&clearHidden){const check=row.querySelector('[data-user-company-check]'),profile=row.querySelector('[data-user-company-profile]');check.checked=false;profile.value='';syncMembership(row)}})};
 const protectOwnAccess=own=>{
  if(selfNote)selfNote.hidden=!own;
  if(activeInput)activeInput.disabled=own;
  if(typeFilter)typeFilter.disabled=own;
  userAccessForm.querySelectorAll('[data-user-brand],[data-user-company-check]').forEach(input=>input.disabled=own);
  userAccessForm.querySelectorAll('[data-user-company-profile]').forEach(select=>{
   if(own){select.disabled=true;select.required=false}else syncMembership(select.closest('[data-user-company]'));
  });
 };
 const resetUser=()=>{userAccessForm.reset();showUserPhoto('');userAccessForm.querySelector('[name="action"]').value='create';userAccessForm.querySelector('[name="id"]').value='';activeInput.checked=true;activeInput.disabled=false;userAccessForm.querySelectorAll('[data-user-brand]').forEach(input=>{input.checked=true;input.disabled=false});const brandSearch=userAccessForm.querySelector('[data-user-brand-search]');if(brandSearch){brandSearch.value='';brandSearch.dispatchEvent(new Event('input',{bubbles:true}))}const rows=Array.from(userAccessForm.querySelectorAll('[data-user-company]'));if(typeFilter)typeFilter.value=rows.some(row=>companyGroup(row)==='volkswagen')?'volkswagen':'cliente';rows.forEach(row=>{row.classList.remove('selection-filtered','type-filtered');const check=row.querySelector('[data-user-company-check]');if(check.dataset.companyLocked)check.checked=true;syncMembership(row)});protectOwnAccess(false);applyUserTypeFilter();document.querySelector('[data-user-modal-title]').textContent='Novo usuário'};
 userAccessForm.querySelector('[data-user-photo]')?.addEventListener('change',event=>{const file=event.target.files?.[0];if(file)showUserPhoto(URL.createObjectURL(file))});
 typeFilter?.addEventListener('change',()=>applyUserTypeFilter(true));
 userAccessForm.querySelectorAll('[data-user-company-check]').forEach(check=>check.addEventListener('change',()=>{if(check.dataset.companyLocked)check.checked=true;syncMembership(check.closest('[data-user-company]'))}));
 document.querySelector('[data-user-company-search]')?.addEventListener('input',event=>{const query=normalizeSearch(event.target.value);userAccessForm.querySelectorAll('[data-user-company]').forEach(row=>row.classList.toggle('selection-filtered',!!query&&!normalizeSearch(row.dataset.searchText).includes(query)))});
 document.querySelector('[data-user-company-search]')?.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();event.stopPropagation()}if(event.key==='Escape'){event.preventDefault();event.target.value='';event.target.dispatchEvent(new Event('input'))}});
 document.querySelector('[data-user-create]')?.addEventListener('click',()=>{resetUser();openModal('#user-modal')});
 document.querySelectorAll('[data-user-edit]').forEach(button=>button.addEventListener('click',()=>{resetUser();const data=JSON.parse(button.dataset.user||'{}');userAccessForm.querySelector('[name="action"]').value='update';userAccessForm.querySelector('[name="id"]').value=data.id;userAccessForm.querySelector('[name="nome"]').value=data.nome||'';userAccessForm.querySelector('[name="email"]').value=data.email||'';showUserPhoto(data.foto_url||'');activeInput.checked=!!Number(data.ativo);const brands=(data.marcas||[]).map(String);userAccessForm.querySelectorAll('[data-user-brand]').forEach(input=>input.checked=brands.includes(input.value));const selectedGroups=new Set;Object.entries(data.vinculos||{}).forEach(([companyId,profileId])=>{const check=userAccessForm.querySelector(`[data-user-company-check][value="${companyId}"]`);if(!check)return;check.checked=true;const row=check.closest('[data-user-company]');selectedGroups.add(companyGroup(row));syncMembership(row);row.querySelector('[data-user-company-profile]').value=profileId});if(typeFilter)typeFilter.value=selectedGroups.size>1?'todos':(Array.from(selectedGroups)[0]||typeFilter.value);applyUserTypeFilter();protectOwnAccess(!!data.proprio);document.querySelector('[data-user-modal-title]').textContent=data.proprio?'Editar meus dados':'Editar usuário';openModal('#user-modal')}));
 document.querySelectorAll('[data-user-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-user-id]').value=button.dataset.id;document.querySelector('[data-delete-user-name]').textContent=button.dataset.name;openModal('#delete-user-modal')}));
}

const profileForm=document.querySelector('[data-profile-form]');
if(profileForm){
 const resetProfile=()=>{profileForm.reset();profileForm.querySelector('[name="action"]').value='create';profileForm.querySelector('[name="id"]').value='';profileForm.querySelector('[name="nivel"]').value='50';profileForm.querySelector('[name="ativo"]').checked=true;profileForm.querySelectorAll('[name="permissoes[]"]').forEach(input=>input.checked=false);profileForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-profile-modal-title]').textContent='Novo perfil'};
 document.querySelector('[data-profile-create]')?.addEventListener('click',()=>{resetProfile();openModal('#profile-modal')});
 document.querySelectorAll('[data-profile-edit]').forEach(button=>button.addEventListener('click',()=>{resetProfile();const data=JSON.parse(button.dataset.profile||'{}');profileForm.querySelector('[name="action"]').value='update';profileForm.querySelector('[name="id"]').value=data.id;profileForm.querySelector('[name="nome"]').value=data.nome||'';profileForm.querySelector('[name="nivel"]').value=data.nivel||50;const company=profileForm.querySelector('[name="empresa_id"]');if(company){company.value=data.empresa_id||'';company._refreshSearchable?.()}profileForm.querySelector('[name="gerencia_usuarios"]').checked=!!Number(data.gerencia_usuarios);profileForm.querySelector('[name="ativo"]').checked=!!Number(data.ativo);const permissions=(data.permissoes||[]).map(String);profileForm.querySelectorAll('[name="permissoes[]"]').forEach(input=>input.checked=permissions.includes(input.value));document.querySelector('[data-profile-modal-title]').textContent='Editar perfil';openModal('#profile-modal')}));
 document.querySelectorAll('[data-profile-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-profile-id]').value=button.dataset.id;document.querySelector('[data-delete-profile-name]').textContent=button.dataset.name;openModal('#delete-profile-modal')}));
}

const fleetForm=document.querySelector('[data-fleet-form]');
if(fleetForm){
 const brand=fleetForm.querySelector('[data-fleet-brand]'),type=fleetForm.querySelector('[data-fleet-type]'),family=fleetForm.querySelector('[data-fleet-family]'),model=fleetForm.querySelector('[data-fleet-model]'),freeModel=fleetForm.querySelector('[name="veiculo_nome"]'),freeFamily=fleetForm.querySelector('[name="familia_nome_livre"]');
 const otherValue='outros';
 const addOtherOption=(select,emptyLabel)=>{select.options[0].textContent=emptyLabel;if(!select.querySelector(`option[value="${otherValue}"]`)){const option=document.createElement('option');option.value=otherValue;option.textContent='Outros · informar manualmente';option.dataset.manual='1';select.append(option)}};
 addOtherOption(family,'Selecione a família');addOtherOption(model,'Selecione o modelo');
 family.closest('label').querySelector('small')?.remove();model.closest('label').querySelector('small')?.remove();freeFamily.closest('label').querySelector('small')?.remove();
 const syncFreeFields=()=>{const manualModel=model.value===otherValue,manualFamily=family.value===otherValue;freeModel.closest('label').hidden=!manualModel;freeFamily.closest('label').hidden=!manualFamily;freeModel.required=manualModel;freeFamily.required=manualFamily;if(!manualModel)freeModel.value='';if(!manualFamily)freeFamily.value=''};
 const filterFleetModels=(selected='')=>{const brandId=brand.value,typeId=type.value,familyId=family.value;Array.from(family.options).forEach(option=>{if(option.value&&option.value!==otherValue)option.hidden=(!!brandId&&option.dataset.brand!==brandId)||(!!typeId&&option.dataset.type!==typeId)});if(family.selectedOptions[0]?.hidden)family.value='';Array.from(model.options).forEach(option=>{if(option.value&&option.value!==otherValue)option.hidden=(!!brandId&&option.dataset.brand!==brandId)||(!!typeId&&option.dataset.type!==typeId)||(!!familyId&&(familyId===otherValue||option.dataset.family!==familyId))});const wanted=selected?model.querySelector(`option[value="${selected}"]`):null;model.value=wanted&&!wanted.hidden?selected:'';family._refreshSearchable?.();model._refreshSearchable?.();syncFreeFields()};
 const resetFleet=()=>{fleetForm.reset();fleetForm.querySelector('[name="action"]').value='create';fleetForm.querySelector('[name="id"]').value='';fleetForm.querySelector('[name="quantidade"]').value='1';filterFleetModels();fleetForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-fleet-modal-title]').textContent='Adicionar veículos'};
 brand.addEventListener('change',()=>{family.value='';model.value='';filterFleetModels()});type.addEventListener('change',()=>{family.value='';model.value='';filterFleetModels()});family.addEventListener('change',()=>{if(family.value===otherValue){model.value=otherValue;freeModel.value='';freeFamily.value=''}else if(model.value&&model.value!==otherValue&&model.selectedOptions[0]?.dataset.family!==family.value)model.value='';filterFleetModels(model.value)});model.addEventListener('change',()=>{if(model.value&&model.value!==otherValue){type.value=model.selectedOptions[0].dataset.type||type.value;family.value=model.selectedOptions[0].dataset.family||'';type._refreshSearchable?.();family._refreshSearchable?.()}syncFreeFields()});
 document.querySelector('[data-fleet-create]')?.addEventListener('click',()=>{resetFleet();openModal('#fleet-modal')});
 document.querySelectorAll('[data-fleet-edit]').forEach(button=>button.addEventListener('click',()=>{resetFleet();const data=JSON.parse(button.dataset.fleet||'{}');fleetForm.querySelector('[name="action"]').value='update';fleetForm.querySelector('[name="id"]').value=data.id;const client=fleetForm.querySelector('[name="cliente_empresa_id"]');if(client)client.value=data.cliente_empresa_id||'';brand.value=data.marca_id||'';type.value=data.tipo_veiculo||'';family.value=data.familia_id?String(data.familia_id):(data.familia_nome_livre?otherValue:'');filterFleetModels(data.modelo_id?String(data.modelo_id):otherValue);freeModel.value=data.veiculo_nome||'';freeFamily.value=data.familia_nome_livre||'';fleetForm.querySelector('[name="quantidade"]').value=data.quantidade||1;fleetForm.querySelector('[name="ano"]').value=data.ano||'';fleetForm.querySelector('[name="norma_emissao_id"]').value=data.norma_emissao_id||'';fleetForm.querySelector('[name="observacao"]').value=data.observacao||'';syncFreeFields();fleetForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());document.querySelector('[data-fleet-modal-title]').textContent='Editar composição';openModal('#fleet-modal')}));
 document.querySelectorAll('[data-fleet-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-fleet-id]').value=button.dataset.id;document.querySelector('[data-delete-fleet-name]').textContent=button.dataset.name;openModal('#delete-fleet-modal')}));
}

const brandForm=document.querySelector('[data-brand-form]');
if(brandForm){
 const preview=brandForm.querySelector('[data-brand-logo-preview]'),showLogo=url=>preview.innerHTML=url?`<img src="${url}" alt="Pré-visualização do logo">`:'<i class="bi bi-image"></i>';
 const resetBrand=()=>{brandForm.reset();brandForm.querySelector('[name="action"]').value='create';brandForm.querySelector('[name="id"]').value='';brandForm.querySelector('[name="ativo"]').checked=true;showLogo('');document.querySelector('[data-brand-modal-title]').textContent='Nova marca'};
 brandForm.querySelector('[data-brand-logo]')?.addEventListener('change',event=>{const file=event.target.files?.[0];if(file)showLogo(URL.createObjectURL(file))});
 document.querySelector('[data-brand-create]')?.addEventListener('click',()=>{resetBrand();openModal('#brand-modal')});
 document.querySelectorAll('[data-brand-edit]').forEach(button=>button.addEventListener('click',()=>{resetBrand();const data=JSON.parse(button.dataset.brand||'{}');brandForm.querySelector('[name="action"]').value='update';brandForm.querySelector('[name="id"]').value=data.id;['nome','pais_origem','site_oficial','descricao'].forEach(name=>brandForm.querySelector(`[name="${name}"]`).value=data[name]||'');brandForm.querySelector('[name="ativo"]').checked=!!Number(data.ativo);showLogo(data.logo||'');document.querySelector('[data-brand-modal-title]').textContent='Editar marca';openModal('#brand-modal')}));
 document.querySelectorAll('[data-brand-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-brand-id]').value=button.dataset.id;document.querySelector('[data-delete-brand-name]').textContent=button.dataset.name;openModal('#delete-brand-modal')}));
}

const standardForm=document.querySelector('[data-standard-form]');
if(standardForm){
 const resetStandard=()=>{standardForm.reset();standardForm.querySelector('[name="action"]').value='create';standardForm.querySelector('[name="id"]').value='';standardForm.querySelector('[name="ordem"]').value='0';standardForm.querySelector('[name="ativo"]').checked=true;document.querySelector('[data-standard-modal-title]').textContent='Nova norma'};
 document.querySelector('[data-standard-create]')?.addEventListener('click',()=>{resetStandard();openModal('#standard-modal')});
 document.querySelectorAll('[data-standard-edit]').forEach(button=>button.addEventListener('click',()=>{resetStandard();const data=JSON.parse(button.dataset.standard||'{}');standardForm.querySelector('[name="action"]').value='update';standardForm.querySelector('[name="id"]').value=data.id;standardForm.querySelector('[name="codigo"]').value=data.codigo||'';standardForm.querySelector('[name="nome"]').value=data.nome||'';standardForm.querySelector('[name="descricao"]').value=data.descricao||'';standardForm.querySelector('[name="ordem"]').value=data.ordem||0;standardForm.querySelector('[name="ativo"]').checked=!!Number(data.ativo);document.querySelector('[data-standard-modal-title]').textContent='Editar norma';openModal('#standard-modal')}));
 document.querySelectorAll('[data-standard-delete]').forEach(button=>button.addEventListener('click',()=>{document.querySelector('[data-delete-standard-id]').value=button.dataset.id;document.querySelector('[data-delete-standard-name]').textContent=button.dataset.name;openModal('#delete-standard-modal')}));
}

const libraryModal=document.querySelector('#library-video-modal');
if(libraryModal){
 const playerArea=libraryModal.querySelector('[data-library-player]'),feedbackForm=libraryModal.querySelector('[data-library-feedback]'),statusBox=libraryModal.querySelector('[data-watch-status]');
 const csrf=feedbackForm.querySelector('[name="csrf"]').value,eventUrl=new URL('biblioteca-evento',document.baseURI).href;
 let state={video:null,viewId:0,feedbackViewId:0,htmlVideo:null,ytPlayer:null,timer:null,lastSent:0};
 let youtubePromise;
 const request=async form=>{if(!form.has('csrf'))form.append('csrf',csrf);const response=await fetch(eventUrl,{method:'POST',body:form,headers:{'X-Requested-With':'XMLHttpRequest'}});const data=await response.json().catch(()=>({ok:false,message:'Resposta inválida do servidor.'}));if(!response.ok||!data.ok)throw new Error(data.message||'Não foi possível concluir a operação.');return data};
 const setStatus=(message,complete=false)=>{statusBox.classList.toggle('complete',complete);statusBox.querySelector('i').className=`bi ${complete?'bi-check-circle':'bi-info-circle'}`;statusBox.querySelector('span').textContent=message};
 const setRating=value=>{feedbackForm.querySelector('[name="nota"]').value=String(value||0);feedbackForm.querySelectorAll('[data-rating-value]').forEach(button=>button.classList.toggle('active',Number(button.dataset.ratingValue)<=Number(value)))};
 const revealFeedback=(viewId,feedback=null)=>{state.feedbackViewId=viewId;feedbackForm.hidden=false;feedbackForm.querySelector('[name="visualizacao_id"]').value=viewId;setRating(feedback?.nota||0);feedbackForm.querySelector('[name="comentario"]').value=feedback?.comentario||'';feedbackForm.querySelector('[name="melhorias"]').value=feedback?.melhorias||''};
 const currentProgress=()=>{try{if(state.htmlVideo)return {seconds:Math.floor(state.htmlVideo.currentTime||0),duration:state.htmlVideo.duration||state.video?.duracao||0};if(state.ytPlayer?.getCurrentTime)return {seconds:Math.floor(state.ytPlayer.getCurrentTime()||0),duration:state.ytPlayer.getDuration()||state.video?.duracao||0}}catch(error){}return {seconds:0,duration:state.video?.duracao||0}};
 const sendProgress=async completed=>{if(!state.viewId||!state.video)return;const progress=currentProgress(),percent=completed?100:(progress.duration>0?Math.min(100,progress.seconds/progress.duration*100):0);const form=new FormData;form.append('action','progress');form.append('video_id',state.video.id);form.append('visualizacao_id',state.viewId);form.append('segundos',progress.seconds);form.append('percentual',percent.toFixed(2));if(completed)form.append('concluido','1');try{await request(form);if(completed){setStatus('Treinamento concluído. Sua avaliação já está disponível.',true);revealFeedback(state.viewId)}}catch(error){setStatus(error.message)}};
 const maybeSave=()=>{const now=Date.now();if(now-state.lastSent<8000)return;state.lastSent=now;sendProgress(false)};
 const loadYoutube=()=>{if(window.YT?.Player)return Promise.resolve(window.YT);if(youtubePromise)return youtubePromise;youtubePromise=new Promise(resolve=>{const previous=window.onYouTubeIframeAPIReady;window.onYouTubeIframeAPIReady=()=>{previous?.();resolve(window.YT)};if(!document.querySelector('script[src*="youtube.com/iframe_api"]')){const script=document.createElement('script');script.src='https://www.youtube.com/iframe_api';document.head.append(script)}});return youtubePromise};
 const mountPlayer=async video=>{playerArea.innerHTML='<div class="player-loading"><span></span><p>Preparando treinamento...</p></div>';if(video.tipo==='youtube'&&video.youtube_id){try{await loadYoutube();const id=`yt-library-${video.id}-${Date.now()}`;playerArea.innerHTML=`<div id="${id}"></div>`;state.ytPlayer=new YT.Player(id,{videoId:video.youtube_id,playerVars:{rel:0,modestbranding:1,playsinline:1},events:{onReady:event=>event.target.playVideo(),onStateChange:event=>{if(event.data===YT.PlayerState.ENDED)sendProgress(true)}}});state.timer=setInterval(maybeSave,5000)}catch(error){playerArea.innerHTML='<p>Não foi possível carregar o player do YouTube.</p>'}return}const media=document.createElement('video');media.src=video.url;media.controls=true;media.autoplay=true;media.playsInline=true;media.preload='metadata';media.addEventListener('timeupdate',maybeSave);media.addEventListener('ended',()=>sendProgress(true));playerArea.innerHTML='';playerArea.append(media);state.htmlVideo=media};
 const cleanupPlayer=()=>{if(state.video&&state.viewId)sendProgress(false);clearInterval(state.timer);try{state.ytPlayer?.destroy()}catch(error){}if(state.htmlVideo){state.htmlVideo.pause();state.htmlVideo.removeAttribute('src');state.htmlVideo.load()}playerArea.innerHTML='';state={video:null,viewId:0,feedbackViewId:0,htmlVideo:null,ytPlayer:null,timer:null,lastSent:0}};
 document.querySelectorAll('[data-library-play]').forEach(button=>button.addEventListener('click',async()=>{cleanupPlayer();const video=JSON.parse(button.dataset.video||'{}');state.video=video;feedbackForm.reset();feedbackForm.hidden=true;setRating(0);feedbackForm.querySelector('[name="video_id"]').value=video.id;feedbackForm.querySelector('[data-feedback-message]').textContent='';libraryModal.querySelector('[data-library-title]').textContent=video.titulo||'';libraryModal.querySelector('[data-library-description]').textContent=video.descricao||'Treinamento Volkswagen Caminhões e Ônibus.';libraryModal.querySelector('[data-library-category]').textContent=[video.categoria,video.subcategoria].filter(Boolean).join(' · ');setStatus('A visualização será registrada automaticamente.');openModal('#library-video-modal');mountPlayer(video);const form=new FormData;form.append('action','start');form.append('video_id',video.id);try{const result=await request(form);state.viewId=result.visualizacao_id;if(result.completed_before){setStatus('Você já concluiu este treinamento. É possível atualizar sua avaliação.',true);revealFeedback(result.feedback_visualizacao_id,result.feedback)}}catch(error){setStatus(error.message)}}));
 libraryModal.querySelectorAll('[data-modal-close]').forEach(button=>button.addEventListener('click',cleanupPlayer));
 feedbackForm.querySelectorAll('[data-rating-value]').forEach(button=>button.addEventListener('click',()=>setRating(button.dataset.ratingValue)));
 feedbackForm.addEventListener('submit',async event=>{event.preventDefault();const message=feedbackForm.querySelector('[data-feedback-message]');message.textContent='Enviando avaliação...';const form=new FormData(feedbackForm);form.set('visualizacao_id',state.feedbackViewId||state.viewId);try{const result=await request(form);message.textContent=result.message;setStatus('Avaliação registrada. Obrigado por contribuir!',true)}catch(error){message.textContent=error.message}});
 const filterForm=document.querySelector('.learning-filters'),libraryBrand=filterForm?.querySelector('select[name="marca"]'),libraryFamily=filterForm?.querySelector('select[name="familia"]'),libraryModel=filterForm?.querySelector('select[name="modelo"]'),libraryCategory=filterForm?.querySelector('select[name="categoria"]'),librarySearch=filterForm?.querySelector('input[name="q"]');
 const filterLibraryModels=()=>{if(!libraryFamily||!libraryModel)return;Array.from(libraryFamily.options).forEach(option=>{if(option.value)option.hidden=!!libraryBrand?.value&&option.dataset.brand!==libraryBrand.value});if(libraryFamily.selectedOptions[0]?.hidden)libraryFamily.value='';Array.from(libraryModel.options).forEach(option=>{if(option.value)option.hidden=(!!libraryBrand?.value&&option.dataset.brand!==libraryBrand.value)||(!!libraryFamily.value&&option.dataset.family!==libraryFamily.value)});if(libraryModel.selectedOptions[0]?.hidden)libraryModel.value='';libraryFamily._refreshSearchable?.();libraryModel._refreshSearchable?.()};
 const modelFamilies=new Map(Array.from(libraryModel?.options||[]).filter(option=>option.value).map(option=>[option.value,option.dataset.family]));
 const familyBrands=new Map(Array.from(libraryFamily?.options||[]).filter(option=>option.value).map(option=>[option.value,option.dataset.brand])),modelBrands=new Map(Array.from(libraryModel?.options||[]).filter(option=>option.value).map(option=>[option.value,option.dataset.brand]));
 const cards=Array.from(document.querySelectorAll('.training-card'));
 const applyLibraryFilters=()=>{filterLibraryModels();const query=normalizeSearch(librarySearch?.value),category=libraryCategory?.value||'',brand=libraryBrand?.value||'',family=libraryFamily?.value||'',model=libraryModel?.value||'',selectedModelFamily=modelFamilies.get(model)||'';const categoryCounts=new Map;let visibleCount=0,firstVideo=null;cards.forEach(card=>{const button=card.querySelector('[data-library-play]'),video=JSON.parse(button?.dataset.video||'{}'),videoFamilies=(video.familias||[]).map(String),videoModels=(video.modelos||[]).map(String),isGeneral=!videoFamilies.length&&!videoModels.length;const matchesText=!query||normalizeSearch(card.textContent).includes(query),matchesCategory=!category||String(video.categoria_id)===category,matchesBrand=!brand||isGeneral||videoFamilies.some(id=>familyBrands.get(id)===brand)||videoModels.some(id=>modelBrands.get(id)===brand),matchesFamily=!family||isGeneral||videoFamilies.includes(family)||videoModels.some(id=>modelFamilies.get(id)===family),matchesModel=!model||isGeneral||videoModels.includes(model)||(selectedModelFamily&&videoFamilies.includes(selectedModelFamily)),visible=matchesText&&matchesCategory&&matchesBrand&&matchesFamily&&matchesModel;card.hidden=!visible;if(visible){visibleCount++;categoryCounts.set(String(video.categoria_id),(categoryCounts.get(String(video.categoria_id))||0)+1);if(!firstVideo)firstVideo=video}});document.querySelectorAll('.training-row').forEach(row=>{const count=row.querySelectorAll('.training-card:not([hidden])').length;row.hidden=count===0;const counter=row.querySelector('.training-row-title>small');if(counter)counter.textContent=`${count} treinamento(s)`});document.querySelectorAll('.category-pill').forEach((pill,index)=>{const pillCategory=new URL(pill.href).searchParams.get('categoria')||'',count=pillCategory?(categoryCounts.get(pillCategory)||0):visibleCount;pill.hidden=index>0&&count===0;pill.classList.toggle('active',pillCategory===category);const small=pill.querySelector('small');if(small)small.textContent=`${count} conteúdo${count===1?'':'s'}`});const hero=document.querySelector('.learning-hero');if(hero){hero.hidden=!firstVideo;if(firstVideo){hero.style.setProperty('--hero-image',`url('${String(firstVideo.thumbnail||'').replaceAll("'","%27")}')`);hero.querySelector('h1').textContent=firstVideo.titulo||'';hero.querySelector('.hero-category').textContent=[firstVideo.categoria,firstVideo.subcategoria].filter(Boolean).join(' · ');hero.querySelector('p').textContent=firstVideo.descricao||'Treinamento Volkswagen Caminhões e Ônibus.';const heroButton=hero.querySelector('[data-library-play]');if(heroButton)heroButton.dataset.video=JSON.stringify(firstVideo)}}const params=new URLSearchParams;if(librarySearch?.value)params.set('q',librarySearch.value);if(category)params.set('categoria',category);if(brand)params.set('marca',brand);if(family)params.set('familia',family);if(model)params.set('modelo',model);history.replaceState(null,'',`${location.pathname}${params.size?'?'+params.toString():''}`)};
 filterForm?.addEventListener('submit',event=>{event.preventDefault();applyLibraryFilters()});librarySearch?.addEventListener('input',applyLibraryFilters);[libraryCategory,libraryBrand,libraryFamily,libraryModel].forEach(select=>select?.addEventListener('change',applyLibraryFilters));
 document.querySelectorAll('.category-pill').forEach(pill=>pill.addEventListener('click',event=>{event.preventDefault();libraryCategory.value=new URL(pill.href).searchParams.get('categoria')||'';libraryCategory._refreshSearchable?.();applyLibraryFilters()}));
 let clearLibrary=filterForm?.querySelector('a[aria-label="Limpar filtros"]');if(!clearLibrary&&filterForm){clearLibrary=document.createElement('button');clearLibrary.type='button';clearLibrary.className='btn secondary';clearLibrary.setAttribute('aria-label','Limpar filtros');clearLibrary.innerHTML='<i class="bi bi-x-lg"></i>';filterForm.append(clearLibrary)}clearLibrary?.addEventListener('click',event=>{event.preventDefault();filterForm.reset();filterForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());applyLibraryFilters()});
 applyLibraryFilters();
}

const serviceCreateForm=document.querySelector('[data-service-create-form]');
if(serviceCreateForm){
 const backdrop=document.querySelector('[data-service-create-backdrop]'),modal=document.querySelector('[data-service-create-modal]'),scrollArea=serviceCreateForm.querySelector('[data-service-create-scroll]'),steps=[...serviceCreateForm.querySelectorAll('[data-service-step]')],stepButtons=[...serviceCreateForm.querySelectorAll('[data-service-step-button]')];
 const prev=serviceCreateForm.querySelector('[data-service-prev]'),next=serviceCreateForm.querySelector('[data-service-next]'),submit=serviceCreateForm.querySelector('[data-service-submit]'),draft=serviceCreateForm.querySelector('[data-service-draft-save]'),mode=serviceCreateForm.querySelector('[name="submission_mode"]');
 const originInputs=[...serviceCreateForm.querySelectorAll('[name="origem_item"]')],vehicleFields=serviceCreateForm.querySelector('[data-service-vehicle-fields]'),systemFields=serviceCreateForm.querySelector('[data-service-system-fields]');
 const vehicleType=serviceCreateForm.querySelector('[name="tipo_veiculo"]'),brand=serviceCreateForm.querySelector('[name="marca_id"]'),family=serviceCreateForm.querySelector('[name="familia_id"]'),model=serviceCreateForm.querySelector('[name="modelo_id"]'),files=serviceCreateForm.querySelector('[data-service-files]'),fileList=serviceCreateForm.querySelector('[data-service-file-list]');
 let currentStep=1;
 const setStep=step=>{currentStep=Math.max(1,Math.min(3,step));closeSearchableDropdowns();steps.forEach(item=>item.classList.toggle('active',Number(item.dataset.serviceStep)===currentStep));stepButtons.forEach(item=>item.classList.toggle('active',Number(item.dataset.serviceStepButton)<=currentStep));prev.hidden=currentStep===1;next.hidden=currentStep===3;submit.hidden=currentStep!==3;scrollArea?.scrollTo({top:0,behavior:'smooth'})};
 const syncOrigin=()=>{const vehicle=serviceCreateForm.querySelector('[name="origem_item"]:checked')?.value==='veiculo';vehicleFields.hidden=!vehicle;systemFields.hidden=vehicle};
 const filterCatalog=()=>{const type=vehicleType.value,brandId=brand.value,familyId=family.value;[...family.options].forEach(option=>{if(!option.value)return;option.hidden=(!!brandId&&option.dataset.brand!==brandId)||(!!type&&option.dataset.vehicleType!==type)});if(family.selectedOptions[0]?.hidden)family.value='';[...model.options].forEach(option=>{if(!option.value)return;option.hidden=(!!family.value&&option.dataset.family!==family.value)||(!!brandId&&option.dataset.brand!==brandId)||(!!type&&option.dataset.vehicleType!==type)});if(model.selectedOptions[0]?.hidden)model.value='';[family,model].forEach(select=>select._refreshSearchable?.())};
 const reset=()=>{serviceCreateForm.reset();serviceCreateForm.querySelector('[name="id"]').value='';mode.value='submit';document.querySelector('[data-service-create-title]').textContent='Abrir chamado';fileList.textContent='';syncOrigin();filterCatalog();serviceCreateForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());setStep(1)};
 const open=()=>{backdrop.hidden=false;backdrop.classList.add('open');document.body.style.overflow='hidden';setTimeout(()=>serviceCreateForm.querySelector('.service-create-step.active .searchable-select-input,.service-create-step.active input:not([type="hidden"]),.service-create-step.active textarea')?.focus(),80)};
 const close=()=>{backdrop.classList.remove('open');backdrop.hidden=true;document.body.style.overflow=''};
 const validateStep=()=>{const active=steps[currentStep-1],origin=serviceCreateForm.querySelector('[name="origem_item"]:checked')?.value;if(currentStep===1&&!serviceCreateForm.querySelector('[name="empresa_id"]').value){serviceCreateForm.querySelector('[name="empresa_id"]')._refreshSearchable?.();return false}if(currentStep===2&&origin==='veiculo'){for(const field of [brand,family,model])if(!field.value){field._refreshSearchable?.();field.closest('.searchable-select')?.querySelector('input')?.focus();return false}}return [...active.querySelectorAll('[required]')].every(field=>field.reportValidity())};
 document.querySelectorAll('[data-service-create-open]').forEach(button=>button.addEventListener('click',()=>{reset();open()}));
 document.querySelectorAll('[data-service-create-close]').forEach(button=>button.addEventListener('click',close));backdrop.addEventListener('click',event=>{if(event.target===backdrop)close()});
 next.addEventListener('click',()=>{if(validateStep())setStep(currentStep+1)});prev.addEventListener('click',()=>setStep(currentStep-1));stepButtons.forEach(button=>button.addEventListener('click',()=>{const target=Number(button.dataset.serviceStepButton);if(target<currentStep||validateStep())setStep(target)}));
 originInputs.forEach(input=>input.addEventListener('change',syncOrigin));[vehicleType,brand,family].forEach(select=>select.addEventListener('change',filterCatalog));
 files.addEventListener('change',()=>{fileList.innerHTML=[...files.files].map(file=>`<span><i class="bi bi-paperclip"></i>${file.name}</span>`).join('')});
 draft.addEventListener('click',()=>{mode.value='draft';serviceCreateForm.noValidate=true;serviceCreateForm.requestSubmit()});submit.addEventListener('click',()=>{mode.value='submit';serviceCreateForm.noValidate=false});
 document.querySelectorAll('[data-service-draft]').forEach(button=>button.addEventListener('click',()=>{reset();const data=JSON.parse(button.dataset.serviceDraft||'{}');Object.entries(data).forEach(([name,value])=>{const field=serviceCreateForm.querySelector(`[name="${name}"]`);if(!field)return;if(field.type==='radio'){serviceCreateForm.querySelector(`[name="${name}"][value="${value}"]`)?.click()}else field.value=value??''});document.querySelector('[data-service-create-title]').textContent='Continuar rascunho';syncOrigin();filterCatalog();serviceCreateForm.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());open()}));
}

const serviceDetail=document.querySelector('[data-service-detail]');
if(serviceDetail){
 const tabs=serviceDetail.querySelectorAll('[data-service-tab]'),panels=serviceDetail.querySelectorAll('[data-service-panel]');
 tabs.forEach(tab=>tab.addEventListener('click',()=>{const target=tab.dataset.serviceTab;tabs.forEach(item=>item.classList.toggle('active',item===tab));panels.forEach(panel=>panel.classList.toggle('active',panel.dataset.servicePanel===target));const url=new URL(location.href);url.searchParams.set('tab',target);history.replaceState(null,'',url)}));
 const recurring=serviceDetail.querySelector('[data-service-recurring]'),parent=serviceDetail.querySelector('[data-service-parent]');
 const syncRecurring=()=>{if(!parent)return;parent.hidden=!recurring?.checked;const select=parent.querySelector('select');if(select){select.required=!!recurring?.checked;if(!recurring?.checked)select.value='';select._refreshSearchable?.()}};
 recurring?.addEventListener('change',syncRecurring);syncRecurring();
}

const dynamicTableNormalize=value=>(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/\s+/g,' ').trim();
document.querySelectorAll('.panel .table-wrap').forEach(wrapper=>{
 const table=wrapper.querySelector(':scope > table'),body=table?.tBodies?.[0],panel=wrapper.closest('.panel');
 if(!body||table.closest('.modal')||table.hasAttribute('data-dynamic-table-disabled'))return;
 const rows=Array.from(body.rows).filter(row=>!row.querySelector('.table-empty'));
 if(!rows.length)return;
 const headerCells=Array.from(table.tHead?.rows?.[0]?.cells||[]);if(!headerCells.length)return;
 const oldFilter=panel.querySelector('form.table-filters,form.service-filters,form.sector-filters,form.family-table-filters,form.model-table-filters,form.video-filters,form.fleet-filters,form.report-filters');
 const oldLocalFilter=wrapper.previousElementSibling?.classList.contains('panel-head')&&wrapper.previousElementSibling.querySelector('[data-table-search]')?wrapper.previousElementSibling:null;
 const initialSearch=oldFilter?.querySelector('input[name="q"]')?.value||oldLocalFilter?.querySelector('[data-table-search]')?.value||'';
 if(oldFilter)oldFilter.hidden=true;
 if(oldLocalFilter)oldLocalFilter.hidden=true;

 const toolbar=document.createElement('div');toolbar.className='dynamic-table-toolbar';
 toolbar.innerHTML='<label class="dynamic-table-search"><i class="bi bi-search"></i><input type="search" placeholder="Buscar na tabela..." autocomplete="off" aria-label="Busca geral na tabela"></label><div class="dynamic-table-size"><span>Linhas</span><select aria-label="Quantidade de linhas por página"><option>5</option><option selected>10</option><option>25</option><option>50</option><option>100</option></select></div><button type="button" class="dynamic-table-clear" aria-label="Limpar todos os filtros" title="Limpar filtros"><i class="bi bi-x-lg"></i></button>';
 wrapper.before(toolbar);
 const globalSearch=toolbar.querySelector('input'),perPageSelect=toolbar.querySelector('select'),clearButton=toolbar.querySelector('button');
 globalSearch.value=initialSearch;

 const filterRow=document.createElement('tr');filterRow.className='dynamic-column-filters';
 const columnInputs=headerCells.map((header,index)=>{
  const cell=document.createElement('th'),label=header.textContent.trim(),normalized=dynamicTableNormalize(label),skip=!label||normalized==='acoes'||normalized==='acao'||header.querySelector('input[type="checkbox"]');
  if(skip){cell.className='no-column-filter';filterRow.append(cell);return null}
  const input=document.createElement('input');input.type='search';input.placeholder=`Filtrar ${label}`;input.autocomplete='off';input.setAttribute('aria-label',`Filtrar coluna ${label}`);input.dataset.column=String(index);cell.append(input);filterRow.append(cell);return input;
 });
 table.tHead.append(filterRow);

 const rowData=rows.map(row=>{const values=Array.from(row.cells).map(cell=>dynamicTableNormalize(cell.innerText));return {row,values,text:values.join(' ')}});
 let page=1,perPage=10,filtered=rowData;
 let pagination=wrapper.nextElementSibling?.classList.contains('pagination')?wrapper.nextElementSibling:panel.querySelector('.pagination');
 if(!pagination){pagination=document.createElement('div');pagination.className='pagination';wrapper.after(pagination)}
 pagination.classList.add('dynamic-table-pagination');pagination.replaceChildren();
 const summary=document.createElement('span'),nav=document.createElement('nav');nav.className='page-buttons';pagination.append(summary,nav);
 const emptyRow=document.createElement('tr');emptyRow.className='dynamic-table-empty';emptyRow.hidden=true;const emptyCell=document.createElement('td');emptyCell.colSpan=headerCells.length;emptyCell.innerHTML='<div class="table-empty"><i class="bi bi-search"></i><strong>Nenhum registro encontrado</strong><span>Altere ou limpe os filtros para visualizar outros resultados.</span></div>';emptyRow.append(emptyCell);body.append(emptyRow);

 const render=()=>{
  const pages=Math.max(1,Math.ceil(filtered.length/perPage));page=Math.min(page,pages);
  const visible=new Set(filtered.slice((page-1)*perPage,page*perPage).map(item=>item.row));
  rows.forEach(row=>row.hidden=!visible.has(row));
  emptyRow.hidden=filtered.length!==0;
  const start=filtered.length?(page-1)*perPage+1:0,end=Math.min(page*perPage,filtered.length);
  summary.textContent=`Mostrando ${start}–${end} de ${filtered.length} registro${filtered.length===1?'':'s'}`;
  nav.innerHTML='';
  const addButton=(label,target,active=false,icon='')=>{const button=document.createElement('button');button.type='button';button.classList.toggle('active',active);button.innerHTML=icon?`<i class="bi ${icon}"></i>`:label;button.disabled=target<1||target>pages;button.setAttribute('aria-label',icon?(target<page?'Página anterior':'Próxima página'):`Página ${target}`);button.addEventListener('click',()=>{page=target;render();wrapper.scrollIntoView({block:'nearest',behavior:'smooth'})});nav.append(button)};
  addButton('',page-1,false,'bi-chevron-left');
  for(let current=Math.max(1,page-2);current<=Math.min(pages,page+2);current++)addButton(String(current),current,current===page);
  addButton('',page+1,false,'bi-chevron-right');
 };
 const applyFilters=()=>{
  const general=dynamicTableNormalize(globalSearch.value),columns=columnInputs.map(input=>dynamicTableNormalize(input?.value||''));
  filtered=rowData.filter(item=>(!general||item.text.includes(general))&&columns.every((value,index)=>!value||(item.values[index]||'').includes(value)));
  page=1;render();
 };
 globalSearch.addEventListener('input',applyFilters);
 columnInputs.forEach(input=>input?.addEventListener('input',applyFilters));
 perPageSelect.addEventListener('change',()=>{perPage=Number(perPageSelect.value)||10;page=1;render()});
 clearButton.addEventListener('click',()=>{globalSearch.value='';columnInputs.forEach(input=>{if(input)input.value=''});applyFilters();globalSearch.focus()});
 applyFilters();
});
})();
