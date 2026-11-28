<?php
$supportMasters=[];
try {
    $supportDb=db();
    if($supportDb){
        $contacts=$supportDb->query('SELECT DISTINCT u.id,u.nome,u.telefone FROM usuarios u LEFT JOIN perfis p ON p.id=u.perfil_id WHERE u.ativo=1 AND u.telefone IS NOT NULL AND u.telefone<>"" AND (p.slug="administrador" OR EXISTS(SELECT 1 FROM usuario_empresas ue JOIN perfis pr ON pr.id=ue.perfil_id WHERE ue.usuario_id=u.id AND ue.ativo=1 AND pr.slug="administrador" AND pr.ativo=1)) ORDER BY u.nome')->fetchAll();
        $seenPhones=[];
        foreach($contacts as $contact){
            try{$phone=user_phone((string)$contact['telefone']);}catch(RuntimeException){continue;}
            if(!$phone||isset($seenPhones[$phone]))continue;
            $seenPhones[$phone]=true;$supportMasters[]=['nome'=>$contact['nome'],'url'=>'https://wa.me/55'.$phone];
        }
    }
}catch(Throwable){ /* Migration 043 may not have been imported yet. */ }
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#001e50">
    <title>Entrar · Drive Learn VWCO</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('public/assets/images/favicon.svg') ?>?v=<?= (int)(@filemtime(__DIR__.'/../public/assets/images/favicon.svg') ?: 1) ?>">
    <link rel="shortcut icon" href="<?= url('public/assets/images/favicon.svg') ?>?v=<?= (int)(@filemtime(__DIR__.'/../public/assets/images/favicon.svg') ?: 1) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= url('public/assets/css/main.css') ?>">
    <link rel="stylesheet" href="<?= url('public/assets/css/login.css') ?>">
    <link rel="stylesheet" href="<?= url('public/assets/css/auth.css') ?>?v=<?= (int)(@filemtime(__DIR__.'/../public/assets/css/auth.css') ?: 1) ?>">
</head>
<body class="login-page">
<main class="login-shell">
    <section class="login-brand">
        <div class="brand-lockup"><span class="brand-mark">VW</span><span>Drive Learn<small>Caminhões e Ônibus</small></span></div>
        <div class="hero-copy">
            <span class="eyebrow">Conhecimento que move</span>
            <h1>Treinamento sob medida para cada caminho.</h1>
            <p>Conteúdos práticos por veículo, acompanhamento da frota e aprendizado que gera resultados reais.</p>
        </div>
        <div class="login-road" aria-hidden="true"><span></span><span></span><span></span></div>
    </section>
    <section class="login-panel">
        <form method="post" class="login-card">
            <?= csrf_field() ?>
            <div class="mobile-brand brand-lockup"><span class="brand-mark">VW</span><span>Drive Learn<small>Caminhões e Ônibus</small></span></div>
            <span class="eyebrow blue">Área de acesso</span><h2>Boas-vindas</h2><p class="muted">Entre para acessar seus treinamentos e ferramentas.</p>
            <?php if ($loginFlash): ?><div class="login-notice <?= e($loginFlash['type']??'info') ?>"><i class="bi <?= ($loginFlash['type']??'')==='success'?'bi-check-circle':((($loginFlash['type']??'')==='error')?'bi-exclamation-circle':'bi-info-circle') ?>"></i><span><?= e($loginFlash['message']??'') ?></span></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
            <?php if (!database_ready()): ?><div class="alert error"><strong>Banco de dados indisponível</strong><br>O acesso normal não pode ser validado agora. Tente novamente mais tarde ou contate o suporte.</div><?php endif; ?>
            <label>E-mail, telefone ou chapa<div class="field-control"><i class="bi bi-person" aria-hidden="true"></i><input type="text" name="email" placeholder="E-mail, telefone ou chapa" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>"></div></label>
            <label>Senha<div class="field-control password"><i class="bi bi-lock" aria-hidden="true"></i><input type="password" name="password" placeholder="Sua senha" autocomplete="current-password" required><button type="button" data-toggle-password aria-label="Mostrar senha"><i class="bi bi-eye" aria-hidden="true"></i></button></div></label>
            <div class="form-row"><label class="check"><input type="checkbox" name="remember"> Lembrar de mim</label><a href="<?= url('recuperar-senha') ?>">Esqueci minha senha</a></div>
            <button class="btn primary wide" type="submit">Entrar na plataforma <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            <p class="support">Ainda não possui acesso? <a href="<?= url('solicitar-acesso') ?>">Solicitar meu acesso</a></p>
            <?php if(count($supportMasters)===1): ?>
            <p class="support">Precisa de ajuda? <a href="<?= e($supportMasters[0]['url']) ?>" target="_blank" rel="noopener noreferrer">Fale com o suporte pelo WhatsApp</a></p>
            <?php elseif($supportMasters): ?>
            <details class="support"><summary style="cursor:pointer">Fale com o suporte pelo WhatsApp</summary><ul style="list-style:none;padding:0;margin:10px 0"><?php foreach($supportMasters as $contact): ?><li style="margin:8px 0"><a href="<?= e($contact['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($contact['nome']) ?></a></li><?php endforeach; ?></ul></details>
            <?php else: ?>
            <p class="support">Suporte pelo WhatsApp temporariamente indisponível.</p>
            <?php endif; ?>
            <p class="developer-credit">© <?= date('Y') ?> <strong>Lucas Paiva · Lux Solution</strong><span>Todos os direitos reservados. Proibida a reprodução não autorizada.</span></p>
        </form>
    </section>
</main>
<script src="<?= url('public/assets/js/app.js') ?>"></script>
<script src="<?= url('public/assets/js/modal-validation.js') ?>?v=1"></script>
</body></html>
