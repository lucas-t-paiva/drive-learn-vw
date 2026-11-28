<?php
require __DIR__.'/../app/model_sheet_reader_module.php';
$all=json_decode(file_get_contents(__DIR__.'/../storage/test-artifacts/sheets/manifest.json'),true);$r=[];foreach($all as $p)$r[$p['file']]=model_sheet_reader_local($p['text']);
function expect_sheet(bool $ok,string $reason):void{if(!$ok)throw new RuntimeException($reason);}
$daily=$r['iveco-daily-45-160-45-180-ficha-tecnica.pdf']['fields'];expect_sheet($daily['tipo_veiculo']['value']==='Caminhão','Daily class');expect_sheet($daily['pbt']['value']==='4.400 kg','Daily weight');expect_sheet($daily['potencia']['confidence']<75,'Daily variants ambiguous');expect_sheet(str_contains($daily['relacao_reducao']['value'],'3,73'),'Daily ratio');
$s=$r['iveco-s-way-540-6x4-oficial-2025.pdf']['fields'];expect_sheet($s['pbt']['value']==='23.000 kg','Prefer legal PBT');expect_sheet($s['pbtc']['value']==='74.000 kg','PBTC distinct from CMT');expect_sheet(str_contains($s['transmissao']['value'],'TraXon'),'Transmission');
$v=$r['volvo-20260915-data-sheet-b510r-6x2-euro-6-pt-br-2022.pdf']['fields'];expect_sheet(str_starts_with($v['potencia']['value'],'500 hp'),'Respect published power, not model name');expect_sheet(str_contains($v['torque']['value'],'2500 Nm'),'Volvo torque');
$f=$r['ford-transit-minibus-ficha-tecnica-2026.pdf']['fields'];expect_sheet($f['tipo_veiculo']['value']==='Van','Ford class');expect_sheet($f['pbt']['confidence']<75,'Ford multiple versions');
$m=$r['mercedes-of-1619-52-ficha-tecnica.pdf']['fields'];expect_sheet($m['tipo_veiculo']['value']==='Ônibus','MB class');expect_sheet(str_contains($m['potencia']['value'],'185 cv'),'MB power');
$b=$r['iveco-bus-10-190-17-280-ficha-tecnica.pdf']['fields'];expect_sheet(!isset($b['pbt']),'Never borrow weight from a different model in combined brochure');
echo 'OK: '.count($r)." fichas, classes, unidades, colunas ambiguas e ausencia de mistura de modelos.\n";
