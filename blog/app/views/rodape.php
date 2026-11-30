</main>
<footer class="rodape">
  <div class="convite">
    <div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
    <h2><?= e(t($lang, 'cta_titulo')) ?></h2>
    <p><?= e(t($lang, 'cta_texto')) ?></p>
    <a class="botao" href="<?= e(WHATSAPP) ?>" target="_blank" rel="noopener" data-cta="rodape"><?= e(t($lang, 'cta_botao')) ?></a>
  </div>
  <div class="base">
    <img src="/assets/img/logo-claro.png" alt="Orvion Web" width="440" height="115" loading="lazy">
    <p><?= e(t($lang, 'lema')) ?></p>
    <nav>
      <?php foreach (array_keys(CATEGORIAS) as $c): ?><a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(categoria_nome($c, $lang)) ?></a><?php endforeach ?>
      <a href="https://orvionweb.com/">orvionweb.com</a>
      <a href="<?= e(url_legal($lang, 'privacidade')) ?>"><?= e(tp($lang, 'privacidade')) ?></a>
      <a href="<?= e(url_legal($lang, 'termos')) ?>"><?= e(tp($lang, 'termos')) ?></a>
    </nav>
    <small><a class="acesso" href="/painel" rel="nofollow" tabindex="-1">© <?= date('Y') ?></a> Orvion Web</small>
  </div>
</footer>
<footer class="so-pc rodape-pc">
  <div class="colunas">
    <div>
      <img src="/assets/img/logo-claro.png" alt="Orvion Web" width="440" height="115" loading="lazy">
      <p><?= e(tp($lang, 'slogan')) ?></p>
      <div class="redes">
        <a href="<?= e(REDE_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icone('instagram') ?></a>
        <a href="<?= e(REDE_LINKEDIN) ?>" target="_blank" rel="noopener" aria-label="LinkedIn"><?= icone('linkedin') ?></a>
      </div>
    </div>
    <div><h2><?= e(tp($lang, 'categorias')) ?></h2><ul>
      <?php foreach (categorias_com_posts($lang) as $c): ?><li><a href="<?= e(url_categoria($c, $lang)) ?>"><?= e(categoria_nome($c, $lang)) ?></a></li><?php endforeach ?>
    </ul></div>
    <div><h2><?= e(tp($lang, 'empresa')) ?></h2><ul>
      <li><a href="https://orvionweb.com/"><?= e(tp($lang, 'sobre')) ?></a></li>
      <li><a href="<?= e(WHATSAPP) ?>" target="_blank" rel="noopener" data-cta="anuncie"><?= e(tp($lang, 'anuncie')) ?></a></li>
      <li><a href="<?= e(url_legal($lang, 'privacidade')) ?>"><?= e(tp($lang, 'privacidade')) ?></a></li>
      <li><a href="<?= e(url_legal($lang, 'termos')) ?>"><?= e(tp($lang, 'termos')) ?></a></li>
    </ul></div>
    <div><h2><?= e(tp($lang, 'fale')) ?></h2><ul>
      <li><a href="mailto:<?= e(CONTATO_EMAIL) ?>"><?= icone('email') ?><?= e(CONTATO_EMAIL) ?></a></li>
      <li><a href="<?= e(WHATSAPP) ?>" target="_blank" rel="noopener" data-cta="rodape-pc"><?= icone('conversa') ?>WhatsApp</a></li>
      <li><a href="https://orvionweb.com/"><?= icone('globo') ?>orvionweb.com</a></li>
    </ul></div>
  </div>
  <p class="fim"><a class="acesso" href="/painel" rel="nofollow" tabindex="-1">© <?= date('Y') ?></a> Orvion Web. <?= e(tp($lang, 'direitos')) ?></p>
</footer>
<?php if (($classe_pagina ?? '') !== 'pagina-artigo'): $aba = $aba ?? ''; ?>
<nav class="so-movel barra-baixo" aria-label="<?= e(t($lang, 'menu')) ?>">
  <a href="/<?= $lang ?>/"<?= $aba === 'inicio' ? ' aria-current="page"' : '' ?>><?= icone('inicio') ?><?= e(t($lang, 'inicio')) ?></a>
  <a href="/<?= $lang ?>/salvos/"<?= $aba === 'salvos' ? ' aria-current="page"' : '' ?>><?= icone('marcador') ?><?= e(t($lang, 'salvos')) ?></a>
  <a href="/<?= $lang ?>/todos/"<?= $aba === 'todos' ? ' aria-current="page"' : '' ?>><?= icone('livro') ?><?= e(t($lang, 'artigos')) ?></a>
  <a href="<?= e(WHATSAPP) ?>" target="_blank" rel="noopener" data-cta="barra"><?= icone('conversa') ?><?= e(t($lang, 'contato')) ?></a>
</nav>
<?php endif ?>
<?php foreach (['esq' => 'trilho-esquerdo', 'dir' => 'trilho-direito'] as $lado => $pos): ?>
<div class="trilho trilho-<?= $lado ?>"><small><?= e(t($lang, 'publicidade')) ?></small><?= criativo_casa($pos, $lang, (int) ($GLOBALS['semente_ad'] ?? date('z'))) ?></div>
<?php endforeach ?>
<script src="/assets/revista.js?v=<?= filemtime(PUBLICO . '/assets/revista.js') ?>" defer></script>
</body>
</html>
