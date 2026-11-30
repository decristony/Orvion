<?php
declare(strict_types=1);

require_once __DIR__ . '/pecas_pc.php';
require_once __DIR__ . '/anuncios_casa.php';

const WHATSAPP = 'https://wa.me/5561998512796?text=Ol%C3%A1%2C%20vim%20pela%20revista%20Orvion%20e%20gostaria%20de%20um%20or%C3%A7amento.';

/**
 * Espaço de anúncio com altura reservada (não desloca o texto).
 * Com AdSense desligado, mostra um anúncio da própria Orvion.
 */
function anuncio(string $posicao, string $lang): string
{
    $ads = cfg('adsense', []);
    $tipo = str_starts_with($posicao, 'lateral') ? 'lateral' : $posicao;
    $slot = $ads['slots'][$tipo] ?? null;
    if (!empty($ads['ativo']) && $slot) {
        $attr = 'data-ad-client="' . e($ads['cliente']) . '" data-ad-slot="' . e($slot['slot']) . '" data-ad-format="' . e($slot['formato']) . '"';
        if (!empty($slot['layout'])) {
            $attr .= ' data-ad-layout="' . e($slot['layout']) . '"';
        }
        if (!empty($slot['layout_key'])) {
            $attr .= ' data-ad-layout-key="' . e($slot['layout_key']) . '"';
        }
        $miolo = '<ins class="adsbygoogle" style="display:block" data-full-width-responsive="true" ' . $attr . '></ins>';
    } else {
        $miolo = criativo_casa($posicao, $lang, (int) ($GLOBALS['semente_ad'] ?? date('z')));
    }
    return '<aside class="ad ad-' . e($tipo) . '" data-posicao="' . e($posicao) . '"><small>' . e(t($lang, 'publicidade')) . '</small>' . $miolo . '</aside>';
}

const ICONES = [
    'menu' => '<path d="M4 6h16M4 12h11M4 18h16"/>',
    'busca' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'marcador' => '<path d="M7 4h10a1 1 0 0 1 1 1v15l-6-4-6 4V5a1 1 0 0 1 1-1z"/>',
    'inicio' => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
    'livro' => '<path d="M12 6c-2-1.500-5-2-8-1v13c3-1 6-.500 8 1 2-1.500 5-2 8-1V5c-3-1-6-.500-8 1zm0 0v13"/>',
    'conversa' => '<path d="M5 5h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z"/>',
    'voltar' => '<path d="M19 12H5m6-6-6 6 6 6"/>',
    'enviar' => '<path d="M12 4v12m-4-8 4-4 4 4M6 12H5v8h14v-8h-1"/>',
    'coracao' => '<path d="M12 20s-8-4.800-8-11a4.500 4.500 0 0 1 8-2.800A4.500 4.500 0 0 1 20 9c0 6.200-8 11-8 11z"/>',
    'lua' => '<path d="M19 14.500A8 8 0 0 1 9.500 5 8 8 0 1 0 19 14.500z"/>',
    'seta' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    'x' => '<path d="m6 6 12 12M18 6 6 18"/>',
    'noticia' => '<path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/>',
    'tutorial' => '<path d="M5 5v14h14v-7M9 15l9-9m-5 0h5v5"/>',
    'estrela' => '<path d="m12 4 2.400 5 5.600.700-4 3.800 1 5.500-5-2.700-5 2.700 1-5.500-4-3.800 5.600-.700z"/>',
    'pessoa' => '<circle cx="12" cy="8" r="4"/><path d="M5 20c1-4 4-6 7-6s6 2 7 6"/>',
    'lampada' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.500 10.900V15h7v-1.100A6 6 0 0 0 12 3z"/>',
    'relogio' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
    'chevron' => '<path d="m6 9 6 6 6-6"/>',
    'email' => '<path d="M4 6h16v12H4zm0 1 8 6 8-6"/>',
    'globo' => '<circle cx="12" cy="12" r="8"/><path d="M4 12h16M12 4c3 3 3 13 0 16-3-3-3-13 0-16z"/>',
    'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.500"/><path d="M16.500 7.500h.01"/>',
    'linkedin' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 11v5M8 8v.01M12 16v-5m0 2c0-3 4-3 4 0v3"/>',
];

function icone(string $nome): string
{
    return '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true">' . ICONES[$nome] . '</svg>';
}

/** Marcador "salvar para depois": os salvos ficam só no aparelho do leitor. */
function botao_salvar(array $p, string $classe = 'salvar'): string
{
    $dados = ['url' => url_post($p), 'titulo' => $p['titulo'], 'imagem' => $p['imagem'], 'categoria' => categoria_nome($p['categoria'], $p['lang'])];
    return '<button type="button" class="' . $classe . '" data-salvar="' . e(json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
        . '" aria-pressed="false" aria-label="' . e(t($p['lang'], 'salvar')) . '">' . icone('marcador') . '</button>';
}

/** $tamanhos diz ao navegador a largura na tela, para ele baixar a versão certa. */
function capa_img(array $p, bool $prioridade = false, string $tamanhos = '(max-width: 1024px) 130px, 400px'): string
{
    if (!$p['imagem']) {
        return '<span class="sem-foto" aria-hidden="true"></span>';
    }
    $conjunto = srcset_foto($p['imagem']);
    $responsivo = $conjunto ? 'srcset="' . e($conjunto) . '" sizes="' . e($tamanhos) . '" ' : '';
    return '<img ' . $responsivo . 'src="' . e($p['imagem']) . '" alt="' . e($p['imagem_alt']) . '" width="1600" height="900" '
        . ($prioridade ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"') . '>';
}

function cartao(array $p, string $classe = ''): string
{
    $lang = $p['lang'];
    return '<article class="cartao ' . $classe . '"><a href="' . e(url_post($p)) . '">'
        . '<div class="foto">' . capa_img($p) . '</div><div class="txt">'
        . '<span class="selo">' . e(categoria_nome($p['categoria'], $lang)) . '</span>'
        . '<h3>' . e($p['titulo']) . '</h3><p>' . e($p['resumo']) . '</p>'
        . '<span class="meta">' . e(data_curta($p['publicado_em'] ?? agora(), $lang)) . ' · ' . minutos($p['html']) . ' ' . e(t($lang, 'min')) . '</span>'
        . '</div></a>' . botao_salvar($p) . '</article>';
}
