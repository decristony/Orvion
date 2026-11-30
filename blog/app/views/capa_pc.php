<?php
/** Capa do computador. Recebe $lang e $posts (mais novos primeiro). */
$slides = array_slice($posts, 0, 3);
$laterais = array_slice($posts, 3, 3);
$ultimos = array_slice($posts, 6, 3) ?: array_slice($posts, 0, 3);
$guias = array_slice($posts, 9) ?: $posts;
$dica = $posts[((int) local(agora())->format('z')) % count($posts)];
$com_posts = categorias_com_posts($lang);
?>
<div class="so-pc pc-capa">
  <section class="pc-destaque<?= $laterais ? '' : ' sozinho' ?>">
    <div class="pc-carrossel" data-carrossel>
      <?php foreach ($slides as $i => $p): ?>
      <a class="slide<?= $i === 0 ? ' ativo' : '' ?>" href="<?= e(url_post($p)) ?>"<?= $i ? ' tabindex="-1" aria-hidden="true"' : '' ?>>
        <?= capa_img($p, $i === 0, '(max-width: 1024px) 1px, 860px') ?>
        <div class="txt">
          <span class="etiqueta"><?= e(t($lang, 'destaque')) ?></span>
          <h2><?= e($p['titulo']) ?></h2>
          <p><?= e($p['resumo']) ?></p>
          <span class="pc-botao"><?= e(t($lang, 'ler')) ?> <?= icone('seta') ?></span>
        </div>
      </a>
      <?php endforeach ?>
      <?php if (count($slides) > 1): ?>
      <div class="barras">
        <?php foreach ($slides as $i => $p): ?><button type="button"<?= $i === 0 ? ' class="ativo" aria-current="true"' : '' ?> aria-label="<?= e($p['titulo']) ?>"></button><?php endforeach ?>
      </div>
      <?php endif ?>
    </div>
    <?php if ($laterais): ?>
    <div class="pc-laterais">
      <?php foreach ($laterais as $p): ?>
      <a href="<?= e(url_post($p)) ?>">
        <?= capa_img($p) ?>
        <div><span class="etiqueta escura"><?= e(categoria_nome($p['categoria'], $lang)) ?></span><h3><?= e($p['titulo']) ?></h3></div>
      </a>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </section>

  <ul class="pc-faixa">
    <?php foreach (TEXTOS_PC[$lang]['faixa'] as [$ic, $a, $b]): ?><li><span><?= icone($ic) ?></span><p><?= e($a) ?><br><?= e($b) ?></p></li><?php endforeach ?>
  </ul>

  <?= anuncio('topo', $lang) ?>

  <div class="pc-colunas">
    <section>
      <?= titulo_secao(tp($lang, 'ultimos'), "/$lang/todos/", $lang) ?>
      <div class="pc-grade"><?php foreach ($ultimos as $p) echo cartao_pc($p); ?></div>
      <?php
      // perguntas de matérias que não estão no topo da página
      $ja = array_column(array_merge($slides, $laterais, $ultimos), 'id');
      echo respiro_pc($lang, array_values(array_filter($posts, fn($p) => !in_array($p['id'], $ja, true))));
      ?>
    </section>
    <div class="pc-lado">
      <?= caixa_mais_lidas($lang) ?>
      <?= anuncio('lateral-direita', $lang) ?>
    </div>
  </div>

  <section>
    <?= titulo_secao(tp($lang, 'guias'), "/$lang/todos/", $lang) ?>
    <div class="pc-filtros" role="group" aria-label="<?= e(tp($lang, 'categorias')) ?>">
      <button type="button" class="ativo" aria-pressed="true" data-filtro=""><?= e(tp($lang, 'todos_filtro')) ?></button>
      <?php foreach ($com_posts as $c): ?><button type="button" aria-pressed="false" data-filtro="<?= e($c) ?>"><?= e(categoria_nome($c, $lang)) ?></button><?php endforeach ?>
    </div>
    <div class="pc-grade guias" data-guias>
      <?php
      // primeiro os que não apareceram acima; os demais entram para os filtros terem conteúdo
      foreach (array_merge($guias, array_slice($posts, 0, 9)) as $p) {
          echo cartao_pc($p, 'data-cat="' . e($p['categoria']) . '"');
      }
      ?>
    </div>
  </section>

  <?= anuncio('feed', $lang) ?>

  <section class="pc-dica">
    <div>
      <span class="rotulo"><?= icone('lampada') ?><?= e(tp($lang, 'dica')) ?></span>
      <h2><?= e($dica['titulo']) ?></h2>
      <p><?= e($dica['resumo']) ?></p>
    </div>
    <a class="pc-botao claro" href="<?= e(url_post($dica)) ?>"><?= e(tp($lang, 'ver_dica')) ?> <?= icone('seta') ?></a>
    <div class="foto"><?= capa_img($dica, false, '280px') ?></div>
  </section>

  <section class="pc-news">
    <h2><?= e(tp($lang, 'news_titulo')) ?></h2>
    <p><?= e(tp($lang, 'news_texto')) ?></p>
    <form data-assinar action="/assinar" method="post">
      <input type="hidden" name="lang" value="<?= $lang ?>">
      <input class="armadilha" type="text" name="site" tabindex="-1" autocomplete="off" aria-hidden="true">
      <div class="linha">
        <input type="email" name="email" required maxlength="190" placeholder="<?= e(tp($lang, 'news_campo')) ?>" aria-label="<?= e(tp($lang, 'news_campo')) ?>">
        <button class="pc-botao"><?= e(tp($lang, 'news_botao')) ?> <?= icone('seta') ?></button>
      </div>
      <label><input type="checkbox" name="aceite" value="1" required> <?= e(tp($lang, 'news_aceite')) ?>
        <a href="<?= e(url_legal($lang, 'privacidade')) ?>" target="_blank" rel="noopener"><?= e(tp($lang, 'privacidade')) ?></a></label>
      <p class="resposta" role="status" data-ok="<?= e(tp($lang, 'news_ok')) ?>" data-erro="<?= e(tp($lang, 'news_erro')) ?>"></p>
    </form>
  </section>
</div>
