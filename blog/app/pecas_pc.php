<?php
declare(strict_types=1);

require_once __DIR__ . '/textos_pc.php';

/** Cartão do computador: foto com o assunto em etiqueta, título, resumo e assinatura. */
function cartao_pc(array $p, string $extra = ''): string
{
    $lang = $p['lang'];
    return '<article class="pc-cartao" ' . $extra . '><a href="' . e(url_post($p)) . '">'
        . '<div class="foto">' . capa_img($p) . '<span class="etiqueta">' . e(categoria_nome($p['categoria'], $lang)) . '</span>'
        . '<span class="tempo-foto">' . icone('relogio') . minutos($p['html']) . ' min</span></div>'
        . '<div class="txt"><h3>' . e($p['titulo']) . '</h3><p>' . e($p['resumo']) . '</p>'
        . '<span class="meta">' . e(t($lang, 'por')) . ' ' . e(t($lang, 'equipe')) . ' · ' . e(data_curta($p['publicado_em'] ?? agora(), $lang)) . '</span>'
        . '</div></a></article>';
}

/** Lista numerada da lateral. Só se chama "Mais lidas" quando há leituras contadas. */
function caixa_mais_lidas(string $lang): string
{
    [$posts, $medido] = mais_lidas($lang, 5);
    if (!$posts) {
        return '';
    }
    $itens = '';
    foreach ($posts as $i => $p) {
        $itens .= '<li><a href="' . e(url_post($p)) . '"><b>' . ($i + 1) . '</b><span>' . e($p['titulo']) . '</span></a></li>';
    }
    return '<section class="so-pc pc-caixa pc-lidas"><h2>' . e(tp($lang, $medido ? 'mais_lidas' : 'recomendados')) . '</h2><ol>' . $itens . '</ol>'
        . '<a class="pc-link" href="/' . $lang . '/todos/">' . e(tp($lang, 'ver_todos')) . ' ' . icone('seta') . '</a></section>';
}

function titulo_secao(string $titulo, string $url, string $lang): string
{
    return '<div class="pc-titulo"><h2>' . e($titulo) . '</h2><a class="pc-link" href="' . e($url) . '">' . e(tp($lang, 'ver_todos')) . ' ' . icone('seta') . '</a></div>';
}
