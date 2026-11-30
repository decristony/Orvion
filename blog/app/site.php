<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require_once __DIR__ . '/textos_pc.php';

const POR_PAGINA = 12;

// lista de e-mail: guarda o endereço com a data do consentimento (o envio é feito fora daqui)
if ($caminho === '/assinar') {
    require __DIR__ . '/seguranca.php';
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    $origem = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $chave = 'news:' . ($_SERVER['REMOTE_ADDR'] ?? '?');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($origem, ['same-origin', 'none'], true) || bloqueado($chave, 5)) {
        http_response_code(429);
        exit('{"ok":false}');
    }
    if (empty($_POST['aceite']) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        exit('{"ok":false}');
    }
    registrar_tentativa($chave);
    if (($_POST['site'] ?? '') === '') {          // campo armadilha: robôs o preenchem
        $l = isset(IDIOMAS[$_POST['lang'] ?? '']) ? $_POST['lang'] : 'pt';
        q('INSERT OR IGNORE INTO assinantes (email, lang, consentiu_em) VALUES (?, ?, ?)', [$email, $l, agora()]);
    }
    exit('{"ok":true}');                          // mesma resposta se já estava na lista
}

// curtida: uma por aparelho/rede em cada matéria; o IP é guardado só como resumo irreversível
if ($caminho === '/curtir') {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    $origem = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($origem, ['same-origin', 'none'], true)) {
        http_response_code(405);
        exit('{}');
    }
    $id = (int) ($_POST['id'] ?? 0);
    if (!q('SELECT 1 FROM posts WHERE id = ? AND ' . NO_AR, [$id, agora()])->fetch()) {
        http_response_code(404);
        exit('{}');
    }
    q('INSERT OR IGNORE INTO curtidas (post_id, quem) VALUES (?, ?)', [$id, hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', sal())]);
    exit(json_encode(['total' => curtidas($id)]));
}

function nao_encontrado(string $lang): never
{
    http_response_code(404);
    view('lista', ['lang' => $lang, 'titulo' => t($lang, 'nao_achou'), 'posts' => [], 'vazio' => t($lang, 'nao_achou'),
        'indexar' => false, 'canonical' => null, 'pagina' => 1, 'tem_mais' => false, 'base' => "/$lang/", 'busca' => '', 'cat' => null]);
    exit;
}

if ($caminho === '/') {
    ir('/pt/');
}
if ($caminho === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    // o painel não é citado aqui (denunciaria o endereço); ele já responde com noindex
    exit("User-agent: *\nDisallow: /api/\n\nSitemap: " . cfg('url') . "/sitemap.xml\n");
}
if ($caminho === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    view('sitemap');
    exit;
}

$partes = array_values(array_filter(explode('/', $caminho), fn($p) => $p !== ''));
$lang = $partes[0] ?? '';

// Endereços antigos do WordPress: /slug/ e /category/x/ passam para /pt/ com 301.
if (!isset(IDIOMAS[$lang])) {
    if (count($partes) === 1 && achar_post('pt', $partes[0])) {
        ir("/pt/{$partes[0]}/", 301);
    }
    if (count($partes) === 2 && $partes[0] === 'category' && categoria_por_slug($partes[1], 'pt')) {
        ir(url_categoria(categoria_por_slug($partes[1], 'pt'), 'pt'), 301);
    }
    nao_encontrado('pt');
}
if (!str_ends_with($caminho, '/')) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    ir('/' . implode('/', array_map('rawurlencode', $partes)) . '/' . ($qs ? "?$qs" : ''), 301);
}

$pagina = max(1, min(500, (int) ($_GET['p'] ?? 1)));
$pular = ($pagina - 1) * POR_PAGINA;

if (count($partes) === 1) {
    view('capa', ['lang' => $lang, 'posts' => listar($lang, 40)]);
} elseif ($partes[1] === 'todos' && count($partes) === 2) {
    $posts = listar($lang, POR_PAGINA + 1, $pular);
    view('lista', ['lang' => $lang, 'titulo' => t($lang, 'todos'), 'posts' => array_slice($posts, 0, POR_PAGINA), 'vazio' => t($lang, 'nada'),
        'indexar' => (bool) $posts, 'canonical' => "/$lang/todos/" . ($pagina > 1 ? "?p=$pagina" : ''), 'pagina' => $pagina,
        'tem_mais' => count($posts) > POR_PAGINA, 'base' => "/$lang/todos/", 'busca' => '', 'cat' => null, 'aba' => 'todos']);
} elseif ($partes[1] === 'salvos' && count($partes) === 2) {
    view('lista', ['lang' => $lang, 'titulo' => t($lang, 'salvos'), 'posts' => [], 'vazio' => t($lang, 'sem_salvos'), 'indexar' => false,
        'canonical' => null, 'pagina' => 1, 'tem_mais' => false, 'base' => "/$lang/salvos/", 'busca' => '', 'cat' => null, 'aba' => 'salvos']);
} elseif ($partes[1] === 'busca' && count($partes) === 2) {
    $busca = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
    $posts = $busca === '' ? [] : listar($lang, POR_PAGINA + 1, $pular, null, $busca);
    view('lista', ['lang' => $lang, 'titulo' => $busca === '' ? t($lang, 'buscar') : t($lang, 'resultados') . " “{$busca}”",
        'posts' => array_slice($posts, 0, POR_PAGINA), 'vazio' => t($lang, 'nada'), 'indexar' => false, 'canonical' => null,
        'pagina' => $pagina, 'tem_mais' => count($posts) > POR_PAGINA, 'base' => "/$lang/busca/", 'busca' => $busca, 'cat' => null]);
} elseif ($partes[1] === IDIOMAS[$lang]['categoria'] && count($partes) === 3) {
    $cat = categoria_por_slug($partes[2], $lang) ?? nao_encontrado($lang);
    $posts = listar($lang, POR_PAGINA + 1, $pular, $cat);
    view('lista', ['lang' => $lang, 'titulo' => categoria_nome($cat, $lang), 'posts' => array_slice($posts, 0, POR_PAGINA),
        'vazio' => t($lang, 'nada'), 'indexar' => (bool) $posts,
        'canonical' => url_categoria($cat, $lang) . ($pagina > 1 ? "?p=$pagina" : ''),
        'pagina' => $pagina, 'tem_mais' => count($posts) > POR_PAGINA, 'base' => url_categoria($cat, $lang), 'busca' => '', 'cat' => $cat]);
} elseif (count($partes) === 2 && ($doc = array_search($partes[1], LEGAL_SLUGS[$lang] ?? [], true))) {
    view('legal', ['lang' => $lang, 'doc' => $doc]);
} elseif (count($partes) === 2) {
    $post = achar_post($lang, $partes[1]);
    // link com o endereço do original em português: leva à tradução, ou ao original se ainda não houver
    if (!$post && $lang !== 'pt') {
        $versoes = traducoes($partes[1]);
        if (isset($versoes[$lang]) || isset($versoes['pt'])) {
            ir($versoes[$lang] ?? $versoes['pt'], isset($versoes[$lang]) ? 301 : 302);
        }
    }
    $post ??= nao_encontrado($lang);
    contar_visita((int) $post['id']);
    view('artigo', ['lang' => $lang, 'post' => $post, 'previa' => false]);
} else {
    nao_encontrado($lang);
}
