<?php
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">', "\n";
$posts = q('SELECT chave, lang, slug, atualizado_em FROM posts WHERE ' . NO_AR . ' ORDER BY publicado_em DESC', [agora()])->fetchAll();
$posts = array_values(array_filter($posts, fn($p) => indexavel($p['lang'])));   // só o que pode ser indexado
$grupos = [];
foreach ($posts as $p) {
    $grupos[$p['chave']][$p['lang']] = url_post($p);
}
foreach (array_unique(array_column($posts, 'lang')) as $l) {
    echo '<url><loc>', e(cfg('url') . "/$l/"), "</loc></url>\n";
}
require_once RAIZ . '/app/textos_pc.php';
foreach (array_unique(array_column($posts, 'lang')) as $l) {
    foreach (array_keys(LEGAL_SLUGS[$l]) as $doc) {
        echo '<url><loc>', e(cfg('url') . url_legal($l, $doc)), "</loc></url>\n";
    }
}
foreach ($posts as $p) {
    echo '<url><loc>', e(cfg('url') . url_post($p)), '</loc><lastmod>', local($p['atualizado_em'])->format('Y-m-d'), '</lastmod>';
    if (count($grupos[$p['chave']]) > 1) {
        foreach ($grupos[$p['chave']] as $l => $u) {
            echo '<xhtml:link rel="alternate" hreflang="', IDIOMAS[$l]['hreflang'], '" href="', e(cfg('url') . $u), '"/>';
        }
    }
    echo "</url>\n";
}
echo '</urlset>';
