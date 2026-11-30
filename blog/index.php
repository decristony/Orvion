<?php
declare(strict_types=1);

$caminho = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
// em uma subpasta (/blog), o endereço chega com o prefixo
$prefixo = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if (PHP_SAPI === 'cli-server') {
    $prefixo = getenv('REVISTA_BASE') ?: '';
}
if ($prefixo !== '' && str_starts_with($caminho . '/', $prefixo . '/')) {
    $caminho = substr($caminho, strlen($prefixo)) ?: '/';
}
// código, dados e carga inicial nunca são servidos
if (preg_match('~^/(app|data|semente|bin|testes)(/|$)|(^|/)\.~', $caminho)) {
    http_response_code(404);
    exit('Não encontrado.');
}

// Servidor embutido do PHP (desenvolvimento): deixa os arquivos estáticos passarem.
if (PHP_SAPI === 'cli-server' && $caminho !== '/' && !str_ends_with($caminho, '.php')
    && !str_contains($caminho, '..') && is_file(__DIR__ . $caminho)) {
    return false;
}

define('PUBLICO', __DIR__);
// "app" fica dentro da pasta no servidor (/blog/app) e ao lado dela no projeto.
require is_dir(__DIR__ . '/app') ? __DIR__ . '/app/boot.php' : __DIR__ . '/../app/boot.php';
$primeiro = explode('/', trim($caminho, '/'))[0];
if (in_array($primeiro, ['painel', 'api'], true) || (isset(IDIOMAS[$primeiro]) && !indexavel($primeiro))) {
    header('X-Robots-Tag: noindex');
}
ob_start(fn(string $saida) => str_contains(substr(ltrim($saida), 0, 20), '<!doctype html') ? com_base($saida) : $saida);

if ($caminho === '/painel' || str_starts_with($caminho, '/painel/')) {
    require RAIZ . '/app/painel.php';
    exit;
}
if (str_starts_with($caminho, '/api/')) {
    require RAIZ . '/app/api.php';
    exit;
}
require RAIZ . '/app/site.php';
