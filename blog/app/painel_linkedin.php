<?php
declare(strict_types=1);

// Telas e ações de compartilhamento. Incluído por painel.php, já com o editor autenticado ($eu).

function li_rotas(string $rota, string $metodo, array $eu): void
{
    // só por formulário (com CSRF) e com o aceite marcado
    if ($rota === 'linkedin/conectar') {
        $id = (int) ($_POST['post'] ?? 0);
        $tela = $id ? "/painel/post/$id/linkedin" : '/painel';
        if ($metodo !== 'POST' || empty($_POST['aceite'])) {
            aviso('Para conectar o LinkedIn, marque que aceita os Termos de Uso e a Política de Privacidade.', 'erro');
            ir($tela);
        }
        if (!li_configurado()) {
            aviso('O LinkedIn ainda não foi configurado no servidor.', 'erro');
            ir('/painel');
        }
        $estado = bin2hex(random_bytes(24));
        $_SESSION['li_estado'] = $estado;
        $_SESSION['li_volta'] = $id;
        q('INSERT INTO aceites (usuario_id, versao, quando) VALUES (?, ?, ?)', [$eu['id'], LEGAL_VERSAO, agora()]);
        // página de passagem: o painel só permite formulários para o próprio site (CSP form-action)
        $destino = e(li_url_autorizacao($estado));
        echo '<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=' . $destino . '">'
            . '<p><a href="' . $destino . '">Continuar para o LinkedIn</a></p>';
        exit;
    }
    if ($rota === 'linkedin/retorno') {
        $estado = $_SESSION['li_estado'] ?? '';
        $volta = !empty($_SESSION['li_volta']) ? '/painel/post/' . (int) $_SESSION['li_volta'] . '/linkedin' : '/painel';
        unset($_SESSION['li_estado'], $_SESSION['li_volta']);
        if ($estado === '' || !hash_equals($estado, (string) ($_GET['state'] ?? ''))) {
            aviso('Retorno do LinkedIn inválido. Tente conectar de novo.', 'erro');
        } elseif (empty($_GET['code'])) {
            aviso('A autorização foi cancelada no LinkedIn.', 'erro');
        } else {
            try {
                aviso('LinkedIn conectado como ' . li_conectar($eu['id'], (string) $_GET['code']) . '.');
            } catch (RuntimeException $ex) {
                aviso($ex->getMessage(), 'erro');
            }
        }
        ir($volta);
    }
    if ($rota === 'linkedin/desconectar' && $metodo === 'POST') {
        q('DELETE FROM linkedin_contas WHERE usuario_id = ?', [$eu['id']]);
        aviso('Conta do LinkedIn desconectada.');
        $id = (int) ($_POST['post'] ?? 0);
        ir($id ? "/painel/post/$id/linkedin" : '/painel');
    }
}

function li_tela(array $post, string $metodo, array $eu): void
{
    $no_ar = $post['status'] === 'publicado' && $post['publicado_em'] <= agora();
    $r = li_sincronizar((int) $post['id']);
    if ($metodo === 'POST') {
        li_acao($post, $r, $eu, $no_ar);
        ir('/painel/post/' . $post['id'] . '/linkedin');
    }
    view('painel/linkedin', ['eu' => $eu, 'post' => $post, 'r' => $r, 'no_ar' => $no_ar,
        'texto' => li_mostrar($r['texto'], $post), 'conta' => li_configurado() ? li_conta($eu['id']) : null,
        'configurado' => li_configurado()]);
    exit;
}

function li_acao(array $post, array $r, array $eu, bool $no_ar): void
{
    $acao = (string) ($_POST['acao'] ?? 'salvar');
    $id = (int) $post['id'];

    if ($acao === 'modelo-isca' || $acao === 'modelo-curta') {
        q('UPDATE linkedin SET texto = ?, texto_manual = 1 WHERE post_id = ?', [li_texto($post, substr($acao, 7)), $id]);
        aviso('Texto gerado de novo.');
        return;
    }
    if ($acao === 'imagem-auto') {
        // volta à capa da matéria, mantendo a palavra do topo e o gancho
        q("UPDATE linkedin SET imagem_manual = 0, foto = '', origem = '' WHERE post_id = ?", [$id]);
        li_sincronizar($id);
        apagar_se_orfa($r['imagem']);
        apagar_se_orfa($r['foto']);
        aviso('Cartão gerado de novo com a capa da matéria.');
        return;
    }

    // salvar e publicar guardam antes o que está na tela
    $texto = trim((string) ($_POST['texto'] ?? ''));
    if ($texto === '' || mb_strlen($texto) > LI_MAX) {
        aviso('O texto precisa ter entre 1 e ' . LI_MAX . ' caracteres. Nada foi salvo.', 'erro');
        return;
    }
    $guardado = li_guardar($texto, $post);
    if ($guardado !== $r['texto']) {
        q('UPDATE linkedin SET texto = ?, texto_manual = 1 WHERE post_id = ?', [$guardado, $id]);
    }
    $selo = mb_substr(trim((string) ($_POST['selo'] ?? $r['selo'])), 0, LI_SELO_MAX);
    $chamada = mb_substr(trim((string) ($_POST['chamada'] ?? $r['chamada'])), 0, LI_CHAMADA_MAX);
    if ($chamada === '') {
        aviso('O gancho da imagem não pode ficar vazio.', 'erro');
        return;
    }
    if ($selo !== $r['selo'] || $chamada !== $r['chamada']) {
        q('UPDATE linkedin SET selo = ?, chamada = ?, arte_manual = 1, imagem_manual = 0 WHERE post_id = ?', [$selo, $chamada, $id]);
    }
    // "foto" = fundo do cartão; "arte" = imagem pronta, usada como está
    foreach (['foto' => 'foto', 'arte' => 'imagem'] as $campo => $coluna) {
        if (($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        try {
            $nova = guardar_imagem($_FILES[$campo], 'li-' . $campo . '-' . $post['slug']);
        } catch (RuntimeException $ex) {
            aviso($ex->getMessage(), 'erro');
            return;
        }
        $antiga = $r[$coluna];
        q("UPDATE linkedin SET $coluna = ?, imagem_manual = ? WHERE post_id = ?", [$nova, (int) ($campo === 'arte'), $id]);
        apagar_se_orfa($antiga);
    }
    $imagem = li_sincronizar($id)['imagem'];
    if ($acao !== 'publicar') {
        aviso('Salvo.');
        return;
    }

    if (!$no_ar) {
        aviso('A matéria ainda não está no ar: o link levaria a uma página inexistente.', 'erro');
        return;
    }
    $conta = li_configurado() ? li_conta($eu['id']) : null;
    if (!$conta) {
        aviso('Conecte o LinkedIn antes de publicar.', 'erro');
        return;
    }
    if ($r['publicado_em'] && empty($_POST['de_novo'])) {
        aviso('Essa matéria já foi publicada no LinkedIn. Marque "publicar de novo" se quiser repetir.', 'erro');
        return;
    }
    // trava contra clique duplo
    $trava = q('UPDATE linkedin SET enviando_desde = ? WHERE post_id = ? AND enviando_desde < ?', [time(), $id, time() - 180]);
    if ($trava->rowCount() !== 1) {
        aviso('Já existe um envio em andamento para essa matéria.', 'erro');
        return;
    }
    try {
        $urn = li_publicar($conta, li_mostrar($guardado, $post), pasta_publica() . $imagem, $post['titulo']);
        q('UPDATE linkedin SET urn = ?, publicado_em = ?, publicado_por = ? WHERE post_id = ?', [$urn, agora(), $eu['id'], $id]);
        aviso('Publicado no LinkedIn.');
    } catch (RuntimeException $ex) {
        aviso($ex->getMessage(), 'erro');
    } finally {
        q('UPDATE linkedin SET enviando_desde = 0 WHERE post_id = ?', [$id]);
    }
}
