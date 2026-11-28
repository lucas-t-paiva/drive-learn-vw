<?php
declare(strict_types=1);

function access_request_fields(array $input): array {
    $fields=[];
    foreach(['nome'=>140,'chapa'=>80,'email'=>180,'setor_informado'=>140,'local_informado'=>180,'empresa_informada'=>180] as $key=>$max){
        $value=trim((string)($input[$key]??''));
        if($key==='email')$value=mb_strtolower($value);
        if($value===''||mb_strlen($value)>$max)throw new RuntimeException('Preencha todos os campos dentro dos limites indicados.');
        $fields[$key]=$value;
    }
    if(!filter_var($fields['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Informe um e-mail válido.');
    return $fields;
}
function access_request_insert(PDO $pdo,array $fields,string $origin): void {
    $check=$pdo->prepare('SELECT id FROM access_requests WHERE email=? AND status="pendente" LIMIT 1');$check->execute([$fields['email']]);
    if($check->fetchColumn())throw new RuntimeException('Já existe uma solicitação pendente para este e-mail.');
    $check=$pdo->prepare('SELECT id FROM usuarios WHERE email=?');$check->execute([$fields['email']]);
    if($check->fetchColumn())throw new RuntimeException('Este e-mail já possui cadastro. Utilize a recuperação de senha.');
    $pdo->prepare('INSERT INTO access_requests(nome,chapa,email,setor_informado,local_informado,empresa_informada,origem) VALUES(?,?,?,?,?,?,?)')->execute([...array_values($fields),$origin]);
}
function access_requests_notify_masters(PDO $pdo,int $count): void {
    try{
        $masters=$pdo->query('SELECT DISTINCT u.email,u.nome FROM usuarios u LEFT JOIN perfis p ON p.id=u.perfil_id WHERE u.ativo=1 AND (p.slug="administrador" OR EXISTS(SELECT 1 FROM usuario_empresas ue JOIN perfis pr ON pr.id=ue.perfil_id WHERE ue.usuario_id=u.id AND ue.ativo=1 AND pr.slug="administrador"))')->fetchAll();
        $message=$count.' nova(s) solicitação(ões) de acesso aguardando revisão.';
        $html='<html lang="pt-BR"><body style="font-family:Arial;background:#f2f6fa;padding:24px"><div style="max-width:600px;margin:auto;background:white;border-radius:12px;overflow:hidden"><h1 style="background:#001e50;color:white;padding:24px;font-size:22px;margin:0">Drive Learn · Solicitações de acesso</h1><div style="padding:28px"><p>Olá, administrador(a).</p><p>'.htmlspecialchars($message,ENT_QUOTES,'UTF-8').'</p><p>Acesse o Drive Learn e abra <strong>Controle de usuários → Solicitações de acesso</strong> para conferir os dados e definir os vínculos autorizados.</p><p style="color:#657789">Esta mensagem não concede acesso. A aprovação depende da revisão do Administrador Master.</p></div></div></body></html>';
        foreach($masters as $master)try{password_reset_send_mail($master['email'],$master['nome'],'',['subject'=>'Novas solicitações de acesso · Drive Learn','html'=>$html,'plain'=>$message.' Acesse Controle de usuários > Solicitações de acesso no Drive Learn.']);}catch(Throwable $e){error_log('Drive Learn: falha no aviso de solicitacao de acesso: '.$e->getMessage());}
    }catch(Throwable $e){error_log('Drive Learn: falha ao localizar masters para notificacao.');}
}
function handle_access_requests(string $route,string $method): void {
    if(!in_array($route,['solicitar-acesso','solicitacoes-acesso'],true))return;
    $public=$route==='solicitar-acesso';
    if(!$public){require_auth();if(!is_master()){http_response_code(403);exit('Acesso restrito ao Administrador Master.');}}
    $pdo=db();$ready=false;$error=null;$notice=null;
    if($pdo)try{$pdo->query('SELECT id FROM access_requests LIMIT 1');$ready=true;}catch(Throwable){}
    if($method==='POST'){
        verify_csrf();
        try{
            if(!$ready)throw new RuntimeException('Solicitações indisponíveis. A administração precisa importar a migration 042.');
            if($public){
                if(!empty($_POST['website']))throw new RuntimeException('Solicitação inválida.');
                if(time()-(int)($_SESSION['access_request_last']??0)<60)throw new RuntimeException('Aguarde um minuto antes de enviar novamente.');
                if(!isset($_POST['consentimento']))throw new RuntimeException('Confirme a finalidade dos dados informados.');
                $_SESSION['access_request_last']=time();
                $fields=access_request_fields($_POST);
                try{access_request_insert($pdo,$fields,'publico');access_requests_notify_masters($pdo,1);}catch(PDOException $e){throw $e;}catch(RuntimeException $e){/* Do not disclose whether a public e-mail already exists. */}
                $notice='Solicitação recebida. Aguarde a validação da administração. Se já possui acesso, utilize Esqueci minha senha.';
            }elseif(($_POST['action']??'')==='import'){
                $text=trim((string)($_POST['linhas']??''));
                if(isset($_FILES['csv'])&&($_FILES['csv']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
                    if($_FILES['csv']['error']!==UPLOAD_ERR_OK||$_FILES['csv']['size']>1024*1024)throw new RuntimeException('Envie um CSV de até 1 MB.');
                    $text=(string)file_get_contents($_FILES['csv']['tmp_name']);
                }
                $lines=preg_split('/\r\n|\r|\n/',trim(preg_replace('/^\xEF\xBB\xBF/','',$text)));$rows=[];
                if(count($lines)>201)throw new RuntimeException('Importe no máximo 200 pessoas por vez.');
                foreach($lines as $index=>$line){if(trim($line)==='')continue;$cols=str_getcsv($line,';','"','');if($index===0&&mb_strtolower(trim($cols[0]??''))==='nome')continue;
                    if(count($cols)!==6)throw new RuntimeException('Linha '.($index+1).': use seis colunas separadas por ponto e vírgula.');
                    $rows[]=access_request_fields(array_combine(['nome','chapa','email','setor_informado','local_informado','empresa_informada'],$cols));}
                if(!$rows)throw new RuntimeException('Informe ao menos uma pessoa.');
                $pdo->beginTransaction();foreach($rows as $row)access_request_insert($pdo,$row,'lote');$pdo->commit();
                access_requests_notify_masters($pdo,count($rows));
                flash('success',count($rows).' solicitações adicionadas para revisão.');redirect('solicitacoes-acesso');
            }else{
                $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['ids']??[])))));
                if(!$ids||count($ids)>200)throw new RuntimeException('Selecione de 1 a 200 solicitações.');
                $approve=($_POST['action']??'')==='approve';if(!$approve&&($_POST['action']??'')!=='reject')throw new RuntimeException('Ação inválida.');
                $companyId=(int)($_POST['empresa_id']??0);$profileId=(int)($_POST['perfil_id']??0);$sectorId=(int)($_POST['setor_id']??0);
                $brands=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['marca_ids']??[])))));
                if($approve){
                    $q=$pdo->prepare('SELECT id FROM empresas WHERE id=? AND ativo=1');$q->execute([$companyId]);if(!$q->fetchColumn())throw new RuntimeException('Escolha uma empresa ativa.');
                    $q=$pdo->prepare('SELECT id,slug FROM perfis WHERE id=? AND ativo=1 AND slug<>"administrador" AND (empresa_id IS NULL OR empresa_id=?)');$q->execute([$profileId,$companyId]);$profile=$q->fetch();if(!$profile)throw new RuntimeException('Escolha um perfil compatível. O perfil Master não pode ser atribuído em lote.');
                    if(!$brands)throw new RuntimeException('Selecione ao menos uma marca.');
                    foreach($brands as $brand){$q=$pdo->prepare('SELECT id FROM marcas WHERE id=? AND ativo=1');$q->execute([$brand]);if(!$q->fetchColumn())throw new RuntimeException('Marca inválida.');}
                    if($sectorId){$q=$pdo->prepare('SELECT id FROM setores WHERE id=? AND ativo=1 AND (empresa_id IS NULL OR empresa_id=?)');$q->execute([$sectorId,$companyId]);if(!$q->fetchColumn())throw new RuntimeException('Setor incompatível com a empresa.');}
                }
                $pdo->beginTransaction();
                foreach($ids as $id){
                    $q=$pdo->prepare('SELECT * FROM access_requests WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();
                    if(!$r||$r['status']!=='pendente')throw new RuntimeException('Uma solicitação já foi revisada. Atualize a lista.');
                    $uid=null;
                    if($approve){
                        [$phone,$badge]=user_contacts($pdo,['chapa'=>$r['chapa']]);
                        // No reusable password is exposed: the approved person sets one via password recovery.
                        $pdo->prepare('INSERT INTO usuarios(perfil_id,nome,email,senha_hash,ativo) VALUES(?,?,?,?,1)')->execute([$profileId,$r['nome'],$r['email'],password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
                        $pdo->prepare('UPDATE usuarios SET chapa=? WHERE id=?')->execute([$badge,$uid]);
                        $pdo->prepare('INSERT INTO usuario_empresas(usuario_id,empresa_id,perfil_id,principal,administrador,ativo,cadastrado_por) VALUES(?,?,?,1,?,1,?)')->execute([$uid,$companyId,$profileId,(int)($profile['slug']==='admin-empresa'),user()['id']]);
                        foreach($brands as $brand)$pdo->prepare('INSERT INTO usuario_marcas(usuario_id,marca_id) VALUES(?,?)')->execute([$uid,$brand]);
                        if($sectorId)$pdo->prepare('INSERT INTO usuario_setores(usuario_id,setor_id,principal,ativo) VALUES(?,?,1,1)')->execute([$uid,$sectorId]);
                    }
                    $note=mb_substr(trim((string)($_POST['observacao']??'')),0,500);
                    $pdo->prepare('UPDATE access_requests SET status=?,usuario_id=?,revisado_por=?,revisado_em=NOW(),observacao=? WHERE id=?')->execute([$approve?'aprovado':'rejeitado',$uid,user()['id'],$note,$id]);
                }
                $pdo->commit();flash('success',count($ids).($approve?' acessos aprovados. Oriente as pessoas a usar Esqueci minha senha no primeiro acesso.':' solicitações rejeitadas.'));redirect('solicitacoes-acesso');
            }
        }catch(Throwable $e){if($pdo&&$pdo->inTransaction())$pdo->rollBack();$error=$e instanceof PDOException?'Não foi possível salvar. Confira duplicidades e se as migrations 042 e 043 foram importadas.':$e->getMessage();}
    }
    if($public){require __DIR__.'/../views/access_request.php';exit;}
    $rows=[];$companies=[];$profiles=[];$sectors=[];$brands=[];
    if($ready){
        $status=in_array($_GET['status']??'',['pendente','aprovado','rejeitado'],true)?$_GET['status']:'pendente';$search=trim((string)($_GET['q']??''));
        [$page,$perPage,$offset]=pagination_params();$where='status=?';$params=[$status];
        if($search!==''){$where.=' AND CONCAT_WS(" ",nome,chapa,email,setor_informado,local_informado,empresa_informada) LIKE ?';$params[]='%'.$search.'%';}
        $q=$pdo->prepare('SELECT COUNT(*) FROM access_requests WHERE '.$where);$q->execute($params);$total=(int)$q->fetchColumn();
        $q=$pdo->prepare('SELECT * FROM access_requests WHERE '.$where.' ORDER BY id DESC LIMIT '.(int)$perPage.' OFFSET '.(int)$offset);$q->execute($params);$rows=$q->fetchAll();
        $companies=$pdo->query('SELECT id,nome_fantasia FROM empresas WHERE ativo=1 ORDER BY nome_fantasia')->fetchAll();
        $profiles=$pdo->query('SELECT id,nome FROM perfis WHERE ativo=1 AND slug<>"administrador" ORDER BY nome')->fetchAll();
        $sectors=$pdo->query('SELECT id,nome FROM setores WHERE ativo=1 ORDER BY nome')->fetchAll();$brands=$pdo->query('SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY nome')->fetchAll();
    }
    $resource='users';$pageTitle='Solicitações de acesso';$flash=$GLOBALS['flash']??pull_flash();require __DIR__.'/../views/layout/header.php';require __DIR__.'/../views/pages/access_requests.php';require __DIR__.'/../views/layout/footer.php';exit;
}
