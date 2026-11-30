<?php
require_once RAIZ . '/app/pecas.php';
require_once RAIZ . '/app/legal_textos.php';
/** @var string $lang  @var string $doc  'termos' ou 'privacidade' */
$d = texto_legal($lang, $doc);
$titulo_pagina = $d['titulo'] . ' | ORVION';
$descricao = $d['resumo'];
$canonical = url_legal($lang, $doc);
$hreflang = [];
foreach (array_keys(LEGAL_SLUGS) as $l) {
    $hreflang[$l] = url_legal($l, $doc);
}
$classe_pagina = 'pagina-legal';
require __DIR__ . '/topo.php';
?>
<section class="faixa">
  <div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
  <h1><?= e($d['titulo']) ?></h1>
</section>
<div class="papel legal">
  <p class="legal-data"><?= e($d['atualizado']) ?></p>
  <?php foreach ($d['secoes'] as [$ancora, $titulo, $blocos]): ?>
  <section id="<?= e($ancora) ?>">
    <h2><?= e($titulo) ?></h2>
    <?php foreach ($blocos as $bloco): // textos escritos aqui no código, podem trazer links ?>
    <?php if (is_array($bloco)): ?><ul><?php foreach ($bloco as $item): ?><li><?= $item ?></li><?php endforeach ?></ul>
    <?php else: ?><p><?= $bloco ?></p><?php endif ?>
    <?php endforeach ?>
  </section>
  <?php endforeach ?>
</div>
<?php require __DIR__ . '/rodape.php';
