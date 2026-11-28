<?php
declare(strict_types=1);

require __DIR__.'/../app/access_module.php';
function check(bool $condition,string $message): void{if(!$condition)throw new RuntimeException($message);}
function user(): array{return ['id'=>7,'role_level'=>20,'active_company_type'=>'vwco'];}
function is_master(): bool{return false;}
function can(string $resource,string $action): bool{return $resource==='users'&&in_array($action,['view','update'],true);}
function manageable_company_ids(): array{return $GLOBALS['allowedCompanies'];}
function e(string $value): string{return htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function url(string $value): string{return '/'.ltrim($value,'/');}
function csrf_field(): string{return '<input type="hidden" name="csrf" value="fixture">';}
function db(): PDO{return new SelfEditFixturePDO();}

class SelfEditFixtureStatement extends PDOStatement
{
    public function __construct(private array $rows=[],private bool $users=false){}
    public function execute(?array $params=null): bool{
        if($this->users)check($params===array_merge([7],manageable_company_ids()?:[0]),'A consulta deve separar o próprio ID do escopo de outras contas.');
        return true;
    }
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array{return $this->rows;}
}
class SelfEditFixturePDO extends PDO
{
    public function __construct(){}
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false{return new SelfEditFixtureStatement();}
    public function prepare(string $query,array $options=[]): PDOStatement|false{
        if(!str_contains($query,'FROM usuarios u')){
            if(str_starts_with($query,'SELECT id,nome_fantasia,tipo FROM empresas'))return new SelfEditFixtureStatement(manageable_company_ids()?[['id'=>10,'nome_fantasia'=>'Empresa gerenciável','tipo'=>'vwco']]:[]);
            return new SelfEditFixtureStatement();
        }
        check(str_contains($query,'WHERE u.id=? OR EXISTS(SELECT 1 FROM usuario_empresas ux WHERE ux.usuario_id=u.id AND ux.empresa_id IN ('),'Apenas a conta logada pode ignorar o filtro de vínculos administrativos.');
        $person=['id'=>7,'nome'=>'Colaborador VWCO','email'=>'pessoa@example.test','telefone'=>'24999990000','chapa'=>'VW-123','foto'=>null,'ativo'=>1,'ultimo_acesso'=>null,
            'vinculos'=>'Empresa gerenciável|Colaborador','vinculo_ids'=>'10:99','marca_ids'=>'','marcas_nomes'=>null,'senha_hash'=>'não deve aparecer'];
        return new SelfEditFixtureStatement(manageable_company_ids()?[$person,array_replace($person,['id'=>8,'nome'=>'Outra pessoa','email'=>'outra@example.test'])]:[$person],true);
    }
}

foreach([[],[10]] as $allowedCompanies){
    $access=load_access_page('users');
    check(array_column($access['users'],'id')===($allowedCompanies?[7,8]:[7]),'A conta própria deve aparecer com ou sem empresas gerenciáveis.');
    $flash=null;
    ob_start();require __DIR__.'/../views/pages/users.php';$html=ob_get_clean();
    check(str_contains($html,'Editar meus dados')&&str_contains($html,'VW-123'),'O modal deve poder preencher os dados da própria pessoa.');
    check(!str_contains($html,'não deve aparecer'),'Nunca expor o hash da senha no HTML.');
}
if(in_array('--render',$argv,true))echo $html;
else echo "OK: própria conta aparece sem ampliar o escopo de outros usuários.\n";
