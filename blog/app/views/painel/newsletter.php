<?php
$titulo = 'Newsletter';
require __DIR__ . '/cabeca.php';
?>
<h1>Lista de e-mails (<?= $total ?>)</h1>
<p class="dica">Estas pessoas marcaram o aceite no site. A revista não envia e-mails: exporte a lista para a sua ferramenta de envio.</p>
<form method="post" class="botoes"><?= campo_csrf() ?><button name="acao" value="baixar">Baixar CSV</button></form>
<div class="rolagem"><table>
  <thead><tr><th>E-mail</th><th>Idioma</th><th>Aceitou em</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($lista as $a): ?>
    <tr><td><?= e($a['email']) ?></td><td><?= strtoupper(e($a['lang'])) ?></td><td><?= e(local($a['consentiu_em'])->format('d/m/Y H:i')) ?></td>
      <td><form method="post"><?= campo_csrf() ?><input type="hidden" name="email" value="<?= e($a['email']) ?>"><button class="perigo" name="acao" value="remover" data-confirmar="Remover este e-mail?">Remover</button></form></td></tr>
  <?php endforeach ?>
  <?php if (!$lista): ?><tr><td colspan="4">Ninguém na lista ainda.</td></tr><?php endif ?>
  </tbody>
</table></div>
</main></body></html>
