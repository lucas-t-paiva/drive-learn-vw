<?php
require __DIR__.'/../app/model_sheet_reader_module.php';
$manifest=json_decode(file_get_contents(__DIR__.'/../storage/test-artifacts/sheets/manifest.json'),true);
foreach($manifest as $pdf){$r=model_sheet_reader_local($pdf['text']);echo $pdf['file']."\n";foreach($r['fields'] as $key=>$v)echo $key.': '.$v['value'].' ['.$v['confidence']."]\n";echo "\n";}
