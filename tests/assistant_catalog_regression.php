<?php
declare(strict_types=1);
// Standalone fixtures only: never opens a database connection.
require __DIR__.'/../app/assistant_module.php';
function can(string $resource,string $action='view'):bool{return true;}
function is_master():bool{return true;}
class CatalogFixtureStatement extends PDOStatement {
 public function __construct(private array $rows){}
 public function execute(?array $params=null):bool{return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->rows;}
}
class CatalogFixturePDO extends PDO {
 public function __construct(private array $rows){}
 public function prepare(string $query,array $options=[]):PDOStatement|false{return new CatalogFixtureStatement($this->rows);}
}
function check(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$base=['descricao'=>'','motor'=>'Motor de teste','torque'=>'2.500 Nm','transmissao'=>'Automatizada','pbt'=>'23.000 kg','pbtc'=>'74.000 kg','relacao_reducao'=>'3,08:1','entre_eixos'=>'3.600','familia_nome'=>'Família','tipo_veiculo'=>'caminhao','especificacoes'=>'{"configuracao":"6 x 4"}'];
$rows=[];
foreach([[1,'Volkswagen Caminhões e Ônibus','Meteor Ultra 29.540 6x4','540 cv'],[2,'Scania','Scania 540 6x4T','540 (397) @ 1.800'],[3,'IVECO','S-Way 540 6x4','540 cv @ 1.500'],[4,'IVECO','S-Way 530 6x4','530 cv'],[5,'Volvo','FH 540 6x4','540 cv']] as [$id,$brand,$name,$power])$rows[]=$base+['id'=>$id,'marca_id'=>$id,'marca_nome'=>$brand,'nome'=>$name,'potencia'=>$power];
$pdo=new CatalogFixturePDO($rows);
$question='Gostaria de comparar as marcas vwco, scania e iveco, para modelos com tração 6x4 e potencia de 540 cv';
check(assistant_system_analytics($pdo,$question)===null,'Comparação não deve consultar frota.');
$action=assistant_catalog_action($pdo,$question);
check($action['compare']===[1,2,3],'Deve selecionar as três marcas e excluir 530 cv e Volvo.');
$answer=assistant_local_answer($question,['analytics'=>['answer'=>'Resposta incorreta de frota','title'=>'Frota']],$action);
check(!str_contains($answer['answer'],'Resposta incorreta'),'Catálogo deve prevalecer sobre contexto de frota.');
check(str_contains($answer['answer'],'540 cv'),'Resposta deve identificar potência.');
$partial=assistant_catalog_action(new CatalogFixturePDO([$rows[2]]),$question);
check(str_contains($partial['missing_note'],'VWCO')&&str_contains($partial['missing_note'],'SCANIA'),'Deve informar marcas sem correspondência.');
$none=assistant_catalog_action($pdo,'Comparar modelos vwco 6x4 de 900 cv');
check($none['models']===[],'Não deve substituir potência sem avisar.');
echo "OK: roteamento, marcas, potência, tração, resposta e lacunas.\n";
