<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/..';

header_remove('X-Powered-By');      // não anuncia a versão do PHP

$faltam = array_filter(['pdo_sqlite', 'gd', 'mbstring', 'dom'], fn($e) => !extension_loaded($e));
if (PHP_VERSION_ID < 80100 || $faltam) {
    http_response_code(500);
    exit('A revista precisa de PHP 8.1 ou mais novo com: pdo_sqlite, gd, mbstring e dom. Atual: PHP ' . PHP_VERSION
        . ($faltam ? '; faltam ' . implode(', ', $faltam) : ''));
}

/*
 * Pasta de dados (banco, sessões, log, segredos). Quando a revista está em uma subpasta do site
 * (app/ dentro da pasta pública), os dados ficam ACIMA do public_html, fora do alcance do navegador
 * e das atualizações pelo Git. Localmente ficam em data/.
 */
function pasta_dados(): string
{
    static $pasta = null;
    if ($pasta !== null) {
        return $pasta;
    }
    if (defined('PUBLICO') && realpath(__DIR__ . '/..') === realpath(PUBLICO)) {
        $fora = dirname(PUBLICO, 2) . '/orvion-blog-dados';
        if ((is_dir($fora) || @mkdir($fora, 0700, true)) && is_writable($fora)) {
            return $pasta = $fora;
        }
    }
    return $pasta = RAIZ . '/data';
}

// Padrões do exemplo; o que houver em config.php (na pasta de dados ou em app/) tem prioridade.
$GLOBALS['config'] = require __DIR__ . '/config.exemplo.php';
foreach ([__DIR__ . '/config.php', pasta_dados() . '/config.php'] as $arquivo) {
    if (is_file($arquivo)) {
        $GLOBALS['config'] = array_replace($GLOBALS['config'], require $arquivo);
    }
}
$GLOBALS['config']['banco'] ??= pasta_dados() . '/revista.sqlite';

error_reporting(E_ALL);
ini_set('display_errors', cfg('depurar') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', pasta_dados() . '/erros.log');
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');   // o banco guarda tudo em UTC

function cfg(string $chave, mixed $padrao = null): mixed
{
    return $GLOBALS['config'][$chave] ?? $padrao;
}

/** Caminho da revista dentro do domínio: "" na raiz, "/blog" numa subpasta. */
function base(): string
{
    return rtrim((string) parse_url(cfg('url'), PHP_URL_PATH), '/');
}

/** Prefixa a subpasta nos endereços internos de uma página pronta. */
function com_base(string $html): string
{
    $base = base();
    if ($base === '') {
        return $html;
    }
    $html = preg_replace('~\b(href|src|action|poster|data-video)="/(?!/)~', '$1="' . $base . '/', $html);
    $html = preg_replace_callback('~\bsrcset="([^"]*)"~', fn($m) => 'srcset="' . preg_replace('~(^|,\s*)/(?!/)~', '$1' . $base . '/', $m[1]) . '"', $html);
    $html = str_replace(['url(/', '&quot;url&quot;:&quot;/', '&quot;imagem&quot;:&quot;/'],
        ["url($base/", "&quot;url&quot;:&quot;$base/", "&quot;imagem&quot;:&quot;$base/"], $html);
    return str_replace('<html ', '<html data-base="' . e($base) . '" ', $html);
}

/** O idioma pode ser indexado pelos buscadores? */
function indexavel(string $lang): bool
{
    $v = cfg('indexar');
    return $v === true || (is_array($v) && in_array($lang, $v, true));
}

/** Pasta pública: public/ no projeto, ou a própria pasta /blog no servidor. */
function pasta_publica(): string
{
    return defined('PUBLICO') ? PUBLICO : RAIZ . '/public';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $novo = !is_file(cfg('banco'));
    $pdo = new PDO('sqlite:' . cfg('banco'), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    if ($novo || !$pdo->query("SELECT 1 FROM sqlite_master WHERE name = 'linkedin_publicacoes'")->fetch()) {
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec(file_get_contents(__DIR__ . '/esquema.sql'));
    }
    // bancos criados antes da manchete no cartão
    if (!in_array('selo', $pdo->query('PRAGMA table_info(linkedin)')->fetchAll(PDO::FETCH_COLUMN, 1), true)) {
        foreach (['selo TEXT', 'chamada TEXT', 'arte_manual INTEGER', 'foto TEXT'] as $coluna) {
            $padrao = str_ends_with($coluna, 'TEXT') ? "''" : '0';
            $pdo->exec("ALTER TABLE linkedin ADD COLUMN $coluna NOT NULL DEFAULT $padrao");
        }
    }
    // pacote novo (arquivo mudou): traz as matérias que faltam
    $pacote = __DIR__ . '/../semente/dados.json';
    if (is_file($pacote)) {
        $marca = pasta_dados() . '/semente.versao';
        $versao = md5_file($pacote);
        if (!is_file($marca) || file_get_contents($marca) !== $versao) {
            require __DIR__ . '/semear.php';
            semear($pdo);
            file_put_contents($marca, $versao, LOCK_EX);
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s;
}

function e(?string $t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function agora(): string
{
    return gmdate('Y-m-d H:i:s');
}

/** Converte "AAAA-MM-DD HH:MM" no fuso da revista para UTC. */
function para_utc(string $local): string
{
    $d = new DateTime($local, new DateTimeZone(cfg('fuso')));
    return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

function local(string $utc): DateTime
{
    return (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(cfg('fuso')));
}

function ir(string $url, int $codigo = 302): never
{
    header('Location: ' . (str_starts_with($url, '/') && !str_starts_with($url, '//') ? base() . $url : $url), true, $codigo);
    exit;
}

function view(string $nome, array $dados = []): void
{
    extract($dados, EXTR_SKIP);
    require __DIR__ . "/views/$nome.php";
}

function https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

require __DIR__ . '/idiomas.php';
require __DIR__ . '/posts.php';
