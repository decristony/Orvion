// confirmação antes de excluir
document.addEventListener('click', ev => {
  const b = ev.target.closest('[data-confirmar]');
  if (b && !confirm(b.dataset.confirmar)) ev.preventDefault();
});

// avisa antes de sair com alterações não salvas
const editor = document.querySelector('[data-editor]');
if (editor) {
  let mudou = false;
  editor.addEventListener('input', () => { mudou = true; });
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
