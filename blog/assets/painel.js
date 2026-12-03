// confirmação antes de excluir
document.addEventListener('click', ev => {
  const b = ev.target.closest('[data-confirmar]');
  if (b && !confirm(b.dataset.confirmar)) ev.preventDefault();
});

// avisa antes de sair com alterações não salvas
const editor = document.querySelector('[data-editor]');
if (editor) {
  let mudou = false;
  editor.addEventListener('input', ev => { if (ev.target.form === editor) mudou = true; });
  editor.addEventListener('submit', () => { mudou = false; });
  addEventListener('beforeunload', ev => { if (mudou) ev.preventDefault(); });
}

// contador e cópia do texto do LinkedIn
const campo = document.querySelector('[data-contar]');
if (campo) {
  campo.addEventListener('input', () => { document.querySelector('[data-contagem]').textContent = [...campo.value].length; });
  document.querySelector('[data-copiar-texto]').addEventListener('click', async ev => {
    await navigator.clipboard.writeText(campo.value);
    ev.target.textContent = 'Texto copiado';
  });
}

// publicação manual: copia o cartão e abre o LinkedIn com o texto da tela (colar com Ctrl+V)
document.querySelector('[data-abrir-li]')?.addEventListener('click', async ev => {
  const botao = ev.currentTarget;
  const texto = document.querySelector('[data-contar]').value;
  const png = fetch(botao.dataset.abrirLi).then(r => r.blob()).then(createImageBitmap).then(b => new Promise(ok => {
    const c = document.createElement('canvas');
    c.width = b.width;
    c.height = b.height;
    c.getContext('2d').drawImage(b, 0, 0);
    c.toBlob(ok, 'image/png');
  }));
  try {
    await navigator.clipboard.write([new ClipboardItem({ 'image/png': png })]);
    botao.textContent = 'Imagem copiada: cole com Ctrl+V';
  } catch {
    botao.textContent = 'Não copiei: baixe a imagem abaixo';
  }
  window.open('https://www.linkedin.com/feed/?shareActive=true&text=' + encodeURIComponent(texto), '_blank', 'noopener');
});

// lembra, neste navegador, que é de um editor (não dá acesso a nada: o painel confere o login)
try {
  if (document.querySelector('body > header')) localStorage.setItem('orv_editor', '1');
  else localStorage.removeItem('orv_editor');
} catch { /* modo privado */ }

// "Baixar imagem" do cartão: o servidor pode entregar WebP, que o LinkedIn recusa; baixa em PNG
document.addEventListener('click', async ev => {
  const a = ev.target.closest('a[download][href*="/uploads/"]');
  if (!a) return;
  ev.preventDefault();
  try {
    const bitmap = await createImageBitmap(await (await fetch(a.href)).blob());
    const c = document.createElement('canvas');
    c.width = bitmap.width;
    c.height = bitmap.height;
    c.getContext('2d').drawImage(bitmap, 0, 0);
    const url = URL.createObjectURL(await new Promise(ok => c.toBlob(ok, 'image/png')));
    const link = document.createElement('a');
    link.href = url;
    link.download = a.href.split('/').pop().replace(/-[0-9a-f]{8}\.\w+$/, '').replace(/\.\w+$/, '') + '.png';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 60000);
  } catch {
    location.href = a.href;
  }
});
