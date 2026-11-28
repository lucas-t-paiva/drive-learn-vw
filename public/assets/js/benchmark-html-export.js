(() => {
  const root = document.querySelector('.benchmark-page');
  const button = root?.querySelector('[data-export-benchmark-html]');
  if (!button) return;
  button.innerHTML = '<i class="bi bi-eye"></i> Visualizar HTML';
  const read = id => { try { return JSON.parse(document.getElementById(id)?.textContent || '[]'); } catch { return []; } };
  const values = read('benchmark-values-data');
  const configs = read('benchmark-config-data');
  const analyses = read('benchmark-analyses-data');
  const safe = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const url = value => {
    if (!value) return '';
    try {
      const path = String(value).trim();
      const base = root.dataset.baseUrl.replace(/\/?$/, '/');
      const resolved = new URL(/^https?:\/\//i.test(path) ? path : path.replace(/^\/+/, ''), base);
      return /^https?:$/.test(resolved.protocol) ? resolved.href : '';
    } catch { return ''; }
  };
  const valueText = item => {
    if (!item) return 'Não informado';
    if (item.status_dado === 'nao_aplicavel') return 'Não aplicável';
    if (item.atributo_tipo === 'booleano' && item.valor_booleano != null) return Number(item.valor_booleano) ? 'Sim' : 'Não';
    if (item.valor_numero != null && item.valor_numero !== '') return `${Number(item.valor_numero).toLocaleString('pt-BR', {maximumFractionDigits:4})}${item.unidade ? ` ${item.unidade}` : ''}`;
    return item.valor_texto || 'Não informado';
  };
  button.addEventListener('click', () => {
    const selectors = [...root.querySelectorAll('[data-compare-config]')];
    const ids = [...new Set(selectors.map(s => Number(s.value)).filter(Boolean))];
    const selected = ids.map(id => configs.find(c => Number(c.id) === id)).filter(Boolean);
    if (!selectors[0]?.value || selected.length < 2) { alert('Selecione a referência VWCO e pelo menos um concorrente.'); return; }
    const onlyDiff = root.querySelector('[data-only-differences]')?.checked;
    const hideEmpty = root.querySelector('[data-hide-empty]')?.checked;
    const entries = new Map();
    values.forEach(item => {
      if (!ids.includes(Number(item.configuracao_id))) return;
      const category = item.categoria_nome || 'Outros componentes';
      if (!entries.has(category)) entries.set(category, new Map());
      const attributes = entries.get(category);
      if (!attributes.has(item.atributo_id)) attributes.set(item.atributo_id, {name:item.atributo_nome, byConfig:new Map()});
      attributes.get(item.atributo_id).byConfig.set(Number(item.configuracao_id), item);
    });
    const image = (src, alt) => src ? `<img src="${safe(src)}" alt="${safe(alt)}">` : '<div class="no-image">Nenhuma foto vinculada</div>';
    const photosFor = c => values.filter(v => Number(v.configuracao_id) === Number(c.id)).flatMap(v => v.gallery || []).filter(e => e.tipo === 'imagem' && url(e.arquivo || e.url));
    const photoButton = (src, caption) => `<button class="photo" type="button" data-photo="${safe(src)}" data-caption="${safe(caption)}" aria-label="Ampliar imagem">${image(src, caption)}</button>`;
    const cards = selected.map((c, i) => {
      const photos = photosFor(c), cover = url(c.imagem_capa || c.modelo_imagem), hero = cover || url(photos[0]?.arquivo || photos[0]?.url);
      return `<article class="vehicle"><div class="vehicle-image">${hero ? photoButton(hero, `${c.marca_nome} ${c.modelo_nome}`) : image('', '')}</div><div class="vehicle-copy"><small>${i ? `CONCORRENTE ${i}` : 'REFERÊNCIA VWCO'}</small><h2>${safe(c.marca_nome)}<br>${safe(c.modelo_nome)}</h2><p>${safe(c.nome)}</p><div class="chips">${[c.ano_modelo,c.tracao,c.cabine,c.mercado].filter(Boolean).map(x=>`<span>${safe(x)}</span>`).join('')}</div>${photos.length ? `<div class="gallery vehicle-gallery">${photos.map(e => photoButton(url(e.arquivo || e.url), e.legenda || e.titulo || c.modelo_nome)).join('')}</div>` : ''}</div></article>`;
    }).join('');
    let count = 0;
    const sections = [...entries].map(([category, attributes]) => {
      const rows = [...attributes.values()].map(attribute => {
        const cells = selected.map(c => attribute.byConfig.get(Number(c.id)));
        if (hideEmpty && cells.every(v => !v)) return '';
        if (onlyDiff && new Set(cells.map(valueText)).size < 2) return '';
        count++;
        return `<article class="attribute"><h4>${safe(attribute.name)}</h4><div class="attribute-grid">${cells.map((item, i) => {
          const gallery = (item?.gallery || []).filter(e => e.tipo === 'imagem' && url(e.arquivo || e.url));
          const links = (item?.gallery || []).filter(e => e.tipo !== 'imagem' && url(e.url || e.arquivo));
          return `<div class="value-card"><div class="value-head"><b>${safe(selected[i].marca_nome)} · ${safe(selected[i].modelo_nome)}</b><span>${safe(item?.status_revisao?.replaceAll('_',' ') || 'sem registro')}</span></div><strong class="value">${safe(valueText(item))}</strong>${item?.observacao ? `<p>${safe(item.observacao)}</p>` : ''}<div class="meta">${item ? `${safe(item.origem?.replaceAll('_',' ') || 'origem não indicada')} · ${safe(item.confianca ?? 0)}% de confiança` : 'Aguardando observação'}</div>${gallery.length ? `<div class="gallery">${gallery.map(e => `<button class="photo" type="button" data-photo="${safe(url(e.arquivo || e.url))}" data-caption="${safe(e.legenda || e.titulo || attribute.name)}" aria-label="Ampliar imagem">${image(url(e.arquivo || e.url), e.legenda || e.titulo || attribute.name)}</button>`).join('')}</div>` : ''}${links.length ? `<div class="links">${links.map(e => `<a href="${safe(url(e.url || e.arquivo))}" target="_blank" rel="noopener noreferrer">${safe(e.titulo || 'Abrir fonte')}</a>`).join('')}</div>` : ''}</div>`;
        }).join('')}</div></article>`;
      }).filter(Boolean).join('');
      return rows ? `<section class="category"><div class="category-title"><span>COMPONENTES</span><h3>${safe(category)}</h3></div>${rows}</section>` : '';
    }).filter(Boolean).join('');
    const relevant = analyses.filter(a => {
      const linked = String(a.configuracoes_ids || '').split(',').map(Number);
      return selected.some(c => linked.includes(Number(c.id)));
    });
    const insights = relevant.map(a => `<article class="insight"><div><span>${safe(a.tipo?.replaceAll('_',' ') || 'Análise')}</span><span>${safe(a.prioridade || '')}</span></div><h3>${safe(a.titulo)}</h3>${[['Fato observado',a.fato_observado],['Fala registrada',a.citacao_motorista],['Interpretação técnica',a.interpretacao_tecnica],['Próximo passo',a.proximo_passo]].filter(x=>x[1]).map(([title,body])=>`<p><b>${title}</b>${safe(body)}</p>`).join('')}<small>${safe(a.origem_analise?.replaceAll('_',' ') || 'manual')} · ${safe(a.status?.replaceAll('_',' ') || '')} · ${safe(a.area_responsavel || 'Área a definir')}</small></article>`).join('');
    const date = new Date();
    const css = `:root{font-family:Inter,Segoe UI,Arial,sans-serif;color:#142944;background:#f3f8fc}*{box-sizing:border-box}body{margin:0}header{background:linear-gradient(115deg,#001d48,#005d9f 70%,#098ac4);color:white;padding:28px max(24px,calc((100vw - 1440px)/2))}header small,.category-title span{letter-spacing:.15em;font-size:11px;font-weight:800}header h1{margin:7px 0;font-size:clamp(27px,4vw,42px)}header p{margin:0;color:#cde6f6}.shell{max-width:1440px;margin:auto;padding:26px 24px 60px}.toolbar{display:flex;justify-content:space-between;gap:14px;align-items:center;margin-bottom:20px;color:#526a82}.toolbar button{padding:10px 16px;border:1px solid #b9d2e4;border-radius:9px;background:#fff;color:#005c9a;cursor:pointer}.vehicles{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:16px}.vehicle,.value-card,.insight{background:#fff;border:1px solid #d7e5f0;border-radius:17px;overflow:hidden;box-shadow:0 8px 24px #001e500d}.vehicle-image{height:220px;display:grid;place-items:center;background:linear-gradient(145deg,#eaf5fc,#fff)}.vehicle-image img{width:100%;height:100%;object-fit:contain;padding:12px}.no-image{color:#789}.vehicle-copy{padding:18px}.vehicle-copy small{color:#0076b5;font-weight:800}.vehicle h2{font-size:20px;margin:8px 0}.vehicle p{color:#536a83;margin:0 0 14px}.chips{display:flex;flex-wrap:wrap;gap:6px}.chips span{background:#eaf5fb;padding:5px 9px;border-radius:20px;font-size:12px}.summary{margin:22px 0;padding:17px 20px;border-radius:15px;background:#e6f3fb;color:#12436b}.category{margin-top:28px}.category-title{border-bottom:2px solid #bfd8e8;margin-bottom:16px}.category-title span{color:#0076b5}.category-title h3{font-size:24px;margin:5px 0 12px}.attribute{margin:16px 0 22px}.attribute h4{font-size:18px;margin:0 0 10px}.attribute-grid{display:grid;grid-template-columns:repeat(var(--columns),minmax(0,1fr));gap:12px}.value-card{padding:16px;min-width:0}.value-head{display:flex;justify-content:space-between;gap:8px;font-size:12px;color:#49627b}.value-head span{text-transform:capitalize}.value{display:block;font-size:20px;color:#004f8b;margin:14px 0}.value-card p{white-space:pre-wrap;line-height:1.5}.meta{color:#73869a;font-size:12px;text-transform:capitalize}.gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:8px;margin-top:15px}.photo{height:100px;padding:3px;border:1px solid #d4e4ed;border-radius:9px;background:#f7fafc;cursor:zoom-in}.photo img{width:100%;height:100%;object-fit:contain}.links{margin-top:12px;display:grid;gap:5px}.links a{color:#006dac}.insights{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}.insight{padding:20px}.insight>div{display:flex;justify-content:space-between;color:#0076b5;text-transform:uppercase;font-size:11px;font-weight:800}.insight p{display:grid;gap:4px;white-space:pre-wrap}.insight small{color:#71849a;text-transform:capitalize}footer{margin-top:40px;border-top:1px solid #cbdce8;padding-top:16px;color:#647b91;font-size:12px}.lightbox{position:fixed;inset:0;background:#00152be8;display:none;place-items:center;z-index:20;padding:35px}.lightbox.open{display:grid}.lightbox img{max-width:95vw;max-height:82vh;object-fit:contain}.lightbox button{position:absolute;right:20px;top:15px;background:#fff;border:0;border-radius:50%;width:38px;height:38px;font-size:24px;cursor:pointer}.lightbox p{color:#fff;text-align:center}@media(max-width:1000px){.attribute-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.attribute-grid{grid-template-columns:1fr}.shell{padding:16px}.vehicle-image{height:180px}}@media print{body{background:white}.toolbar,.lightbox{display:none!important}.shell{max-width:none}.vehicle,.value-card,.insight,.attribute{break-inside:avoid}.gallery{grid-template-columns:repeat(3,1fr)}.photo{height:120px}}`;
    const html = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Benchmark comparativo · Drive Learn</title><style>${css}</style></head><body><header><small>DRIVE LEARN · INTELIGÊNCIA DE PRODUTO</small><h1>Benchmark comparativo de componentes</h1><p>Gerado em ${safe(date.toLocaleString('pt-BR'))} · Referência VWCO e ${selected.length-1} concorrente(s)</p></header><main class="shell" style="--columns:${selected.length}"><div class="toolbar"><span>Relatório interativo · As imagens são carregadas do catálogo público do sistema.</span><button onclick="window.print()">Imprimir relatório</button></div><div class="vehicles">${cards}</div><div class="summary"><strong>Resumo do recorte</strong><div>${count} atributos com dados · ${selected.length} configurações comparadas${onlyDiff?' · Somente diferenças':''}${hideEmpty?' · Vazios ocultos':''}. Ausência de registro não indica ausência do componente.</div></div>${sections || '<p>Nenhuma observação corresponde aos filtros selecionados.</p>'}${insights?`<section class="category"><div class="category-title"><span>INTERPRETAÇÃO HUMANA</span><h3>Análises relacionadas</h3></div><div class="insights">${insights}</div></section>`:''}<footer>Fonte: observações, evidências e análises cadastradas no Drive Learn. Confiança indica a qualidade do registro, não uma nota de desempenho. Verifique a data e a fonte original antes de concluir superioridade técnica.</footer></main><div class="lightbox" id="viewer" role="dialog" aria-label="Imagem ampliada"><button id="close" aria-label="Fechar">×</button><div><img id="full" alt=""><p id="caption"></p></div></div><script>document.querySelectorAll('[data-photo]').forEach(b=>b.addEventListener('click',()=>{document.getElementById('full').src=b.dataset.photo;document.getElementById('full').alt=b.dataset.caption;document.getElementById('caption').textContent=b.dataset.caption;document.getElementById('viewer').classList.add('open')}));document.getElementById('close').onclick=()=>document.getElementById('viewer').classList.remove('open');document.getElementById('viewer').addEventListener('click',e=>{if(e.target.id==='viewer')e.currentTarget.classList.remove('open')});document.addEventListener('keydown',e=>{if(e.key==='Escape')document.getElementById('viewer').classList.remove('open')});<\/script></body></html>`;
    const report = html.replace('</style>', '.vehicle-image .photo{width:100%;height:100%;border:0;border-radius:0;background:transparent}.vehicle-image .photo img{width:100%;height:100%;object-fit:contain}.vehicle-gallery{margin-top:16px}.toolbar-actions{display:flex;gap:8px;flex-wrap:wrap}@media print{.vehicle-gallery .photo{height:95px}} </style>')
      .replace('<button onclick="window.print()">Imprimir relatório</button>', '<div class="toolbar-actions"><button type="button" id="download-html">Baixar HTML</button><button type="button" onclick="window.print()">Imprimir relatório</button></div>')
      .replace('</body></html>', `<script>document.getElementById('download-html').addEventListener('click',()=>{const file=new Blob(['<!doctype html>'+document.documentElement.outerHTML],{type:'text/html;charset=utf-8'});const link=document.createElement('a');link.href=URL.createObjectURL(file);link.download='benchmark-drive-learn-${date.toISOString().slice(0,10)}.html';link.click();setTimeout(()=>URL.revokeObjectURL(link.href),60000)});<\/script></body></html>`);
    const blob = new Blob([report], {type:'text/html;charset=utf-8'});
    const href = URL.createObjectURL(blob);
    const preview = window.open(href, '_blank');
    if (!preview) {
      URL.revokeObjectURL(href);
      alert('O navegador bloqueou a prévia. Permita pop-ups para este site e tente novamente.');
      return;
    }
    setTimeout(() => URL.revokeObjectURL(href), 300000);
  });
})();
