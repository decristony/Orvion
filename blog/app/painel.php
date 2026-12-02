<?php
declare(strict_types=1);

// Painel dos editores: ajusta o post (texto e imagens). Não altera a estrutura da revista.

require __DIR__ . '/seguranca.php';
require_once __DIR__ . '/textos_pc.php';
require __DIR__ . '/conteudo.php';
require __DIR__ . '/linkedin_conteudo.php';
require __DIR__ . '/linkedin_api.php';
require __DIR__ . '/painel_linkedin.php';

cabecalhos_painel();
$metodo = $_SERVER['REQUEST_METHOD'];
$rota = trim(substr($caminho, strlen('/painel')), '/');

if ($metodo === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    http_response_code(413);
    exit('Os arquivos enviados são grandes demais para o servidor. Volte e envie uma imagem menor.');
}

// O cookie é SameSite=Strict e não acompanha a volta do LinkedIn. Esta página recarrega o mesmo
// endereço a partir do próprio site, sem criar sessão nova, e aí o cookie é enviado.
if ($rota === 'linkedin/retorno' && empty($_COOKIE['orv_painel']) && !isset($_GET['volta'])) {
    $destino = base() . '/painel/linkedin/retorno?' . http_build_query($_GET + ['volta' => 1]);
    echo '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . e($destino) . '"><p>Voltando ao painel...</p>';
    exit;
}

function aviso(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

$sem_usuarios = !q('SELECT 1 FROM usuarios LIMIT 1')->fetch();

$chave_instalacao = (string) cfg('chave_instalacao');
if ($sem_usuarios && strlen($chave_instalacao) < 16) {
    $arquivo = pasta_dados() . '/instalacao.txt';
    if (!is_file($arquivo)) {
        file_put_contents($arquivo, bin2hex(random_bytes(24)), LOCK_EX);
    }
    $chave_instalacao = trim((string) file_get_contents($arquivo));
}

// Primeiro acesso: só existe enquanto não há nenhum editor e exige a chave do config.php.
if ($rota === 'instalar') {
    if (!$sem_usuarios || strlen($chave_instalacao) < 16) {
        http_response_code(404);
        exit('Não disponível.');
    }
    $erro = null;
    if ($metodo === 'POST') {
        exigir_csrf();
        $ip = 'instalar:' . ($_SERVER['REMOTE_ADDR'] ?? '?');
        if (bloqueado($ip, 5)) {
            $erro = 'Muitas tentativas. Aguarde 15 minutos.';
        } elseif (!hash_equals($chave_instalacao, $informada = trim((string) ($_POST['chave'] ?? '')))
            && !hash_equals((string) cfg('chave_instalacao_hash'), hash('sha256', $informada))) {
            registrar_tentativa($ip);
            $erro = 'Chave de instalação incorreta.';
        } else {
            $erro = criar_usuario((string) ($_POST['login'] ?? ''), (string) ($_POST['nome'] ?? ''), (string) ($_POST['senha'] ?? ''), true);
            if (!$erro) {
                @unlink(pasta_dados() . '/instalacao.txt');
                aviso('Editor criado. Entre com o seu login.');
                ir('/painel/entrar');
            }
        }
    }
    view('painel/entrar', ['modo' => 'instalar', 'erro' => $erro]);
    exit;
}

// Recuperação: chave de uso único, para quando nenhum administrador consegue entrar.
if ($rota === 'recuperar') {
    $resumo = (string) cfg('chave_recuperacao_hash');
    $usadas = pasta_dados() . '/recuperacoes-usadas.txt';
    if (strlen($resumo) !== 64 || (is_file($usadas) && str_contains((string) file_get_contents($usadas), $resumo))) {
        http_response_code(404);
        exit('Não disponível.');
    }
    $erro = null;
    if ($metodo === 'POST') {
        exigir_csrf();
        $ip = 'recuperar:' . ($_SERVER['REMOTE_ADDR'] ?? '?');
        $login = mb_strtolower(trim((string) ($_POST['login'] ?? '')));
        $nova = (string) ($_POST['senha'] ?? '');
        if (bloqueado($ip, 5)) {
            $erro = 'Muitas tentativas. Aguarde 15 minutos.';
        } elseif (!hash_equals($resumo, hash('sha256', trim((string) ($_POST['chave'] ?? ''))))) {
            registrar_tentativa($ip);
            $erro = 'Chave de recuperação incorreta.';
        } elseif (!($alvo = q('SELECT id FROM usuarios WHERE login = ?', [$login])->fetchColumn())) {
            $erro = 'Esse usuário não existe. Confira o login (letras minúsculas).';
        } elseif ($erro = validar_senha($nova)) {
            // mensagem já preenchida
        } else {
            q('UPDATE usuarios SET senha_hash = ?, ativo = 1, versao_sessao = versao_sessao + 1 WHERE id = ?', [password_hash($nova, algoritmo_senha()), $alvo]);
            q('DELETE FROM tentativas WHERE chave LIKE ?', ['par:%:' . $login]);
            file_put_contents($usadas, $resumo . "\n", FILE_APPEND | LOCK_EX);   // a chave não vale de novo
            aviso('Senha redefinida. Entre com a nova senha.');
            ir('/painel/entrar');
        }
    }
    view('painel/entrar', ['modo' => 'recuperar', 'erro' => $erro]);
    exit;
}

if ($rota === 'entrar') {
    if ($sem_usuarios) {
        ir('/painel/instalar');      // primeiro acesso: ainda não há editor
    }
    $erro = null;
    if ($metodo === 'POST') {
        exigir_csrf();
        $erro = entrar((string) ($_POST['login'] ?? ''), (string) ($_POST['senha'] ?? ''));
        if (!$erro) {
            ir('/painel');
        }
        http_response_code(401);
    } elseif (usuario()) {
        ir('/painel');
    }
    view('painel/entrar', ['modo' => 'entrar', 'erro' => $erro]);
    exit;
}

// material de compartilhamento para o editor que está lendo a revista
if ($rota === 'compartilhar') {
    header('Content-Type: application/json; charset=utf-8');
    // sem o cookie do painel não abre sessão: visitante comum não ganha cookie
    $eu = empty($_COOKIE['orv_painel']) ? null : usuario();
    $post = $eu ? q('SELECT * FROM posts WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetch() : false;
    if (!$post) {
        http_response_code($eu ? 404 : 401);
        exit('{}');
    }
    $filho = li_registro((int) $post['id']) ?? li_sincronizar((int) $post['id']);
    $texto = li_mostrar($filho['texto'], $post);
    $conta = li_configurado() ? li_conta($eu['id']) : null;
    $minha = null;
    $outros = [];
    foreach (li_publicacoes((int) $post['id']) as $p) {
        $dia = local($p['publicado_em'])->format('d/m/Y');
        if ($p['usuario_id'] === $eu['id']) {
            $minha = $dia;
        } else {
            $outros[] = $p['nome'] . ' já publicou em ' . $dia . '.';
        }
    }
    exit(json_encode([
        'configurado' => li_configurado(),
        'conta' => $conta['nome'] ?? null,
        'publicado' => $minha,
        'outros' => implode(' ', $outros),
        'csrf' => csrf(),
        'publicar' => base() . '/painel/publicar',
        'texto' => $texto,
        'imagem' => base() . $filho['imagem'],
        'abrir' => 'https://www.linkedin.com/feed/?shareActive=true&text=' . rawurlencode($texto),
        'editar' => base() . '/painel/post/' . $post['id'],
        'tela' => base() . '/painel/post/' . $post['id'] . '/linkedin',
        'termos' => base() . url_legal('pt', 'termos'),
        'privacidade' => base() . url_legal('pt', 'privacidade'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

$eu = usuario() ?? ir('/painel/entrar');
if ($metodo === 'POST') {
    exigir_csrf();
}

// publicar pelo quadro da matéria (o CSRF já foi conferido acima)
if ($rota === 'publicar' && $metodo === 'POST') {
    $post = q('SELECT * FROM posts WHERE id = ?', [(int) ($_POST['id'] ?? 0)])->fetch();
    [$publicou, $mensagem] = $post ? li_enviar($post, $eu, !empty($_POST['de_novo'])) : [false, 'Matéria não encontrada.'];
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($publicou ? 200 : 409);
    exit(json_encode(['publicado' => $publicou, 'mensagem' => $mensagem], JSON_UNESCAPED_UNICODE));
}

if ($rota === 'sair' && $metodo === 'POST') {
    sair();
    ir('/painel/entrar');
}

if (str_starts_with($rota, 'linkedin/')) {
    li_rotas($rota, $metodo, $eu);
}

if ($rota === '') {
    $lang = isset(IDIOMAS[$_GET['lang'] ?? '']) ? $_GET['lang'] : '';
    $busca = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
    $sql = 'SELECT id, lang, slug, titulo, categoria, status, posts.publicado_em, editado_por, l.li_em AS no_linkedin FROM posts
        LEFT JOIN (SELECT post_id, publicado_em AS li_em FROM linkedin) l ON l.post_id = posts.id WHERE 1';
    $p = [];
    if ($lang) {
        $sql .= ' AND lang = ?';
        $p[] = $lang;
    }
    if ($busca !== '') {
        $sql .= ' AND (instr(lower(titulo), lower(?)) > 0 OR instr(slug, lower(?)) > 0)';
        array_push($p, $busca, $busca);
    }
    $posts = q($sql . ' ORDER BY COALESCE(posts.publicado_em, criado_em) DESC LIMIT 200', $p)->fetchAll();
    view('painel/lista', compact('eu', 'posts', 'lang', 'busca'));
    exit;
}

if (preg_match('~^post/(\d+)(/previa|/linkedin)?$~', $rota, $m)) {
    $post = q('SELECT * FROM posts WHERE id = ?', [(int) $m[1]])->fetch();
    if (!$post) {
        http_response_code(404);
        exit('Post não encontrado.');
    }
    if (($m[2] ?? '') === '/linkedin') {
        li_tela($post, $metodo, $eu);
    }
    if (!empty($m[2])) {
        cabecalhos_painel("'none'");
        $GLOBALS['config']['adsense']['ativo'] = false;
        view('artigo', ['lang' => $post['lang'], 'post' => $post, 'previa' => true]);
        exit;
    }
    if ($metodo === 'POST') {
        salvar_post($post, $eu);
        ir('/painel/post/' . $post['id']);
    }
    view('painel/editar', ['eu' => $eu, 'post' => $post, 'imagens' => imagens_do_html($post['html'])]);
    exit;
}

if ($rota === 'conta') {
    if ($metodo === 'POST') {
        $atual = q('SELECT senha_hash FROM usuarios WHERE id = ?', [$eu['id']])->fetchColumn();
        $nova = (string) ($_POST['nova'] ?? '');
        $chave = 'conta:' . $eu['id'];
        if (bloqueado($chave, 5)) {
            aviso('Muitas tentativas. Aguarde 15 minutos.', 'erro');
        } elseif (!password_verify((string) ($_POST['atual'] ?? ''), $atual)) {
            registrar_tentativa($chave);
            aviso('Senha atual incorreta.', 'erro');
        } elseif ($erro = validar_senha($nova)) {
            aviso($erro, 'erro');
        } elseif ($nova !== ($_POST['confirma'] ?? '')) {
            aviso('A confirmação não confere.', 'erro');
        } else {
            // muda a versão: derruba as outras sessões abertas deste usuário
            q('UPDATE usuarios SET senha_hash = ?, versao_sessao = versao_sessao + 1 WHERE id = ?', [password_hash($nova, algoritmo_senha()), $eu['id']]);
            session_regenerate_id(true);
            $_SESSION['versao'] = $eu['versao_sessao'] + 1;
            aviso('Senha alterada.');
        }
        ir('/painel/conta');
    }
    view('painel/conta', compact('eu'));
    exit;
}

if ($rota === 'newsletter') {
    if (!$eu['admin']) {
        http_response_code(403);
        exit('Só o administrador acessa esta página.');
    }
    if ($metodo === 'POST' && ($_POST['acao'] ?? '') === 'remover') {
        q('DELETE FROM assinantes WHERE email = ?', [(string) ($_POST['email'] ?? '')]);
        aviso('E-mail removido da lista.');
        ir('/painel/newsletter');
    }
    if ($metodo === 'POST' && ($_POST['acao'] ?? '') === 'baixar') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="assinantes.csv"');
        $saida = fopen('php://output', 'w');
        fputcsv($saida, ['email', 'idioma', 'consentiu_em_utc']);
        foreach (q('SELECT email, lang, consentiu_em FROM assinantes ORDER BY consentiu_em') as $linha) {
            // um "=" no começo seria executado como fórmula pela planilha
            fputcsv($saida, array_map(fn($v) => preg_match('/^[=+\-@]/', $v) ? "'$v" : $v, array_values($linha)));
        }
        exit;
    }
    view('painel/newsletter', ['eu' => $eu, 'total' => (int) q('SELECT COUNT(*) FROM assinantes')->fetchColumn(),
        'lista' => q('SELECT * FROM assinantes ORDER BY consentiu_em DESC LIMIT 200')->fetchAll()]);
    exit;
}

if ($rota === 'acessos') {
    if (!$eu['admin']) {
        http_response_code(403);
        exit('Só o administrador acessa esta página.');
    }
    if ($metodo === 'POST') {
        $acao = (string) ($_POST['acao'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        if ($acao === 'criar') {
            $erro = criar_usuario((string) ($_POST['login'] ?? ''), (string) ($_POST['nome'] ?? ''), (string) ($_POST['senha'] ?? ''), !empty($_POST['admin']));
            aviso($erro ?? 'Editor criado.', $erro ? 'erro' : 'ok');
        } elseif ($acao === 'alternar' && $id !== $eu['id']) {
            q('UPDATE usuarios SET ativo = 1 - ativo, versao_sessao = versao_sessao + 1 WHERE id = ?', [$id]);
            aviso('Acesso atualizado.');
        } elseif ($acao === 'senha' && $id !== $eu['id']) {
            // confirma a senha de quem está trocando; a do outro editor nunca aparece
            $chave = 'conta:' . $eu['id'];
            $nova = (string) ($_POST['nova'] ?? '');
            $alvo = q('SELECT login FROM usuarios WHERE id = ?', [$id])->fetchColumn();
            if (bloqueado($chave, 5)) {
                aviso('Muitas tentativas. Aguarde 15 minutos.', 'erro');
            } elseif (!password_verify((string) ($_POST['atual'] ?? ''), (string) q('SELECT senha_hash FROM usuarios WHERE id = ?', [$eu['id']])->fetchColumn())) {
                registrar_tentativa($chave);
                aviso('A sua senha não confere. Nada foi alterado.', 'erro');
            } elseif ($alvo === false) {
                aviso('Editor não encontrado.', 'erro');
            } elseif ($erro = validar_senha($nova)) {
                aviso($erro, 'erro');
            } else {
                // derruba as sessões abertas dele e libera o login se estava bloqueado por tentativas
                q('UPDATE usuarios SET senha_hash = ?, versao_sessao = versao_sessao + 1 WHERE id = ?', [password_hash($nova, algoritmo_senha()), $id]);
                q("DELETE FROM tentativas WHERE chave LIKE ?", ['par:%:' . $alvo]);
                aviso("Senha de $alvo redefinida. Passe a nova senha por um meio privado; ele pode trocá-la em Minha senha.");
            }
        } elseif ($acao === 'token') {
            $token = 'orv_' . bin2hex(random_bytes(32));
            $nome = mb_substr(trim((string) ($_POST['nome'] ?? '')), 0, 40) ?: 'automação';
            q('INSERT INTO tokens (nome, hash, criado_em) VALUES (?, ?, ?)', [$nome, hash('sha256', $token), agora()]);
            $_SESSION['token_novo'] = $token;
        } elseif ($acao === 'revogar') {
            q('DELETE FROM tokens WHERE id = ?', [$id]);
            aviso('Chave revogada.');
        }
        ir('/painel/acessos');
    }
    $token_novo = $_SESSION['token_novo'] ?? null;
    unset($_SESSION['token_novo']);
    view('painel/acessos', ['eu' => $eu, 'token_novo' => $token_novo,
        'usuarios' => q('SELECT id, login, nome, admin, ativo, ultimo_acesso FROM usuarios ORDER BY nome')->fetchAll(),
        'tokens' => q('SELECT id, nome, criado_em, ultimo_uso FROM tokens ORDER BY id')->fetchAll()]);
    exit;
}

http_response_code(404);
exit('Página não encontrada.');

function salvar_post(array $post, array $eu): void
{
    if (($_POST['versao'] ?? '') !== $post['atualizado_em']) {
        aviso('Este post mudou depois que você o abriu (outro editor ou a automação). Nada foi salvo: copie sua alteração e recarregue.', 'erro');
        return;
    }
    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    if ($titulo === '') {
        aviso('O título não pode ficar vazio. Nada foi salvo.', 'erro');
        return;
    }
    $html = limpar_html((string) ($_POST['html'] ?? ''));
    $capa = $post['imagem'];
    $removidas = [];
    $erros = [];
    $acao = (string) ($_POST['acao'] ?? 'salvar');
    $base = $post['slug'];

    $enviado = fn(string $campo) => ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $tentar = function (string $campo) use (&$erros, $base): ?string {
        try {
            return guardar_imagem($_FILES[$campo], $base);
        } catch (RuntimeException $ex) {
            $erros[] = $ex->getMessage();
            return null;
        }
    };

    // capa
    if ($acao === 'excluir-capa') {
        $removidas[] = $capa;
        $capa = '';
    } elseif ($enviado('capa') && ($nova = $tentar('capa'))) {
        $removidas[] = $capa;
        $capa = $nova;
    }
    // imagens do texto: cada uma identificada pelo endereço atual
    foreach ((array) ($_POST['src'] ?? []) as $n => $src) {
        $n = (int) $n;
        if ($acao === "excluir:$n") {
            $html = alterar_imagem_html($html, (string) $src, null);
            $removidas[] = (string) $src;
        } elseif ($enviado("trocar_$n") && ($nova = $tentar("trocar_$n"))) {
            $html = alterar_imagem_html($html, (string) $src, $nova);
            $removidas[] = (string) $src;
        }
    }
    if ($enviado('nova') && ($nova = $tentar('nova'))) {
        $alt = e(trim((string) ($_POST['nova_alt'] ?? '')));
        $html .= "\n<figure><img src=\"$nova\" alt=\"$alt\" loading=\"lazy\"></figure>";
    }

    $status = ($_POST['status'] ?? '') === 'publicado' ? 'publicado' : 'rascunho';
    $publicado = $post['publicado_em'] ?: ($status === 'publicado' ? agora() : null);
    $resumo = trim((string) ($_POST['resumo'] ?? ''));
    q('UPDATE posts SET titulo = ?, resumo = ?, html = ?, imagem = ?, imagem_alt = ?, status = ?, publicado_em = ?, atualizado_em = ?, editado_por = ? WHERE id = ?',
        [$titulo, $resumo, $html, $capa, trim((string) ($_POST['imagem_alt'] ?? '')), $status, $publicado, nova_versao($post), $eu['id'], $post['id']]);
    foreach ($removidas as $url) {
        apagar_se_orfa($url);
    }
    li_sincronizar((int) $post['id']);      // o post filho acompanha título e capa
    aviso($erros ? 'Texto salvo, mas: ' . implode(' ', array_unique($erros)) : 'Salvo.', $erros ? 'erro' : 'ok');
}

/** atualizado_em serve de versão: precisa mudar mesmo em dois salvamentos no mesmo segundo. */
function nova_versao(array $post): string
{
    $agora = agora();
    return $agora > $post['atualizado_em'] ? $agora : gmdate('Y-m-d H:i:s', strtotime($post['atualizado_em'] . ' UTC') + 1);
}
