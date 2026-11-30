<?php
declare(strict_types=1);

// Carga inicial: copia as matérias que vêm no pacote para um banco ainda vazio.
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
    $pdo->beginTransaction();
    foreach (['posts', 'linkedin'] as $tabela) {
        foreach ($dados[$tabela] as $linha) {
            $colunas = array_keys($linha);
            $pdo->prepare("INSERT OR IGNORE INTO $tabela (" . implode(',', $colunas) . ') VALUES (' . implode(',', array_fill(0, count($colunas), '?')) . ')')
                ->execute(array_values($linha));
        }
    }
    $pdo->commit();
}
