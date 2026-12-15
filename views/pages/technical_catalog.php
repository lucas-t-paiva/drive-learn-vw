<?php
$catalogBrands=$technicalCatalog['brands']??[];
$catalogFamilies=$technicalCatalog['families']??[];
$catalogModels=$technicalCatalog['models']??[];
$catalogTotals=$technicalCatalog['totals']??[];
require_once __DIR__.'/../../app/catalog_fipe_module.php';
?> <input type="hidden" data-catalog-export-endpoint value="<?= url('catalogo-exportar') ?>"> <?php
$specLabels=[
    'tipo_veiculo'=>'Tipo de veículo','energia'=>'Energia','configuracao'=>'Configuração',
    'emissoes'=>'Norma de emissões','bateria'=>'Bateria','autonomia'=>'Autonomia',
    'capacidade_passageiros'=>'Capacidade de passageiros','comprimento'=>'Comprimento',
    'entre_eixos'=>'Entre-eixos','carregamento'=>'Carregamento','mercado'=>'Mercado',
    'tipo_carroceria'=>'Tipo de carroceria','imagem_escopo'=>'Escopo da imagem',
    'auditoria_status'=>'Situação da conferência',
    'grupo_fabricante'=>'Grupo fabricante','modelo_cabine'=>'Modelo de cabine',
    'cilindrada'=>'Cilindrada','potencia_nominal'=>'Potência nominal em kW',
    'pbt_legal'=>'PBT legal','pbt_tecnico'=>'PBT técnico','cmt'=>'CMT',
    'tanque_combustivel'=>'Tanque de combustível','capacidade_cacamba'=>'Capacidade da caçamba',
    'largura'=>'Largura','altura'=>'Altura','peso_ordem_marcha'=>'Peso em ordem de marcha',
    'observacao_fonte'=>'Observação da fonte',
];
$modelPayload=static function(array $model) use($specLabels):array {
    $specs=json_decode((string)($model['especificacoes']??''),true);
    if(!is_array($specs))$specs=[];
    $extra=[];
    foreach($specLabels as $key=>$label){$value=$specs[$key]??null;if($value!==null&&$value!=='')$extra[$label]=(string)$value;}
    foreach(model_extra_fields() as $def){$value=$specs[$def['chave']]??'';if($value!=='')$extra[$def['rotulo'].($def['unidade']?' ('.$def['unidade'].')':'')]=(string)$value;}
    if(!empty($model['fipe_codigo'])){
        $money=static fn($v)=>$v===null?'Não disponível na consulta':'R$ '.number_format((float)$v,2,',','.');
        $extra['FIPE usado (ano-modelo '.$model['fipe_ano'].')']=$money($model['fipe_usado']);
        $extra['FIPE zero km']=$money($model['fipe_zero']);
        $extra['Referência FIPE']=substr((string)$model['fipe_referencia'],0,7);
        $extra['Data de consulta FIPE']=$model['fipe_consulta'];
        $extra['Código FIPE']=$model['fipe_codigo'];$extra['Versão FIPE']=$model['fipe_descricao'];$extra['Combustível FIPE']=$model['fipe_combustivel'];
    }
    $vehicleType=(string)($model['tipo_veiculo']??'caminhao');
    $typeLabels=['caminhao'=>'Caminhão','onibus'=>'Ônibus','van'=>'Van'];
    $extra['Tipo de veículo']=$typeLabels[$vehicleType]??ucfirst($vehicleType);
    $document=$model['ficha_arquivo']?url($model['ficha_arquivo']):(string)($model['ficha_url']??'');
    $documentFormat=(!$model['ficha_arquivo']&&$document!==''&&$document===($specs['fonte_oficial']??null)&&($specs['ficha_formato']??'')==='html')?'html':'';
    $priceType=(string)($model['preco_tipo']??'');
    $priceMin=$model['preco_valor_min']!==null?(float)$model['preco_valor_min']:null;
    $priceMax=$model['preco_valor_max']!==null?(float)$model['preco_valor_max']:null;
    $priceLabel='Preço oficial não publicado';
    if($priceMin!==null){
        $formatted='R$ '.number_format($priceMin,2,',','.');
        $priceLabel=$priceType==='a_partir_de'?'A partir de '.$formatted:$formatted;
        if($priceMax!==null&&$priceMax!==$priceMin)$priceLabel.=' a R$ '.number_format($priceMax,2,',','.');
    }
    return [
        'id'=>(int)$model['id'],'marca_id'=>(int)$model['marca_id'],'tipo'=>$vehicleType,'marca'=>$model['marca_nome'],
        'familia_id'=>(int)$model['familia_id'],'familia'=>$model['familia_nome'],'nome'=>$model['nome'],
        'descricao'=>$model['descricao'],'imagem'=>$model['imagem']?url($model['imagem']):'',
        'motor'=>$model['motor'],'potencia'=>$model['potencia'],'torque'=>$model['torque'],
        'transmissao'=>$model['transmissao'],'pbt'=>$model['pbt'],'pbtc'=>$model['pbtc']??'',
        'relacao_reducao'=>$model['relacao_reducao']??'','extras'=>$extra,
        'documento'=>$document,'documento_formato'=>$documentFormat,'fonte'=>$model['ficha_fonte']?:($specs['fonte_oficial']??$model['ficha_url']??''),
        'preco'=>$priceLabel,'preco_tipo'=>$priceType?:'sob_consulta','preco_fonte'=>$model['preco_fonte']??'',
        'preco_consultado_em'=>$model['preco_consultado_em']??'','preco_ano_modelo'=>$model['preco_ano_modelo']??'',
        'preco_variante'=>$model['preco_variante']??'','preco_observacao'=>$model['preco_observacao']??'',
        'videos'=>(int)$model['videos_publicados'],
    ];
};
?>
<section class="page-heading split catalog-heading"><div><span class="eyebrow blue">Inteligência de produto</span><h1>Catálogo técnico de veículos</h1><p>Consulte todas as marcas, famílias e modelos disponíveis e compare as principais especificações lado a lado.</p></div><button class="btn primary" type="button" data-catalog-open-comparison disabled><i class="bi bi-columns-gap"></i> Comparar <span data-catalog-compare-count>0</span></button></section>

<?php require __DIR__.'/catalog_fipe_admin.php'; ?>
<section class="catalog-summary" aria-label="Resumo do catálogo">
    <article><span><i class="bi bi-tags"></i></span><div><strong><?= (int)($catalogTotals['brands']??0) ?></strong><small>marcas disponíveis</small></div></article>
    <article><span><i class="bi bi-collection"></i></span><div><strong><?= (int)($catalogTotals['families']??0) ?></strong><small>famílias cadastradas</small></div></article>
    <article><span><i class="bi bi-truck-front"></i></span><div><strong><?= (int)($catalogTotals['models']??0) ?></strong><small>modelos ativos</small></div></article>
    <article><span><i class="bi bi-file-earmark-text"></i></span><div><strong><?= (int)($catalogTotals['documents']??0) ?></strong><small>fichas técnicas</small></div></article>
</section>

<section class="catalog-filter-panel" data-technical-catalog>
    <div class="catalog-filter-copy"><div><span class="eyebrow blue">Encontre o veículo</span><h2>Filtre o catálogo</h2></div><span data-catalog-result-count><?= count($catalogModels) ?> modelo(s)</span></div>
    <form class="catalog-filters" data-catalog-filters>
        <div class="catalog-search"><i class="bi bi-search"></i><input type="search" name="q" placeholder="Buscar modelo, motor, potência ou aplicação..." autocomplete="off"></div>
        <select name="tipo" data-catalog-type><option value="">Todos os segmentos</option><option value="caminhao">Caminhões</option><option value="onibus">Ônibus</option><option value="van">Vans</option></select>
        <select name="marca" data-catalog-brand><option value="">Todas as marcas</option><?php foreach($catalogBrands as $brand): ?><option value="<?= (int)$brand['id'] ?>"><?= e($brand['nome']) ?></option><?php endforeach; ?></select>
        <select name="familia" data-catalog-family><option value="">Todas as famílias</option><?php foreach($catalogFamilies as $family): ?><option value="<?= (int)$family['id'] ?>" data-brand="<?= (int)$family['marca_id'] ?>" data-type="<?= e($family['tipo_veiculo']) ?>"><?= e($family['marca_nome'].' · '.$family['nome']) ?></option><?php endforeach; ?></select>
        <select name="modelo" data-catalog-model><option value="">Todos os modelos</option><?php foreach($catalogModels as $model): ?><option value="<?= (int)$model['id'] ?>" data-brand="<?= (int)$model['marca_id'] ?>" data-type="<?= e($model['tipo_veiculo']) ?>" data-family="<?= (int)$model['familia_id'] ?>"><?= e($model['marca_nome'].' · '.$model['nome']) ?></option><?php endforeach; ?></select>
        <button class="btn secondary catalog-clear" type="button" data-catalog-clear><i class="bi bi-x-lg"></i><span>Limpar</span></button>
    </form>
</section>

<section class="panel" style="padding:20px;margin-bottom:20px" data-catalog-saved data-endpoint="<?= url('catalogo-comparacoes') ?>" data-csrf="<?= e(csrf_token()) ?>">
<h2>Minhas comparações salvas</h2><p>Salve de 2 a 5 veículos como predefinição pessoal. Ao reabrir, serão exibidas as especificações atuais.</p>
<div class="form-grid"><label class="filter-field"><span class="filter-label">Nome da comparação</span><input maxlength="120" placeholder="Ex.: Extrapesados 6x4 — 540 cv" data-catalog-saved-name></label><button type="button" class="btn primary" data-catalog-save disabled style="align-self:end">Salvar seleção atual</button></div>
<p data-catalog-saved-notice role="status" aria-live="polite"></p><div data-catalog-saved-list style="display:grid;gap:10px"></div></section>
<div class="modal" id="catalog-saved-delete-modal" aria-hidden="true"><div class="modal-dialog confirm-dialog"><button class="modal-close" data-modal-close aria-label="Fechar">×</button><div class="modal-content"><h2>Excluir comparação salva?</h2><p>Somente a predefinição pessoal será excluída. Os veículos e suas especificações não serão alterados.</p><div class="modal-actions"><button type="button" class="btn secondary" data-modal-close>Cancelar</button><button type="button" class="btn danger" data-catalog-saved-delete-confirm>Excluir comparação</button></div></div></div></div>
<section class="catalog-compare-bar" data-catalog-compare-bar hidden>
    <div><span class="compare-icon"><i class="bi bi-columns-gap"></i></span><div><strong>Veículos selecionados</strong><small>Escolha de 2 a 5 modelos para comparar.</small></div></div>
    <div class="compare-selection" data-catalog-selection></div>
    <button class="btn primary" type="button" data-catalog-open-comparison disabled>Comparar agora <i class="bi bi-arrow-right"></i></button>
</section>

<section class="technical-vehicle-grid" data-catalog-grid>
<?php foreach($catalogModels as $model):
    $payload=$modelPayload($model);
    $wheelbase=$payload['extras']['Entre-eixos']??'Não informado';
    $photoSource=(!$model['imagem']&&$payload['documento_formato']==='html'&&preg_match('~^https://www\.sinotruk\.com\.br/modelo/(?:sitrak|howo)-[a-z0-9-]+/?$~D',$payload['documento']))?$payload['documento']:'';
?>
    <article class="technical-vehicle-card" data-catalog-card data-type="<?= e($model['tipo_veiculo']) ?>" data-brand="<?= (int)$model['marca_id'] ?>" data-family="<?= (int)$model['familia_id'] ?>" data-model-id="<?= (int)$model['id'] ?>" data-model="<?= e(json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?>">
        <div class="technical-vehicle-media">
            <span class="vehicle-brand-pill"><?= e($model['marca_nome']) ?></span>
            <label class="compare-toggle"><input type="checkbox" data-catalog-select value="<?= (int)$model['id'] ?>"><span><i class="bi bi-plus-lg"></i><b>Comparar</b></span></label>
            <?php if($model['imagem']): ?>
                <img src="<?= url($model['imagem']) ?>" alt="<?= e($model['marca_nome'].' '.$model['nome']) ?>" loading="lazy">
            <?php elseif($photoSource): ?>
                <div class="catalog-photo-source">
                    <span class="catalog-image-placeholder" aria-hidden="true"><i class="bi bi-truck-front"></i></span>
                    <a class="btn secondary" href="<?= e($photoSource) ?>" target="_blank" rel="noopener" aria-label="<?= e('Ver fotos no fabricante: '.$model['nome'].' (abre em nova aba)') ?>">Ver fotos no fabricante <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                </div>
            <?php else: ?>
                <span class="catalog-image-placeholder" aria-hidden="true"><i class="bi <?= $model['tipo_veiculo']==='onibus'?'bi-bus-front':($model['tipo_veiculo']==='van'?'bi-truck-flatbed':'bi-truck-front') ?>"></i></span>
            <?php endif; ?>
        </div>
        <div class="technical-vehicle-body">
            <span class="vehicle-family"><?= e($model['familia_nome']) ?></span>
            <h2><?= e($model['nome']) ?></h2>
            <p><?= e($model['descricao']?:'Modelo disponível no catálogo técnico.') ?></p>
            <div class="vehicle-price vehicle-fipe">
                <span>Referência FIPE — Brasil</span>
                <div class="fipe-values"><div><small>Usado<?= !empty($model['fipe_ano'])?' · ano-modelo '.(int)$model['fipe_ano']:'' ?></small><strong><?= isset($model['fipe_usado'])?'R$ '.number_format((float)$model['fipe_usado'],2,',','.'):'Não consultado / indisponível' ?></strong></div><div><small>Zero km</small><strong><?= isset($model['fipe_zero'])?'R$ '.number_format((float)$model['fipe_zero'],2,',','.'):'Não consultado / indisponível' ?></strong></div></div>
                <?php if(!empty($model['fipe_codigo'])): ?><small>Código <?= e($model['fipe_codigo']) ?> · referência <?= date('m/Y',strtotime($model['fipe_referencia'])) ?><?= substr($model['fipe_referencia'],0,7)<date('Y-m')?' (referência anterior)':'' ?></small><small>Consulta em <?= date('d/m/Y',strtotime($model['fipe_consulta'])) ?> · <?= e($model['fipe_combustivel']) ?></small><a href="<?= e($model['fipe_fonte']) ?>" target="_blank" rel="noopener">Fonte FIPE</a><?php endif; ?>
                <small>Parâmetro de mercado, não oferta de compra.</small>
                <small class="fipe-official-price">Fabricante: <?= e($payload['preco']) ?><?= $payload['preco_consultado_em']?' · consulta '.date('d/m/Y',strtotime($payload['preco_consultado_em'])):'' ?><?php if($payload['preco_fonte']): ?> · <a href="<?= e($payload['preco_fonte']) ?>" target="_blank" rel="noopener">Fonte</a><?php endif; ?></small>
            </div>
            <dl class="vehicle-spec-preview">
                <div><dt>Motor</dt><dd><?= e($model['motor']?:'Não informado') ?></dd></div>
                <div><dt>Potência</dt><dd><?= e($model['potencia']?:'Não informada') ?></dd></div>
                <div><dt>Torque</dt><dd><?= e($model['torque']?:'Não informado') ?></dd></div>
                <div><dt>PBT</dt><dd><?= e($model['pbt']?:'Não informado') ?></dd></div>
                <div><dt>PBTC</dt><dd><?= e(($model['pbtc']??'')?:'Não informado') ?></dd></div>
                <div class="vehicle-wheelbase"><dt>Entre-eixos</dt><dd><?= e($wheelbase) ?></dd></div>
            </dl>
            <div class="technical-vehicle-meta"><span><i class="bi bi-play-circle"></i> <?= (int)$model['videos_publicados'] ?> treinamento(s)</span><span class="<?= ($model['ficha_arquivo']||$model['ficha_url'])?'has-document':'' ?>"><i class="bi bi-file-earmark-check"></i> <?= ($model['ficha_arquivo']||$model['ficha_url'])?'Ficha disponível':'Sem ficha externa' ?></span></div>
            <button class="catalog-spec-button" type="button" data-catalog-spec><i class="bi bi-card-list"></i> Ver especificações técnicas <i class="bi bi-arrow-right"></i></button>
        </div>
    </article>
<?php endforeach; ?>
</section>

<div class="catalog-empty" data-catalog-empty hidden><i class="bi bi-search"></i><strong>Nenhum modelo encontrado</strong><p>Altere os filtros ou limpe a busca para visualizar outros veículos.</p></div>

<div class="modal catalog-spec-modal" id="catalog-spec-modal" aria-hidden="true"><div class="modal-dialog catalog-spec-dialog"><button class="modal-close" data-modal-close aria-label="Fechar especificações"><i class="bi bi-x-lg"></i></button><div class="modal-content">
    <div class="catalog-spec-header"><div class="catalog-spec-image" data-catalog-spec-image></div><div><span class="eyebrow blue" data-catalog-spec-brand></span><h2 data-catalog-spec-title></h2><p data-catalog-spec-description></p></div></div>
    <div class="catalog-spec-grid" data-catalog-spec-grid></div>
    <div class="catalog-spec-extras" data-catalog-spec-extras hidden><h3>Informações complementares</h3><div></div></div>
    <div class="modal-actions catalog-spec-actions"><a class="btn secondary" data-catalog-source target="_blank" rel="noopener" hidden><i class="bi bi-box-arrow-up-right"></i> Fonte oficial</a><a class="btn primary" data-catalog-document target="_blank" rel="noopener" hidden><i class="bi bi-file-earmark-pdf"></i> Abrir ficha técnica</a><button class="btn secondary" type="button" data-modal-close>Fechar</button></div>
</div></div></div>

<div class="modal catalog-comparison-modal" id="catalog-comparison-modal" aria-hidden="true"><div class="modal-dialog catalog-comparison-dialog"><button class="modal-close" data-modal-close aria-label="Fechar comparação"><i class="bi bi-x-lg"></i></button><div class="modal-content"><span class="eyebrow blue">Comparador técnico</span><h2>Comparação de veículos</h2><p>Especificações e preços da fabricante são separados das referências FIPE, que são parâmetros de mercado e não ofertas de compra. Confira ano-modelo, referência mensal e fonte de cada valor.</p><div class="comparison-table-wrap" data-comparison-table></div><div class="modal-actions"><button class="btn secondary" type="button" data-modal-close>Fechar comparação</button></div></div></div></div>
