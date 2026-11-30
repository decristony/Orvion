<?php
$instalar = $modo === 'instalar';
$titulo = $instalar ? 'Primeiro acesso' : 'Entrar';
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
    <?php if ($instalar): ?>
    <label>Chave de instalação<input type="password" name="chave" required autocomplete="off"></label>
    <label>Seu nome<input name="nome" required maxlength="80"></label>
    <?php endif ?>
    <label>Usuário<input name="login" required maxlength="40" autocomplete="username" autocapitalize="none" autofocus></label>
    <label>Senha<input type="password" name="senha" required autocomplete="<?= $instalar ? 'new-password' : 'current-password' ?>"<?= $instalar ? ' minlength="12"' : '' ?>></label>
    <button class="principal"><?= $instalar ? 'Criar editor' : 'Entrar' ?></button>
  </form>
</section>
</main></body></html>
