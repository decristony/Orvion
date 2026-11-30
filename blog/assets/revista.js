(() => {
  const um = s => document.querySelector(s);
  const base = document.documentElement.dataset.base || '';
  const ler = (k, padrao) => { try { return JSON.parse(localStorage.getItem(k)) ?? padrao; } catch { return padrao; } };
  const guardar = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* modo privado */ } };

  // menu lateral e busca (celular)
  const gaveta = um('#gaveta');
  const abreMenu = um('.abre-menu');
  const menuAberto = aberto => { gaveta.hidden = !aberto; abreMenu.setAttribute('aria-expanded', aberto); document.body.classList.toggle('travado', aberto); };
  abreMenu?.addEventListener('click', () => { menuAberto(true); um('.fecha-menu').focus(); });
  gaveta?.addEventListener('click', ev => { if (ev.target === gaveta || ev.target.closest('.fecha-menu')) { menuAberto(false); abreMenu.focus(); } });
  addEventListener('keydown', ev => { if (ev.key === 'Escape' && gaveta && !gaveta.hidden) menuAberto(false); });
  um('.abre-busca')?.addEventListener('click', ev => {
    const aberto = um('.topo').classList.toggle('com-busca');
    ev.currentTarget.setAttribute('aria-expanded', aberto);
    if (aberto) um('.busca input').focus();
  });
  um('.categorias [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

  // vídeos dos anúncios: baixam só quando o espaço aparece, e nunca em modo de economia ou sem animação
  const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!calmo && !navigator.connection?.saveData && 'IntersectionObserver' in window) {
    const olho = new IntersectionObserver(lista => lista.forEach(item => {
      let video = item.target.querySelector('video');
      if (!item.isIntersecting) { video?.pause(); return; }
      if (!video) {
        video = document.createElement('video');
        Object.assign(video, { src: item.target.dataset.video, muted: true, loop: true, playsInline: true });
        video.setAttribute('aria-hidden', 'true');
        video.addEventListener('playing', () => video.classList.add('tocando'));
        item.target.append(video);
      }
      video.play().catch(() => {});     // sem permissão de tocar sozinho: fica a foto
    }), { threshold: 0.35 });
    document.querySelectorAll('[data-video]').forEach(m => olho.observe(m));
  }

  // cartões e blocos surgem de leve; o que já está na primeira tela não é escondido
  if (!calmo && 'IntersectionObserver' in window) {
    const surgir = new IntersectionObserver(lista => lista.forEach(item => {
      if (item.isIntersecting) { item.target.classList.add('visto'); surgir.unobserve(item.target); }
    }), { rootMargin: '0px 0px -6% 0px' });
    document.querySelectorAll('.pc-cartao, .cartao, .pc-dica, .pc-news, .pc-capa > .ad, .papel > .ad').forEach(el => {
      if (el.getBoundingClientRect().top > innerHeight) { el.classList.add('revelar'); surgir.observe(el); }
    });
  }

  // carrossel de destaques (computador): troca sozinho e para quando o mouse ou o foco estão nele
  const carrossel = um('[data-carrossel]');
  if (carrossel) {
    const slides = [...carrossel.querySelectorAll('.slide')];
    const barras = [...carrossel.querySelectorAll('.barras button')];
    let atual = 0;
    let relogio = null;
    const mostrar = i => {
      atual = (i + slides.length) % slides.length;
      slides.forEach((s, k) => {
        s.classList.toggle('ativo', k === atual);
        s.tabIndex = k === atual ? 0 : -1;
        s.setAttribute('aria-hidden', k !== atual);
      });
      barras.forEach((b, k) => { b.classList.toggle('ativo', k === atual); b.setAttribute('aria-current', k === atual); });
    };
    const parar = () => clearInterval(relogio);
    const tocar = () => { parar(); if (slides.length > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) relogio = setInterval(() => mostrar(atual + 1), 6000); };
    barras.forEach((b, k) => b.addEventListener('click', () => mostrar(k)));
    carrossel.addEventListener('mouseenter', parar);
    carrossel.addEventListener('mouseleave', tocar);
    carrossel.addEventListener('focusin', parar);
    carrossel.addEventListener('focusout', tocar);
    tocar();
  }

  // filtros dos guias
  const guias = um('[data-guias]');
  document.querySelectorAll('[data-filtro]').forEach(botao => botao.addEventListener('click', () => {
    document.querySelectorAll('[data-filtro]').forEach(b => { b.classList.toggle('ativo', b === botao); b.setAttribute('aria-pressed', b === botao); });
    const vistos = new Set();
    guias.classList.add('filtrado');
    [...guias.children].forEach(c => {
      const url = c.querySelector('a').getAttribute('href');
      const entra = (!botao.dataset.filtro || c.dataset.cat === botao.dataset.filtro) && !vistos.has(url) && vistos.size < 3;
      if (entra) vistos.add(url);
      c.classList.toggle('visivel', entra);
    });
  }));

  // lista de e-mail
  um('[data-assinar]')?.addEventListener('submit', async ev => {
    ev.preventDefault();
    const form = ev.currentTarget;
    const resposta = form.querySelector('.resposta');
    let certo = false;
    try { certo = (await fetch(form.action, { method: 'POST', body: new URLSearchParams(new FormData(form)) })).ok; } catch { /* sem rede */ }
    resposta.textContent = certo ? resposta.dataset.ok : resposta.dataset.erro;
    if (certo) form.querySelector('input[type=email]').value = '';
  });

  // salvos: ficam só neste aparelho
  let salvos = ler('orv_salvos', []);
  const marcar = () => document.querySelectorAll('[data-salvar]').forEach(b =>
    b.setAttribute('aria-pressed', salvos.some(s => s.url === JSON.parse(b.dataset.salvar).url)));
  const montarSalvos = () => {
    const lista = um('[data-lista-salvos]');
    if (!lista) return;
    lista.textContent = '';
    um('[data-sem-salvos]').hidden = salvos.length > 0;
    for (const s of salvos) {
      if (!s.url.startsWith(base + '/') || !/^\/(pt|en|es)\/[a-z0-9-]+\/$/.test(s.url.slice(base.length))) continue;
      const el = (tag, classe, texto) => { const n = document.createElement(tag); if (classe) n.className = classe; if (texto) n.textContent = texto; return n; };
      const cartao = el('article', 'cartao'), link = el('a'), foto = el('div', 'foto'), txt = el('div', 'txt'), b = el('button', 'salvar');
      link.href = s.url;
      if (s.imagem.startsWith(base + '/uploads/')) { const img = el('img'); img.src = s.imagem; img.alt = ''; foto.append(img); }
      txt.append(el('span', 'selo', s.categoria), el('h3', '', s.titulo));
      link.append(foto, txt);
      b.type = 'button';
      b.dataset.salvar = JSON.stringify(s);
      b.setAttribute('aria-label', lista.dataset.rotulo);
      b.innerHTML = '<svg class="icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4h10a1 1 0 0 1 1 1v15l-6-4-6 4V5a1 1 0 0 1 1-1z"/></svg>';
      cartao.append(link, b);
      lista.append(cartao);
    }
    marcar();
  };
  document.addEventListener('click', ev => {
    const b = ev.target.closest('[data-salvar]');
    if (!b) return;
    const dado = JSON.parse(b.dataset.salvar);
    salvos = salvos.some(s => s.url === dado.url) ? salvos.filter(s => s.url !== dado.url) : [dado, ...salvos].slice(0, 60);
    guardar('orv_salvos', salvos);
    marcar();
    montarSalvos();
  });
  marcar();
  montarSalvos();

  // artigo: voltar, compartilhar, curtir, tamanho da letra e modo escuro
  um('[data-voltar]')?.addEventListener('click', ev => {
    if (document.referrer.startsWith(location.origin + '/')) { ev.preventDefault(); history.back(); }
  });
  um('[data-compartilhar]')?.addEventListener('click', async ev => {
    const b = ev.currentTarget;
    try {
      if (navigator.share) await navigator.share({ title: b.dataset.titulo, url: b.dataset.compartilhar });
      else { await navigator.clipboard.writeText(b.dataset.compartilhar); alert(b.dataset.ok); }
    } catch { /* leitor cancelou */ }
  });
  const curtir = um('[data-curtir]');
  if (curtir) {
    let curtidos = ler('orv_curtidos', []);
    const id = curtir.dataset.curtir;
    curtir.setAttribute('aria-pressed', curtidos.includes(id));
    curtir.addEventListener('click', async () => {
      if (curtidos.includes(id)) return;
      const r = await fetch(base + '/curtir', { method: 'POST', body: new URLSearchParams({ id }) });
      if (!r.ok) return;
      curtir.querySelector('span').textContent = (await r.json()).total;
      curtidos = [...curtidos, id];
      guardar('orv_curtidos', curtidos);
      curtir.setAttribute('aria-pressed', true);
    });
  }
  if (um('.pagina-artigo')) {
    let letra = ler('orv_letra', 0);
    let escuro = ler('orv_escuro', false);
    const aplicar = () => {
      document.body.dataset.tamanho = letra;
      document.body.classList.toggle('escuro', escuro);
      um('[data-escuro]')?.setAttribute('aria-pressed', escuro);
    };
    um('[data-letra]')?.addEventListener('click', () => { letra = (letra + 1) % 3; guardar('orv_letra', letra); aplicar(); });
    um('[data-escuro]')?.addEventListener('click', () => { escuro = !escuro; guardar('orv_escuro', escuro); aplicar(); });
    aplicar();
  }

  // barra de progresso e seção ativa no sumário (só em artigos)
  const texto = document.querySelector('.texto');
  const barra = document.querySelector('.progresso');
  const links = [...document.querySelectorAll('.sumario a')];
  const secoes = links.map(a => document.getElementById(a.hash.slice(1)));
  if (texto) {
    const atualizar = () => {
      const r = texto.getBoundingClientRect();
      barra.style.transform = `scaleX(${Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - innerHeight)))})`;
      let atual = -1;
      secoes.forEach((s, i) => { if (s && s.getBoundingClientRect().top < innerHeight * 0.35) atual = i; });
      links.forEach((a, i) => a.classList.toggle('ativo', i === atual));
    };
    addEventListener('scroll', atualizar, { passive: true });
    atualizar();
    if (matchMedia('(max-width: 1239px)').matches) document.querySelector('.sumario')?.removeAttribute('open');
  }

  document.querySelectorAll('[data-copiar]').forEach(b => b.addEventListener('click', async () => {
    await navigator.clipboard.writeText(b.dataset.copiar);
    const antes = b.textContent;
    b.textContent = b.dataset.ok;
    setTimeout(() => { b.textContent = antes; }, 2000);
  }));

  // AdSense, quando ligado
  document.querySelectorAll('ins.adsbygoogle').forEach(i => {
    if (i.offsetParent) (window.adsbygoogle = window.adsbygoogle || []).push({});
  });

  // evento de clique em CTA, caso o Analytics seja adicionado depois
  document.addEventListener('click', ev => {
    const cta = ev.target.closest('[data-cta]');
    if (cta && window.gtag) window.gtag('event', 'clique_cta', { posicao: cta.dataset.cta });
  });
})();
