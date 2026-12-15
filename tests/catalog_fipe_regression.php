<?php
declare(strict_types=1);
require __DIR__.'/../app/catalog_fipe_module.php';
function check(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
function rejects(callable $fn):void{try{$fn();}catch(RuntimeException){return;}throw new RuntimeException('Deveria rejeitar entrada inválida.');}
check(catalog_fipe_money('700.000,00')==='700000.00','BRL');
check(catalog_fipe_money('970000.00')==='970000.00','decimal');
check(catalog_fipe_money('')===null,'ausência não vira zero');
foreach(['0','-1','700.000','1e6','123,4',[]] as $bad)rejects(fn()=>catalog_fipe_money($bad));
$row=['codigo_fipe'=>'000001-0','descricao_fipe'=>'VERSÃO FICTÍCIA APENAS PARA TESTE','combustivel'=>'Diesel','ano_modelo'=>'2026','referencia_mes'=>'2026-12','consultado_em'=>'2026-12-14','fonte_url'=>'https://veiculos.fipe.org.br/','status'=>'consultado','valor_usado'=>'700000.00','valor_zero_km'=>'','observacao'=>'Dado exclusivamente de teste.'];
$valid=catalog_fipe_validate($row,'2026-12-14');
check($valid['valor_zero_km']===null,'zero km ausente');
check($valid['referencia_mes']==='2026-12-01','referência mensal');
foreach([
 ['codigo_fipe'=>'123'],['referencia_mes'=>'2027-01'],['consultado_em'=>'2026-02-30'],['consultado_em'=>'2026-12-15'],['ano_modelo'=>2029],['fonte_url'=>'https://fipe.org.br.evil.test/'],['fonte_url'=>'https://api.fornecedor.test/'],['fonte_url'=>'http://veiculos.fipe.org.br/'],['valor_usado'=>'','valor_zero_km'=>''],['status'=>'sem_correspondencia','valor_usado'=>'','observacao'=>''],['status'=>'pendente']
] as $change)rejects(fn()=>catalog_fipe_validate(array_replace($row,$change),'2026-12-14'));
$missing=catalog_fipe_validate(array_replace($row,['codigo_fipe'=>'','descricao_fipe'=>'','combustivel'=>'','status'=>'sem_correspondencia','valor_usado'=>'','observacao'=>'Busca oficial sem correspondência para a configuração.']),'2026-12-14');
check($missing['valor_usado']===null&&$missing['valor_zero_km']===null,'sem correspondência não possui preço');
echo "OK: moeda, referências, valores ausentes, fonte oficial, datas e ausência documentada.\n";
