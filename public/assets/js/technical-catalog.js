(()=>{
 const root=document.querySelector('[data-technical-catalog]');if(!root)return;
 const form=root.querySelector('[data-catalog-filters]'),search=form.querySelector('[name="q"]'),type=form.querySelector('[name="tipo"]'),brand=form.querySelector('[name="marca"]'),family=form.querySelector('[name="familia"]'),model=form.querySelector('[name="modelo"]');
 const cards=Array.from(document.querySelectorAll('[data-catalog-card]')),empty=document.querySelector('[data-catalog-empty]'),resultCount=root.querySelector('[data-catalog-result-count]');
 const compareBar=document.querySelector('[data-catalog-compare-bar]'),selectionArea=document.querySelector('[data-catalog-selection]'),compareButtons=Array.from(document.querySelectorAll('[data-catalog-open-comparison]')),compareCounts=Array.from(document.querySelectorAll('[data-catalog-compare-count]'));
 const selected=new Set,models=new Map(cards.map(card=>[String(card.dataset.modelId),JSON.parse(card.dataset.model||'{}')]));
 const saved=document.querySelector('[data-catalog-saved]'),saveButton=saved?.querySelector('[data-catalog-save]'),savedNotice=saved?.querySelector('[data-catalog-saved-notice]');let pendingDelete=null;
 const normalize=value=>(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
 const toast=message=>{const el=document.querySelector('#toast');if(!el)return;el.textContent=message;el.classList.add('show');setTimeout(()=>el.classList.remove('show'),3000)};
 const open=id=>{if(typeof openModal==='function')openModal(id)};
 const syncOptions=()=>{
   const typeId=type.value,brandId=brand.value,familyId=family.value;
   Array.from(family.options).forEach(option=>{if(option.value)option.hidden=(!!typeId&&option.dataset.type!==typeId)||(!!brandId&&option.dataset.brand!==brandId)});
   if(family.selectedOptions[0]?.hidden)family.value='';
   Array.from(model.options).forEach(option=>{if(option.value)option.hidden=(!!typeId&&option.dataset.type!==typeId)||(!!brandId&&option.dataset.brand!==brandId)||(!!family.value&&option.dataset.family!==family.value)});
   if(model.selectedOptions[0]?.hidden)model.value='';
   family._refreshSearchable?.();model._refreshSearchable?.();
 };
 const applyFilters=()=>{
   syncOptions();const query=normalize(search.value.trim()),typeId=type.value,brandId=brand.value,familyId=family.value,modelId=model.value;let visible=0;
   cards.forEach(card=>{const data=models.get(card.dataset.modelId),haystack=normalize([data.marca,data.familia,data.nome,data.descricao,data.motor,data.potencia,data.torque,data.transmissao,data.pbt,data.pbtc,data.relacao_reducao,data.preco,data.preco_variante,...Object.values(data.extras||{})].join(' '));const show=(!query||haystack.includes(query))&&(!typeId||card.dataset.type===typeId)&&(!brandId||card.dataset.brand===brandId)&&(!familyId||card.dataset.family===familyId)&&(!modelId||card.dataset.modelId===modelId);card.hidden=!show;if(show)visible++});
   resultCount.textContent=`${visible} modelo${visible===1?'':'s'}`;empty.hidden=visible>0;
   const params=new URLSearchParams;if(search.value.trim())params.set('q',search.value.trim());if(typeId)params.set('tipo',typeId);if(brandId)params.set('marca',brandId);if(familyId)params.set('familia',familyId);if(modelId)params.set('modelo',modelId);history.replaceState(null,'',`${location.pathname}${params.size?'?'+params.toString():''}`);
 };
 const refreshComparison=()=>{
   if(saveButton)saveButton.disabled=selected.size<2;
   const ids=Array.from(selected);compareBar.hidden=ids.length===0;compareCounts.forEach(el=>el.textContent=String(ids.length));compareButtons.forEach(button=>button.disabled=ids.length<2);selectionArea.innerHTML='';
   ids.forEach(id=>{const data=models.get(id),chip=document.createElement('span');chip.className='compare-chip';if(data.imagem){const image=document.createElement('img');image.src=data.imagem;image.alt='';chip.append(image)}else{const placeholder=document.createElement('span');placeholder.className='chip-placeholder';placeholder.innerHTML='<i class="bi bi-truck-front"></i>';chip.append(placeholder)}const name=document.createElement('strong');name.textContent=data.nome;chip.append(name);const remove=document.createElement('button');remove.type='button';remove.setAttribute('aria-label',`Remover ${data.nome} da comparação`);remove.innerHTML='<i class="bi bi-x-lg"></i>';remove.addEventListener('click',()=>setSelected(id,false));chip.append(remove);selectionArea.append(chip)});
 };
 const setSelected=(id,checked)=>{const card=cards.find(item=>item.dataset.modelId===String(id)),input=card?.querySelector('[data-catalog-select]');if(checked&&selected.size>=5&&!selected.has(String(id))){if(input)input.checked=false;toast('Selecione no máximo 5 modelos por comparação.');return}checked?selected.add(String(id)):selected.delete(String(id));if(input)input.checked=checked;card?.classList.toggle('selected',checked);refreshComparison()};
 cards.forEach(card=>card.querySelector('[data-catalog-select]')?.addEventListener('change',event=>setSelected(card.dataset.modelId,event.target.checked)));
 const specRows=data=>[['Marca',data.marca],['Família',data.familia],['Preço',data.preco],['Referência do preço',data.preco_variante],['Ano-modelo do preço',data.preco_ano_modelo],['Motor',data.motor],['Potência',data.potencia],['Torque',data.torque],['Transmissão',data.transmissao],['PBT',data.pbt],['PBTC',data.pbtc],['Relação de redução',data.relacao_reducao],['Treinamentos publicados',String(data.videos??0)]];
 const setDocumentLink=(link,data,pdfLabel)=>{
   const html=data.documento_formato==='html',icon=document.createElement('i');
   icon.className=html?'bi bi-box-arrow-up-right':'bi bi-file-earmark-pdf';
   icon.setAttribute('aria-hidden','true');
   link.href=data.documento;
   link.replaceChildren(icon,html?' Ficha técnica (HTML)':` ${pdfLabel}`);
 };
 const showSpecifications=data=>{
   const modal=document.querySelector('#catalog-spec-modal'),image=modal.querySelector('[data-catalog-spec-image]');image.innerHTML='';if(data.imagem){const vehicleImage=document.createElement('img');vehicleImage.src=data.imagem;vehicleImage.alt='';image.append(vehicleImage)}else image.innerHTML='<i class="bi bi-truck-front"></i>';modal.querySelector('[data-catalog-spec-brand]').textContent=`${data.marca} · ${data.familia}`;modal.querySelector('[data-catalog-spec-title]').textContent=data.nome;modal.querySelector('[data-catalog-spec-description]').textContent=data.descricao||'Especificações cadastradas para este modelo.';
   const grid=modal.querySelector('[data-catalog-spec-grid]');grid.innerHTML='';specRows(data).forEach(([label,value])=>{const item=document.createElement('span');item.className='catalog-spec-item';const small=document.createElement('small');small.textContent=label;const strong=document.createElement('strong');strong.textContent=value||'Não informado';item.append(small,strong);grid.append(item)});
   const extras=modal.querySelector('[data-catalog-spec-extras]'),extraGrid=extras.querySelector('div');extraGrid.innerHTML='';Object.entries(data.extras||{}).forEach(([label,value])=>{const item=document.createElement('span'),small=document.createElement('small'),strong=document.createElement('b');small.textContent=label;strong.textContent=value;item.append(small,strong);extraGrid.append(item)});extras.hidden=!extraGrid.children.length;
   const source=modal.querySelector('[data-catalog-source]'),documentLink=modal.querySelector('[data-catalog-document]');source.hidden=!(data.preco_fonte||data.fonte);if(data.preco_fonte||data.fonte)source.href=data.preco_fonte||data.fonte;documentLink.hidden=!data.documento;if(data.documento)setDocumentLink(documentLink,data,'Abrir ficha técnica');open('#catalog-spec-modal');
 };
 cards.forEach(card=>card.querySelector('[data-catalog-spec]')?.addEventListener('click',()=>showSpecifications(models.get(card.dataset.modelId))));
 const comparisonRows=[['Marca','marca'],['Família','familia'],['Tipo de veículo','Tipo de veículo'],['Preço oficial','preco'],['Referência do preço','preco_variante'],['Motor','motor'],['Potência','potencia'],['Torque','torque'],['Transmissão','transmissao'],['PBT','pbt'],['PBTC','pbtc'],['Relação de redução','relacao_reducao'],['Entre-eixos','Entre-eixos'],['Energia','Energia'],['Configuração / tração','Configuração'],['Tipo de carroceria','Tipo de carroceria'],['Norma de emissões','Norma de emissões'],['Bateria','Bateria'],['Autonomia','Autonomia'],['Carregamento','Carregamento'],['Capacidade de passageiros','Capacidade de passageiros'],['Comprimento','Comprimento'],['Mercado / aplicação','Mercado']];
 const comparisonPreviewLimit=72;
 const renderComparisonValue=(cell,value)=>{
   const full=String(value||'Não informado'),compact=full.replace(/\s+/gu,' ').trim(),characters=Array.from(compact);
   if(characters.length<=comparisonPreviewLimit){cell.textContent=full;return}
   const prefix=characters.slice(0,comparisonPreviewLimit-1).join('');
   const boundary=prefix.lastIndexOf(' '),preview=boundary>prefix.length/2?prefix.slice(0,boundary):prefix;
   const details=document.createElement('details'),summary=document.createElement('summary'),snippet=document.createElement('span'),show=document.createElement('span'),hide=document.createElement('span'),content=document.createElement('div');
   details.className='comparison-value';snippet.className='comparison-value-preview';
   show.className='comparison-value-show';hide.className='comparison-value-hide';content.className='comparison-value-full';
   snippet.textContent=preview.trimEnd()+'…';show.textContent='Ver completo';hide.textContent='Recolher';content.textContent=full;
   summary.append(snippet,show,hide);details.append(summary,content);cell.append(details);
 };
 const showComparison=()=>{
   const chosen=Array.from(selected).map(id=>models.get(id)).filter(Boolean);
   if(chosen.length<2)return;
   const wrap=document.querySelector('[data-comparison-table]'),table=document.createElement('table');
   table.className='comparison-table';table.style.setProperty('--comparison-count',String(chosen.length));
   const columns=document.createElement('colgroup'),specColumn=document.createElement('col');
   specColumn.className='comparison-spec-column';columns.append(specColumn);
   chosen.forEach(()=>columns.append(document.createElement('col')));table.append(columns);
   const thead=document.createElement('thead'),headRow=document.createElement('tr'),blank=document.createElement('th');
   blank.scope='col';blank.textContent='Especificação';headRow.append(blank);
   chosen.forEach(data=>{
     const th=document.createElement('th'),box=document.createElement('div');th.scope='col';box.className='comparison-model-head';
     if(data.imagem){const img=document.createElement('img');img.src=data.imagem;img.alt='';box.append(img)}
     else{const ph=document.createElement('span');ph.className='comparison-placeholder';ph.innerHTML='<i class="bi bi-truck-front"></i>';box.append(ph)}
     const familyName=document.createElement('span'),name=document.createElement('strong');
     familyName.textContent=`${data.marca} · ${data.familia}`;name.textContent=data.nome;
     box.append(familyName,name);th.append(box);headRow.append(th);
   });
   thead.append(headRow);table.append(thead);
   const tbody=document.createElement('tbody');
   comparisonRows.forEach(([label,key])=>{
     const values=chosen.map(data=>data[key]??data.extras?.[key]??'Não informado');
     const optional=!['Marca','Família','Motor','Potência','Torque','Transmissão','PBT / capacidade','Entre-eixos'].includes(label);
     if(optional&&values.every(value=>!value||value==='Não informado'))return;
     const tr=document.createElement('tr'),th=document.createElement('th');th.scope='row';th.textContent=label;tr.append(th);
     values.forEach(value=>{const td=document.createElement('td');renderComparisonValue(td,value);tr.append(td)});tbody.append(tr);
   });
   const documentRow=document.createElement('tr'),documentTitle=document.createElement('th');
   documentTitle.scope='row';documentTitle.textContent='Ficha técnica';documentRow.append(documentTitle);
   chosen.forEach(data=>{
     const td=document.createElement('td');
     if(data.documento){const link=document.createElement('a');link.className='comparison-document';link.target='_blank';link.rel='noopener';setDocumentLink(link,data,'Abrir especificações');td.append(link)}
     else td.textContent='Não disponível';
     documentRow.append(td);
   });
   tbody.append(documentRow);table.append(tbody);wrap.replaceChildren(table);open('#catalog-comparison-modal');
 };
 for(const item of models.values())for(const label of Object.keys(item.extras||{}))if(!comparisonRows.some(r=>r[0]===label))comparisonRows.push([label,label]);
 const exportActions=document.querySelector('#catalog-comparison-modal .modal-actions');for(const [format,label] of [['xlsx','Exportar Excel'],['html','Visualizar HTML']]){const button=document.createElement('button');button.type='button';button.className='btn secondary';button.textContent=label;button.addEventListener('click',()=>{const f=document.createElement('form');f.method='post';f.target='_blank';f.action=document.querySelector('[data-catalog-export-endpoint]').value;for(const [name,value] of [['csrf',document.querySelector('[data-catalog-saved]').dataset.csrf],['formato',format],...[...selected].map(id=>['modelos[]',id])]){const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;f.append(input);}document.body.append(f);f.submit();f.remove();});exportActions?.prepend(button);}
 compareButtons.forEach(button=>button.addEventListener('click',showComparison));
 if(saved){
  const notify=(text,error=false)=>{savedNotice.textContent=text;savedNotice.className=error?'alert error':'';};
  const request=async data=>{const body=new FormData();body.set('csrf',saved.dataset.csrf);for(const [key,value] of Object.entries(data)){if(Array.isArray(value))value.forEach(v=>body.append(key+'[]',v));else body.set(key,value);}const response=await fetch(saved.dataset.endpoint,{method:'POST',body});let result;try{result=await response.json();}catch{throw new Error('Sua sessão expirou ou o serviço está indisponível. Atualize a página.');}if(!response.ok||!result.ok)throw new Error(result.message||'Não foi possível concluir.');return result.items;};
  const render=items=>{const list=saved.querySelector('[data-catalog-saved-list]');list.replaceChildren();if(!items.length){const p=document.createElement('p');p.textContent='Você ainda não salvou comparações.';list.append(p);}items.forEach(item=>{const row=document.createElement('div');row.style.cssText='display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:12px;border:1px solid var(--line);border-radius:10px';const title=document.createElement('strong');title.textContent=item.nome;title.style.marginRight='auto';const openButton=document.createElement('button');openButton.type='button';openButton.className='btn secondary';openButton.textContent='Abrir comparação';openButton.addEventListener('click',()=>{const available=(item.modelos||[]).map(String).filter(id=>models.has(id));if(available.length<2){notify('Esta comparação tem menos de dois modelos disponíveis. Os veículos podem ter sido inativados.',true);return;}[...selected].forEach(id=>setSelected(id,false));available.forEach(id=>setSelected(id,true));notify(available.length===item.modelos.length?'Comparação carregada.':'Alguns modelos não estão mais disponíveis; exibindo os demais.');showComparison();});const remove=document.createElement('button');remove.type='button';remove.className='btn secondary';remove.textContent='Excluir';remove.addEventListener('click',()=>{pendingDelete=item.id;window.openModal?.('#catalog-saved-delete-modal');});row.append(title,openButton,remove);list.append(row);});};
  request({action:'list'}).then(render).catch(e=>notify(e.message,true));
  saveButton.addEventListener('click',async()=>{saveButton.disabled=true;try{const name=saved.querySelector('[data-catalog-saved-name]').value.trim();if(!name)throw new Error('Informe um nome para a comparação.');render(await request({action:'save',nome:name,modelos:[...selected]}));notify('Comparação salva na sua conta.');}catch(e){notify(e.message,true);}finally{saveButton.disabled=selected.size<2;}});
  const confirm=document.querySelector('[data-catalog-saved-delete-confirm]');confirm?.addEventListener('click',async()=>{if(!pendingDelete)return;confirm.disabled=true;try{render(await request({action:'delete',id:pendingDelete}));pendingDelete=null;notify('Comparação removida.');window.closeModal?.(document.querySelector('#catalog-saved-delete-modal'));}catch(e){notify(e.message,true);window.closeModal?.(document.querySelector('#catalog-saved-delete-modal'));}finally{confirm.disabled=false;}});
 }
 form.addEventListener('submit',event=>event.preventDefault());search.addEventListener('input',applyFilters);type.addEventListener('change',()=>{family.value='';model.value='';applyFilters()});brand.addEventListener('change',()=>{family.value='';model.value='';applyFilters()});family.addEventListener('change',()=>{model.value='';applyFilters()});model.addEventListener('change',applyFilters);form.querySelector('[data-catalog-clear]').addEventListener('click',()=>{form.reset();form.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());applyFilters()});
 const initial=new URLSearchParams(location.search);search.value=initial.get('q')||'';type.value=initial.get('tipo')||'';brand.value=initial.get('marca')||'';syncOptions();family.value=initial.get('familia')||'';syncOptions();model.value=initial.get('modelo')||'';form.querySelectorAll('select').forEach(select=>select._refreshSearchable?.());applyFilters();(initial.get('comparar')||'').split(',').filter(Boolean).slice(0,5).forEach(id=>{if(models.has(String(id)))setSelected(String(id),true)});refreshComparison();if(initial.get('abrir_comparacao')==='1'&&selected.size>=2)setTimeout(showComparison,180);
})();
