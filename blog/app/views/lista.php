<?php
require_once RAIZ . '/app/pecas.php';
$titulo_pagina = $titulo . ' | ORVION';
$descricao = $titulo . ' · ' . t($lang, 'lema');
$cat_atual = $cat;
$classe_pagina = 'pagina-lista';
$aba = $aba ?? '';
require __DIR__ . '/topo.php';
$extra = $busca !== '' ? '&q=' . rawurlencode($busca) : '';
?>
<section class="faixa">
  <div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
  <h1><?= e($titulo) ?></h1>
</section>
<div class="papel com-lateral">
  <div>
    <?php if ($aba === 'salvos'): ?>
    <div class="grade" data-lista-salvos data-rotulo="<?= e(t($lang, 'salvar')) ?>"></div>
    <p class="vazio" data-sem-salvos><?= e($vazio) ?></p>
    <?php elseif ($posts): ?>
    <div class="grade"><?php foreach ($posts as $i => $p) { echo cartao($p); if ($i === 5) echo anuncio('feed', $lang); } ?></div>
    <?php else: ?>
    <p class="vazio"><?= e($vazio) ?> <a href="/<?= $lang ?>/"><?= e(t($lang, 'voltar')) ?></a></p>
    <?php endif ?>
    <nav class="paginas">
      <?php if ($pagina > 1): ?><a class="botao" rel="prev" href="<?= e($base . '?p=' . ($pagina - 1) . $extra) ?>"><?= e(t($lang, 'anterior')) ?></a><?php endif ?>
      <?php if ($tem_mais): ?><a class="botao" rel="next" href="<?= e($base . '?p=' . ($pagina + 1) . $extra) ?>"><?= e(t($lang, 'mais')) ?></a><?php endif ?>
    </nav>
  </div>
  <div class="coluna-ads"><?= caixa_mais_lidas($lang) ?><?= anuncio('lateral-direita', $lang) ?></div>
</div>
<?php require __DIR__ . '/rodape.php';
