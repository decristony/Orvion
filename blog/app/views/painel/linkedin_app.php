<?php
$titulo = 'App do LinkedIn';
require_once RAIZ . '/app/textos_pc.php';
require __DIR__ . '/cabeca.php';
$salvo = li_cfg('client_secret') !== '';
?>
<h1>App do LinkedIn</h1>
<section class="caixa">
  <h2>No site do LinkedIn (uma vez só)</h2>
  <ol class="passos">
    <li>Crie um app em <a href="https://www.linkedin.com/developers/apps" target="_blank" rel="noopener">linkedin.com/developers/apps</a>, ligado à Página da empresa.</li>
    <li>Na aba Products, adicione <strong>Share on LinkedIn</strong> e <strong>Sign In with LinkedIn using OpenID Connect</strong>.</li>
    <li>Na aba Auth, cadastre o endereço de retorno:<br><code><?= e(li_retorno()) ?></code></li>
    <li>Se pedir a política de privacidade, use:<br><code><?= e(cfg('url') . url_legal('pt', 'privacidade')) ?></code></li>
  </ol>
</section>
<form method="post" class="caixa">
  <?= campo_csrf() ?>
  <h2><?= li_configurado() ? 'App configurado' : 'Cole aqui os dados do app' ?></h2>
  <label>Client ID<input name="client_id" value="<?= e(li_cfg('client_id')) ?>" required maxlength="100" autocomplete="off"></label>
  <label>Client Secret<input type="password" name="client_secret" maxlength="300" autocomplete="new-password"<?= $salvo ? ' placeholder="Já salvo. Deixe em branco para manter"' : ' required' ?>></label>
  <label>Sua senha do painel<input type="password" name="senha" required autocomplete="current-password"></label>
  <button class="principal">Salvar</button>
</form>
</main></body></html>
