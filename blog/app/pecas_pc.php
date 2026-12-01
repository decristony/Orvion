<?php
declare(strict_types=1);

require_once __DIR__ . '/textos_pc.php';

/** Marcadores e setas do banner de capa (computador e aplicativo). */
function controles_carrossel(array $slides, string $lang): string
{
    if (count($slides) < 2) {
        return '';
    }
    $barras = '';
    foreach ($slides as $i => $p) {
        $barras .= '<button type="button"' . ($i === 0 ? ' class="ativo" aria-current="true"' : '') . ' aria-label="' . e($p['titulo']) . '"></button>';
    }
    return '<div class="barras">' . $barras . '</div><div class="setas">'
        . '<button type="button" data-ant aria-label="' . e(tp($lang, 'anterior_s')) . '">' . icone('voltar') . '</button>'
        . '<button type="button" data-prox aria-label="' . e(tp($lang, 'proximo_s')) . '">' . icone('seta') . '</button></div>';
}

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

const ICONE_CATEGORIA = ['ia-para-negocios' => 'lampada', 'marketing-digital' => 'conversa', 'vendas-online' => 'estrela',
    'sites' => 'globo', 'seo' => 'busca', 'performance' => 'relogio', 'novidades' => 'noticia'];

/** Uma pergunta por matéria, tirada dos próprios subtítulos. */
function perguntas_das_materias(array $posts, int $limite = 4): array
{
    $saida = [];
    foreach ($posts as $p) {
        if (!preg_match_all('~<h2[^>]*>(.*?)</h2>~s', $p['html'], $m)) {
            continue;
        }
        foreach ($m[1] as $titulo) {
            $texto = trim(html_entity_decode(strip_tags($titulo), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (str_ends_with($texto, '?') && mb_strlen($texto) <= 78) {
                $saida[] = [$p, $texto];
                break;
            }
        }
        if (count($saida) >= $limite) {
            break;
        }
    }
    return $saida;
}

/** Bloco leve (texto e ícones) que fecha a coluna ao lado das mais lidas. */
function respiro_pc(string $lang, array $posts): string
{
    $html = '<div class="pc-respiro">';
    $perguntas = perguntas_das_materias($posts);
    if ($perguntas) {
        $html .= '<h3>' . e(tp($lang, 'perguntas')) . '</h3><div class="pc-perguntas">';
        foreach ($perguntas as [$p, $texto]) {
            $html .= '<a href="' . e(url_post($p)) . '"><span class="assunto">' . e(categoria_nome($p['categoria'], $lang)) . '</span>'
                . '<strong>' . e($texto) . '</strong>' . icone('seta') . '</a>';
        }
        $html .= '</div>';
    }
    $totais = q('SELECT categoria, COUNT(*) FROM posts WHERE lang = ? AND ' . NO_AR . ' GROUP BY categoria', [$lang, agora()])->fetchAll(PDO::FETCH_KEY_PAIR);
    $html .= '<h3>' . e(tp($lang, 'assunto')) . '</h3><div class="pc-temas">';
    foreach (categorias_com_posts($lang) as $c) {
        $n = (int) ($totais[$c] ?? 0);
        $html .= '<a href="' . e(url_categoria($c, $lang)) . '"><i>' . icone(ICONE_CATEGORIA[$c] ?? 'noticia') . '</i><span><strong>' . e(categoria_nome($c, $lang)) . '</strong>'
            . '<small>' . $n . ' ' . e(tp($lang, $n === 1 ? 'artigo_um' : 'artigo_varios')) . '</small></span></a>';
    }
    return $html . '</div></div>';
}

function titulo_secao(string $titulo, string $url, string $lang): string
{
    return '<div class="pc-titulo"><h2>' . e($titulo) . '</h2><a class="pc-link" href="' . e($url) . '">' . e(tp($lang, 'ver_todos')) . ' ' . icone('seta') . '</a></div>';
}
