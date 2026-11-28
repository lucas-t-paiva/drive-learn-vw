<?php
declare(strict_types=1);

// Run only against a disposable local MariaDB/MySQL. Uses temporary fixture tables.
require __DIR__.'/../app/assistant_module.php';
if(!isset($argv[1])||!ctype_digit($argv[1])||(int)$argv[1]<1024||(int)$argv[1]>65535||(int)$argv[1]===3306){
    throw new RuntimeException('Informe a porta da instância local de teste (diferente de 3306).');
}
$pdo=new PDO('mysql:host=127.0.0.1;port='.(int)$argv[1].';dbname=test;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
function expect(bool $condition,string $message): void{if(!$condition)throw new RuntimeException($message);}

// Load the real unique key and response columns, excluding the external fixture FK.
$migration=file_get_contents(__DIR__.'/../database/migrations/20260728_014_assistente_voz_conhecimento.sql');
expect(preg_match('/CREATE TABLE IF NOT EXISTS assistente_respostas \((.*?)\) ENGINE=/s',$migration,$ddl)===1,'Não encontrou a tabela da migration 014.');
$columns=preg_replace('/,\s*CONSTRAINT fk_assistente_resposta_usuario[\s\S]*$/','',$ddl[1]);
$pdo->exec('CREATE TEMPORARY TABLE assistente_respostas ('.$columns.') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$pdo->exec('CREATE TEMPORARY TABLE assistente_interacoes (id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT, empresa_id INT NULL, resposta_id INT, pergunta TEXT, pergunta_normalizada TEXT, resposta TEXT, entrada VARCHAR(20), tipo_interacao VARCHAR(20), origem_resposta VARCHAR(20), tokens_entrada INT, tokens_saida INT, audio_segundos INT, custo_estimado_usd DECIMAL(12,6), latencia_ms INT, status VARCHAR(20), erro TEXT, acao_json TEXT)');

$question='Comparar VWCO, Scania e IVECO 6x4 de 540 cv';
$normalized=assistant_normalize($question);
$questionHash=hash('sha256',$normalized);
$contextHash=hash('sha256','contexto-do-usuario-7');
$action=['type'=>'technical_catalog','compare'=>[1,2,3]];
$key=assistant_catalog_response_key($contextHash,$action);
$generated=['answer'=>'Comparativo atualizado','model'=>'local-rules'];
$save=static fn(string $hash,array $answer,bool $reuse=false):int=>assistant_store_response($pdo,$hash,$questionHash,$question,$normalized,$answer,[],7,$reuse);

$first=$save($key,$generated);
$second=$save($key,['answer'=>'Nova consulta ao mesmo recorte','model'=>'local-rules']);
expect($first>0&&$first===$second,'O segundo salvamento deve usar o ID da chave existente.');
foreach(['Comparativo atualizado','Nova consulta ao mesmo recorte'] as $text){
    expect(assistant_log($pdo,['user_id'=>7,'company_id'=>null,'response_id'=>$second,'question'=>$question,'normalized'=>$normalized,'answer'=>$text,'input_type'=>'texto','origin'=>'local','status'=>'sucesso','action'=>$action])>0,'Cada consulta deve gerar uma interação.');
}
$interactions=$pdo->query('SELECT resposta_id,resposta FROM assistente_interacoes ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
expect(count($interactions)===2&&(int)$interactions[1]['resposta_id']===$first&&$interactions[1]['resposta']==='Nova consulta ao mesmo recorte','Histórico deve manter cada resposta efetivamente entregue.');
$row=$pdo->query('SELECT usos,reutilizavel,resposta FROM assistente_respostas')->fetch(PDO::FETCH_ASSOC);
expect((int)$row['usos']===2&&(int)$row['reutilizavel']===0&&$row['resposta']===$generated['answer'],'A repetição não deve modificar resposta original nem reusar cache do catálogo.');
$updated=$save(assistant_catalog_response_key($contextHash,['type'=>'technical_catalog','compare'=>[1,2]]),$generated);
expect($updated!==$first,'Uma mudança nos veículos selecionados deve gerar outro registro de resposta.');

$training=$save($contextHash,['answer'=>'Resposta de treinamento','model'=>'local-rules'],true);
$pdo->prepare('UPDATE assistente_respostas SET validada=1,reutilizavel=0 WHERE id=?')->execute([$training]);
expect($training===$save($contextHash,$generated,true),'Chave não reutilizável também deve aceitar nova interação.');
$moderated=$pdo->query('SELECT validada,reutilizavel,resposta FROM assistente_respostas WHERE id='.(int)$training)->fetch(PDO::FETCH_ASSOC);
expect((int)$moderated['validada']===1&&(int)$moderated['reutilizavel']===0&&$moderated['resposta']==='Resposta de treinamento','O estado de moderação não deve ser alterado.');
echo "OK: MariaDB/MySQL — gravação repetida, interações separadas, catálogo atualizado e moderação preservada.\n";
