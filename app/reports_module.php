<?php
declare(strict_types=1);

function report_valid_date(mixed $value, string $fallback): string
{
    if (!is_scalar($value)) return $fallback;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',trim((string)$value));
    return $date && $date->format('Y-m-d')===trim((string)$value) ? $date->format('Y-m-d') : $fallback;
}
function report_int(string $key): int
{
    return max(0,(int)(is_scalar($_GET[$key]??null)?$_GET[$key]:0));
}

/** One row per person/training across all sessions; a replay cannot reset progress. */
function report_participation_sql(): string
{
    return "SELECT p.*,v.titulo,v.categoria_id,c.nome categoria,u.nome usuario,u.email,
      (SELECT GROUP_CONCAT(DISTINCT e.nome_fantasia ORDER BY e.nome_fantasia SEPARATOR ', ') FROM usuario_empresas ue JOIN empresas e ON e.id=ue.empresa_id WHERE ue.usuario_id=u.id AND ue.ativo=1) empresa,
      (SELECT GROUP_CONCAT(DISTINCT s.nome ORDER BY s.nome SEPARATOR ', ') FROM usuario_setores us JOIN setores s ON s.id=us.setor_id WHERE us.usuario_id=u.id AND us.ativo=1) setores,
      (SELECT GROUP_CONCAT(DISTINCT pr.nome ORDER BY pr.nome SEPARATOR ', ') FROM perfis pr WHERE pr.id=u.perfil_id OR EXISTS(SELECT 1 FROM usuario_empresas up WHERE up.usuario_id=u.id AND up.perfil_id=pr.id AND up.ativo=1)) perfis,
      fb.id feedback_id,fb.nota,fb.comentario,fb.melhorias,fb.criado_em feedback_em
      FROM (SELECT vv.usuario_id,vv.video_id,MIN(vv.iniciado_em) primeiro_acesso,
        MAX(GREATEST(vv.iniciado_em,COALESCE(vv.concluido_em,vv.iniciado_em))) ultimo_acesso,
        MAX(LEAST(100,GREATEST(0,vv.percentual))) progresso,
        MAX(vv.concluido_em IS NOT NULL OR vv.percentual>=90) concluido,
        MIN(vv.concluido_em) concluido_em,
        (SELECT f.id FROM feedbacks f JOIN video_visualizacoes fv ON fv.id=f.visualizacao_id WHERE fv.usuario_id=vv.usuario_id AND fv.video_id=vv.video_id ORDER BY f.criado_em DESC,f.id DESC LIMIT 1) feedback_atual_id
        FROM video_visualizacoes vv GROUP BY vv.usuario_id,vv.video_id) p
      JOIN videos v ON v.id=p.video_id JOIN categorias c ON c.id=v.categoria_id JOIN usuarios u ON u.id=p.usuario_id
      LEFT JOIN feedbacks fb ON fb.id=p.feedback_atual_id";
}
function report_page(PDO $pdo,string $sql,array $params,string $key): array
{
    $perPage=report_int($key.'_por_pagina');if(!in_array($perPage,[10,25,50,100],true))$perPage=10;
    $stmt=$pdo->prepare('SELECT COUNT(*) FROM ('.$sql.') report_count');$stmt->execute($params);
    $total=(int)$stmt->fetchColumn();$pages=max(1,(int)ceil($total/$perPage));
    $page=min($pages,max(1,report_int($key.'_pagina')));$offset=($page-1)*$perPage;
    $stmt=$pdo->prepare($sql." LIMIT {$perPage} OFFSET {$offset}");$stmt->execute($params);
    return ['rows'=>$stmt->fetchAll(),'total'=>$total,'pages'=>$pages,'page'=>$page,'perPage'=>$perPage,'offset'=>$offset,'key'=>$key];
}
function report_export_csv(PDO $pdo,string $sql,array $params): never
{
    if(!is_master()){http_response_code(403);exit('Acesso exclusivo do Master.');}
    $stmt=$pdo->prepare($sql.' ORDER BY r.usuario,r.titulo,r.usuario_id,r.video_id');$stmt->execute($params);
    header('Content-Type: text/csv; charset=UTF-8');header('Cache-Control: private, no-store');
    header('Content-Disposition: attachment; filename="treinamentos-master-'.date('Y-m-d').'.csv"');
    $out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Pessoa','E-mail','Empresas atuais','Setores atuais','Perfis atuais','Treinamento','Categoria','Situação','Progresso (%)','Primeiro acesso','Último acesso registrado','Nota','Comentário','Melhorias','Data da avaliação'],';');
    while($r=$stmt->fetch()){
        $values=[$r['usuario'],$r['email'],$r['empresa'],$r['setores'],$r['perfis'],$r['titulo'],$r['categoria'],$r['concluido']?'Concluído':'Em andamento',$r['progresso'],$r['primeiro_acesso'],$r['ultimo_acesso'],$r['nota'],$r['comentario'],$r['melhorias'],$r['feedback_em']];
        $values=array_map(static fn($v)=>is_string($v)&&preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$v)?"'".$v:$v,$values);fputcsv($out,$values,';');
    }
    fclose($out);exit;
}
function load_reports_page(): array
{
    // Gate before options, metrics, database lookup or CSV, regardless of permission flags.
    if(!is_master()){http_response_code(403);return [];}
    $pdo=db();if(!$pdo)return [];
    $start=report_valid_date($_GET['inicio']??'',date('Y-m-d',strtotime('-29 days')));
    $end=report_valid_date($_GET['fim']??'',date('Y-m-d'));if($start>$end)[$start,$end]=[$end,$start];
    $filters=['inicio'=>$start,'fim'=>$end];
    foreach(['empresa','setor','perfil','pessoa','categoria','video'] as $key)$filters[$key]=report_int($key);
    $filters['nota']=min(5,report_int('nota'));
    foreach(['situacao'=>['andamento','concluido'],'comentarios'=>['com','sem'],'avaliacao'=>['com','sem']] as $key=>$allowed)$filters[$key]=in_array($_GET[$key]??'',$allowed,true)?$_GET[$key]:'';
    $query=is_scalar($_GET['q']??'')?mb_substr(trim((string)($_GET['q']??'')),0,200):'';$filters['q']=$query;
    $options=[];
    foreach(['empresa'=>'SELECT id,nome_fantasia nome FROM empresas ORDER BY nome_fantasia','setor'=>'SELECT id,nome FROM setores ORDER BY nome','perfil'=>'SELECT id,nome FROM perfis ORDER BY nome','pessoa'=>"SELECT id,CONCAT(nome,' · ',email) nome FROM usuarios ORDER BY nome,id",'categoria'=>'SELECT id,nome FROM categorias ORDER BY nome','video'=>'SELECT id,titulo nome FROM videos ORDER BY titulo'] as $key=>$optionSql)$options[$key]=$pdo->query($optionSql)->fetchAll();
    // Period selects participation with a session OR latest feedback in the interval.
    // Progress and completion always use full history, even for a replay in this period.
    $where=["(EXISTS(SELECT 1 FROM video_visualizacoes ev WHERE ev.usuario_id=r.usuario_id AND ev.video_id=r.video_id AND ev.iniciado_em>=? AND ev.iniciado_em<DATE_ADD(?,INTERVAL 1 DAY)) OR (r.feedback_em>=? AND r.feedback_em<DATE_ADD(?,INTERVAL 1 DAY)))"];
    $params=[$start,$end,$start,$end];
    foreach(['empresa','setor','perfil','pessoa','categoria','video'] as $key){
        if(!$filters[$key])continue;$id=$filters[$key];
        $where[]=match($key){
            'empresa'=>'EXISTS(SELECT 1 FROM usuario_empresas x WHERE x.usuario_id=r.usuario_id AND x.empresa_id=? AND x.ativo=1)',
            'setor'=>'EXISTS(SELECT 1 FROM usuario_setores x WHERE x.usuario_id=r.usuario_id AND x.setor_id=? AND x.ativo=1)',
            'perfil'=>'(EXISTS(SELECT 1 FROM usuarios pu WHERE pu.id=r.usuario_id AND pu.perfil_id=?) OR EXISTS(SELECT 1 FROM usuario_empresas x WHERE x.usuario_id=r.usuario_id AND x.perfil_id=? AND x.ativo=1))',
            'pessoa'=>'r.usuario_id=?','categoria'=>'r.categoria_id=?','video'=>'r.video_id=?'};
        $params[]=$id;if($key==='perfil')$params[]=$id;
    }
    if($filters['nota']){$where[]='r.nota=?';$params[]=$filters['nota'];}
    if($filters['situacao']){$where[]='r.concluido=?';$params[]=$filters['situacao']==='concluido'?1:0;}
    if($filters['avaliacao'])$where[]='r.feedback_id IS '.($filters['avaliacao']==='sem'?'NULL':'NOT NULL');
    if($filters['comentarios'])$where[]=($filters['comentarios']==='sem'?'NOT ':'')."(TRIM(COALESCE(r.comentario,''))<>'' OR TRIM(COALESCE(r.melhorias,''))<>'')";
    if($query!==''){
        $where[]="(r.usuario LIKE ? ESCAPE '!' OR r.email LIKE ? ESCAPE '!' OR r.titulo LIKE ? ESCAPE '!')";
        $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$query).'%';array_push($params,$like,$like,$like);
    }
    $sql='SELECT r.* FROM ('.report_participation_sql().') r WHERE '.implode(' AND ',$where);
    if(($_GET['exportar']??'')==='csv')report_export_csv($pdo,$sql,$params);
    $stmt=$pdo->prepare('SELECT COUNT(*) participacoes,COUNT(DISTINCT r.usuario_id) pessoas,COUNT(DISTINCT r.video_id) treinamentos,COALESCE(SUM(r.concluido),0) conclusoes,COALESCE(AVG(r.progresso),0) progresso_medio,AVG(r.nota) nota_media,COUNT(r.feedback_id) avaliacoes FROM ('.$sql.') r');
    $stmt->execute($params);$metrics=$stmt->fetch();
    $metrics['andamento']=(int)$metrics['participacoes']-(int)$metrics['conclusoes'];
    $metrics['taxa_conclusao']=$metrics['participacoes']?round(100*$metrics['conclusoes']/$metrics['participacoes'],1):0;
    $videos=report_page($pdo,'SELECT r.video_id,r.titulo,r.categoria,COUNT(*) pessoas,SUM(r.concluido) conclusoes,SUM(1-r.concluido) andamento,AVG(r.progresso) progresso_medio,COUNT(r.feedback_id) avaliacoes,AVG(r.nota) nota_media FROM ('.$sql.') r GROUP BY r.video_id,r.titulo,r.categoria ORDER BY pessoas DESC,r.titulo,r.video_id',$params,'treinamentos');
    $participants=report_page($pdo,$sql.' ORDER BY r.usuario,r.titulo,r.usuario_id,r.video_id',$params,'participantes');
    $feedbacks=report_page($pdo,$sql.' AND r.feedback_id IS NOT NULL ORDER BY r.feedback_em DESC,r.feedback_id DESC',$params,'avaliacoes');
    return compact('filters','options','metrics','videos','participants','feedbacks');
}
