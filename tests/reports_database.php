<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||(int)($argv[1]??0)!==33391)exit('Somente teste isolado.');
$pdo=new PDO('mysql:host=127.0.0.1;port=33391;dbname=reports_test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
$master=true;function db(){global $pdo;return $pdo;}function is_master(){global $master;return $master;}
require __DIR__.'/../app/reports_module.php';
function check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$ddl=[
 'CREATE TABLE empresas(id INT PRIMARY KEY,nome_fantasia VARCHAR(90))',
 'CREATE TABLE perfis(id INT PRIMARY KEY,nome VARCHAR(90))',
 'CREATE TABLE setores(id INT PRIMARY KEY,nome VARCHAR(90))',
 'CREATE TABLE usuarios(id INT PRIMARY KEY,perfil_id INT,nome VARCHAR(90),email VARCHAR(100))',
 'CREATE TABLE usuario_empresas(usuario_id INT,empresa_id INT,perfil_id INT,ativo INT)',
 'CREATE TABLE usuario_setores(usuario_id INT,setor_id INT,ativo INT)',
 'CREATE TABLE categorias(id INT PRIMARY KEY,nome VARCHAR(90))',
 'CREATE TABLE videos(id INT PRIMARY KEY,categoria_id INT,titulo VARCHAR(90))',
 'CREATE TABLE video_visualizacoes(id INT PRIMARY KEY,usuario_id INT,video_id INT,iniciado_em DATETIME,concluido_em DATETIME NULL,percentual DECIMAL(5,2))',
 'CREATE TABLE feedbacks(id INT PRIMARY KEY,visualizacao_id INT,nota INT,comentario TEXT,melhorias TEXT,criado_em DATETIME)',
 "INSERT INTO empresas VALUES(1,'Cliente'),(2,'VWCO')", "INSERT INTO perfis VALUES(1,'Cliente'),(2,'Colaborador VWCO')", "INSERT INTO setores VALUES(1,'Engenharia')",
 "INSERT INTO categorias VALUES(1,'Fundamentos')", "INSERT INTO videos VALUES(1,1,'Video A'),(2,1,'Video B')",
 "INSERT INTO usuarios VALUES(1,1,'Ana','ana@example.test'),(2,2,'Bia','bia@example.test'),(3,2,'Caio','caio@example.test')",
 'INSERT INTO usuario_empresas VALUES(1,1,1,1),(2,2,2,1),(2,1,1,1)', 'INSERT INTO usuario_setores VALUES(2,1,1)',
 "INSERT INTO video_visualizacoes VALUES(1,1,1,'2026-11-01','2026-11-01',100),(2,1,1,'2026-12-15',NULL,10),(3,2,1,'2026-12-14',NULL,45),(4,3,1,'2026-12-14',NULL,25),(5,1,2,'2026-12-15',NULL,30),(6,2,1,'2026-12-15',NULL,20)",
 "INSERT INTO feedbacks VALUES(1,1,2,'Antigo',NULL,'2026-11-01'),(2,2,5,'Bom','Mais exemplos','2026-12-15')"
];foreach($ddl as $sql)$pdo->exec($sql);
$_GET=['inicio'=>'2026-12-01','fim'=>'2026-12-31'];$r=load_reports_page();
check((int)$r['metrics']['participacoes']===4,'Reprises duplicaram participacoes');
check((int)$r['metrics']['pessoas']===3,'VWCO/sem vinculo ausentes ou usuarios duplicados');
check((int)$r['metrics']['conclusoes']===1,'Reprise apagou conclusao historica');
check((float)$r['metrics']['nota_media']===5.0,'Nota antiga contaminou media');
check($r['participants']['rows'][0]['progresso']==100,'Progresso historico perdido');
$_GET['empresa']=2;$r=load_reports_page();check((int)$r['metrics']['participacoes']===1,'Filtro empresa');
unset($_GET['empresa']);$_GET['setor']=1;check((int)load_reports_page()['metrics']['participacoes']===1,'Filtro setor');
unset($_GET['setor']);$_GET['perfil']=1;check((int)load_reports_page()['metrics']['participacoes']===3,'Filtro perfil principal ou vinculo');
unset($_GET['perfil']);$_GET['pessoa']=2;$r=load_reports_page();check((float)$r['metrics']['progresso_medio']===45.0,'Maior progresso da pessoa');
unset($_GET['pessoa']);$_GET['nota']=2;check((int)load_reports_page()['metrics']['participacoes']===0,'Nota antiga reapareceu');
$_GET['nota']=5;check((int)load_reports_page()['metrics']['participacoes']===1,'Filtro nota');
unset($_GET['nota']);$_GET['comentarios']='com';check((int)load_reports_page()['metrics']['participacoes']===1,'Filtro comentarios');
unset($_GET['comentarios']);$_GET['situacao']='andamento';check((int)load_reports_page()['metrics']['participacoes']===3,'Filtro andamento');
unset($_GET['situacao']);$_GET['q']='a@example';check((int)load_reports_page()['metrics']['pessoas']===2,'Busca contains');
unset($_GET['q']);
for($i=10;$i<70;$i++){$pdo->exec("INSERT INTO usuarios VALUES($i,2,'Pessoa $i','p$i@example.test')");$pdo->exec("INSERT INTO video_visualizacoes VALUES($i,$i,1,'2026-12-15','2026-12-15',100)");$pdo->exec("INSERT INTO feedbacks VALUES($i,$i,4,'Avaliacao $i',NULL,'2026-12-15')");}
$_GET['avaliacoes_pagina']=6;$r=load_reports_page();check($r['feedbacks']['total']===61&&$r['feedbacks']['page']===6&&count($r['feedbacks']['rows'])===10,'Paginacao alem de 50');
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function url($s){return '/'.$s;}
function page_url($s,$q){return '/'.$s.'?'.http_build_query($q);}
$reports=$r;ob_start();require __DIR__.'/../views/pages/reports.php';$html=ob_get_clean();
check(str_contains($html,'Exclusivo Master')&&str_contains($html,'Página 6 de 7'),'View ou paginacao divergente');
file_put_contents(__DIR__.'/../.tmp/reports-layout.html','<!doctype html><html lang="pt-br"><meta name="viewport" content="width=device-width,initial-scale=1"><body><main style="padding:16px;min-width:0">'.$html.'</main></body></html>');
$master=false;$_GET['exportar']='csv';check(load_reports_page()===[]&&http_response_code()===403,'Nao Master acessou relatorio ou exportacao');
echo "OK: escopo global, repeticoes, conclusao, progresso, notas, filtros, paginacao e bloqueio nao Master.\n";
