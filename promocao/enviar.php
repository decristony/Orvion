<?php
// Recebe o lead da página de captura. Grava em linhas JSON FORA da pasta pública.
// Dados: variável de ambiente CAPTURA_DADOS ou ../orvion-captura-dados (irmã da pasta da página).
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header_remove('X-Powered-By');

function responde(int $codigo, array $corpo): void
{
    http_response_code($codigo);
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responde(405, ['ok' => false]);
}

$cfg = json_decode((string) @file_get_contents(__DIR__ . '/config.json'), true);
if (!is_array($cfg)) {
    responde(500, ['ok' => false]);
}

$entrada = json_decode((string) file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($entrada)) {
    responde(400, ['ok' => false]);
}

// Campo isca: robô preenche, gente não. Finge sucesso e não grava.
if (!empty($entrada['hp'])) {
    responde(200, ['ok' => true]);
}

$nome = trim(mb_substr((string) ($entrada['nome'] ?? ''), 0, 80));
$whats = preg_replace('/\D+/', '', (string) ($entrada['whats'] ?? '')) ?? '';
if (mb_strlen($nome) < 2 || strlen($whats) < 10 || strlen($whats) > 13) {
    responde(422, ['ok' => false, 'erro' => 'dados']);
}

// Presentes: só ids que existem no config, sem repetir, na ordem enviada.
$validos = array_column($cfg['presentes'], 'id');
$ids = [];
foreach ((array) ($entrada['presentes'] ?? []) as $id) {
    if (is_string($id) && in_array($id, $validos, true) && !in_array($id, $ids, true)) {
        $ids[] = $id;
    }
}

// O total é recalculado aqui, nunca aceito do navegador.
$extras = max(0, count($ids) - (int) $cfg['inclusos']);
$total = (int) $cfg['preco'] + $extras * (int) $cfg['extra'];
$bonus = $extras >= 1;

$permitidos = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];
$utm = [];
foreach ($permitidos as $chave) {
    if (isset($entrada['utm'][$chave]) && is_string($entrada['utm'][$chave])) {
        $utm[$chave] = mb_substr($entrada['utm'][$chave], 0, 200);
    }
}

// Pasta dos leads: nunca dentro da área pública. No servidor (página em public_html/promocao)
// fica ao lado do public_html, como a revista; localmente fica ao lado da pasta da página.
$base = dirname(__DIR__);
$dados = getenv('CAPTURA_DADOS') ?: (basename($base) === 'public_html' ? dirname($base) : $base) . DIRECTORY_SEPARATOR . 'orvion-captura-dados';
if (!is_dir($dados) && !@mkdir($dados, 0700, true) && !is_dir($dados)) {
    responde(500, ['ok' => false]);
}
// Defesa extra: se um dia a pasta cair dentro da área pública, o servidor recusa acesso pelo navegador.
if (!is_file($dados . DIRECTORY_SEPARATOR . '.htaccess')) {
    @file_put_contents($dados . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n");
}

// Limite simples: 10 envios por hora por IP.
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0');
$arqLimite = $dados . DIRECTORY_SEPARATOR . 'limite-' . md5($ip) . '.json';
$agora = time();
$marcas = [];
if (is_file($arqLimite)) {
    $marcas = array_filter((array) json_decode((string) file_get_contents($arqLimite), true), fn($t) => is_int($t) && $t > $agora - 3600);
}
if (count($marcas) >= 10) {
    responde(429, ['ok' => false, 'erro' => 'limite']);
}
$marcas[] = $agora;
file_put_contents($arqLimite, json_encode(array_values($marcas)), LOCK_EX);

$lead = [
    'em' => date('c'),
    'nome' => $nome,
    'whats' => $whats,
    'presentes' => $ids,
    'extras' => $extras,
    'total' => $total,
    'bonus_link_bio' => $bonus,
    'utm' => $utm,
];
file_put_contents($dados . DIRECTORY_SEPARATOR . 'leads.jsonl', json_encode($lead, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);

// Aviso por e-mail, só se o Tony preencher "avisoEmail" no config.json.
if (!empty($cfg['avisoEmail'])) {
    $texto = "Novo lead da Promoção de Natal\n\nNome: {$nome}\nWhatsApp: {$whats}\n"
        . 'Presentes: ' . (implode(', ', $ids) ?: 'nenhum') . "\nExtras: {$extras}\nTotal: R$ {$total}\n"
        . 'Bônus link na bio: ' . ($bonus ? 'sim' : 'não') . "\n";
    @mail((string) $cfg['avisoEmail'], 'Novo lead: ' . $nome, $texto, "Content-Type: text/plain; charset=UTF-8");
}

responde(200, ['ok' => true, 'total' => $total]);
