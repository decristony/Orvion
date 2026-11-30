<?php
declare(strict_types=1);

const SENHA_MINIMA = 12;
const INATIVIDADE = 2 * 3600;
const SESSAO_MAXIMA = 12 * 3600;
const JANELA_TENTATIVAS = 15 * 60;

function algoritmo_senha(): string
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

function cabecalhos_painel(string $scripts = "'self'"): void
{
    header("Content-Security-Policy: default-src 'self'; script-src $scripts; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; connect-src 'self'; img-src 'self' data: https:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
}

function abrir_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $pasta = pasta_dados() . '/sessoes';
    if (!is_dir($pasta)) {
        mkdir($pasta, 0700, true);
    }
    ini_set('session.save_path', $pasta);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) SESSAO_MAXIMA);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_name('orv_painel');
    // O cookie só é enviado em /painel: as páginas públicas nunca o recebem.
    session_set_cookie_params(['lifetime' => 0, 'path' => base() . '/painel', 'secure' => https(), 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

function usuario(): ?array
{
    abrir_sessao();
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $u = q('SELECT id, login, nome, admin, ativo, versao_sessao FROM usuarios WHERE id = ?', [$_SESSION['uid']])->fetch();
    $agora = time();
    if (!$u || !$u['ativo'] || $u['versao_sessao'] !== ($_SESSION['versao'] ?? null)
        || $agora - ($_SESSION['visto'] ?? 0) > INATIVIDADE || $agora - ($_SESSION['inicio'] ?? 0) > SESSAO_MAXIMA) {
        sair();
        return null;
    }
    $_SESSION['visto'] = $agora;
    return $u;
}

function csrf(): string
{
    abrir_sessao();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function exigir_csrf(): void
{
    abrir_sessao();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? '')) || empty($_SESSION['csrf'])) {
        http_response_code(403);
        exit('Formulário expirado. Volte, recarregue a página e tente de novo.');
    }
}

function campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
}

function bloqueado(string $chave, int $limite): bool
{
    $desde = time() - JANELA_TENTATIVAS;
    q('DELETE FROM tentativas WHERE quando < ?', [$desde]);
    return (int) q('SELECT COUNT(*) FROM tentativas WHERE chave = ?', [$chave])->fetchColumn() >= $limite;
}

function registrar_tentativa(string $chave): void
{
    q('INSERT INTO tentativas (chave, quando) VALUES (?, ?)', [$chave, time()]);
}

/** Devolve null em caso de sucesso ou a mensagem de erro (sempre genérica). */
function entrar(string $login, string $senha): ?string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    $login = mb_strtolower(trim($login));
    $par = "par:$ip:$login";
    if (bloqueado($par, 5) || bloqueado("ip:$ip", 20)) {
        return 'Muitas tentativas. Aguarde 15 minutos.';
    }
    $u = q('SELECT * FROM usuarios WHERE login = ?', [$login])->fetch();
    // Sem usuário, verifica um hash falso: a resposta leva o mesmo tempo e não revela quem existe.
    static $falso = null;
    $hash = $u['senha_hash'] ?? ($falso ??= password_hash(random_bytes(16), algoritmo_senha()));
    if (!password_verify(substr($senha, 0, 200), $hash) || !$u || !$u['ativo']) {
        registrar_tentativa($par);
        registrar_tentativa("ip:$ip");
        return 'Usuário ou senha inválidos.';
    }
    q('DELETE FROM tentativas WHERE chave = ?', [$par]);
    abrir_sessao();
    session_regenerate_id(true);
    $_SESSION = ['uid' => $u['id'], 'versao' => $u['versao_sessao'], 'inicio' => time(), 'visto' => time(), 'csrf' => bin2hex(random_bytes(32))];
    if (password_needs_rehash($u['senha_hash'], algoritmo_senha())) {
        q('UPDATE usuarios SET senha_hash = ? WHERE id = ?', [password_hash($senha, algoritmo_senha()), $u['id']]);
    }
    q('UPDATE usuarios SET ultimo_acesso = ? WHERE id = ?', [agora(), $u['id']]);
    return null;
}

function sair(): void
{
    abrir_sessao();
    $_SESSION = [];
    session_regenerate_id(true);
}

function validar_senha(string $senha): ?string
{
    if (mb_strlen($senha) < SENHA_MINIMA) {
        return 'A senha precisa ter pelo menos ' . SENHA_MINIMA . ' caracteres.';
    }
    if (strlen($senha) > 72 && algoritmo_senha() === PASSWORD_BCRYPT) {
        return 'Use uma senha com até 72 caracteres.';
    }
    return null;
}

function criar_usuario(string $login, string $nome, string $senha, bool $admin): ?string
{
    $login = mb_strtolower(trim($login));
    $nome = trim($nome);
    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $login)) {
        return 'Login: de 3 a 40 letras minúsculas, números, ponto, hífen ou sublinhado.';
    }
    if ($nome === '') {
        return 'Informe o nome.';
    }
    if ($erro = validar_senha($senha)) {
        return $erro;
    }
    if (q('SELECT 1 FROM usuarios WHERE login = ?', [$login])->fetch()) {
        return 'Esse login já existe.';
    }
    q('INSERT INTO usuarios (login, nome, senha_hash, admin, criado_em) VALUES (?, ?, ?, ?, ?)',
        [$login, $nome, password_hash($senha, algoritmo_senha()), (int) $admin, agora()]);
    return null;
}
