<?php
$titulo = 'Minha senha';
require __DIR__ . '/cabeca.php';
?>
<section class="caixa estreita">
  <h1>Minha senha</h1>
  <form method="post">
    <?= campo_csrf() ?>
    <label>Senha atual<input type="password" name="atual" required autocomplete="current-password"></label>
    <label>Nova senha (12 caracteres ou mais)<input type="password" name="nova" required minlength="12" autocomplete="new-password"></label>
    <label>Repita a nova senha<input type="password" name="confirma" required minlength="12" autocomplete="new-password"></label>
    <button class="principal">Alterar senha</button>
  </form>
</section>
</main></body></html>
