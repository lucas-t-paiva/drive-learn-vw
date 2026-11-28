<?php
declare(strict_types=1);

// CLI test endpoint with no external API or database connection.
require __DIR__.'/../app/assistant_module.php';
require __DIR__.'/../app/service_desk_module.php';
putenv('ASSISTANT_MODE=local');
function can(string $resource,string $action='view'): bool{return in_array($resource,$GLOBALS['permissions'],true);}
function user(): array{return ['id'=>42];}
function is_master(): bool{return false;}
function active_company_id(): ?int{return 8;}
function db(): PDO{return new GuidedFixturePDO();}
function database_ready(): bool{return true;}
function verify_csrf(): void{}
function library_video_access_sql(array &$params,string $alias): string{return '1=1';}

class GuidedFixtureStatement extends PDOStatement
{
    private array $rows=[];
    public function __construct(private Closure $resolve){}
    public function execute(?array $params=null): bool{$this->rows=($this->resolve)($params??[]);return true;}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array{return $this->rows;}
    public function fetch(int $mode=PDO::FETCH_DEFAULT,int $cursorOrientation=PDO::FETCH_ORI_NEXT,int $cursorOffset=0): mixed{return $this->rows[0]??false;}
    public function fetchColumn(int $column=0): mixed{return $this->rows[0][$column]??false;}
}
class GuidedFixturePDO extends PDO
{
    public function __construct(){}
    public function lastInsertId(?string $name=null): string|false{return '33';}
    public function query(string $query,?int $fetchMode=null,mixed ...$fetchModeArgs): PDOStatement|false{
        $stmt=$this->prepare($query);$stmt->execute();return $stmt;
    }
    public function prepare(string $query,array $options=[]): PDOStatement|false{
        return new GuidedFixtureStatement(static function(array $params)use($query): array{
            if(str_starts_with($query,'SHOW TABLES'))return [];
            if(str_contains($query,'FROM assistente_limites'))return [[20]];
            if(str_starts_with($query,'SELECT COUNT(*) FROM assistente_interacoes'))return [[$GLOBALS['used']]];
            if(str_starts_with($query,'INSERT INTO assistente_interacoes')){
                if($params[7]==='consulta'&&$params[14]==='sucesso')$GLOBALS['used']++;
                return [];
            }
            if(str_contains($query,'assistente_respostas')||str_contains($query,'assistente_interacao_fontes'))return [];
            if(str_contains($query,'FROM videos v'))return [['id'=>1,'titulo'=>'Treinamento V Constante no Meteor','descricao'=>'Descidas longas','transcricao'=>'A função V Constante mantém a velocidade durante a descida.','resumo_ia'=>'','atualizado_em'=>'2026-11-28','categoria_nome'=>'Condução','subcategoria_nome'=>'Funções']];
            if(str_contains($query,'FROM modelos m')){
                if(!str_contains($query,'um.usuario_id=? AND um.marca_id=ma.id')||$params[0]!==42)throw new LogicException('A consulta perdeu o escopo do usuário.');
                if(isset($params[1])&&!str_contains($query,'f.tipo_veiculo=?'))throw new LogicException('A consulta perdeu o filtro de segmento.');
                if(($GLOBALS['trainingExpected']??false)===true)throw new LogicException('A jornada de treinamentos não deve consultar modelos.');
                $base=['descricao'=>'','motor'=>'Motor','torque'=>'','transmissao'=>'','pbt'=>'','pbtc'=>'','relacao_reducao'=>'','entre_eixos'=>'','especificacoes'=>'{}','atualizado_em'=>'2026-11-28'];
                $rows=[];
                foreach([
                    [11,1,'VWCO','Meteor','Meteor Ultra 29.540 6x4','540 cv','caminhao'],
                    [12,2,'Scania','Linha R','R 540 A 6x4 NZ (plus) 540 cv','540 hp @ 1.800 rpm','caminhao'],
                    [13,3,'IVECO','S-Way','S-Way 540 6x4','540 cv','caminhao'],
                    [14,3,'IVECO','S-Way','S-Way 500 6x2','500 cv','caminhao'],
                    [15,4,'Ford','Transit','Transit 4x2','165 cv','van'],
                    [16,2,'Scania','Linha K','K 410 6x2','410 cv','onibus'],
                    [17,6,'Marca restrita','Linha restrita','Modelo 540 6x4','540 cv','caminhao'],
                    [18,5,'Mercedes-Benz Caminhões e Ônibus','Actros','Actros 6x4','530 cv','caminhao'],
                ] as [$id,$brandId,$brand,$family,$name,$power,$type]){
                    if(isset($params[1])&&$params[1]!==$type)continue;
                    if(!in_array($brandId,$GLOBALS['authorizedBrands'],true))continue;
                    $rows[]=$base+['id'=>$id,'marca_id'=>$brandId,'marca_nome'=>$brand,'familia_nome'=>$family,'nome'=>$name,'potencia'=>$power,'tipo_veiculo'=>$type];
                }
                return $rows;
            }
            throw new LogicException('Consulta inesperada na fixture.');
        });
    }
}

$input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$_SESSION=$input['session']??[];
$GLOBALS['used']=$input['used']??0;
$GLOBALS['permissions']=$input['permissions']??['technical_catalog','library','service_desk'];
$GLOBALS['authorizedBrands']=$input['brands']??[1,2,3,4];
$GLOBALS['trainingExpected']=$input['trainingExpected']??false;
$_POST=['assistant_action'=>$input['action']??'','pergunta'=>$input['question']??''];
register_shutdown_function(static function():void{
    fwrite(STDERR,json_encode(['session'=>$_SESSION,'used'=>$GLOBALS['used'],'status'=>http_response_code()]));
});
handle_assistant_event('assistente-evento','POST');
