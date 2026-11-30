<?php
/** @var string $titulo  @var ?array $eu */
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?> | Painel ORVION</title>
<link rel="icon" href="/assets/img/simbolo.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&display=swap">
<link rel="stylesheet" href="/assets/painel.css?v=<?= filemtime(pasta_publica() . '/assets/painel.css') ?>">
<script src="/assets/painel.js?v=<?= filemtime(pasta_publica() . '/assets/painel.js') ?>" defer></script>
</head>
<body>
<?php if (!empty($eu)): ?>
<header>
  <a href="/painel"><img src="/assets/img/logo-claro.png" alt="Orvion Web" width="130"></a>
  <nav>
    <a href="/painel">Posts</a>
    <?php if ($eu['admin']): ?><a href="/painel/acessos">Acessos</a><a href="/painel/linkedin/app">LinkedIn</a><a href="/painel/newsletter">Newsletter</a><?php endif ?>
    <a href="/painel/conta">Minha senha</a>
    <a href="/pt/" target="_blank" rel="noopener">Ver revista</a>
    <form method="post" action="/painel/sair"><?= campo_csrf() ?><button>Sair (<?= e($eu['nome']) ?>)</button></form>
  </nav>
</header>
<?php endif ?>
<main>
<?php if ($aviso): ?><p class="aviso <?= e($aviso[0]) ?>" role="status"><?= e($aviso[1]) ?></p><?php endif ?>
