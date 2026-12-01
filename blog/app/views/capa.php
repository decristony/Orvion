<?php
require_once RAIZ . '/app/pecas.php';
$titulo_pagina = 'ORVION | ' . t($lang, 'revista');
$descricao = t($lang, 'lema') . '. ' . t($lang, 'cta_texto');
$canonical = "/$lang/";
$hreflang = ['pt' => '/pt/', 'en' => '/en/', 'es' => '/es/'];
$indexar = (bool) $posts;
if (!$posts) {
    $hreflang = [];
}
$classe_pagina = 'pagina-capa';
$aba = 'inicio';
require __DIR__ . '/topo.php';

$destaques = destaques_capa($lang, $posts);      // banner: a mais nova, a mais lida e a seguinte
$principal = $destaques[0] ?? null;
$ids = array_column($destaques, 'id');
$resto = array_values(array_filter($posts, fn($p) => !in_array($p['id'], $ids, true)));   // sem repetir o banner
$orbita = array_slice($resto, 0, 3);
$recentes = array_slice($resto, 3, 7);
$por_categoria = [];
foreach (array_slice($resto, 10) as $p) {
    $por_categoria[$p['categoria']][] = $p;
}
?>
<?php if (!$principal): ?>
<section class="capa vazia"><div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
  <h1><?= e(t($lang, 'lema')) ?></h1><p><?= e(t($lang, 'nada_idioma')) ?></p><a class="botao" href="/pt/">Português</a></section>
<?php else: ?>
<h1 class="oculto">ORVION: <?= e(t($lang, 'revista')) ?></h1>
<?php require __DIR__ . '/capa_pc.php'; ?>
<div class="versao-app">
<section class="capa">
  <div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
  <article class="manchete" data-carrossel>
    <?php foreach ($destaques as $i => $p): ?>
    <a class="slide<?= $i === 0 ? ' ativo' : '' ?>" href="<?= e(url_post($p)) ?>"<?= $i ? ' tabindex="-1" aria-hidden="true"' : '' ?>>
      <div class="foto"><?= capa_img($p, $i === 0, '(min-width: 1025px) 1px, 100vw') ?></div>
      <div class="txt">
        <span class="selo"><?= e(t($lang, 'destaque')) ?> · <?= e(categoria_nome($p['categoria'], $lang)) ?></span>
        <h2><?= e($p['titulo']) ?></h2>
        <p><?= e($p['resumo']) ?></p>
        <span class="botao"><?= e(t($lang, 'ler')) ?></span>
        <span class="so-movel tempo"><?= minutos($p['html']) ?> <?= e(t($lang, 'min')) ?></span>
        <span class="so-movel seta-redonda"><?= icone('seta') ?></span>
      </div>
    </a>
    <?php endforeach ?>
    <?= controles_carrossel($destaques, $lang) ?>
  </article>
  <?php if ($orbita): ?>
  <div class="satelites">
    <h2><?= e(t($lang, 'em_orbita')) ?> <a class="so-movel" href="/<?= $lang ?>/todos/"><?= e(t($lang, 'ver_tudo')) ?></a></h2>
    <?php foreach ($orbita as $p): ?>
    <div class="item">
    <a href="<?= e(url_post($p)) ?>">
      <div class="foto"><?= capa_img($p) ?></div>
      <div><span class="selo"><?= e(categoria_nome($p['categoria'], $lang)) ?></span><h3><?= e($p['titulo']) ?></h3>
        <span class="so-movel tempo"><?= minutos($p['html']) ?> <?= e(t($lang, 'min')) ?></span></div>
    </a>
    <?= botao_salvar($p) ?>
    </div>
    <?php endforeach ?>
  </div>
  <?php endif ?>
</section>

<div class="papel">
  <?= anuncio('topo', $lang) ?>
  <?php if ($recentes): ?>
  <section class="bloco">
    <h2 class="titulo-bloco"><?= e(t($lang, 'recentes')) ?></h2>
    <div class="mosaico">
      <?php foreach ($recentes as $i => $p) {
          echo cartao($p, $i === 0 ? 'grande' : '');
          if ($i === 3) {
              echo anuncio('feed', $lang);
          }
      } ?>
    </div>
  </section>
  <?php endif ?>

  <section class="bloco">
    <h2 class="titulo-bloco"><?= e(t($lang, 'explore')) ?></h2>
    <div class="assuntos">
      <?php foreach (array_keys(CATEGORIAS) as $c): ?><a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(categoria_nome($c, $lang)) ?></a><?php endforeach ?>
    </div>
  </section>

  <?php foreach ($por_categoria as $c => $lista): if (count($lista) < 2) continue; ?>
  <section class="bloco">
    <h2 class="titulo-bloco"><?= e(categoria_nome($c, $lang)) ?> <a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(t($lang, 'ver_tudo')) ?></a></h2>
    <div class="estante"><?php foreach ($lista as $p) echo cartao($p); ?></div>
  </section>
  <?php endforeach ?>
</div>
</div>
<?php endif ?>
<?php require __DIR__ . '/rodape.php';
