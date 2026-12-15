<?php
declare(strict_types=1);
function is_master():bool{return false;}
function model_extra_fields():array{return [];}
function e(?string $s):string{return htmlspecialchars($s??'',ENT_QUOTES,'UTF-8');}
function url(string $s=''):string{return '/'.$s;}
function csrf_token():string{return 'teste';}
$root=dirname(__DIR__);$candidate=$root.'/.codex-staging-xampp/fipe';$stage=is_dir($candidate)?$candidate:$root;
require $stage.'/app/catalog_export_module.php';
$base=['familia_id'=>1,'marca_id'=>1,'tipo_veiculo'=>'caminhao','marca_nome'=>'Marca teste','familia_nome'=>'Família teste','nome'=>'DADO FICTÍCIO DE TESTE','descricao'=>'Somente fixture; não é preço real.','imagem'=>null,'motor'=>'Motor','potencia'=>'540 cv','torque'=>'','transmissao'=>'','pbt'=>'','pbtc'=>'','ficha_arquivo'=>null,'ficha_url'=>null,'ficha_fonte'=>null,'preco_valor_min'=>null,'preco_valor_max'=>null,'preco_tipo'=>null,'especificacoes'=>'{}','videos_publicados'=>0];
$models=[];foreach([1,2,3,4] as $id)$models[]=array_replace($base,['id'=>$id,'fipe_usado'=>$id===1?'700000.00':null,'fipe_zero'=>$id===1?'970000.00':null,'fipe_ano'=>2026,'fipe_codigo'=>$id===1?'000001-0':null,'fipe_referencia'=>'2026-12-01','fipe_consulta'=>'2026-12-14','fipe_fonte'=>'https://veiculos.fipe.org.br/','fipe_combustivel'=>'Diesel','fipe_descricao'=>'Versão fictícia de teste']);
$technicalCatalog=['models'=>$models,'brands'=>[],'families'=>[],'totals'=>[]];
ob_start();require $stage.'/views/pages/technical_catalog.php';$html=ob_get_clean();
if(!str_contains($html,'700.000,00')||!str_contains($html,'970.000,00')||!str_contains($html,'ano-modelo 2026')||!str_contains($html,'Fabricante: Preço oficial não publicado'))throw new RuntimeException('Card FIPE incompleto.');
$rows=catalog_comparison_rows($models);$labels=array_column($rows,0);foreach(['FIPE usado (R$)','FIPE zero km (R$)','Código FIPE','Fonte FIPE'] as $label)if(!in_array($label,$labels,true))throw new RuntimeException('Exportação sem '.$label);
if(!is_dir($root.'/.tmp'))mkdir($root.'/.tmp',0775,true);
file_put_contents($root.'/.tmp/fipe-catalog-test.html','<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.$html);
echo "OK: cards, ausência de preço, ano-modelo, preço fabricante e campos de exportação separados.\n";
