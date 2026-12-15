<?php
declare(strict_types=1);
require_once __DIR__.'/catalog_fipe_module.php';

function handle_catalog_saved_comparisons(string $route,string $method): void
{
    handle_catalog_fipe($route,$method);
    if($route!=='catalogo-comparacoes')return;
    header('Content-Type: application/json; charset=utf-8');
    try{
        if($method!=='POST'){http_response_code(405);throw new RuntimeException('Método não permitido.');}
        if(!user()||!can('technical_catalog','view')){http_response_code(403);throw new RuntimeException('Sem permissão para consultar o catálogo.');}
        verify_csrf();$pdo=db();if(!$pdo)throw new RuntimeException('Banco indisponível.');$uid=(int)user()['id'];
        $action=(string)($_POST['action']??'list');
        if($action==='save'){
            $name=trim((string)($_POST['nome']??''));$ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['modelos']??[])))));
            if($name===''||mb_strlen($name)>120)throw new RuntimeException('Informe um nome de até 120 caracteres.');
            if(count($ids)<2||count($ids)>5)throw new RuntimeException('Selecione de 2 a 5 modelos.');
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $q=$pdo->prepare("SELECT COUNT(*) FROM modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id WHERE m.id IN ({$marks}) AND m.ativo=1 AND f.ativo=1 AND ma.ativo=1");$q->execute($ids);
            if((int)$q->fetchColumn()!==count($ids))throw new RuntimeException('Um dos modelos não está mais disponível. Atualize o catálogo.');
            $q=$pdo->prepare('SELECT COUNT(*) FROM catalogo_comparacoes_salvas WHERE usuario_id=?');$q->execute([$uid]);if((int)$q->fetchColumn()>=100)throw new RuntimeException('Limite de 100 comparações salvas. Remova uma antes de salvar outra.');
            $pdo->prepare('INSERT INTO catalogo_comparacoes_salvas(usuario_id,nome,modelos_json) VALUES(?,?,?)')->execute([$uid,$name,json_encode($ids)]);
        }elseif($action==='delete'){
            $q=$pdo->prepare('DELETE FROM catalogo_comparacoes_salvas WHERE id=? AND usuario_id=?');$q->execute([(int)($_POST['id']??0),$uid]);if(!$q->rowCount())throw new RuntimeException('Comparação não encontrada.');
        }elseif($action!=='list')throw new RuntimeException('Ação inválida.');
        $q=$pdo->prepare('SELECT id,nome,modelos_json,criado_em FROM catalogo_comparacoes_salvas WHERE usuario_id=? ORDER BY criado_em DESC,id DESC');$q->execute([$uid]);
        $items=array_map(static function($row){$row['modelos']=json_decode($row['modelos_json'],true);unset($row['modelos_json']);return $row;},$q->fetchAll());
        echo json_encode(['ok'=>true,'items'=>$items],JSON_UNESCAPED_UNICODE);
    }catch(Throwable $e){if(http_response_code()<400)http_response_code(422);$message=$e instanceof PDOException?((int)($e->errorInfo[1]??0)===1062?'Já existe uma comparação sua com esse nome. Escolha outro nome.':'Comparações salvas indisponíveis. Confira se a migration 044 foi importada.'):$e->getMessage();echo json_encode(['ok'=>false,'message'=>$message],JSON_UNESCAPED_UNICODE);}
    exit;
}

function load_technical_catalog_page(): array
{
    $pdo = db();
    if (!$pdo) return ['brands'=>[],'families'=>[],'models'=>[],'totals'=>[]];

    $priceTable = (bool)$pdo->query("SHOW TABLES LIKE 'modelo_precos'")->fetchColumn();
    $priceSelect = $priceTable
        ? ",mp.tipo_preco preco_tipo,mp.valor_min preco_valor_min,mp.valor_max preco_valor_max,
                mp.moeda preco_moeda,mp.ano_modelo preco_ano_modelo,mp.variante preco_variante,
                mp.fonte_url preco_fonte,mp.consultado_em preco_consultado_em,mp.observacao preco_observacao"
        : ",NULL preco_tipo,NULL preco_valor_min,NULL preco_valor_max,NULL preco_moeda,
                NULL preco_ano_modelo,NULL preco_variante,NULL preco_fonte,NULL preco_consultado_em,NULL preco_observacao";
    $priceJoin = $priceTable
        ? " LEFT JOIN modelo_precos mp ON mp.id=(SELECT mp2.id FROM modelo_precos mp2 WHERE mp2.modelo_id=m.id AND mp2.ativo=1 ORDER BY mp2.consultado_em DESC,mp2.id DESC LIMIT 1)"
        : '';

    $fipeReady=catalog_fipe_ready($pdo);
    $fipeSelect=$fipeReady?',mf.valor_usado fipe_usado,mf.valor_zero_km fipe_zero,mf.ano_modelo fipe_ano,mf.referencia_mes fipe_referencia,mf.consultado_em fipe_consulta,mf.codigo_fipe fipe_codigo,mf.fonte_url fipe_fonte,mf.descricao_fipe fipe_descricao,mf.combustivel fipe_combustivel':',NULL fipe_usado,NULL fipe_zero,NULL fipe_ano,NULL fipe_referencia,NULL fipe_consulta,NULL fipe_codigo,NULL fipe_fonte,NULL fipe_descricao,NULL fipe_combustivel';
    $fipeJoin=$fipeReady?" LEFT JOIN modelo_fipe_consultas mf ON mf.id=(SELECT f2.id FROM modelo_fipe_consultas f2 WHERE f2.modelo_id=m.id ORDER BY f2.referencia_mes DESC,f2.ano_modelo DESC,f2.consultado_em DESC,f2.id DESC LIMIT 1) AND mf.status='consultado'":'';
    $models = $pdo->query(
        "SELECT m.id,m.familia_id,m.nome,m.slug,m.descricao,m.imagem,m.motor,m.potencia,m.torque,
                m.transmissao,m.pbt,m.pbtc,m.relacao_reducao,m.especificacoes,
                f.nome familia_nome,f.marca_id,f.tipo_veiculo,
                ma.nome marca_nome,ma.logo marca_logo,
                md.arquivo ficha_arquivo,md.url_origem ficha_url,md.fonte_pagina ficha_fonte
                {$priceSelect} {$fipeSelect},
                (SELECT COUNT(*) FROM video_modelos vm JOIN videos v ON v.id=vm.video_id WHERE vm.modelo_id=m.id AND v.status='publicado') videos_publicados
           FROM modelos m
           JOIN familias f ON f.id=m.familia_id AND f.ativo=1
           JOIN marcas ma ON ma.id=f.marca_id AND ma.ativo=1
      LEFT JOIN modelo_documentos md ON md.modelo_id=m.id AND md.tipo='ficha_tecnica' AND md.ativo=1
          {$priceJoin}
          {$fipeJoin}
          WHERE m.ativo=1
       ORDER BY ma.nome,f.nome,m.nome"
    )->fetchAll();

    $brandMap = [];
    $familyMap = [];
    $documents = 0;
    foreach ($models as $model) {
        $brandMap[(int)$model['marca_id']] = [
            'id'=>(int)$model['marca_id'],'nome'=>$model['marca_nome'],'logo'=>$model['marca_logo'],
        ];
        $familyMap[(int)$model['familia_id']] = [
            'id'=>(int)$model['familia_id'],'marca_id'=>(int)$model['marca_id'],'tipo_veiculo'=>$model['tipo_veiculo'],
            'nome'=>$model['familia_nome'],'marca_nome'=>$model['marca_nome'],
        ];
        if ($model['ficha_arquivo'] || $model['ficha_url']) $documents++;
    }

    return [
        'brands'=>array_values($brandMap),
        'families'=>array_values($familyMap),
        'models'=>$models,
        'totals'=>[
            'brands'=>count($brandMap),'families'=>count($familyMap),
            'models'=>count($models),'documents'=>$documents,
        ],
    ];
}
