<?php
$titulo = $post['titulo'];
require __DIR__ . '/cabeca.php';
$no_ar = $post['status'] === 'publicado' && $post['publicado_em'] <= agora();
?>
<p class="atalhos">
  <a href="/painel">← Posts</a>
  <a href="/painel/post/<?= (int) $post['id'] ?>/linkedin">Compartilhar no LinkedIn</a>
  <a href="/painel/post/<?= (int) $post['id'] ?>/previa" target="_blank" rel="noopener">Prévia (salve antes)</a>
  <?php if ($no_ar): ?><a href="<?= e(url_post($post)) ?>" target="_blank" rel="noopener">Abrir no site</a><?php endif ?>
</p>
<form method="post" enctype="multipart/form-data" class="editor" data-editor>
  <?= campo_csrf() ?>
  <input type="hidden" name="versao" value="<?= e($post['atualizado_em']) ?>">
  <!-- primeiro botão do formulário: a tecla Enter salva, nunca apaga imagem -->
  <button class="oculto" name="acao" value="salvar" tabindex="-1" aria-hidden="true">Salvar</button>
  <div class="principal-col">
    <label>Título<input name="titulo" value="<?= e($post['titulo']) ?>" required maxlength="200"></label>
    <label>Resumo (descrição no Google)<textarea name="resumo" rows="2" maxlength="300"><?= e($post['resumo']) ?></textarea></label>
    <label>Texto do post (HTML)<textarea name="html" class="codigo" rows="28" spellcheck="true"><?= "\n" . e($post['html']) ?></textarea></label>
    <p class="dica">Scripts, formulários e atributos de evento são removidos ao salvar.</p>
  </div>
  <aside>
    <section class="caixa">
      <label>Situação
        <select name="status">
          <option value="publicado"<?= $post['status'] === 'publicado' ? ' selected' : '' ?>>Publicado</option>
          <option value="rascunho"<?= $post['status'] !== 'publicado' ? ' selected' : '' ?>>Rascunho (fora do ar)</option>
        </select>
      </label>
      <button class="principal" name="acao" value="salvar">Salvar</button>
    </section>

    <section class="caixa">
      <h2>Imagem de capa</h2>
      <?php if ($post['imagem']): ?>
        <img src="<?= e($post['imagem']) ?>" alt="">
        <button class="perigo" name="acao" value="excluir-capa" data-confirmar="Excluir a imagem de capa?">Excluir capa</button>
      <?php else: ?><p class="dica">Sem capa.</p><?php endif ?>
      <label><?= $post['imagem'] ? 'Trocar capa' : 'Enviar capa' ?><input type="file" name="capa" accept="image/jpeg,image/png,image/webp"></label>
      <label>Texto alternativo<input name="imagem_alt" value="<?= e($post['imagem_alt']) ?>" maxlength="200"></label>
    </section>

    <section class="caixa">
      <h2>Imagens no texto</h2>
      <?php $vistas = []; $n = 0; foreach ($imagens as $img): if (isset($vistas[$img['src']])) continue; $vistas[$img['src']] = true; ?>
        <div class="imagem">
          <img src="<?= e($img['src']) ?>" alt="<?= e($img['alt']) ?>" loading="lazy">
          <input type="hidden" name="src[<?= $n ?>]" value="<?= e($img['src']) ?>">
          <label>Trocar<input type="file" name="trocar_<?= $n ?>" accept="image/jpeg,image/png,image/webp"></label>
          <button class="perigo" name="acao" value="excluir:<?= $n ?>" data-confirmar="Excluir esta imagem do texto?">Excluir</button>
        </div>
      <?php $n++; endforeach ?>
      <?php if (!$n): ?><p class="dica">Nenhuma imagem no texto.</p><?php endif ?>
    </section>

    <section class="caixa">
      <h2>Adicionar imagem</h2>
      <label>Arquivo (entra no fim do texto)<input type="file" name="nova" accept="image/jpeg,image/png,image/webp"></label>
      <label>Texto alternativo<input name="nova_alt" maxlength="200"></label>
      <p class="dica">JPG, PNG ou WEBP, até 6 MB. Depois de salvar, mova o bloco no HTML.</p>
    </section>
  </aside>
</form>
</main></body></html>
