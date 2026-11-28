<?php
require __DIR__.'/../app/model_spreadsheet_module.php';require __DIR__.'/../app/catalog_export_module.php';
function model_extra_fields():array{return [['chave'=>'extra__cmt','rotulo'=>'CMT','unidade'=>'kg']];}
function e(?string $s):string{return htmlspecialchars($s??'',ENT_QUOTES,'UTF-8');}
function url(string $s=''):string{return 'http://localhost/drive-learn-vw/'.ltrim($s,'/');}
$base=['familia_nome'=>'Linha teste','motor'=>'Motor','potencia'=>'540 cv','torque'=>'2.600 Nm','transmissao'=>'Automatizada','pbt'=>'23.000 kg','pbtc'=>'74.000 kg','relacao_reducao'=>'3,08:1','especificacoes'=>'{"extra__cmt":"80.000 kg","entre_eixos":"3.600"}','imagem'=>'','preco_valor_min'=>null];
$exportModels=[$base+['nome'=>'Modelo A','marca_nome'=>'Marca A'],$base+['nome'=>'Modelo B','marca_nome'=>'Marca B']];
$exportRows=catalog_comparison_rows($exportModels);$dir=__DIR__.'/../storage/test-artifacts';if(!is_dir($dir))mkdir($dir,0775,true);$path=$dir.'/comparacao-regression.xlsx';catalog_export_xlsx_file($exportRows,$path);
$zip=new ZipArchive();if($zip->open($path)!==true)throw new RuntimeException('Invalid XLSX');for($i=0;$i<$zip->numFiles;$i++){$name=$zip->getNameIndex($i);$xml=$zip->getFromIndex($i);if(!simplexml_load_string($xml))throw new RuntimeException('Invalid XML: '.$name);}if(!str_contains($zip->getFromName('xl/worksheets/sheet1.xml'),'80.000 kg'))throw new RuntimeException('Missing extra');$zip->close();
ob_start();require __DIR__.'/../views/catalog_comparison_export.php';file_put_contents($dir.'/comparacao-regression.html',ob_get_clean());
echo "OK: XLSX com XML valido, campo extra e HTML de comparacao.\n";
