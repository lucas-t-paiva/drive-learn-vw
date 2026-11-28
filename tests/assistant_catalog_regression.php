<?php
declare(strict_types=1);
// Standalone fixtures only: never opens a database connection.
require __DIR__.'/../app/assistant_module.php';
function can(string $resource,string $action='view'):bool{return $resource!=='technical_catalog'||($GLOBALS['catalogAllowed']??true);}
function is_master():bool{return $GLOBALS['catalogMaster']??true;}
function user():array{return ['id'=>27];}
class CatalogFixtureStatement extends PDOStatement {
 public function __construct(private array $rows,private ?array $expectedParams=null){}
 public function execute(?array $params=null):bool{if($this->expectedParams!==null)check($params===$this->expectedParams,'SQL deve consultar apenas marcas vinculadas ao usuário.');return true;}
 public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{return $this->rows;}
 public function fetchColumn(int $column=0):mixed{return $this->rows[0]??false;}
}
class CatalogFixturePDO extends PDO {
 public function __construct(private array $rows,private bool $technicalTable=false){}
 public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs):PDOStatement|false{
  check(str_starts_with($query,'SHOW TABLES'),'Busca deve verificar apenas a disponibilidade das especificações.');
  return new CatalogFixtureStatement($this->technicalTable?['modelo_especificacoes_tecnicas']:[]);
 }
 public function prepare(string $query,array $options=[]):PDOStatement|false{
  check(str_contains($query,'m.ativo=1')&&str_contains($query,'f.ativo=1')&&str_contains($query,'ma.ativo=1'),'Catálogo não deve oferecer cadastros inativos.');
  check(str_contains($query,'JOIN modelo_especificacoes_tecnicas')===$this->technicalTable,'Usar especificações estruturadas somente quando disponíveis.');
  if(!is_master())check(str_contains($query,'um.usuario_id=? AND um.marca_id=ma.id'),'Escopo precisa continuar aplicado no SQL.');
  return new CatalogFixtureStatement($this->rows,is_master()?[]:[27]);
 }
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
$scania=array_replace($rows[1],['nome'=>'R 540 A 6x4 NZ (plus) 540 cv','potencia'=>'540 hp @ 1.800 rpm','especificacoes'=>'{"configuracao":"Cabine R; configuração conforme aplicação"}']);
$mixedUnits=new CatalogFixturePDO([$rows[0],$scania,$rows[2],$rows[3]]);
$mixedAction=assistant_catalog_action($mixedUnits,$question);
check($mixedAction['compare']===[1,2,3]&&$mixedAction['missing_note']==='','Busca por 540 cv deve incluir as três marcas, inclusive o Scania cadastrado em hp.');
check($mixedAction['models'][1]['power']==='540 hp @ 1.800 rpm','Manter hp e RPM na resposta, sem reescrever o cadastro como cv.');
$mixedAnswer=assistant_local_answer($question,[],$mixedAction);
check(str_contains($mixedAnswer['answer'],'540 hp @ 1.800 rpm')&&str_contains($mixedAnswer['answer'],'sem converter'),'Explicar a correspondência nominal e mostrar a unidade original.');
$hpQuestion=str_replace('540 cv','540 HP',$question);
$hpAction=assistant_catalog_action($mixedUnits,$hpQuestion);
check($hpAction['compare']===[1,2,3]&&$hpAction['criteria']==='6x4 · 540 hp','Busca por hp também deve cruzar unidades e manter hp no critério.');
$differentPower=array_replace($scania,['potencia'=>'530 hp @ 1.800 rpm']);
check(assistant_catalog_action(new CatalogFixturePDO([$differentPower]),'Comparar Scania 6x4 de 540 cv')['models']===[],'Não substituir a potência em hp pelo número no nome.');
$dualRating=array_replace($scania,['potencia'=>'540 hp / 548 cv']);
check(assistant_catalog_action(new CatalogFixturePDO([$dualRating]),'Comparar Scania 6x4 de 540 cv')['models']===[],'Com ambas as unidades disponíveis, comparar a unidade solicitada.');
check(assistant_catalog_action(new CatalogFixturePDO([$dualRating]),'Comparar Scania 6x4 de 540 hp')['compare']===[2],'Usar a potência em hp quando solicitada e cadastrada explicitamente.');
$partial=assistant_catalog_action(new CatalogFixturePDO([$rows[2]]),$question);
check(str_contains($partial['missing_note'],'VWCO')&&str_contains($partial['missing_note'],'SCANIA'),'Deve informar marcas sem correspondência.');
$none=assistant_catalog_action($pdo,'Comparar modelos vwco 6x4 de 900 cv');
check($none['models']===[],'Não deve substituir potência sem avisar.');

$meteor=array_replace($rows[0],['marca_nome'=>'VWCO','familia_nome'=>'Meteor','especificacoes'=>'{}']);
$variant=static fn(array $changes):array=>array_replace($meteor,$changes);
$find=static fn(array $row,bool $technical=false):array=>assistant_catalog_action(new CatalogFixturePDO([$row,$rows[1],$rows[2]],$technical),$question);
foreach([
 ['apelido da marca e potência cadastrada', $meteor, false, '540 cv'],
 ['slug oficial com nome alternativo', $variant(['marca_nome'=>'Caminhões e Ônibus','marca_slug'=>'volkswagen-caminhoes-onibus']), false, '540 cv'],
 ['unidade colada e espaço de ficha técnica', $variant(['potencia'=>"Potência máx.: 540,0\u{00A0}CV @ 1.600 rpm"]), false, '540,0'],
 ['especificação JSON', $variant(['potencia'=>'Não informada','especificacoes'=>'{"potencia_cv":540}']), false, '540'],
 ['campo normalizado', $variant(['potencia'=>null,'potencia_ficha'=>'540 cv']), true, '540 cv'],
 ['inferência do nome composto', $variant(['potencia'=>null]), false, 'inferidos pelo nome'],
 ['tração com símbolo de multiplicação', $variant(['especificacoes'=>'{"tracao":"6 × 4 T"}']), false, '540 cv'],
 ['tração da ficha normalizada', $variant(['nome'=>'Meteor Ultra 29.540','configuracao_ficha'=>'6x4']), true, '540 cv'],
] as [$label,$row,$technical,$display]){
 $result=$find($row,$technical);
 check($result['compare']===[1,2,3],$label.': deve comparar o Meteor com Scania e IVECO.');
 check($result['missing_note']==='', $label.': nenhuma marca deve constar como ausente.');
 check(str_contains($result['models'][0]['power'],$display),$label.': indicação correta de potência.');
}
foreach([
 ['potência cadastrada vence o nome',['potencia'=>'530 cv']],
 ['potência decimal distinta',['potencia'=>'540,5 cv']],
 ['potência decimal em hp distinta',['potencia'=>'540,5 hp']],
 ['kW não é cv',['potencia'=>'540kW']],
 ['RPM não é potência',['potencia'=>'540 rpm']],
 ['tração cadastrada vence o nome',['especificacoes'=>'{"configuracao":"6x2"}']],
 ['número arbitrário de outro modelo',['nome'=>'Meteor série 540 6x4','potencia'=>null]],
] as [$label,$changes]){
 check($find($variant($changes))['compare']===[2,3],$label.': não incluir o Meteor indevidamente.');
}
$vwcoOnly=assistant_catalog_action(new CatalogFixturePDO([$meteor]),'Comparar Volkswagen 6 × 4T de 540 cavalos');
check($vwcoOnly['compare']===[1],'Reconhecer tração e potência em diferentes formatos na pergunta.');
$catalogMaster=false;
check($find($meteor)['compare']===[1,2,3],'Comparação deve funcionar para usuário com marcas autorizadas.');
$catalogAllowed=false;
check(assistant_catalog_action($pdo,$question)===null,'Perfil sem acesso não deve consultar o catálogo.');
echo "OK: catálogo local — VWCO, Scania e IVECO, filtros cv/hp, tração, divergências e escopo.\n";
