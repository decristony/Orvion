<?php
declare(strict_types=1);

// Matérias que vêm no pacote. Entram as que ainda não existem (idioma + endereço). As que já
// estão no servidor só são atualizadas quando o pacote é mais novo E nenhum editor as ajustou.
// Situação e curtidas do servidor não mudam. A data só muda em matéria ainda agendada (ver $reagendar).
function semear(PDO $pdo): void
{
    $origem = __DIR__ . '/../semente';
    $dados = json_decode((string) file_get_contents("$origem/dados.json"), true);
    if (!$dados) {
        return;
    }
    foreach (glob("$origem/uploads/*/*/*.jpg") as $arquivo) {
        $destino = pasta_publica() . substr($arquivo, strlen($origem));
        if (!is_dir(dirname($destino))) {
            mkdir(dirname($destino), 0755, true);
        }
        if (!is_file($destino)) {
            copy($arquivo, $destino);
        }
    }
    $filhos = array_column($dados['linkedin'], null, 'post_id');
    $inserir = function (string $tabela, array $linha) use ($pdo): bool {
        $colunas = array_keys($linha);
        $s = $pdo->prepare("INSERT OR IGNORE INTO $tabela (" . implode(',', $colunas) . ') VALUES (' . implode(',', array_fill(0, count($colunas), '?')) . ')');
        $s->execute(array_values($linha));
        return $s->rowCount() === 1;
    };
    $existe = $pdo->prepare('SELECT id, editado_por, atualizado_em, publicado_em FROM posts WHERE lang = ? AND (slug = ? OR chave = ?)');
    // agenda nova do pacote: só mexe em matéria que ainda vai sair, nos dois lados, e que nenhum editor ajustou
    $reagendar = $pdo->prepare('UPDATE posts SET publicado_em = ? WHERE id = ?');
    $agora = gmdate('Y-m-d H:i:s');
    $atualizar = $pdo->prepare('UPDATE posts SET titulo = ?, seo_titulo = ?, resumo = ?, html = ?, categoria = ?, imagem = ?, imagem_alt = ?, atualizado_em = ? WHERE id = ?');
    $filho = $pdo->prepare('UPDATE linkedin SET imagem = ?, foto = ?, origem = ? WHERE post_id = ? AND imagem_manual = 0 AND arte_manual <> 1');
    // desenho novo do cartão: só troca o de mesma palavra, manchete e foto, que ninguém tenha ajustado
    $redesenhar = $pdo->prepare("UPDATE linkedin SET imagem = ?, origem = ? WHERE post_id = ? AND origem <> ? AND selo = ? AND chamada = ?
        AND foto = ? AND imagem_manual = 0 AND arte_manual <> 1");
    // texto novo do post filho escrito pela automação: não passa por cima do que um editor escreveu no servidor
    $retexto = $pdo->prepare('UPDATE linkedin SET texto = ?, texto_manual = 2 WHERE post_id = ? AND texto_manual <> 1 AND texto <> ?');
    $pdo->beginTransaction();
    foreach ($dados['posts'] as $post) {
        $existe->execute([$post['lang'], $post['slug'], $post['chave']]);
        if ($atual = $existe->fetch()) {
            $nova = (string) ($post['publicado_em'] ?? '');
            if (!$atual['editado_por'] && $nova > $agora && (string) $atual['publicado_em'] > $agora && $nova !== $atual['publicado_em']) {
                $reagendar->execute([$nova, $atual['id']]);
            }
            if (!$atual['editado_por'] && $post['atualizado_em'] > $atual['atualizado_em']) {
                $atualizar->execute([$post['titulo'], $post['seo_titulo'], $post['resumo'], $post['html'], $post['categoria'],
                    $post['imagem'], $post['imagem_alt'], $post['atualizado_em'], $atual['id']]);
                if (isset($filhos[$post['id']])) {
                    $filho->execute([$filhos[$post['id']]['imagem'], $filhos[$post['id']]['foto'], $filhos[$post['id']]['origem'], $atual['id']]);
                }
            }
            if (!$atual['editado_por'] && ($f = $filhos[$post['id']] ?? null) && $post['imagem'] !== '') {
                $redesenhar->execute([$f['imagem'], $f['origem'], $atual['id'], $f['origem'], $f['selo'], $f['chamada'], $f['foto']]);
            }
            if (!$atual['editado_por'] && ($f = $filhos[$post['id']] ?? null) && (int) $f['texto_manual'] === 2) {
                $retexto->execute([$f['texto'], $atual['id'], $f['texto']]);
            }
            continue;
        }
        $antigo = $post['id'];
        unset($post['id']);                      // o servidor numera do jeito dele
        if ($inserir('posts', $post) && isset($filhos[$antigo])) {
            $inserir('linkedin', ['post_id' => (int) $pdo->lastInsertId()] + $filhos[$antigo]);
        }
    }
    $pdo->commit();
}
