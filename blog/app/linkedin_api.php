<?php
declare(strict_types=1);

// Conexão com o LinkedIn: OAuth 2.0 e publicação no perfil do editor.
// Referência: learn.microsoft.com/linkedin (consumer: "Share on LinkedIn" e "Sign In with OpenID Connect").

const LI_ESCOPOS = 'openid profile w_member_social';

function li_cfg(string $chave): string
{
    $li = cfg('linkedin', []);
    // endereços alternativos só existem para testes, com depurar ligado
    if ($chave === 'auth_url') {
        return cfg('depurar') && !empty($li['auth_url']) ? $li['auth_url'] : 'https://www.linkedin.com/oauth/v2';
    }
    if ($chave === 'api_url') {
        return cfg('depurar') && !empty($li['api_url']) ? $li['api_url'] : 'https://api.linkedin.com';
    }
    $valor = (string) ($li[$chave] ?? '');
    return $valor !== '' ? $valor : (string) (li_app_salvo()[$chave] ?? '');   // config.php tem prioridade
}

/** Dados do app salvos pelo painel, na pasta de dados (fora do public_html no servidor). */
function li_app_arquivo(): string
{
    return pasta_dados() . '/linkedin-app.json';
}

function li_app_salvo(): array
{
    return is_file(li_app_arquivo()) ? (json_decode((string) file_get_contents(li_app_arquivo()), true) ?: []) : [];
}

/** Segredo em branco mantém o que já estava. A chave que cifra os tokens nasce na primeira vez. */
function li_app_salvar(string $id, string $segredo): void
{
    $app = li_app_salvo();
    $app['client_id'] = $id;
    if ($segredo !== '') {
        $app['client_secret'] = $segredo;
    }
    $app['chave_cifra'] ??= bin2hex(random_bytes(32));
    file_put_contents(li_app_arquivo(), json_encode($app), LOCK_EX);
    @chmod(li_app_arquivo(), 0600);
}

function li_configurado(): bool
{
    return li_cfg('client_id') !== '' && li_cfg('client_secret') !== '' && strlen(li_cfg('chave_cifra')) >= 32;
}

/** O que o servidor precisa para publicar: [item, está certo, como resolver]. */
function li_diagnostico(bool $conectado): array
{
    return [
        ['Extensões do PHP (curl e sodium)', function_exists('curl_init') && function_exists('sodium_crypto_secretbox'), 'Ative curl e sodium no hPanel, em Configuração PHP.'],
        ['Client ID do app', li_cfg('client_id') !== '', 'Preencha no menu LinkedIn do painel.'],
        ['Client Secret do app', li_cfg('client_secret') !== '', 'Preencha no menu LinkedIn do painel.'],
        ['Chave que protege os tokens (32+ caracteres)', strlen(li_cfg('chave_cifra')) >= 32, 'É criada sozinha ao salvar o app no menu LinkedIn.'],
        ['Endereço com HTTPS', str_starts_with(cfg('url'), 'https://'), 'O LinkedIn exige HTTPS no endereço de retorno.'],
        ['Sua conta conectada', $conectado, 'Depois dos itens acima, use o botão azul desta tela para conectar a conta.'],
    ];
}

function li_retorno(): string
{
    return cfg('url') . '/painel/linkedin/retorno';
}

function li_cifrar(string $texto): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($texto, $nonce, hash('sha256', li_cfg('chave_cifra'), true)));
}

function li_decifrar(string $cifrado): ?string
{
    $bruto = base64_decode($cifrado, true) ?: '';
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    if (strlen($bruto) <= $n) {
        return null;
    }
    $texto = sodium_crypto_secretbox_open(substr($bruto, $n), substr($bruto, 0, $n), hash('sha256', li_cfg('chave_cifra'), true));
    return $texto === false ? null : $texto;
}

/** [status, cabeçalhos em minúsculas, corpo] */
function li_http(string $metodo, string $url, array $cabecalhos, ?string $corpo = null): array
{
    $recebidos = [];
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => $cabecalhos,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_HEADERFUNCTION => function ($c, $linha) use (&$recebidos) {
            $par = explode(':', $linha, 2);
            if (count($par) === 2) {
                $recebidos[strtolower(trim($par[0]))] = trim($par[1]);
            }
            return strlen($linha);
        },
    ]);
    if ($corpo !== null) {
        curl_setopt($c, CURLOPT_POSTFIELDS, $corpo);
    }
    $resposta = curl_exec($c);
    if ($resposta === false) {
        $erro = curl_error($c);
        curl_close($c);
        throw new RuntimeException("Não consegui falar com o LinkedIn: $erro");
    }
    $status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    curl_close($c);
    return [$status, $recebidos, (string) $resposta];
}

function li_falha(string $etapa, int $status, string $corpo): never
{
    $d = json_decode($corpo, true);
    $msg = $d['message'] ?? $d['error_description'] ?? '';
    error_log("LinkedIn $etapa: HTTP $status $msg");          // sem token nem segredo no log
    throw new RuntimeException("O LinkedIn recusou ($etapa, código $status)." . ($msg ? ' ' . mb_substr($msg, 0, 200) : ''));
}

function li_url_autorizacao(string $estado): string
{
    return li_cfg('auth_url') . '/authorization?' . http_build_query([
        'response_type' => 'code', 'client_id' => li_cfg('client_id'), 'redirect_uri' => li_retorno(),
        'state' => $estado, 'scope' => LI_ESCOPOS,
    ], '', '&', PHP_QUERY_RFC3986);
}

/** Troca o código pelo token e guarda a conta (token cifrado) para este editor. */
function li_conectar(int $usuario_id, string $codigo): string
{
    [$status, , $corpo] = li_http('POST', li_cfg('auth_url') . '/accessToken', ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query(['grant_type' => 'authorization_code', 'code' => $codigo, 'redirect_uri' => li_retorno(),
            'client_id' => li_cfg('client_id'), 'client_secret' => li_cfg('client_secret')]));
    $t = json_decode($corpo, true);
    if ($status !== 200 || empty($t['access_token'])) {
        li_falha('autorização', $status, $corpo);
    }
    [$status, , $corpo] = li_http('GET', li_cfg('api_url') . '/v2/userinfo', ['Authorization: Bearer ' . $t['access_token']]);
    $eu = json_decode($corpo, true);
    if ($status !== 200 || empty($eu['sub'])) {
        li_falha('identificação', $status, $corpo);
    }
    $nome = (string) ($eu['name'] ?? 'conta do LinkedIn');
    q('INSERT INTO linkedin_contas (usuario_id, sub, nome, token_cifrado, expira_em) VALUES (?, ?, ?, ?, ?)
       ON CONFLICT(usuario_id) DO UPDATE SET sub = excluded.sub, nome = excluded.nome, token_cifrado = excluded.token_cifrado, expira_em = excluded.expira_em',
        [$usuario_id, $eu['sub'], $nome, li_cifrar($t['access_token']), time() + (int) ($t['expires_in'] ?? 0)]);
    return $nome;
}

function li_conta(int $usuario_id): ?array
{
    $c = q('SELECT * FROM linkedin_contas WHERE usuario_id = ?', [$usuario_id])->fetch();
    return $c && $c['expira_em'] > time() + 60 ? $c : null;
}

/** Envia a imagem e cria o post público. Devolve o identificador (urn) do post. */
function li_publicar(array $conta, string $texto, string $arquivo, string $titulo): string
{
    $token = li_decifrar($conta['token_cifrado']);
    if ($token === null) {
        throw new RuntimeException('Não consegui ler a conexão salva. Desconecte e conecte de novo.');
    }
    $autor = 'urn:li:person:' . $conta['sub'];
    $api = li_cfg('api_url');
    $json = ['Authorization: Bearer ' . $token, 'Content-Type: application/json', 'X-Restli-Protocol-Version: 2.0.0'];

    [$status, , $corpo] = li_http('POST', "$api/v2/assets?action=registerUpload", $json, json_encode(['registerUploadRequest' => [
        'recipes' => ['urn:li:digitalmediaRecipe:feedshare-image'],
        'owner' => $autor,
        'serviceRelationships' => [['relationshipType' => 'OWNER', 'identifier' => 'urn:li:userGeneratedContent']],
    ]]));
    $v = json_decode($corpo, true)['value'] ?? [];
    $envio = $v['uploadMechanism']['com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest']['uploadUrl'] ?? '';
    $ativo = $v['asset'] ?? '';
    if ($status !== 200 || !$envio || !$ativo) {
        li_falha('registro da imagem', $status, $corpo);
    }
    // o token só é enviado a endereços do próprio LinkedIn
    $destino = parse_url($envio);
    $confiavel = ($destino['scheme'] ?? '') === 'https' && preg_match('/(^|\.)linkedin\.com$/i', $destino['host'] ?? '');
    if (!$confiavel && !(cfg('depurar') && str_starts_with($envio, $api . '/'))) {
        throw new RuntimeException('Endereço de envio inesperado. Nada foi publicado.');
    }
    [$status, , $corpo] = li_http('POST', $envio, ['Authorization: Bearer ' . $token, 'Content-Type: application/octet-stream'], file_get_contents($arquivo));
    if ($status < 200 || $status > 299) {
        li_falha('envio da imagem', $status, $corpo);
    }

    [$status, $cab, $corpo] = li_http('POST', "$api/v2/ugcPosts", $json, json_encode([
        'author' => $autor,
        'lifecycleState' => 'PUBLISHED',
        'specificContent' => ['com.linkedin.ugc.ShareContent' => [
            'shareCommentary' => ['text' => $texto],
            'shareMediaCategory' => 'IMAGE',
            'media' => [['status' => 'READY', 'media' => $ativo, 'title' => ['text' => mb_substr($titulo, 0, 200)]]],
        ]],
        'visibility' => ['com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'],
    ], JSON_UNESCAPED_UNICODE));
    if ($status !== 201) {
        li_falha('publicação', $status, $corpo);
    }
    return $cab['x-restli-id'] ?? '';
}
