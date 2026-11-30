<?php
declare(strict_types=1);

// Anúncios da própria Orvion, mostrados nos espaços enquanto o AdSense está desligado.
// Mídia em public/assets/ads (gerada por criativos-orvion/gerar_web.py).

const PRECO_SITE = 'R$ 750';

const CAMPANHAS = [
    'novo' => [
        'pt' => ['selo' => 'Site novo', 'titulo' => 'Seu cliente procura no Google. Ele encontra você?', 'preco' => 'a partir de', 'botao' => 'Faça seu orçamento', 'zap' => 'Olá, vim pela revista e quero um orçamento de site.'],
        'en' => ['selo' => 'New website', 'titulo' => 'Customers search on Google. Do they find you?', 'preco' => 'from', 'botao' => 'Get a quote', 'zap' => 'Hi, I came from the magazine and would like a website quote.'],
        'es' => ['selo' => 'Sitio nuevo', 'titulo' => 'Tu cliente busca en Google. ¿Te encuentra?', 'preco' => 'desde', 'botao' => 'Pide presupuesto', 'zap' => 'Hola, vengo de la revista y quiero un presupuesto de sitio web.'],
    ],
    'redesign' => [
        'pt' => ['selo' => 'Redesign', 'titulo' => 'Você já tem site. Ele traz cliente?', 'preco' => '', 'botao' => 'Quero melhorar meu site', 'zap' => 'Olá, vim pela revista. Já tenho um site e quero melhorar.'],
        'en' => ['selo' => 'Redesign', 'titulo' => 'You have a website. Does it bring customers?', 'preco' => '', 'botao' => 'Improve my website', 'zap' => 'Hi, I came from the magazine. I have a website and want to improve it.'],
        'es' => ['selo' => 'Rediseño', 'titulo' => 'Ya tienes sitio. ¿Te trae clientes?', 'preco' => '', 'botao' => 'Mejorar mi sitio', 'zap' => 'Hola, vengo de la revista. Ya tengo un sitio y quiero mejorarlo.'],
    ],
    'marca' => [
        'pt' => ['selo' => 'Sites Orvion', 'titulo' => 'Um site com a cara do seu negócio', 'preco' => 'a partir de', 'botao' => 'Falar no WhatsApp', 'zap' => 'Olá, vim pela revista e quero um site com a cara do meu negócio.'],
        'en' => ['selo' => 'Orvion websites', 'titulo' => 'A website that looks like your business', 'preco' => 'from', 'botao' => 'Chat on WhatsApp', 'zap' => 'Hi, I came from the magazine and want a website for my business.'],
        'es' => ['selo' => 'Sitios Orvion', 'titulo' => 'Un sitio con la cara de tu negocio', 'preco' => 'desde', 'botao' => 'Escribir por WhatsApp', 'zap' => 'Hola, vengo de la revista y quiero un sitio para mi negocio.'],
    ],
];

// um vídeo completo por negócio (criativos-orvion/motion.py)
const MOTIONS = [
    'passada' => ['Passada', ['pt' => 'medicina esportiva', 'en' => 'sports medicine', 'es' => 'medicina deportiva']],
    'faro' => ['Faro', ['pt' => 'clínica veterinária', 'en' => 'veterinary clinic', 'es' => 'clínica veterinaria']],
    'nervura' => ['Nervura', ['pt' => 'neurologia', 'en' => 'neurology', 'es' => 'neurología']],
    'colo' => ['Colo', ['pt' => 'obstetrícia', 'en' => 'obstetrics', 'es' => 'obstetricia']],
    'meridiano' => ['Meridiano', ['pt' => 'acupuntura', 'en' => 'acupuncture', 'es' => 'acupuntura']],
];
const ROTULO_PROJETO = ['pt' => 'No vídeo, do portfólio Orvion:', 'en' => 'In the video, from Orvion\'s portfolio:', 'es' => 'En el video, del portafolio Orvion:'];

/**
 * Bloco fechado: vídeo e oferta no mesmo quadro. Cada espaço da página mostra um negócio diferente;
 * $semente (o dia ou a matéria) gira o conjunto.
 */
function criativo_casa(string $posicao, string $lang, int $semente): string
{
    // posição => [campanha, negócio]
    $ordem = ['topo' => [0, 0], 'lateral-direita' => [1, 1], 'lateral-esquerda' => [2, 2], 'feed' => [1, 3], 'artigo' => [0, 4],
        'fim' => [2, 1], 'trilho-esquerdo' => [0, 4], 'trilho-direito' => [1, 2]];
    [$c, $m] = $ordem[$posicao] ?? [0, 0];
    $chaves = array_keys(CAMPANHAS);
    $t = CAMPANHAS[$chaves[($c + $semente) % count($chaves)]][$lang];
    $negocios = array_keys(MOTIONS);
    $n = $negocios[($m + $semente) % count($negocios)];
    [$nome, $segmento] = MOTIONS[$n];
    $link = 'https://wa.me/5561998512796?text=' . rawurlencode($t['zap']);
    // versão do arquivo no endereço: o site guarda vídeos por um ano
    $v = '?v=' . (int) @filemtime(pasta_publica() . "/assets/ads/m-$n.mp4");
    $preco = $t['preco'] ? '<span class="ad-preco">' . e($t['preco']) . ' <b>' . PRECO_SITE . '</b></span>' : '';
    $vertical = str_starts_with($posicao, 'lateral') || str_starts_with($posicao, 'trilho');
    return '<div class="criativo ' . ($vertical ? 'vertical' : 'faixa-ad') . '">'
        . '<a class="ad-midia" data-video="/assets/ads/m-' . $n . '.mp4' . $v . '" href="' . e($link) . '" target="_blank" rel="noopener sponsored" tabindex="-1" aria-hidden="true" data-cta="' . e($posicao) . '">'
        . '<img src="/assets/ads/m-' . $n . '.jpg' . $v . '" alt="" width="600" height="750" loading="lazy" decoding="async"></a>'
        . '<div class="ad-texto"><span class="ad-selo">' . e($t['selo']) . '</span><strong>' . e($t['titulo']) . '</strong>' . $preco
        . '<a class="ad-botao" href="' . e($link) . '" target="_blank" rel="noopener sponsored" data-cta="' . e($posicao) . '">' . e($t['botao']) . ' ' . icone('seta') . '</a>'
        . '<span class="ad-projeto">' . e(ROTULO_PROJETO[$lang]) . ' <em>' . e($nome) . ', ' . e($segmento[$lang]) . '</em></span></div></div>';
}
