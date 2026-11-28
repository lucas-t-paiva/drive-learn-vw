<?php
declare(strict_types=1);
require __DIR__.'/../app/service_desk_module.php';

function user(): array{return ['id'=>7];}
function check(bool $condition,string $message): void{if(!$condition)throw new RuntimeException($message);}

class RatingFixture extends PDOStatement
{
    public function execute(?array $params=null): bool{$GLOBALS['savedRating']=$params;return true;}
}
class AssistantSessionFixture extends PDO
{
    public function __construct(){}
    public function prepare(string $query,array $options=[]): PDOStatement|false{
        check(str_starts_with($query,'INSERT INTO assistente_satisfacoes'),'Somente a avaliação deveria ser gravada.');
        return new RatingFixture();
    }
}

$pdo=new AssistantSessionFixture();
foreach(['','Atendimento muito útil'] as $comment){
    $_SESSION=[
        'assistant_awaiting_close'=>true,
        'assistant_last_interaction_id'=>32,
        'assistant_rating_pending'=>['interaction_id'=>31,'note'=>5],
        'service_desk_flow'=>['state'=>'description'],
        'service_desk_staged_attachments'=>[],
        'user'=>['id'=>7],
    ];
    $closed=service_desk_assistant_flow($pdo,$comment,'texto',0,$comment===''?'rate_skip':'');
    check(($closed['closed']??false)===true,'Deve encerrar com ou sem comentário.');
    check($savedRating===[31,7,5,$comment?:null],'Deve salvar a avaliação antes de reiniciar.');
    check($_SESSION===['user'=>['id'=>7]],'O encerramento deve limpar apenas o estado do atendimento.');
    check(service_desk_assistant_flow($pdo,'Comparar veículos 6x4','texto',0,'')===null,'A próxima consulta não pode ser interpretada como comentário ou relato antigo.');
    $newReport=service_desk_assistant_flow($pdo,'Reportar problema ou melhoria','texto',0,'start_report');
    check($_SESSION['service_desk_flow']['state']==='type'&&$newReport['options'][0]['action']==='report_type_falha','Novo relato começa na escolha do tipo.');
}
echo "OK: avaliação persistida e estado da conversa reiniciado para consulta ou relato.\n";
