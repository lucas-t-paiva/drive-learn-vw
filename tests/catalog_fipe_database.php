<?php
declare(strict_types=1);
require __DIR__.'/../app/catalog_fipe_module.php';
$port=(int)($argv[1]??0);if($port<1024)throw new RuntimeException('Informe a porta do banco descartável.');
$pdo=new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=fipe_test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$row=catalog_fipe_validate(['codigo_fipe'=>'000001-0','descricao_fipe'=>'MODELO FICTÍCIO DE TESTE','combustivel'=>'Diesel','ano_modelo'=>2026,'referencia_mes'=>'2026-12','consultado_em'=>'2026-12-14','fonte_url'=>'https://veiculos.fipe.org.br/','status'=>'consultado','valor_usado'=>'700000.00','observacao'=>'Exclusivamente fixture de teste.'],'2026-12-14');
catalog_fipe_store($pdo,1,$row,'manual',1);catalog_fipe_store($pdo,1,$row,'csv',1);
if((int)$pdo->query('SELECT COUNT(*) FROM modelo_fipe_consultas')->fetchColumn()!==1)throw new RuntimeException('Duplicou consulta idêntica.');
$row['valor_usado']='710000.00';catalog_fipe_store($pdo,1,$row,'manual',1);
if((int)$pdo->query('SELECT COUNT(*) FROM modelo_fipe_consultas')->fetchColumn()!==2)throw new RuntimeException('Não preservou histórico.');
if((int)$pdo->query('SELECT COUNT(*) FROM modelo_fipe_consultas WHERE valor_zero_km IS NOT NULL')->fetchColumn()!==0)throw new RuntimeException('Inventou valor zero km.');
if(count(catalog_fipe_rows($pdo))!==2)throw new RuntimeException('Backlog duplicado ou incompleto.');
echo "OK: histórico preservado, importação idempotente, zero km ausente e backlog sem duplicação.\n";
