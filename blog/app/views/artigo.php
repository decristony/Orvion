<?php
require_once RAIZ . '/app/pecas.php';
require_once RAIZ . '/app/linkedin_conteudo.php';
$url = url_post($post);
$titulo_pagina = ($post['seo_titulo'] ?: $post['titulo']) . ' | ORVION';
$descricao = $post['resumo'];
$canonical = $url;
$hreflang = traducoes($post['chave']);
$og_imagem = $post['imagem'] ?: null;
$indexar = !$previa;
$cat_atual = $post['categoria'];
$publicado = $post['publicado_em'] ?: agora();
$jsonld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => $post['categoria'] === 'novidades' ? 'NewsArticle' : 'Article', 'headline' => $post['titulo'],
            'image' => $og_imagem ? [cfg('url') . $og_imagem] : [], 'datePublished' => local($publicado)->format(DATE_ATOM),
            'dateModified' => local($post['atualizado_em'])->format(DATE_ATOM), 'inLanguage' => IDIOMAS[$lang]['hreflang'],
            'author' => ['@type' => 'Organization', 'name' => t($lang, 'equipe'), 'url' => 'https://orvionweb.com/'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Orvion Web', 'logo' => ['@type' => 'ImageObject', 'url' => cfg('url') . '/assets/img/simbolo.png']],
            'mainEntityOfPage' => cfg('url') . $url],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => t($lang, 'inicio'), 'item' => cfg('url') . "/$lang/"],
            ['@type' => 'ListItem', 'position' => 2, 'name' => categoria_nome($post['categoria'], $lang), 'item' => cfg('url') . url_categoria($post['categoria'], $lang)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post['titulo']],
        ]],
    ],
];
$GLOBALS['semente_ad'] = (int) $post['id'];     // cada matéria mostra um conjunto de anúncios
[$html, $indice] = com_ancoras($post['html']);
$html = com_anuncio(com_fotos_leves(sem_links_agendados($html)), anuncio('artigo', $lang));
$relacionados = array_values(array_filter(listar($lang, 4, 0, $post['categoria']), fn($p) => $p['id'] !== $post['id']));
if (count($relacionados) < 3) {
    $ids = array_column($relacionados, 'id');
    foreach (listar($lang, 8) as $p) {
        if ($p['id'] !== $post['id'] && !in_array($p['id'], $ids, true)) {
            $relacionados[] = $p;
        }
    }
}
$relacionados = array_slice($relacionados, 0, 3);
$proximo = q('SELECT * FROM posts WHERE lang = ? AND ' . NO_AR . ' AND publicado_em < ? ORDER BY publicado_em DESC LIMIT 1',
    [$lang, agora(), $publicado])->fetch();
$endereco = cfg('url') . $url;
// abre a publicação do LinkedIn já com o texto isca (endereço não documentado pelo LinkedIn);
// sem texto salvo, usa o compartilhamento oficial, que leva só o link
$isca = q('SELECT texto FROM linkedin WHERE post_id = ?', [$post['id']])->fetchColumn();
$compartilhar_linkedin = $isca
    ? 'https://www.linkedin.com/feed/?shareActive=true&text=' . rawurlencode(li_mostrar($isca, $post))
    : 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($endereco);
$classe_pagina = 'pagina-artigo';
require __DIR__ . '/topo.php';
?>
<?php if ($previa): ?><p class="aviso-previa">Prévia do editor: <?= e($post['status']) ?></p><?php endif ?>
<header class="faixa artigo-cabeca"<?= $post['imagem'] ? ' style="--capa:url(' . e($post['imagem']) . ')"' : '' ?>>
  <div class="so-movel acoes-topo">
    <a class="redondo" href="/<?= $lang ?>/" data-voltar aria-label="<?= e(t($lang, 'voltar_pag')) ?>"><?= icone('voltar') ?></a>
    <span>
      <?= botao_salvar($post, 'redondo') ?>
      <button type="button" class="redondo" data-compartilhar="<?= e($endereco) ?>" data-titulo="<?= e($post['titulo']) ?>" data-ok="<?= e(t($lang, 'copiado')) ?>" aria-label="<?= e(t($lang, 'compartilhar')) ?>"><?= icone('enviar') ?></button>
    </span>
  </div>
  <div class="orbita" aria-hidden="true"><i></i><i></i><i></i></div>
  <nav class="trilha"><a href="/<?= $lang ?>/"><?= e(t($lang, 'inicio')) ?></a> / <a href="<?= e(url_categoria($post['categoria'], $lang)) ?>"><?= e(categoria_nome($post['categoria'], $lang)) ?></a></nav>
  <h1><?= e($post['titulo']) ?></h1>
  <p class="linha-fina"><?= e($post['resumo']) ?></p>
  <p class="meta"><?= e(t($lang, 'por')) ?> <?= e(t($lang, 'equipe')) ?> · <time datetime="<?= e(local($publicado)->format(DATE_ATOM)) ?>"><?= e(data_curta($publicado, $lang)) ?></time>
    <?php if (local($post['atualizado_em'])->format('Y-m-d') > local($publicado)->format('Y-m-d')): ?> · <?= e(t($lang, 'atualizado')) ?> <?= e(data_curta($post['atualizado_em'], $lang)) ?><?php endif ?>
    · <?= minutos($post['html']) ?> <?= e(t($lang, 'min')) ?></p>
  <div class="so-pc pc-autor">
    <img src="/assets/img/simbolo.png" alt="" width="40" height="40">
    <div><strong><?= e(t($lang, 'equipe')) ?></strong><?= e(data_curta($publicado, $lang)) ?> · <?= minutos($post['html']) ?> <?= e(t($lang, 'min')) ?></div>
    <span class="enviar">
      <a href="https://wa.me/?text=<?= rawurlencode($post['titulo'] . ' ' . $endereco) ?>" target="_blank" rel="noopener">WhatsApp</a>
      <a href="<?= e($compartilhar_linkedin) ?>" target="_blank" rel="noopener">LinkedIn</a>
      <button type="button" data-copiar="<?= e($endereco) ?>" data-ok="<?= e(t($lang, 'copiado')) ?>"><?= e(t($lang, 'copiar')) ?></button>
    </span>
  </div>
</header>

<div class="so-movel autor">
  <img src="/assets/img/simbolo.png" alt="" width="44" height="44">
  <div><strong><?= e(t($lang, 'por')) ?> <?= e(t($lang, 'equipe')) ?></strong>
    <span><?= e(data_curta($publicado, $lang)) ?> · <?= minutos($post['html']) ?> <?= e(t($lang, 'min')) ?></span></div>
</div>
<div class="leitura">
  <?php if ($post['imagem']): ?><figure class="foto-principal"><?= capa_img($post, true, '(max-width: 1024px) 1px, 912px') ?></figure><?php endif ?>
  <div class="coluna-esq">
    <?php if (count($indice) > 2): ?>
    <details class="sumario" open><summary><?= e(t($lang, 'neste')) ?></summary>
      <ol><?php foreach ($indice as [$id, $texto]): ?><li><a href="#<?= e($id) ?>"><?= e($texto) ?></a></li><?php endforeach ?></ol>
    </details>
    <?php endif ?>
    <?= anuncio('lateral-esquerda', $lang) ?>
  </div>

  <article class="texto">
    <?= $html ?>
    <div class="compartilhar">
      <span><?= e(t($lang, 'compartilhar')) ?></span>
      <a href="https://wa.me/?text=<?= rawurlencode($post['titulo'] . ' ' . $endereco) ?>" target="_blank" rel="noopener">WhatsApp</a>
      <a href="<?= e($compartilhar_linkedin) ?>" target="_blank" rel="noopener">LinkedIn</a>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($endereco) ?>" target="_blank" rel="noopener">Facebook</a>
      <button data-copiar="<?= e($endereco) ?>" data-ok="<?= e(t($lang, 'copiado')) ?>"><?= e(t($lang, 'copiar')) ?></button>
    </div>
  </article>

  <div class="coluna-ads">
    <nav class="so-pc pc-caixa pc-assuntos"><h2><?= e(tp($lang, 'categorias')) ?></h2><ul>
      <?php foreach (categorias_com_posts($lang) as $c): ?><li><a href="<?= e(url_categoria($c, $lang)) ?>"<?= $c === $post['categoria'] ? ' aria-current="true"' : '' ?>><?= e(categoria_nome($c, $lang)) ?></a></li><?php endforeach ?>
    </ul></nav>
    <?= anuncio('lateral-direita', $lang) ?>
    <?= caixa_mais_lidas($lang) ?>
  </div>
</div>

<div class="so-movel ferramentas">
  <button type="button" data-curtir="<?= (int) $post['id'] ?>" aria-label="<?= e(t($lang, 'curtir')) ?>"<?= $previa ? ' disabled' : '' ?>><?= icone('coracao') ?><span><?= curtidas((int) $post['id']) ?: '' ?></span></button>
  <button type="button" data-letra aria-label="<?= e(t($lang, 'letra')) ?>"><b>Aa</b></button>
  <button type="button" data-escuro aria-pressed="false" aria-label="<?= e(t($lang, 'escuro')) ?>"><?= icone('lua') ?></button>
</div>

<div class="papel">
  <?= anuncio('fim', $lang) ?>
  <?php if ($proximo): ?>
  <a class="proximo" href="<?= e(url_post($proximo)) ?>">
    <div class="foto"><?= capa_img($proximo) ?></div>
    <div><span class="selo"><?= e(t($lang, 'proximo')) ?></span><h2><?= e($proximo['titulo']) ?></h2></div>
  </a>
  <?php endif ?>
  <?php if ($relacionados): ?>
  <section class="bloco"><h2 class="titulo-bloco"><?= e(t($lang, 'continue')) ?></h2>
    <div class="grade tres"><?php foreach ($relacionados as $p) echo cartao($p); ?></div>
  </section>
  <?php endif ?>
</div>
<?php require __DIR__ . '/rodape.php';
