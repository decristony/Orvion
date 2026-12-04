<?php
$titulo = 'LinkedIn: ' . $post['titulo'];
require_once RAIZ . '/app/textos_pc.php';
require __DIR__ . '/cabeca.php';
?>
<p class="atalhos">
  <a href="/painel">← Posts</a>
  <a href="/painel/post/<?= (int) $post['id'] ?>">Editar a matéria</a>
  <?php if ($no_ar): ?><a href="<?= e(url_post($post)) ?>" target="_blank" rel="noopener">Abrir no site</a><?php endif ?>
</p>
<h1>Compartilhar no LinkedIn</h1>
<?php if (!$no_ar): ?><p class="aviso erro">Esta matéria ainda não está no ar<?= $post['publicado_em'] && $post['status'] === 'publicado' ? ' (agendada para ' . e(local($post['publicado_em'])->format('d/m/Y H:i')) . ')' : '' ?>. Você pode preparar o texto; a publicação libera quando ela sair.</p><?php endif ?>
<?php $eu_publiquei = false; foreach ($publicacoes as $p): $meu = $p['usuario_id'] === $eu['id']; $eu_publiquei = $eu_publiquei || $meu; ?>
<p class="aviso ok">Já publicado por <?= $meu ? 'você' : e($p['nome']) ?> em <?= e(local($p['publicado_em'])->format('d/m/Y H:i')) ?>.
  <?php if ($p['urn']): ?><a href="https://www.linkedin.com/feed/update/<?= e($p['urn']) ?>/" target="_blank" rel="noopener">Ver no LinkedIn</a><?php endif ?></p>
<?php endforeach ?>

<form method="post" enctype="multipart/form-data" class="editor" id="li" data-editor>
  <?= campo_csrf() ?>
  <button class="oculto" name="acao" value="salvar" tabindex="-1" aria-hidden="true">Salvar</button>
  <div class="principal-col">
    <label>Texto do post
      <textarea name="texto" rows="18" maxlength="<?= LI_MAX ?>" data-contar><?= "\n" . e($texto) ?></textarea></label>
    <p class="dica"><span data-contagem><?= mb_strlen($texto) ?></span> de <?= LI_MAX ?> caracteres</p>
    <p class="botoes">
      <button name="acao" value="modelo-nota">Gerar nota informativa</button>
      <button name="acao" value="modelo-isca">Gerar isca com 5 itens</button>
      <button name="acao" value="modelo-curta">Gerar chamada curta</button>
    </p>
    <section class="caixa">
      <h2>Imagem (1080 x 1350)</h2>
      <img class="cartao-li" src="<?= e($r['imagem']) ?>" alt="Cartão do post para o LinkedIn">
      <label>Palavra do topo (faixa azul)<input name="selo" value="<?= e($r['selo']) ?>" maxlength="<?= LI_SELO_MAX ?>"></label>
      <label>Gancho na imagem<textarea name="chamada" rows="2" maxlength="<?= LI_CHAMADA_MAX ?>" required><?= e($r['chamada']) ?></textarea></label>
      <p class="botoes"><button name="acao" value="salvar">Atualizar imagem</button>
        <a class="botao-link" href="<?= e($r['imagem']) ?>" download>Baixar imagem</a></p>
      <label>Trocar a foto de fundo (de preferência na vertical)<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
      <label>Ou enviar uma arte pronta (usada como está)<input type="file" name="arte" accept="image/jpeg,image/png,image/webp"></label>
      <p class="botoes"><button name="acao" value="imagem-auto">Voltar para a capa da matéria</button></p>
    </section>
  </div>
  <aside>
    <section class="caixa">
      <h2>Sua conta</h2>
      <?php if (!$configurado): ?>
        <p class="dica">A publicação direta ainda não está configurada no servidor (veja o README). Enquanto isso, use a publicação manual abaixo.</p>
      <?php elseif ($conta): ?>
        <p>Conectado como <strong><?= e($conta['nome']) ?></strong></p>
        <p class="dica">Autorização válida até <?= e(local(gmdate('Y-m-d H:i:s', (int) $conta['expira_em']))->format('d/m/Y')) ?>.</p>
        <?php if ($eu_publiquei): ?><label class="marcar"><input type="checkbox" name="de_novo" value="1"> Publicar de novo</label><?php endif ?>
        <button class="principal" name="acao" value="publicar" data-confirmar="Publicar agora no seu perfil do LinkedIn, visível para todos?"<?= $no_ar ? '' : ' disabled' ?>>Publicar no LinkedIn</button>
        <button form="sair-li" class="perigo">Desconectar</button>
      <?php else: ?>
        <p class="dica">Entre no LinkedIn e autorize a publicação. A senha é digitada só no site do LinkedIn.</p>
        <label class="marcar aceite"><input type="checkbox" name="aceite" value="1" form="entrar-li" required>
          <span>Ao continuar com o LinkedIn, concordo com os <a href="<?= e(url_legal('pt', 'termos')) ?>" target="_blank" rel="noopener">Termos de Uso</a> e a
          <a href="<?= e(url_legal('pt', 'privacidade')) ?>" target="_blank" rel="noopener">Política de Privacidade</a>.</span></label>
        <button class="botao-li" form="entrar-li">Conectar LinkedIn</button>
      <?php endif ?>
      <button name="acao" value="salvar">Salvar rascunho</button>
    </section>
    <?php if ($eu['admin']): $itens = li_diagnostico((bool) $conta); $faltam = count(array_filter($itens, fn($i) => !$i[1])); ?>
    <details class="caixa diagnostico"<?= $faltam ? ' open' : '' ?>>
      <summary><?= $faltam ? "Falta configurar ($faltam)" : 'Tudo pronto para publicar' ?></summary>
      <ul>
        <?php foreach ($itens as [$nome, $certo, $como]): ?>
        <li class="<?= $certo ? 'certo' : 'falta' ?>"><?= $certo ? 'Pronto: ' : 'Falta: ' ?><?= e($nome) ?><?php if (!$certo): ?><small><?= e($como) ?></small><?php endif ?></li>
        <?php endforeach ?>
      </ul>
      <p class="dica">Endereço de retorno para cadastrar no app do LinkedIn:<br><code><?= e(li_retorno()) ?></code></p>
    </details>
    <?php endif ?>
    <section class="caixa">
      <h2>Publicação manual</h2>
      <p class="dica">Copia a imagem e abre o LinkedIn já com o texto acima. Dentro da publicação, aperte Ctrl+V para colar a imagem.</p>
      <button type="button" class="botao-li" data-abrir-li="<?= e($r['imagem']) ?>">Abrir no LinkedIn com o texto</button>
      <button type="button" data-copiar-texto>Copiar texto</button>
      <a class="botao-link" href="<?= e($r['imagem']) ?>" download>Baixar imagem</a>
    </section>
  </aside>
</form>
<form method="post" action="/painel/linkedin/conectar" id="entrar-li"><?= campo_csrf() ?><input type="hidden" name="post" value="<?= (int) $post['id'] ?>"></form>
<form method="post" action="/painel/linkedin/desconectar" id="sair-li"><?= campo_csrf() ?><input type="hidden" name="post" value="<?= (int) $post['id'] ?>"></form>
</main></body></html>
