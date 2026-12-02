<?php
$titulo = 'Acessos';
require __DIR__ . '/cabeca.php';
?>
<h1>Editores</h1>
<div class="rolagem"><table>
  <thead><tr><th>Nome</th><th>Usuário</th><th>Perfil</th><th>Último acesso</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($usuarios as $u): ?>
    <tr>
      <td><?= e($u['nome']) ?><?= $u['ativo'] ? '' : ' <em>desativado</em>' ?></td>
      <td><?= e($u['login']) ?></td>
      <td><?= $u['admin'] ? 'Administrador' : 'Editor' ?></td>
      <td><?= $u['ultimo_acesso'] ? e(local($u['ultimo_acesso'])->format('d/m/Y H:i')) : 'nunca' ?></td>
      <td><?php if ($u['id'] !== $eu['id']): ?>
        <form method="post"><?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
          <button name="acao" value="alternar"><?= $u['ativo'] ? 'Desativar' : 'Reativar' ?></button></form>
        <details class="redefinir"><summary>Redefinir senha</summary>
          <form method="post"><?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <label>Nova senha para <?= e($u['login']) ?> (12 ou mais)<input type="password" name="nova" required minlength="12" autocomplete="new-password"></label>
            <label>Sua senha, para confirmar<input type="password" name="atual" required autocomplete="current-password"></label>
            <button class="principal" name="acao" value="senha">Salvar nova senha</button>
          </form></details>
      <?php endif ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>

<section class="caixa estreita">
  <h2>Novo editor</h2>
  <form method="post">
    <?= campo_csrf() ?>
    <label>Nome<input name="nome" required maxlength="80"></label>
    <label>Usuário<input name="login" required maxlength="40" autocapitalize="none" autocomplete="off"></label>
    <label>Senha inicial (12 caracteres ou mais)<input type="password" name="senha" required minlength="12" autocomplete="new-password"></label>
    <label class="marcar"><input type="checkbox" name="admin" value="1"> Administrador</label>
    <button class="principal" name="acao" value="criar">Criar</button>
  </form>
</section>

<section class="caixa estreita">
  <h2>Chaves da automação</h2>
  <p class="dica">Usadas pelo script que publica os posts. Cada chave aparece uma única vez.</p>
  <?php if ($token_novo): ?><p class="aviso ok">Copie agora: <code><?= e($token_novo) ?></code></p><?php endif ?>
  <?php foreach ($tokens as $t): ?>
    <form method="post" class="linha-token"><?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
      <span><?= e($t['nome']) ?> · último uso: <?= $t['ultimo_uso'] ? e(local($t['ultimo_uso'])->format('d/m/Y H:i')) : 'nunca' ?></span>
      <button class="perigo" name="acao" value="revogar" data-confirmar="Revogar esta chave?">Revogar</button></form>
  <?php endforeach ?>
  <form method="post">
    <?= campo_csrf() ?>
    <label>Nome da chave<input name="nome" maxlength="40" placeholder="automação"></label>
    <button name="acao" value="token">Gerar chave</button>
  </form>
</section>
</main></body></html>
