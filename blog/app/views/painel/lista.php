<?php
$titulo = 'Posts';
require __DIR__ . '/cabeca.php';
?>
<h1>Posts</h1>
<form class="filtro">
  <input type="search" name="q" value="<?= e($busca) ?>" placeholder="Buscar por título ou endereço">
  <select name="lang" aria-label="Idioma">
    <option value="">Todos os idiomas</option>
    <?php foreach (IDIOMAS as $l => $i): ?><option value="<?= $l ?>"<?= $l === $lang ? ' selected' : '' ?>><?= e($i['nome']) ?></option><?php endforeach ?>
  </select>
  <button>Filtrar</button>
</form>
<div class="rolagem"><table>
  <thead><tr><th>Título</th><th>Idioma</th><th>Categoria</th><th>Situação</th><th>Publicação</th><th>LinkedIn</th></tr></thead>
  <tbody>
  <?php foreach ($posts as $p):
      $situacao = $p['status'] !== 'publicado' ? 'Rascunho' : ($p['publicado_em'] > agora() ? 'Agendado' : 'No ar'); ?>
    <tr>
      <td><a href="/painel/post/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a><?= $p['editado_por'] ? ' <em>ajustado à mão</em>' : '' ?></td>
      <td><?= strtoupper(e($p['lang'])) ?></td>
      <td><?= e(categoria_nome($p['categoria'], 'pt')) ?></td>
      <td><span class="situacao <?= e(strtok($situacao, ' ')) ?>"><?= $situacao ?></span></td>
      <td><?= $p['publicado_em'] ? e(local($p['publicado_em'])->format('d/m/Y H:i')) : '' ?></td>
      <td><a class="situacao" href="/painel/post/<?= (int) $p['id'] ?>/linkedin"><?= $p['no_linkedin'] ? 'Publicado' : 'Compartilhar' ?></a></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$posts): ?><tr><td colspan="6">Nenhum post encontrado.</td></tr><?php endif ?>
  </tbody>
</table></div>
</main></body></html>
