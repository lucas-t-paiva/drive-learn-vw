<?php
declare(strict_types=1);
// Fixtures only. No configured database is opened.
$source=file_get_contents(__DIR__.'/../app/bootstrap.php');
$start=strpos($source,'function user_phone(');$end=strpos($source,'function user_contacts(',$start);
eval(substr($source,$start,$end-$start));
require __DIR__.'/../app/service_desk_module.php';
function verify(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
verify(user_phone('(24) 99245-4989')==='24992454989','Phone mask');
verify(user_phone('+55 24 99245-4989')==='24992454989','Country code');
verify(user_phone('')===null,'Optional phone');
try{user_phone('123');throw new LogicException('Invalid phone accepted');}catch(RuntimeException){}
class SectorFixtureStatement extends PDOStatement {
 private array $params=[];
 public function __construct(private array $active){}
 public function execute(?array $params=null):bool{$this->params=$params??[];return true;}
 public function fetchColumn(int $column=0):mixed{return in_array($this->params[0]??0,$this->active,true)?$this->params[0]:false;}
}
class SectorFixturePDO extends PDO {
 public function __construct(private array $active){}
 public function prepare(string $query,array $options=[]):PDOStatement|false{return new SectorFixtureStatement($this->active);}
}
$db=new SectorFixturePDO([2]);
verify(service_desk_valid_sector($db,2)===2,'Active sector');
verify(service_desk_valid_sector($db,999)===null,'Stale sector');
verify(service_desk_valid_sector($db,0)===null,'Empty sector');
verify(service_desk_valid_sector($db,null)===null,'Null sector');
echo "OK: telefone e referencias de setor, sem acesso ao banco.\n";
