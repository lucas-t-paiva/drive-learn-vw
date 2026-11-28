<?php
declare(strict_types=1);
function model_extra_fields(bool $all=false):array{
    static $cache=[];$key=(int)$all;if(isset($cache[$key]))return $cache[$key];try{$pdo=db();return $cache[$key]=$pdo?$pdo->query('SELECT * FROM modelo_campos_extras'.($all?'':' WHERE ativo=1').' ORDER BY ordem,rotulo')->fetchAll():[];}catch(Throwable){return [];}
}
function model_extra_fields_post(array $specs):array{
    foreach(model_extra_fields() as $def){if(!array_key_exists($def['chave'],$_POST))continue;$value=$_POST[$def['chave']];if(!is_scalar($value))throw new RuntimeException('Valor inválido em '.$def['rotulo']);$value=trim((string)$value);if(mb_strlen($value)>255)throw new RuntimeException($def['rotulo'].': máximo de 255 caracteres.');if($def['tipo']==='numero'&&$value!==''&&!preg_match('/^-?\d+(?:[.,]\d+)?$/',$value))throw new RuntimeException($def['rotulo'].': informe um número sem separador de milhar.');$specs[$def['chave']]=$value;}return $specs;
}
function handle_model_extra_fields(string $route,string $method):void{
    if($route==='modelos/campos-extras'){
        header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
        try{if(!can('models','view')){http_response_code(403);echo '{}';exit;}$pdo=db();if(!$pdo)throw new RuntimeException();$q=$pdo->prepare('SELECT especificacoes FROM modelos WHERE id=?');$q->execute([(int)($_GET['id']??0)]);$raw=$q->fetchColumn();if($raw===false){http_response_code(404);echo '{}';exit;}$data=json_decode((string)$raw,true)?:[];echo json_encode(array_filter($data,static fn($k)=>str_starts_with((string)$k,'extra__'),ARRAY_FILTER_USE_KEY),JSON_UNESCAPED_UNICODE);}catch(Throwable){http_response_code(503);echo '{}';}exit;
    }
    if($route!=='modelos'||$method!=='POST'||($_POST['action']??'')!=='save_extra_field')return;
    verify_csrf();try{if(!is_master())throw new RuntimeException('Somente Master pode configurar campos extras.');$pdo=db();if(!$pdo)throw new RuntimeException('Banco indisponível.');$id=(int)($_POST['id']??0);$label=trim((string)($_POST['rotulo']??''));$unit=trim((string)($_POST['unidade']??''));$help=trim((string)($_POST['ajuda']??''));$type=(string)($_POST['tipo']??'texto');if($label===''||mb_strlen($label)>120||mb_strlen($unit)>30||mb_strlen($help)>255||!in_array($type,['texto','numero'],true))throw new RuntimeException('Revise nome, tipo, unidade e ajuda.');
      if($id){$pdo->prepare('UPDATE modelo_campos_extras SET rotulo=?,unidade=?,ajuda=?,ativo=? WHERE id=?')->execute([$label,$unit?:null,$help?:null,(int)isset($_POST['ativo']),$id]);}
      else{$key='extra__'.str_replace('-','_',slugify($label));if(strlen($key)>80)throw new RuntimeException('Use um nome menor para o campo.');$pdo->prepare('INSERT INTO modelo_campos_extras(chave,rotulo,tipo,unidade,ajuda,ativo) VALUES(?,?,?,?,?,?)')->execute([$key,$label,$type,$unit?:null,$help?:null,(int)isset($_POST['ativo'])]);}
      flash('success','Campo extra salvo. Inativar não apaga valores existentes.');
    }catch(Throwable $e){flash('error',$e instanceof PDOException?'Não foi possível salvar. Confira nome duplicado e migration 045.':$e->getMessage());}redirect('modelos');
}
