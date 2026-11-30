<?php
declare(strict_types=1);

// API usada pela automação. Autenticação: "Authorization: Bearer <chave>".

require __DIR__ . '/seguranca.php';
require __DIR__ . '/conteudo.php';
require __DIR__ . '/linkedin_conteudo.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

function responder(array $dados, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$ip = 'api:' . ($_SERVER['REMOTE_ADDR'] ?? '?');
if (bloqueado($ip, 20)) {
    responder(['erro' => 'Muitas tentativas.'], 429);
}
$cabecalho = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
$chave = str_starts_with($cabecalho, 'Bearer ') ? substr($cabecalho, 7) : ($_SERVER['HTTP_X_API_TOKEN'] ?? '');
$token = $chave !== '' ? q('SELECT id FROM tokens WHERE hash = ?', [hash('sha256', $chave)])->fetch() : false;
if (!$token) {
    registrar_tentativa($ip);
    responder(['erro' => 'Chave inválida.'], 401);
}
q('UPDATE tokens SET ultimo_uso = ? WHERE id = ?', [agora(), $token['id']]);

$metodo = $_SERVER['REQUEST_METHOD'];

if ($caminho === '/api/imagem' && $metodo === 'POST') {
    try {
        responder(['url' => guardar_imagem($_FILES['imagem'] ?? [], (string) ($_POST['nome'] ?? 'imagem'))], 201);
    } catch (RuntimeException $ex) {
        responder(['erro' => $ex->getMessage()], 422);
    }
}

if ($caminho === '/api/posts' && $metodo === 'GET') {
    responder(['posts' => q('SELECT chave, lang, slug, titulo, categoria, status, publicado_em, editado_por IS NOT NULL AS ajustado FROM posts ORDER BY publicado_em DESC')->fetchAll()]);
}

if ($caminho === '/api/post' && $metodo === 'POST') {
    $d = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($d)) {
        responder(['erro' => 'JSON inválido.'], 400);
    }
    $v = fn(string $k) => is_string($d[$k] ?? null) ? trim($d[$k]) : '';
    $lang = $v('lang');
    $slug = $v('slug');
    $erros = [];
    if (!isset(IDIOMAS[$lang])) {
        $erros[] = 'lang deve ser pt, en ou es';
    }
    if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) > 120
        || in_array($slug, ['busca', 'todos', 'salvos', 'assinar', 'curtir'], true) || $slug === (IDIOMAS[$lang]['categoria'] ?? '')) {
        $erros[] = 'slug inválido';
    }
    if ($v('titulo') === '' || $v('html') === '') {
        $erros[] = 'titulo e html são obrigatórios';
    }
    if (!isset(CATEGORIAS[$v('categoria')])) {
        $erros[] = 'categoria desconhecida';
    }
    $imagem = $v('imagem');
    if ($imagem !== '' && !preg_match('~^/uploads/\d{4}/\d{2}/[a-z0-9-]+\.jpg$~', $imagem)) {
        $erros[] = 'imagem deve ser um endereço devolvido por /api/imagem';
    }
    $quando = $v('publicado_em');
    if ($quando !== '' && !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $quando)) {
        $erros[] = 'publicado_em no formato AAAA-MM-DD HH:MM';
    }
    if ($erros) {
        responder(['erro' => implode('; ', $erros)], 422);
    }

    $atual = q('SELECT * FROM posts WHERE lang = ? AND slug = ?', [$lang, $slug])->fetch();
    if ($atual && $atual['editado_por'] && empty($d['forcar'])) {
        responder(['erro' => 'Post ajustado por um editor. Envie "forcar": true para sobrescrever.'], 409);
    }
    $grupo = $v('chave') ?: ($atual['chave'] ?? $slug);
    if (q('SELECT 1 FROM posts WHERE chave = ? AND lang = ? AND id <> ?', [$grupo, $lang, $atual['id'] ?? 0])->fetch()) {
        responder(['erro' => 'Já existe um post desta chave neste idioma.'], 409);
    }

    $status = $v('status') ?: 'rascunho';
    $publicado = $quando !== '' ? para_utc($quando) : ($atual['publicado_em'] ?? null);
    if ($status === 'agendar') {   // próximo dia livre às 07:00 neste idioma
        $ultimo = q("SELECT MAX(publicado_em) FROM posts WHERE lang = ? AND status = 'publicado' AND id <> ?", [$lang, $atual['id'] ?? 0])->fetchColumn();
        $dia = local(max($ultimo ?: agora(), agora()))->modify('+1 day')->format('Y-m-d');
        $publicado = para_utc("$dia 07:00");
        $status = 'publicado';
    }
    $status = $status === 'publicado' ? 'publicado' : 'rascunho';
    if ($status === 'publicado' && !$publicado) {
        $publicado = agora();
    }
    $campos = [$grupo, $v('titulo'), $v('seo_titulo'), $v('resumo'), limpar_html($d['html']), $v('categoria'), $imagem, $v('imagem_alt'), $status, $publicado, agora()];
    if ($atual) {
        q('UPDATE posts SET chave=?, titulo=?, seo_titulo=?, resumo=?, html=?, categoria=?, imagem=?, imagem_alt=?, status=?, publicado_em=?, atualizado_em=?, editado_por=NULL WHERE id=?',
            [...$campos, $atual['id']]);
        $id = (int) $atual['id'];
    } else {
        q('INSERT INTO posts (chave, titulo, seo_titulo, resumo, html, categoria, imagem, imagem_alt, status, publicado_em, atualizado_em, lang, slug, criado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [...$campos, $lang, $slug, $publicado ?? agora()]);
        $id = (int) db()->lastInsertId();
        // na importação, a data de atualização não deve parecer posterior à publicação
        if ($publicado && $publicado < agora()) {
            q('UPDATE posts SET atualizado_em = publicado_em WHERE id = ?', [$id]);
        }
    }
    // toda matéria ganha o seu post filho para o LinkedIn
    li_sincronizar($id, mb_substr($v('linkedin_texto'), 0, LI_MAX - 200));
    responder(['id' => $id, 'url' => "/$lang/$slug/", 'status' => $status, 'publicado_em' => $publicado ? local($publicado)->format('Y-m-d H:i') : null], $atual ? 200 : 201);
}

responder(['erro' => 'Rota não encontrada.'], 404);
