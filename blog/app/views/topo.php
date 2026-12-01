<?php
require_once RAIZ . '/app/pecas.php';
/** @var string $lang  $titulo_pagina, $descricao, $canonical, $hreflang, $og_imagem, $indexar, $jsonld */
$hreflang ??= [];
$indexar ??= true;
$indexar = $indexar && indexavel($lang);
$ads = cfg('adsense', []);
$nomes_nav = array_slice(array_keys(CATEGORIAS), 0, 6);
?><!doctype html>
<html lang="<?= e(IDIOMAS[$lang]['hreflang']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo_pagina) ?></title>
<meta name="description" content="<?= e($descricao) ?>">
<meta name="robots" content="<?= $indexar ? 'index, follow, max-image-preview:large' : 'noindex, follow' ?>">
<meta name="theme-color" content="#0b0c0e">
<?php if (!empty($canonical)): ?>
<link rel="canonical" href="<?= e(cfg('url') . $canonical) ?>">
<?php endif ?>
<?php if (count($hreflang) > 1): foreach ($hreflang as $l => $u): ?>
<link rel="alternate" hreflang="<?= e(IDIOMAS[$l]['hreflang']) ?>" href="<?= e(cfg('url') . $u) ?>">
<?php endforeach; endif ?>
<meta property="og:site_name" content="ORVION">
<meta property="og:title" content="<?= e($titulo_pagina) ?>">
<meta property="og:description" content="<?= e($descricao) ?>">
<?php if (!empty($og_imagem)): ?>
<meta property="og:image" content="<?= e(cfg('url') . $og_imagem) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif ?>
<link rel="icon" href="/assets/img/simbolo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="/assets/revista.css?v=<?= filemtime(PUBLICO . '/assets/revista.css') ?>">
<link rel="stylesheet" href="/assets/computador.css?v=<?= filemtime(PUBLICO . '/assets/computador.css') ?>" media="(min-width: 1025px) and (pointer: fine), (min-width: 1025px) and (pointer: none), (min-width: 1367px)">
<link rel="stylesheet" href="/assets/movel.css?v=<?= filemtime(PUBLICO . '/assets/movel.css') ?>" media="(max-width: 1024px), (pointer: coarse) and (max-width: 1366px)">
<link rel="stylesheet" href="/assets/vida.css?v=<?= filemtime(PUBLICO . '/assets/vida.css') ?>">
<?php if (!empty($jsonld)): ?>
<script type="application/ld+json"><?= json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif ?>
<?php if (!empty($ads['ativo'])): ?>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e($ads['cliente']) ?>" crossorigin="anonymous"></script>
<?php endif ?>
</head>
<body class="<?= e($classe_pagina ?? '') ?>">
<a class="pular" href="#conteudo"><?= e(t($lang, 'pular')) ?></a>
<div class="progresso" aria-hidden="true"></div>
<header class="topo">
  <div class="enfeite" aria-hidden="true"><i></i><i></i><b></b></div>
  <div class="linha">
    <button type="button" class="so-movel redondo abre-menu" aria-expanded="false" aria-controls="gaveta" aria-label="<?= e(t($lang, 'menu')) ?>"><?= icone('menu') ?></button>
    <a class="marca" href="/<?= $lang ?>/"><img src="/assets/img/logo-claro.png" alt="Orvion Web" width="440" height="115"><img class="so-pc" src="/assets/img/logo-escuro.png" alt="Orvion Web" width="440" height="115"><span><?= e(t($lang, 'revista')) ?></span><span class="so-pc"><?= e(tp($lang, 'slogan')) ?></span></a>
    <form class="busca" action="/<?= $lang ?>/busca/" role="search">
      <input type="search" name="q" placeholder="<?= e(tp($lang, 'busca')) ?>" aria-label="<?= e(t($lang, 'buscar')) ?>" maxlength="80">
      <button><?= e(t($lang, 'buscar')) ?></button>
    </form>
    <nav class="linguas" aria-label="Idioma">
      <?php foreach (IDIOMAS as $l => $info): ?>
      <a href="<?= e($hreflang[$l] ?? "/$l/") ?>" lang="<?= e($info['hreflang']) ?>" title="<?= e($info['nome']) ?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><img class="bandeira" src="/assets/img/bandeira-<?= $l ?>.svg" alt="" width="20" height="14"><?= strtoupper($l) ?></a>
      <?php endforeach ?>
    </nav>
    <button type="button" class="so-movel redondo abre-busca" aria-expanded="false" aria-label="<?= e(t($lang, 'buscar')) ?>"><?= icone('busca') ?></button>
  </div>
  <nav class="categorias">
    <a class="so-movel" href="/<?= $lang ?>/"<?= ($classe_pagina ?? '') === 'pagina-capa' ? ' aria-current="page"' : '' ?>><?= e(t($lang, 'para_voce')) ?></a>
    <?php foreach ($nomes_nav as $c): ?>
    <a href="<?= e(url_categoria($c, $lang)) ?>"<?= ($cat_atual ?? null) === $c ? ' aria-current="page"' : '' ?>><?= e(categoria_nome($c, $lang)) ?></a>
    <?php endforeach ?>
  </nav>
  <?php $com_posts = categorias_com_posts($lang); $principais = array_slice($com_posts, 0, 6); ?>
  <nav class="so-pc pc-menu" aria-label="<?= e(t($lang, 'menu')) ?>">
    <a href="/<?= $lang ?>/"<?= ($classe_pagina ?? '') === 'pagina-capa' ? ' aria-current="page"' : '' ?>><?= e(t($lang, 'inicio')) ?></a>
    <?php foreach ($principais as $c): ?><a href="<?= e(url_categoria($c, $lang)) ?>"<?= ($cat_atual ?? null) === $c ? ' aria-current="page"' : '' ?>><?= e(categoria_nome($c, $lang)) ?></a><?php endforeach ?>
    <details>
      <summary><?= e(tp($lang, 'mais_menu')) ?> <?= icone('chevron') ?></summary>
      <div>
        <?php foreach (array_slice($com_posts, 6) as $c): ?><a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(categoria_nome($c, $lang)) ?></a><?php endforeach ?>
        <a href="/<?= $lang ?>/todos/"><?= e(t($lang, 'todos')) ?></a>
        <a href="/<?= $lang ?>/salvos/"><?= e(t($lang, 'salvos')) ?></a>
        <a href="<?= e(WHATSAPP) ?>" target="_blank" rel="noopener" data-cta="menu"><?= e(t($lang, 'contato')) ?></a>
      </div>
    </details>
  </nav>
</header>
<div class="gaveta" id="gaveta" hidden>
  <div class="painel-gaveta">
    <button type="button" class="redondo fecha-menu" aria-label="<?= e(t($lang, 'fechar')) ?>"><?= icone('x') ?></button>
    <?php foreach (array_keys(CATEGORIAS) as $c): ?><a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(categoria_nome($c, $lang)) ?></a><?php endforeach ?>
    <div class="linguas-gaveta">
      <?php foreach (IDIOMAS as $l => $info): ?><a href="<?= e($hreflang[$l] ?? "/$l/") ?>" lang="<?= e($info['hreflang']) ?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><img class="bandeira" src="/assets/img/bandeira-<?= $l ?>.svg" alt="" width="20" height="14"><?= e($info['nome']) ?></a><?php endforeach ?>
    </div>
    <a href="https://orvionweb.com/">orvionweb.com</a>
  </div>
</div>
<main id="conteudo">
