<?php
declare(strict_types=1);

// Matérias que vêm no pacote. Entram as que ainda não existem (idioma + endereço);
// o que já está no servidor, inclusive ajustes de editores, nunca é sobrescrito.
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
    $existe = $pdo->prepare('SELECT 1 FROM posts WHERE lang = ? AND (slug = ? OR chave = ?)');
    $pdo->beginTransaction();
    foreach ($dados['posts'] as $post) {
        $existe->execute([$post['lang'], $post['slug'], $post['chave']]);
        if ($existe->fetch()) {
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
