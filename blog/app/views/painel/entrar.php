<?php
$instalar = $modo === 'instalar';
$recuperar = $modo === 'recuperar';
$titulo = $instalar ? 'Primeiro acesso' : ($recuperar ? 'Recuperar acesso' : 'Entrar');
$eu = null;
csrf();
require __DIR__ . '/cabeca.php';
?>
<section class="caixa entrar">
  <img src="/assets/img/logo-claro.png" alt="Orvion Web" width="200">
  <h1><?= e($titulo) ?></h1>
  <?php if ($erro): ?><p class="aviso erro" role="alert"><?= e($erro) ?></p><?php endif ?>
  <form method="post">
    <?= campo_csrf() ?>
    <?php if ($recuperar): ?>
    <label>Chave de recuperação<input type="password" name="chave" required autocomplete="off"></label>
    <?php endif ?>
    <?php if ($instalar): ?>
    <label>Chave de instalação<input type="password" name="chave" required autocomplete="off"></label>
    <label>Seu nome<input name="nome" required maxlength="80"></label>
    <?php endif ?>
    <label>Usuário<input name="login" required maxlength="40" autocomplete="username" autocapitalize="none" autofocus></label>
    <label><?= $recuperar ? 'Nova senha (12 caracteres ou mais)' : 'Senha' ?><input type="password" name="senha" required autocomplete="<?= $instalar || $recuperar ? 'new-password' : 'current-password' ?>"<?= $instalar || $recuperar ? ' minlength="12"' : '' ?>></label>
    <button class="principal"><?= $instalar ? 'Criar editor' : ($recuperar ? 'Salvar nova senha' : 'Entrar') ?></button>
  </form>
</section>
</main></body></html>
