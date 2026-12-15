<?php
declare(strict_types=1);

function catalog_fipe_ready(PDO $pdo): bool {
    return (bool)$pdo->query("SHOW TABLES LIKE 'modelo_fipe_consultas'")->fetchColumn();
}
function catalog_fipe_money(mixed $raw): ?string {
    if($raw!==null&&!is_scalar($raw))throw new RuntimeException('Valor de preço inválido.');
    $s=trim((string)$raw);if($s==='')return null;
    $s=trim(str_replace(['R$',' '], '', $s));
    if(str_contains($s,',')){
        if(!preg_match('/^(?:\d{1,3}(?:\.\d{3})+|\d+),\d{2}$/D',$s))throw new RuntimeException('Valor inválido. Use 700000.00 ou 700.000,00.');
        $s=str_replace(',','.',str_replace('.','',$s));
    }
    if(!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',$s)||(float)$s<=0||(float)$s>999999999999.99)throw new RuntimeException('Preço deve ser positivo e possuir até duas casas decimais.');
    return number_format((float)$s,2,'.','');
}
function catalog_fipe_validate(array $r, ?string $today=null): array {
    $today??=date('Y-m-d');
    $text=static function(string $key,int $max)use($r):string{$v=$r[$key]??'';if(!is_scalar($v)||mb_strlen(trim((string)$v))>$max)throw new RuntimeException('Campo inválido: '.$key);return trim((string)$v);};
    $status=$text('status',30);if(!in_array($status,['pendente','consultado','sem_correspondencia'],true))throw new RuntimeException('Situação FIPE inválida.');
    $code=$text('codigo_fipe',8);if($code!==''&&!preg_match('/^\d{6}-\d$/D',$code))throw new RuntimeException('Código FIPE deve ter o formato 000000-0.');
    $year=filter_var($r['ano_modelo']??'',FILTER_VALIDATE_INT);if(!$year||$year<1900||$year>(int)substr($today,0,4)+1)throw new RuntimeException('Informe o ano-modelo do usado, não o ano de fabricação.');
    $ref=$text('referencia_mes',7);if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$ref)||$ref>substr($today,0,7)||$ref<'2001-01')throw new RuntimeException('Mês de referência inválido ou futuro.');
    $date=$text('consultado_em',10);$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if(!$parsed||$parsed->format('Y-m-d')!==$date||$date>$today||$date<$ref.'-01')throw new RuntimeException('Data da consulta inválida, futura ou anterior à referência.');
    $source=$text('fonte_url',700);$url=parse_url($source);
    if(!filter_var($source,FILTER_VALIDATE_URL)||($url['scheme']??'')!=='https'||!in_array(strtolower($url['host']??''),['fipe.org.br','www.fipe.org.br','veiculos.fipe.org.br'],true)||isset($url['user'])||isset($url['pass']))throw new RuntimeException('Use uma URL HTTPS do site oficial da FIPE. Não usamos fornecedores.');
    $used=catalog_fipe_money($r['valor_usado']??'');$new=catalog_fipe_money($r['valor_zero_km']??'');
    $description=$text('descricao_fipe',255);$fuel=$text('combustivel',60);$note=$text('observacao',2000);
    if($status==='consultado'&&($code===''||$description===''||$fuel===''||($used===null&&$new===null)))throw new RuntimeException('Informe código, descrição exata, combustível e ao menos um valor conferido.');
    if($status!=='consultado'&&($used!==null||$new!==null))throw new RuntimeException('Só consultas conferidas podem conter preços.');
    if($status==='sem_correspondencia'&&$note==='')throw new RuntimeException('Documente a busca e o motivo de não haver correspondência.');
    return ['codigo_fipe'=>$code?:null,'descricao_fipe'=>$description?:null,'combustivel'=>$fuel?:null,'ano_modelo'=>$year,'referencia_mes'=>$ref.'-01','valor_usado'=>$used,'valor_zero_km'=>$new,'status'=>$status,'fonte_url'=>$source,'consultado_em'=>$date,'observacao'=>$note?:null];
}
function catalog_fipe_store(PDO $pdo,int $modelId,array $row,string $origin,int $userId): void {
    $fingerprint=hash('sha256',json_encode([$modelId,$row],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    $sql='INSERT INTO modelo_fipe_consultas(modelo_id,'.implode(',',array_keys($row)).',origem,revisado_por,fingerprint) VALUES('.implode(',',array_fill(0,count($row)+4,'?')).') ON DUPLICATE KEY UPDATE fingerprint=VALUES(fingerprint)';
    $pdo->prepare($sql)->execute(array_merge([$modelId],array_values($row),[$origin,$userId,$fingerprint]));
}
function catalog_fipe_rows(PDO $pdo): array {
    $ready=catalog_fipe_ready($pdo);
    return $pdo->query('SELECT m.id,m.slug,m.nome,f.nome familia,ma.nome marca,'.($ready?"q.status,q.referencia_mes,q.ano_modelo,q.codigo_fipe,q.descricao_fipe,q.combustivel,q.valor_usado,q.valor_zero_km,q.consultado_em,q.fonte_url,q.observacao":"NULL status,NULL referencia_mes,NULL ano_modelo,NULL codigo_fipe,NULL descricao_fipe,NULL combustivel,NULL valor_usado,NULL valor_zero_km,NULL consultado_em,NULL fonte_url,NULL observacao").' FROM modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id '.($ready?'LEFT JOIN modelo_fipe_consultas q ON q.id=(SELECT q2.id FROM modelo_fipe_consultas q2 WHERE q2.modelo_id=m.id ORDER BY q2.referencia_mes DESC,q2.id DESC LIMIT 1) ':'').' ORDER BY ma.nome,f.nome,m.nome')->fetchAll();
}
function handle_catalog_fipe(string $route,string $method): void {
    if($route!=='catalogo-fipe')return;
    if(!is_master()){http_response_code(403);exit('Acesso restrito ao Administrador Master.');}
    $pdo=db();if(!$pdo){http_response_code(503);exit('Banco indisponível.');}
    if($method==='GET'&&($_GET['action']??'')==='backlog'){
        header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="backlog-fipe-'.date('Ymd').'.csv"');header('Cache-Control: private, no-store');
        $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['modelo_id','modelo_slug','marca','modelo','status','codigo_fipe','descricao_fipe','combustivel','ano_modelo','referencia_mes','valor_usado','valor_zero_km','consultado_em','fonte_url','observacao'],';');
        foreach(catalog_fipe_rows($pdo) as $row){$status=$row['referencia_mes']===date('Y-m-01')?($row['status']??'pendente'):'pendente';
            $name=static fn($s)=>preg_match('/^[=+@\-]/',(string)$s)?"'".$s:$s;
            $reviewed=$status!=='pendente';
            fputcsv($out,[$row['id'],$row['slug'],$name($row['marca']),$name($row['nome']),$status,$row['codigo_fipe']??'',$name($row['descricao_fipe']??''),$name($row['combustivel']??''),$row['ano_modelo']??date('Y'),date('Y-m'),$reviewed?($row['valor_usado']??''):'',$reviewed?($row['valor_zero_km']??''):'',$reviewed?$row['consultado_em']:date('Y-m-d'),$row['fonte_url']??'https://veiculos.fipe.org.br/',$name($row['observacao']??'')],';');}
        fclose($out);exit;
    }
    if($method!=='POST'){http_response_code(405);exit('Método não permitido.');}
    verify_csrf();
    try{
        if(!catalog_fipe_ready($pdo))throw new RuntimeException('Importe a migration 050 antes de salvar consultas FIPE.');
        if(!in_array($_POST['action']??'', ['save','import'],true))throw new RuntimeException('Ação FIPE inválida.');
        if(($_POST['conferido']??'')!=='1')throw new RuntimeException('Confirme a revisão da correspondência e dos valores.');
        $rows=[];$origin='manual';
        if(($_POST['action']??'')==='import'){
            $origin='csv';$file=$_FILES['csv']??[];
            if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)>2097152||!is_uploaded_file($file['tmp_name']??''))throw new RuntimeException('Envie um CSV de até 2 MB.');
            $in=fopen($file['tmp_name'],'rb');$header=fgetcsv($in,0,';');
            if(!$header)throw new RuntimeException('CSV vazio.');$header[0]=ltrim($header[0],"\xEF\xBB\xBF");
            if(count($header)!==count(array_unique($header)))throw new RuntimeException('CSV possui colunas duplicadas.');
            foreach(['modelo_id','modelo_slug','status','ano_modelo','referencia_mes','fonte_url','consultado_em'] as $column)if(!in_array($column,$header,true))throw new RuntimeException('Coluna ausente no CSV: '.$column);
            while(($values=fgetcsv($in,0,';'))!==false){if($values===[null])continue;if(count($rows)>=1000||count($values)!==count($header))throw new RuntimeException('CSV inválido ou com mais de 1.000 linhas.');$row=array_combine($header,$values);if(($row['status']??'')==='pendente')continue;$rows[]=$row;}fclose($in);
        }else{$rows[]=$_POST;}
        if(!$rows)throw new RuntimeException('Nenhuma consulta revisada para importar. Linhas pendentes são ignoradas.');
        $validated=[];
        foreach($rows as $i=>$row){try{$id=(int)($row['modelo_id']??0);$find=$pdo->prepare('SELECT slug FROM modelos WHERE id=?');$find->execute([$id]);$slug=$find->fetchColumn();if($slug===false||($origin==='csv'&&$slug!==($row['modelo_slug']??'')))throw new RuntimeException('Modelo/slug divergente. Baixe uma fila atualizada.');$validated[]=[$id,catalog_fipe_validate($row)];}catch(Throwable $e){throw new RuntimeException('Registro '.($i+1).': '.$e->getMessage());}}
        $pdo->beginTransaction();foreach($validated as [$id,$row])catalog_fipe_store($pdo,$id,$row,$origin,(int)user()['id']);$pdo->commit();
        flash('success',count($validated).' referência(s) FIPE processada(s). Reimportações idênticas não duplicam o histórico.');
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e instanceof PDOException?'Não foi possível salvar a referência FIPE. Confira a migration 050.':$e->getMessage());}
    redirect('catalogo-tecnico');
}
