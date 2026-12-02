/* Orvion Web | Promoção de Natal | página de captura (mobile first, JS puro) */
(() => {
  'use strict';

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const rm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fmt = v => String(v).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  const brl = v => 'R$' + fmt(v);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const vibra = p => { try { navigator.vibrate && navigator.vibrate(p); } catch (e) { /* sem suporte */ } };
  const rand = (a, b) => a + Math.random() * (b - a);

  /* ---------- Odômetro (dígitos que rolam) ---------- */
  class Od {
    constructor(el) {
      this.el = el;
      this.cols = [];
      el.textContent = '';
      const pre = document.createElement('span');
      pre.className = 'od-c';
      pre.textContent = 'R$';
      el.appendChild(pre);
    }
    make(ch) {
      const c = document.createElement('span');
      if (ch === '.') { c.className = 'od-c'; c.textContent = '.'; return c; }
      c.className = 'od-d';
      const f = document.createElement('span');
      f.className = 'od-f';
      f.innerHTML = '<i>0</i><i>1</i><i>2</i><i>3</i><i>4</i><i>5</i><i>6</i><i>7</i><i>8</i><i>9</i>';
      c.appendChild(f);
      c._f = f;
      return c;
    }
    set(v) {
      const s = fmt(v);
      while (this.cols.length > s.length) this.cols.shift().remove();
      let nova = false;
      while (this.cols.length < s.length) {
        const k = s.length - this.cols.length - 1;
        const c = this.make(s[k]);
        this.el.insertBefore(c, this.cols[0] || null);
        this.cols.unshift(c);
        nova = true;
      }
      if (nova) void this.el.offsetWidth;
      for (let i = 0; i < s.length; i++) {
        const c = this.cols[i];
        if (c._f) {
          c._f.style.transitionDelay = rm ? '0ms' : (s.length - 1 - i) * 60 + 'ms';
          c._f.style.setProperty('--d', s[i]);
        }
      }
      this.el.setAttribute('aria-label', brl(v));
    }
  }

  /* ---------- Confete ---------- */
  const confBox = $('#conf');
  const CORES = ['#0a58d6', '#01b3ef', '#8fd8f7', '#e5383b', '#f4c542', '#ffffff'];
  function burst(x, y, n = 16) {
    if (rm || !confBox) return;
    for (let k = 0; k < n; k++) {
      const i = document.createElement('i');
      const a = Math.random() * Math.PI * 2;
      const d = rand(40, 120);
      i.style.cssText = `--x:${x}px;--y:${y}px;--dx:${(Math.cos(a) * d).toFixed(0)}px;--dy:${(Math.sin(a) * d * 0.8 + 24).toFixed(0)}px;--r:${rand(-360, 360).toFixed(0)}deg;--c:${CORES[k % CORES.length]};--w:${rand(5, 10).toFixed(0)}px;--h:${rand(6, 12).toFixed(0)}px`;
      i.addEventListener('animationend', () => i.remove());
      confBox.appendChild(i);
    }
  }
  function burstEl(el, n) {
    const r = el.getBoundingClientRect();
    burst(r.left + r.width / 2, r.top + r.height / 2, n);
  }

  /* ---------- UTM e Pixel ---------- */
  const UTM_CHAVES = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];
  function guardaUtm() {
    let salvo = {};
    try { salvo = JSON.parse(sessionStorage.getItem('orv_utm') || '{}'); } catch (e) { salvo = {}; }
    const q = new URLSearchParams(location.search);
    UTM_CHAVES.forEach(k => { const v = q.get(k); if (v) salvo[k] = v.slice(0, 200); });
    try { sessionStorage.setItem('orv_utm', JSON.stringify(salvo)); } catch (e) { /* sem storage */ }
    return salvo;
  }
  const utm = guardaUtm();
  const track = (nome, dados) => { if (window.fbq) window.fbq('track', nome, dados || {}); };
  function carregaPixel(id) {
    if (window.fbq) return;
    (function (f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
      if (!f._fbq) f._fbq = n;
      n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
      t = b.createElement(e); t.async = true; t.src = v;
      s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
    })(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    window.fbq('init', id);
    window.fbq('track', 'PageView');
    window.fbq('track', 'ViewContent', { content_name: 'Promoção de Natal Orvion' });
  }

  /* ---------- Decoração de Natal ---------- */
  function flocos(box, n, cores) {
    if (!box || rm) return;
    const alt = (box.parentElement.offsetHeight || 700) + 40;
    for (let k = 0; k < n; k++) {
      const i = document.createElement('i');
      i.className = 'flake';
      i.textContent = k % 2 ? '❆' : '❅';
      i.style.cssText = `--l:${rand(0, 100).toFixed(1)}%;--s:${rand(10, 22).toFixed(0)}px;--d:${rand(9, 17).toFixed(1)}s;--dl:${(-rand(0, 17)).toFixed(1)}s;--x:${rand(-60, 60).toFixed(0)}px;--alt:${alt}px` + (cores ? `;--fc:${cores[k % cores.length]}` : '');
      box.appendChild(i);
    }
  }
  function estrelas() {
    const box = $('#estrelas');
    if (!box || rm) return;
    for (let k = 0; k < 28; k++) {
      const i = document.createElement('i');
      i.style.cssText = `--l:${rand(0, 100).toFixed(1)}%;--t:${rand(0, 100).toFixed(1)}%;--s:${rand(2, 4).toFixed(1)}px;--d:${rand(2, 5).toFixed(1)}s;--dl:${(-rand(0, 5)).toFixed(1)}s`;
      box.appendChild(i);
    }
  }
  function faixaNatal(cfg) {
    const el = $('.topo-faixa');
    if (!el) return;
    const hoje = new Date();
    const natal = new Date(hoje.getFullYear(), 11, 25);
    const base = new Date(hoje.getFullYear(), hoje.getMonth(), hoje.getDate());
    const dias = Math.round((natal - base) / 86400000);
    let txt = `Promoção de Natal Orvion: site profissional por ${brl(cfg.preco)}`;
    if (dias > 1) txt += ` · faltam ${dias} dias para o Natal`;
    else if (dias === 1) txt += ' · falta 1 dia para o Natal';
    else if (dias === 0) txt += ' · hoje é Natal';
    el.textContent = txt;
  }


  /* ---------- Cenas de Natal ligadas à rolagem ---------- */
  function cenas() {
    const vila = $('#vila');
    const casas = $('.vila-casas');
    const carro = $('.vila-carro');
    const fin = $('#final');
    const tren = $('.n-treno-v');
    const lua = $('.n-lua');
    const fBtn = $('#finalBtn');
    const fundo = $('.n-fundo');
    const b1 = $('.n-b1');
    const b2 = $('.n-b2');
    if (rm) return;
    const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
    const mapa = (t, a, b) => clamp((t - a) / (b - a), 0, 1);
    const suave = x => x * x * (3 - 2 * x);
    let pend = false;
    const frame = () => {
      pend = false;
      const vh = innerHeight;
      if (vila) {
        const r = vila.getBoundingClientRect();
        if (r.bottom > -50 && r.top < vh + 50) {
          const t = clamp((vh - r.top) / (vh + r.height), 0, 1);
          const w = vila.clientWidth;
          const cw = carro.offsetWidth || 150;
          carro.style.translate = `${(w + 20 - (w + cw + 40) * suave(mapa(t, 0.12, 0.88))).toFixed(1)}px 0`;
          casas.style.setProperty('--bx', `${(t * 260).toFixed(1)}px`);
        }
      }
      if (fin) {
        const r = fin.getBoundingClientRect();
        if (r.top < vh + 50 && r.bottom > -50) {
          const t = (vh - r.top) / vh;
          const w = fin.clientWidth;
          const tw = tren.offsetWidth || 250;
          // Entra pela direita, cruza a lua e pousa no centro quando a seção chega ao topo
          const tMax = (document.documentElement.scrollHeight - (r.top + scrollY)) / vh;
          const pt = suave(mapa(t, 0.25, Math.min(1, tMax - 0.06)));
          // No desktop o texto ocupa o centro: o trenó pousa diante da lua
          // passa por cima só da ponta da caixa e pousa à direita do botão, sem cobrir o preço
          const bDir = fBtn ? fBtn.getBoundingClientRect().right - r.left : 0;
          const xFim = w >= 960 ? Math.max(lua.offsetLeft - tw * 0.6, bDir - tw * 0.12) : w * 0.5 - tw * 0.55;
          tren.style.translate = `${(w + 30 + (xFim - w - 30) * pt).toFixed(1)}px ${(-Math.sin(pt * Math.PI) * 46).toFixed(1)}px`;
          lua.style.setProperty('--ly', `${(clamp(t, 0, 1.2) * 40).toFixed(1)}px`);
          fundo.style.setProperty('--fy', `${((1 - clamp(t, 0, 1.2)) * 50).toFixed(1)}px`);
          const pb = suave(mapa(t, 0.45, 0.85));
          b1.style.translate = `${((1 - pb) * -130).toFixed(1)}% 0`;
          b2.style.translate = `${((1 - pb) * 130).toFixed(1)}% 0`;
          const inc = suave(mapa(t, 0.85, 1.05));
          b1.style.rotate = `${(inc * 5).toFixed(2)}deg`;
          b2.style.rotate = `${(inc * -7).toFixed(2)}deg`;
        }
      }
    };
    const pede = () => { if (!pend) { pend = true; requestAnimationFrame(frame); } };
    addEventListener('scroll', pede, { passive: true });
    addEventListener('resize', pede, { passive: true });
    frame();
  }

  /* ---------- Contagem regressiva (data real do config) ---------- */
  function contagem(cfg) {
    const box = $('[data-conta]');
    if (!box) return;
    const fim = new Date(cfg.fim).getTime();
    const cel = { d: $('[data-c=d]', box), h: $('[data-c=h]', box), m: $('[data-c=m]', box), s: $('[data-c=s]', box) };
    const ant = {};
    let timer = 0;
    const tick = () => {
      const falta = fim - Date.now();
      if (!(falta > 0)) {
        box.classList.add('fim');
        $('.conta-t', box).textContent = 'Fale com a gente para confirmar a condição atual.';
        clearInterval(timer);
        return;
      }
      const v = { d: Math.floor(falta / 86400000), h: Math.floor(falta / 3600000) % 24, m: Math.floor(falta / 60000) % 60, s: Math.floor(falta / 1000) % 60 };
      for (const k in v) {
        const t = String(v[k]).padStart(2, '0');
        if (ant[k] !== t) {
          cel[k].textContent = t;
          ant[k] = t;
          if (!rm && k === 's') { cel[k].classList.remove('vira'); void cel[k].offsetWidth; cel[k].classList.add('vira'); }
        }
      }
    };
    if (isNaN(fim)) { box.hidden = true; return; }
    tick();
    timer = setInterval(tick, 1000);
  }

  /* ---------- Efeitos de rolagem ---------- */
  function rolagem() {
    const prog = $('#prog');
    const mancha = $('.hero-mancha');
    const chips = [$('.chip-1'), $('.chip-2'), $('.chip-3')];
    const veloc = [0, 0.07, -0.05, -0.09];
    const hero = $('#hero');
    const fin = $('#final');
    const barra = $('#barra');
    const trilho = $('.faixa-trilho');
    const anim = trilho && trilho.getAnimations ? trilho.getAnimations()[0] : null;
    let ticking = false, lastY = scrollY, rate = 1, decaindo = false;

    const decai = () => {
      rate += (1 - rate) * 0.09;
      if (Math.abs(rate - 1) < 0.03) { rate = 1; decaindo = false; }
      if (anim) anim.playbackRate = rate;
      if (decaindo) requestAnimationFrame(decai);
    };

    const frame = () => {
      ticking = false;
      const y = scrollY;
      const max = document.documentElement.scrollHeight - innerHeight;
      if (prog) prog.style.transform = `scaleX(${max > 0 ? Math.min(1, y / max) : 0})`;

      if (!rm) {
        if (y < innerHeight * 1.6) {
          if (mancha) mancha.style.translate = `0 ${(y * 0.12).toFixed(1)}px`;
          chips.forEach((c, i) => { if (c) c.style.translate = `0 ${(y * veloc[i + 1]).toFixed(1)}px`; });
        }
        const v = y - lastY;
        if (anim && Math.abs(v) > 2) {
          const k = Math.min(Math.abs(v) * 0.35, 8);
          rate = v < 0 ? -(1 + k) : 1 + k;
          anim.playbackRate = rate;
          if (!decaindo) { decaindo = true; requestAnimationFrame(decai); }
        }
      }
      lastY = y;

      if (barra && hero && fin) {
        const passou = hero.getBoundingClientRect().bottom < 0;
        const noFim = fin.getBoundingClientRect().top < innerHeight * 0.55;
        const mostra = passou && !noFim;
        barra.classList.toggle('vis', mostra);
        barra.setAttribute('aria-hidden', mostra ? 'false' : 'true');
      }
    };
    const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } };
    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', onScroll, { passive: true });
    frame();

    // Luz que segue o ponteiro no hero (só com mouse)
    if (matchMedia('(hover:hover)').matches && hero && !rm) {
      const luz = $('.hero-luz');
      let pend = false, px = 0, py = 0;
      hero.addEventListener('pointermove', e => {
        const r = hero.getBoundingClientRect();
        px = e.clientX - r.left; py = e.clientY - r.top;
        if (!pend) { pend = true; requestAnimationFrame(() => { pend = false; luz.style.setProperty('--mx', px + 'px'); luz.style.setProperty('--my', py + 'px'); }); }
      }, { passive: true });
    }
  }

  /* ---------- Aparecer ao rolar, contador, alturas ---------- */
  function aparecer() {
    $$('.nums-grade, .time, .faq').forEach(g => $$(':scope > .rv', g).forEach((el, i) => el.style.setProperty('--i', Math.min(i, 6))));
    const itens = $$('.rv');
    if (!('IntersectionObserver' in window)) { itens.forEach(el => el.classList.add('in')); return; }
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });
    itens.forEach(el => io.observe(el));

    $$('[data-count]').forEach(el => {
      const alvo = parseInt(el.dataset.count, 10);
      if (rm || !alvo) return;
      el.textContent = '0';
      const io2 = new IntersectionObserver(es => {
        if (!es[0].isIntersecting) return;
        io2.disconnect();
        const t0 = performance.now();
        const passo = t => {
          const p = Math.min(1, (t - t0) / 1400);
          el.textContent = Math.round(alvo * (1 - Math.pow(1 - p, 3)));
          if (p < 1) requestAnimationFrame(passo);
        };
        requestAnimationFrame(passo);
      }, { threshold: 0.6 });
      io2.observe(el);
    });
  }

  function alturasRolagem() {
    const calc = () => {
      $$('.janela-tela img').forEach(im => {
        const d = im.offsetHeight - im.parentElement.offsetHeight;
        if (d > 0) im.style.setProperty('--dist', d + 'px');
      });
    };
    calc();
    $$('.janela-tela img').forEach(im => { if (!im.complete) im.addEventListener('load', calc, { once: true }); });
    let t = 0;
    addEventListener('resize', () => { clearTimeout(t); t = setTimeout(calc, 150); }, { passive: true });
  }

  /* ---------- Portfólio: palco estilo stories (um vídeo por vez) ---------- */
  const PORTFOLIO = [
    { id: 'passada-computador', cliente: 'Passada', seg: 'Medicina esportiva', tipo: 'Site no computador', video: true },
    { id: 'ciranda-celular', cliente: 'Ciranda', seg: 'Pediatria', tipo: 'Site no celular', video: true },
    { id: 'faro-totem', cliente: 'Faro', seg: 'Clínica veterinária', tipo: 'Totem de rua', video: true },
    { id: 'colo-computador', cliente: 'Colo', seg: 'Obstetrícia', tipo: 'Site no computador', video: true },
    { id: 'passada-outdoor', cliente: 'Passada', seg: 'Medicina esportiva', tipo: 'Outdoor', video: false },
    { id: 'meridiano-computador', cliente: 'Meridiano', seg: 'Acupuntura', tipo: 'Site no computador', video: true },
    { id: 'faro-celular', cliente: 'Faro', seg: 'Clínica veterinária', tipo: 'Site no celular', video: true },
    { id: 'ciranda-cartaz', cliente: 'Ciranda', seg: 'Pediatria', tipo: 'Cartaz', video: false },
    { id: 'passada-celular', cliente: 'Passada', seg: 'Medicina esportiva', tipo: 'Site no celular', video: true }
  ];
  function portfolio() {
    const palco = $('#portPalco');
    if (!palco) return;
    const midia = $('.port-midia', palco);
    const barras = $('.port-barras', palco);
    const minis = $('#portMinis');
    const cli = $('[data-port-cliente]', palco);
    const tipo = $('[data-port-tipo]', palco);
    const DUR_IMG = 6000;
    const base = id => 'img/portfolio/' + id;

    barras.innerHTML = PORTFOLIO.map(() => '<i><b></b></i>').join('');
    const bs = $$('b', barras);
    minis.innerHTML = PORTFOLIO.map((it, i) => `<button class="port-mini" type="button" data-i="${i}" aria-label="${esc(it.cliente + ', ' + it.tipo)}"><img src="${base(it.id)}.webp" width="720" height="900" alt="" loading="lazy" decoding="async"><span>${esc(it.cliente)}</span></button>`).join('');
    const ms = $$('.port-mini', minis);

    const video = document.createElement('video');
    video.muted = true; video.defaultMuted = true; video.playsInline = true;
    video.setAttribute('muted', ''); video.setAttribute('playsinline', ''); video.setAttribute('aria-hidden', 'true');
    video.preload = 'none'; video.disablePictureInPicture = true;
    const img = document.createElement('img');
    img.alt = ''; img.decoding = 'async'; img.className = 'fora';
    midia.append(img, video);

    let atual = -1, visivel = false, segurando = false, gasto = 0, t0 = 0, iniciado = false;
    const rodando = () => visivel && !segurando && !document.hidden && !rm;
    const pinta = p => bs.forEach((b, k) => b.style.setProperty('--p', k < atual ? 1 : k > atual ? 0 : p));

    function atualiza() {
      const it = PORTFOLIO[atual];
      if (!it) return;
      if (it.video) {
        if (rodando()) { const pr = video.play(); if (pr) pr.catch(() => {}); } else video.pause();
      }
      img.style.animationPlayState = rodando() ? 'running' : 'paused';
    }

    function vai(i) {
      atual = (i + PORTFOLIO.length) % PORTFOLIO.length;
      const it = PORTFOLIO[atual];
      cli.textContent = it.cliente;
      tipo.textContent = `${it.seg} · ${it.tipo}`;
      ms.forEach((m, k) => { m.classList.toggle('on', k === atual); m.setAttribute('aria-current', k === atual ? 'true' : 'false'); });
      const m = ms[atual];
      if (minis.scrollWidth > minis.clientWidth) minis.scrollTo({ left: m.offsetLeft - (minis.clientWidth - m.offsetWidth) / 2, behavior: rm ? 'auto' : 'smooth' });
      gasto = 0; t0 = 0; pinta(0);
      if (it.video) {
        img.classList.add('fora');
        video.poster = base(it.id) + '.webp';
        video.src = base(it.id) + '.mp4';
        video.classList.remove('fora');
        video.load();
      } else {
        video.pause();
        video.removeAttribute('src');
        video.removeAttribute('poster');
        video.load();
        video.classList.add('fora');
        img.classList.remove('zoom');
        img.src = base(it.id) + '.webp';
        img.classList.remove('fora');
        void img.offsetWidth;
        img.classList.add('zoom');
      }
      atualiza();
    }

    video.addEventListener('ended', () => { if (!rm) vai(atual + 1); });

    const tick = now => {
      requestAnimationFrame(tick);
      const it = PORTFOLIO[atual];
      if (!it) return;
      let p;
      if (it.video) {
        const d = video.duration;
        p = d ? video.currentTime / d : 0;
      } else {
        if (rodando() && t0) gasto += now - t0;
        t0 = now;
        p = gasto / DUR_IMG;
        if (p >= 1) { vai(atual + 1); return; }
      }
      pinta(Math.min(1, p));
    };

    // Toque: esquerda volta, direita avança; segurar pausa (como nos stories)
    let timerSeg = 0, ignora = false;
    palco.addEventListener('pointerdown', () => {
      clearTimeout(timerSeg);
      timerSeg = setTimeout(() => { segurando = true; ignora = true; atualiza(); }, 260);
    });
    const solta = () => { clearTimeout(timerSeg); if (segurando) { segurando = false; atualiza(); } };
    palco.addEventListener('pointerup', solta);
    palco.addEventListener('pointercancel', solta);
    palco.addEventListener('pointerleave', solta);
    palco.addEventListener('contextmenu', e => e.preventDefault());
    const pula = d => () => {
      if (ignora) { ignora = false; return; }
      palco.classList.add('usou');
      vai(atual + d);
    };
    $('.port-ant', palco).addEventListener('click', pula(-1));
    $('.port-prox', palco).addEventListener('click', pula(1));
    palco.addEventListener('keydown', e => {
      if (e.key === 'ArrowRight') { palco.classList.add('usou'); vai(atual + 1); }
      if (e.key === 'ArrowLeft') { palco.classList.add('usou'); vai(atual - 1); }
    });
    ms.forEach((m, k) => m.addEventListener('click', () => { palco.classList.add('usou'); vai(k); }));
    document.addEventListener('visibilitychange', atualiza);

    // Só carrega quando a seção chega perto; só toca quando está visível
    const comeca = () => { if (!iniciado) { iniciado = true; vai(0); requestAnimationFrame(tick); } };
    if ('IntersectionObserver' in window) {
      const perto = new IntersectionObserver(es => { if (es[0].isIntersecting) { comeca(); perto.disconnect(); } }, { rootMargin: '400px 0px' });
      perto.observe(palco);
    } else comeca();
    // Visível = pelo menos 35% do palco na tela (medido na rolagem; não depende do IntersectionObserver)
    let pendV = false;
    const checa = () => {
      pendV = false;
      const r = palco.getBoundingClientRect();
      const vis = Math.max(0, Math.min(r.bottom, innerHeight) - Math.max(r.top, 0)) / (r.height || 1);
      if (vis >= 0.35 && !iniciado) comeca();
      const agora = vis >= 0.35;
      if (agora !== visivel) { visivel = agora; atualiza(); }
    };
    const pedeV = () => { if (!pendV) { pendV = true; requestAnimationFrame(checa); } };
    addEventListener('scroll', pedeV, { passive: true });
    addEventListener('resize', pedeV, { passive: true });
    checa();
  }

  /* ---------- Diálogos ---------- */
  function abre(d) {
    if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', '');
    document.documentElement.style.overflow = 'hidden';
  }
  function dialogos() {
    $$('dialog').forEach(d => {
      d.addEventListener('close', () => { document.documentElement.style.overflow = ''; });
      d.addEventListener('click', e => {
        if (e.target !== d) return;
        const r = d.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
      });
    });
    $$('[data-fechar]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
  }

  /* ---------- Pacote (carrossel automático) ---------- */
  function pacote() {
    const raiz = $('#carrossel');
    if (!raiz) return;
    const est = $('.estudio', raiz);
    const abas = $$('.aba', raiz);
    const leg = $('[data-leg]', raiz);
    const num = $('[data-palco-n]', raiz);
    const LEGS = ['Escrevemos o texto', 'Cores, fontes e tamanhos', 'Imagem de qualidade', 'No ar e no Google', 'Pronto em 3 dias úteis'];
    // tempo de cada parte (a barra da aba anda nesse tempo e depois passa para a próxima)
    const DUR = [8600, 9600, 8400, 9400, 7000];
    abas.forEach((a, k) => a.style.setProperty('--dur', `${DUR[k]}ms`));
    if (rm) raiz.classList.add('sem-auto');
    const M = !rm && window.Motion && window.Motion.animate ? window.Motion : null;
    const carimbo = $('#carimboPacote');

    const mk = $('.mk', est);
    const cur = $('.cursor', est);
    const tH = $('[data-mk-h]', est), tA = $('[data-mk-ac]', est), tP = $('[data-mk-p]', est);
    const H = 'Olhar de perto é o nosso ', A = 'jeito.', P = 'Consulta de 40 minutos e salas separadas para gatos e cães.';
    const fd = $('.ferr-design', est), fi = $('.ferr-img', est);
    const fiQ = $('[data-fi-q]', est), fiD = $('[data-fi-d]', est);
    const ar = $('.v-ar', est), url = $('[data-url]', est), ps = $('[data-ps]', est), gauge = $('.gauge', est), busca = $('[data-busca]', est);
    const dias = $('.dias', est);
    const URL = 'https://seusite.com.br', BUSCA = 'clínica veterinária recife';

    // fila de tempos da parte atual: trocar de parte cancela tudo
    let fila = [];
    const em = (ms, fn) => { fila.push(setTimeout(fn, ms)); };
    const limpa = () => { fila.forEach(clearTimeout); fila = []; $$('.fi-voo', est).forEach(v => v.remove()); };
    const digita = (el, txt, t0, v) => {
      for (let i = 1; i <= txt.length; i++) em(t0 + i * v, () => { el.textContent = txt.slice(0, i); });
      return t0 + txt.length * v;
    };
    const ponto = el => {
      const a = est.getBoundingClientRect(), b = el.getBoundingClientRect();
      return [b.left - a.left + b.width * 0.5 - 5, b.top - a.top + b.height * 0.55 - 3];
    };
    const aponta = (t, el) => em(t, () => { const [x, y] = ponto(el); cur.style.transform = `translate(${x}px,${y}px)`; cur.classList.add('on'); });
    const clica = t => em(t, () => { cur.classList.remove('clica'); void cur.offsetWidth; cur.classList.add('clica'); });
    const some = t => em(t, () => cur.classList.remove('on'));
    const marcaUm = (grupo, el) => { $$('i', grupo).forEach(i => i.classList.toggle('on', i === el)); };

    // estado do site de exemplo depois de n partes prontas (0 = rascunho)
    const mkEstado = n => {
      mk.className = 'mk' + (n === 0 ? ' vazio' : ' tem-eye') + (n >= 2 ? ' d-creme d-serif d-grande' : '') + (n >= 3 ? ' tem-foto' : '');
      mk.dataset.cor = n >= 2 ? 'laranja' : 'neutro';
      tH.textContent = n >= 1 ? H : '';
      tA.textContent = n >= 1 ? A : '';
      tP.textContent = n >= 1 ? P : '';
      const cores = $('.ferr-cores', fd), fontes = $('.ferr-fontes', fd);
      marcaUm(cores, n >= 2 ? $('[data-cor=creme]', cores) : null);
      marcaUm(fontes, $$('i', fontes)[n >= 2 ? 1 : 0]);
      fd.classList.toggle('tam-max', n >= 2);
      fi.className = 'ferr ferr-img' + (n >= 3 ? ' boa' : '');
      fiQ.textContent = 'Foto do cliente';
      fiD.textContent = n >= 3 ? 'Alta qualidade' : 'Baixa qualidade';
    };
    const arEstado = cheio => {
      ar.className = 'vista v-ar' + (cheio ? ' entra c1 c2 c3 c4 g-ok' : '');
      url.textContent = cheio ? URL : '';
      busca.textContent = cheio ? BUSCA : '';
      ps.textContent = cheio ? '90+' : '0';
      gauge.style.setProperty('--p', cheio ? 94 : 0);
    };
    const diasEstado = cheio => { dias.className = 'dias' + (cheio ? ' d1 d2 d3 chips fim' : ''); };

    const PARTES = [
      // 1. Texto: clica no título e digita
      () => {
        mkEstado(0);
        const h = $('.mk-h', mk), p = $('.mk-p', mk), btn = $('.mk-btn', mk);
        aponta(450, h); clica(1150);
        em(1250, () => { mk.classList.remove('vazio'); mk.classList.add('tem-eye', 'digita-h', 'sem-btn'); });
        let t = digita(tH, H, 1400, 62);
        t = digita(tA, A, t, 80);
        em(t + 120, () => { mk.classList.remove('digita-h'); mk.classList.add('digita-p'); });
        aponta(t, p);
        t = digita(tP, P, t + 450, 26);
        em(t + 150, () => mk.classList.remove('digita-p'));
        aponta(t + 200, btn); clica(t + 900);
        em(t + 950, () => mk.classList.remove('sem-btn'));
        some(t + 1700);
      },
      // 2. Design: troca cores, fonte e tamanho
      () => {
        mkEstado(1);
        const cores = $('.ferr-cores', fd), fontes = $('.ferr-fontes', fd);
        const cor = c => $(`[data-cor=${c}]`, cores);
        aponta(600, cor('verde')); clica(1300);
        em(1350, () => { mk.dataset.cor = 'verde'; marcaUm(cores, cor('verde')); });
        aponta(2100, cor('laranja')); clica(2800);
        em(2850, () => { mk.dataset.cor = 'laranja'; marcaUm(cores, cor('laranja')); });
        aponta(3600, cor('creme')); clica(4300);
        em(4350, () => { mk.classList.add('d-creme'); marcaUm(cores, cor('creme')); });
        aponta(5100, $$('i', fontes)[1]); clica(5800);
        em(5850, () => { mk.classList.add('d-serif'); marcaUm(fontes, $$('i', fontes)[1]); });
        const bola = $('.ferr-tam i', fd);
        aponta(6600, bola); clica(7300);
        em(7350, () => {
          fd.classList.add('tam-max');
          mk.classList.add('d-grande');
          const a = est.getBoundingClientRect(), tr = $('.ferr-tam', fd).getBoundingClientRect();
          cur.style.transform = `translate(${tr.right - a.left - 13}px,${tr.top - a.top + 10}px)`;
        });
        some(8700);
      },
      // 3. Imagem: melhora a foto e monta o topo
      () => {
        mkEstado(2);
        em(500, () => { fi.classList.add('melhora'); fiQ.textContent = 'Melhorando a imagem'; });
        em(2000, () => { fi.classList.add('boa'); fiQ.textContent = 'Foto do cliente'; fiD.textContent = 'Alta qualidade'; });
        const foto = $('.fi-foto', fi), alvo = $('.mk-foto', mk);
        aponta(2500, foto); clica(3200);
        em(3250, () => {
          const a = est.getBoundingClientRect(), b = foto.getBoundingClientRect(), c = alvo.getBoundingClientRect();
          const v = document.createElement('span');
          v.className = 'fi-voo';
          v.innerHTML = `<img src="${$('img', foto).getAttribute('src')}" alt="">`;
          Object.assign(v.style, { left: `${b.left - a.left}px`, top: `${b.top - a.top}px`, width: `${b.width}px`, height: `${b.height}px` });
          est.appendChild(v);
          void v.offsetWidth;
          Object.assign(v.style, { left: `${c.left - a.left}px`, top: `${c.top - a.top}px`, width: `${c.width}px`, height: `${c.height}px`, borderRadius: '6px' });
          cur.style.transform = `translate(${c.left - a.left + c.width * 0.5}px,${c.top - a.top + c.height * 0.5}px)`;
        });
        em(4250, () => { mk.classList.add('tem-foto', 'monta'); $$('.fi-voo', est).forEach(v => v.remove()); });
        some(4500);
      },
      // 4. No ar: endereço com cadeado, nota, velocidade e o Google
      () => {
        arEstado(false);
        em(250, () => ar.classList.add('entra'));
        let t = digita(url, URL, 800, 45);
        em(t + 100, () => ar.classList.add('c1'));
        em(t + 800, () => {
          ar.classList.add('c2');
          for (let i = 1; i <= 20; i++) em(i * 55, () => {
            const v = Math.round(94 * i / 20);
            gauge.style.setProperty('--p', v);
            ps.textContent = i === 20 ? '90+' : String(Math.min(v, 90));
          });
        });
        em(t + 2300, () => ar.classList.add('c3'));
        em(t + 3000, () => ar.classList.add('c4'));
        t = digita(busca, BUSCA, t + 3300, 34);
        em(t + 250, () => ar.classList.add('g-ok'));
      },
      // 5. Tudo em 3 dias úteis
      () => {
        diasEstado(false);
        em(300, () => dias.classList.add('d1'));
        em(1200, () => dias.classList.add('d2'));
        em(2100, () => dias.classList.add('d3'));
        em(3000, () => dias.classList.add('chips'));
        em(4000, () => dias.classList.add('fim'));
      }
    ];
    // movimento reduzido: cada parte aparece pronta
    const PRONTAS = [() => mkEstado(1), () => mkEstado(2), () => mkEstado(3), () => arEstado(true), () => diasEstado(true)];

    // Cada parte vista ganha um ✓; com as 5 vistas, aparece o carimbo "Tudo incluso"
    const marca = k => {
      const a = abas[k];
      if (!a || a.classList.contains('feita')) return;
      a.classList.add('feita');
      if (abas.every(x => x.classList.contains('feita')) && !carimbo.classList.contains('on')) {
        carimbo.classList.add('on');
        if (M) M.animate(carimbo, { transform: ['scale(1.8) rotate(-14deg)', 'scale(1) rotate(-3deg)'], opacity: [0, 1] }, { type: M.spring, stiffness: 320, damping: 15 });
        else carimbo.style.transform = 'rotate(-3deg)';
      }
    };

    let atual = 0, comecou = false;
    const vai = i => {
      if (comecou && !rm) marca(atual);
      atual = (i + PARTES.length) % PARTES.length;
      if (rm) marca(atual);
      limpa();
      cur.classList.remove('on');
      est.dataset.p = atual;
      (rm ? PRONTAS : PARTES)[atual]();
      abas.forEach((a, k) => {
        a.classList.remove('on');
        a.setAttribute('aria-selected', 'false');
        if (k === atual) { void a.offsetWidth; a.classList.add('on'); a.setAttribute('aria-selected', 'true'); }
      });
      leg.style.opacity = '0';
      setTimeout(() => { leg.textContent = LEGS[atual]; leg.style.opacity = '1'; }, 140);
      num.textContent = atual + 1;
    };
    abas.forEach((a, k) => a.addEventListener('click', () => { comecou = true; vai(k); }));
    $('[data-volta]', raiz).addEventListener('click', () => { comecou = true; vai(atual - 1); });
    $('[data-avanca]', raiz).addEventListener('click', () => { comecou = true; vai(atual + 1); });
    abas.forEach(a => $('.aba-barra', a).addEventListener('animationend', () => { if (a.classList.contains('on')) vai(atual + 1); }));

    const pausa = on => raiz.classList.toggle('pausa', on);
    raiz.addEventListener('mouseenter', () => pausa(true));
    raiz.addEventListener('mouseleave', () => pausa(false));
    raiz.addEventListener('focusin', () => pausa(true));
    raiz.addEventListener('focusout', () => pausa(false));

    // começa a primeira parte só quando o palco aparece na tela
    mkEstado(rm ? 1 : 0);
    pausa(true);
    const inicia = () => { if (!comecou) { comecou = true; vai(0); } };
    if (rm) { comecou = true; vai(0); }
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(es => {
        const vis = es[0].isIntersecting;
        if (vis) inicia();
        pausa(!vis);
      }, { threshold: 0.35 }).observe($('.palco', raiz));
    } else inicia();

    let x0 = null;
    raiz.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
    raiz.addEventListener('touchend', e => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      x0 = null;
      if (Math.abs(dx) > 45) { comecou = true; vai(atual + (dx < 0 ? 1 : -1)); }
    }, { passive: true });
  }

  /* ---------- Dúvidas: a pergunta vira mensagem e a resposta chega digitando ---------- */
  function duvidas() {
    const log = $('#chatLog');
    if (!log) return;
    const bolha = (cls, txt) => {
      const p = document.createElement('p');
      p.className = 'bolha ' + cls;
      p.textContent = txt;
      log.appendChild(p);
      return p;
    };
    const mostra = el => {
      const r = el.getBoundingClientRect();
      if (r.bottom > innerHeight - 90) el.scrollIntoView({ behavior: rm ? 'auto' : 'smooth', block: 'center' });
    };
    $$('.chat-q').forEach(b => b.addEventListener('click', () => {
      b.hidden = true;
      mostra(bolha('eu', b.textContent));
      const resp = () => mostra(bolha('ela', b.dataset.r));
      if (rm) { resp(); return; }
      const d = document.createElement('p');
      d.className = 'bolha ela pontos';
      d.setAttribute('aria-label', 'Digitando');
      d.innerHTML = '<i></i><i></i><i></i>';
      log.appendChild(d);
      setTimeout(() => { d.remove(); resp(); }, 900);
    }));
  }

  /* ---------- Escolha dos presentes + envio ---------- */
  function escolha(cfg) {
    const inc = cfg.inclusos;
    const extraV = cfg.extra;
    const todos = cfg.presentes;
    const porId = Object.fromEntries(todos.map(p => [p.id, p]));
    const M = !rm && window.Motion && window.Motion.animate ? window.Motion : null;
    const tilesBox = $('#tiles');
    const slotsBox = $('#slots');
    const dica = $('#dica');
    const bonus = $('#bonus');
    const btnSug = $('#sugestao');
    const barra = $('#barra');
    const bSlots = $('#barraSlots');
    const bBtn = $('#barraBtn');
    const hSlots = $('#heroSlots');
    const hTxt = $('[data-hero-caixa]');
    const hBtn = $('[data-hero-btn]');
    const fSlots = $('#finalSlots');
    const fBtn = $('#finalBtn');
    const barraN = $('[data-barra-n]');
    const passos = $$('.passos li');
    const passoN = $('[data-passo-n]');
    const caixaPe = $('[data-caixa-pe]');
    const caixaImg = $('.caixa-img');
    const caixaN = $('[data-caixa-n]');
    const DICA0 = dica.innerHTML;

    const od = {};
    $$('[data-od]').forEach(el => { od[el.dataset.od] = new Od(el); });
    if (od.total) od.total.set(cfg.preco);
    if (od.barra) od.barra.set(cfg.preco);
    if (od.hero) {
      od.hero.set(cfg.precoDe);
      setTimeout(() => od.hero.set(cfg.preco), rm ? 0 : 1300);
    }
    $$('[data-de]').forEach(el => { el.textContent = brl(cfg.precoDe); });
    $$('[data-preco-txt]').forEach(el => { el.textContent = brl(cfg.preco); });
    $$('[data-extra]').forEach(el => { el.textContent = '+' + brl(extraV); });
    $$('[data-atendente]').forEach(el => { el.textContent = cfg.atendente; });
    $('[data-bonus-t]').textContent = cfg.bonus.titulo;
    $('[data-bonus-d]').textContent = cfg.bonus.curto;

    const icone = p => `<svg class="ic"><use href="#i-${esc(p.icone)}"/></svg>`;
    tilesBox.innerHTML = todos.map(p => `
      <label class="tile" data-id="${esc(p.id)}">
        <input type="checkbox" value="${esc(p.id)}" aria-label="${esc(p.titulo)}">
        <span class="tile-mais" aria-hidden="true"><svg class="ic"><use href="#i-check"/></svg></span>
        <span class="tile-ic" aria-hidden="true">${icone(p)}</span>
        <b>${esc(p.titulo)}</b>
        <small><span class="p-gratis"><s>${brl(p.valor)}</s> <strong>Grátis</strong></span><span class="p-extra">+${brl(extraV)}</span></small>
      </label>`).join('');
    const tiles = $$('.tile', tilesBox);
    const tileDe = id => tiles.find(t => t.dataset.id === id);

    // Saiba mais: o que vem em cada presente, com botão para colocar na caixa dali mesmo
    const iDlg = $('#infoDlg');
    const iLista = $('#infoLista');
    if (iDlg && iLista) {
      $('[data-info-sub]', iDlg).textContent = `Os ${inc} primeiros são grátis. Do ${inc + 1}º em diante, +${brl(extraV)} cada.`;
      iLista.innerHTML = todos.map(p => `
        <li class="info-item" data-info="${esc(p.id)}">
          <span class="info-ic" aria-hidden="true">${icone(p)}</span>
          <div class="info-cab"><b>${esc(p.titulo)}</b><small>vale ${brl(p.valor)}</small></div>
          <p>${esc(p.longo || p.curto)}</p>
          <button class="info-bt" type="button" data-info-id="${esc(p.id)}" aria-pressed="false"></button>
        </li>`).join('') + `
        <li class="info-item bonus-i">
          <span class="info-ic" aria-hidden="true"><svg class="ic"><use href="#i-link"/></svg></span>
          <div class="info-cab"><b>${esc(cfg.bonus.titulo)}<span class="info-et">Bônus</span></b><small>vale ${brl(cfg.bonus.valor)}</small></div>
          <p>${esc(cfg.bonus.longo || cfg.bonus.curto)} Vem grátis quando você escolhe o ${inc + 1}º presente.</p>
        </li>`;
      iLista.addEventListener('click', e => {
        const b = e.target.closest('[data-info-id]');
        if (!b) return;
        const inp = $('input', tileDe(b.dataset.infoId));
        if (inp) inp.click();
      });
      $('#saibaMais').addEventListener('click', () => { abre(iDlg); iDlg.scrollTop = 0; });
    }
    const infoBotoes = () => $$('[data-info-id]').forEach(b => {
      const on = sel.includes(b.dataset.infoId);
      b.closest('.info-item').classList.toggle('on', on);
      b.setAttribute('aria-pressed', on);
      b.innerHTML = on ? '<svg class="ic"><use href="#i-check"/></svg>' : '';
      b.setAttribute('aria-label', (on ? 'Tirar da caixa: ' : 'Colocar na caixa: ') + porId[b.dataset.infoId].titulo);
    });

    let sel = [];
    let ultimo = null;
    let jaAdicionou = false;
    let bonusLivre = false;
    const voando = new Set();
    const total = () => cfg.preco + Math.max(0, sel.length - inc) * extraV;

    // Caixa: o site fica fixo; depois vêm os presentes e os lugares vazios
    function slots() {
      const n = sel.length;
      const vazios = n < inc ? inc - n : n < todos.length ? 1 : 0;
      const cheios = sel.map((id, i) => {
        const p = porId[id];
        const ex = i >= inc;
        return `<div class="slot cheio${ex ? ' ex' : ''}${voando.has(id) ? ' chegando' : ''}" data-id="${esc(id)}"${ex ? ` data-preco="+${brl(extraV)}"` : ''}><span class="slot-ic">${icone(p)}</span><b>${esc(p.rotulo || p.titulo)}</b></div>`;
      });
      const resto = Array.from({ length: vazios }, (_, k) => {
        const pago = n + k >= inc;
        return `<div class="slot vazio${pago ? ' pago' : ''}" aria-hidden="true"><span class="gift vaga" style="--g:28px"><span></span></span><small>${pago ? '+' + brl(extraV) : 'grátis'}</small></div>`;
      });
      $$('.slot:not(.slot-site)', slotsBox).forEach(s => s.remove());
      slotsBox.insertAdjacentHTML('beforeend', cheios.join('') + resto.join(''));
    }

    function render(msg) {
      const n = sel.length;
      const extras = Math.max(0, n - inc);

      tiles.forEach(t => {
        const i = sel.indexOf(t.dataset.id);
        t.classList.toggle('sel', i >= 0);
        t.classList.toggle('extra-sel', i >= inc);
        $('input', t).checked = i >= 0;
      });
      tilesBox.classList.toggle('cheio', n >= inc);
      slots();

      // Passos: 1 site (sempre feito), 2 presentes, 3 enviar
      passoN.textContent = `${Math.min(n, inc)}/${inc}` + (extras ? ` +${extras}` : '');
      passos[1].classList.toggle('feito', n >= inc);
      passos[1].classList.toggle('agora', n < inc);
      passos[2].classList.toggle('agora', n >= inc);
      if (caixaN) { caixaN.textContent = n; caixaN.classList.toggle('on', n > 0); }
      caixaPe.textContent = n < inc ? `Falta${inc - n > 1 ? 'm' : ''} ${inc - n} presente${inc - n > 1 ? 's' : ''} grátis.` : extras ? `${extras} extra${extras > 1 ? 's' : ''} + bônus liberado.` : 'Caixa completa. Pode enviar!';

      const t = total();
      if (od.total) od.total.set(t);
      if (od.barra) od.barra.set(t);

      const livre = extras >= 1;
      bonus.classList.toggle('livre', livre);
      bonus.classList.toggle('locked', !livre);
      $('[data-bonus-estado]').textContent = livre ? 'Liberado' : `No ${inc + 1}º presente`;
      if (livre && !bonusLivre) { burstEl(bonus, 40); vibra([20, 40, 20]); }
      bonusLivre = livre;

      btnSug.textContent = n ? 'Esvaziar caixa' : 'Escolher por mim';
      infoBotoes();

      // Barra fixa: a mesma caixa em miniatura
      if (barraN) barraN.textContent = n === 0 ? 'Site incluso' : n < inc ? `${n} de ${inc} grátis` : extras ? `+${extras} extra${extras > 1 ? 's' : ''}` : 'Caixa completa';
      if (bSlots) {
        bSlots.innerHTML = Array.from({ length: inc }, (_, i) => i < n
          ? `<i class="on${voando.has(sel[i]) ? ' chegando' : ''}" data-id="${esc(sel[i])}">${icone(porId[sel[i]])}</i>`
          : '<i><span class="gift vaga"><span></span></span></i>').join('') + (extras ? `<i class="mais">+${extras}</i>` : '');
      }
      // Topo: a mesma caixa, para quem voltar lá em cima ver o que já escolheu
      if (hSlots) {
        hSlots.innerHTML = Array.from({ length: inc }, (_, i) => i < n ? `<i class="on">${icone(porId[sel[i]])}</i>` : '<i><span class="gift"><span></span></span></i>').join('') + (extras ? `<i class="mais">+${extras}</i>` : '');
        hTxt.textContent = n === 0 ? `+ ${inc} presentes grátis` : n < inc ? `+ ${n} de ${inc} presentes` : extras ? `+ ${inc} grátis e ${extras} extra${extras > 1 ? 's' : ''}` : `+ ${inc} presentes grátis`;
        hBtn.textContent = n >= inc ? 'Ver minha caixa' : 'Escolher meus presentes';
      }
      // Fim da página: a caixa como ficou, antes do último botão
      if (fSlots) {
        fSlots.innerHTML = Array.from({ length: inc }, (_, i) => i < n ? `<i class="on">${icone(porId[sel[i]])}</i>` : '<i><span class="gift"><span></span></span></i>').join('') + (extras ? `<i class="mais">+${extras}</i>` : '');
        $('[data-final-t]').textContent = n === 0 ? 'Sua caixa' : 'Seu pedido';
        $('[data-final-d]').textContent = n === 0 ? `Site incluso + ${inc} presentes grátis` : n < inc ? `Site + ${n} presente${n > 1 ? 's' : ''}. Falta${inc - n > 1 ? 'm' : ''} ${inc - n} grátis.` : extras ? `Site + ${inc} presentes + ${extras} extra${extras > 1 ? 's' : ''} e bônus` : `Site + ${inc} presentes grátis`;
        $('[data-final-total]').textContent = brl(total());
        $('[data-final-btn]').textContent = n >= inc ? 'Enviar minha caixa' : 'Escolher meus presentes';
      }
      if (barra) barra.classList.toggle('pronto', n >= inc);
      if (bBtn) {
        $('.bb-curto', bBtn).textContent = n >= inc ? 'Enviar' : 'Escolher';
        $('.bb-longo', bBtn).textContent = n >= inc ? 'Enviar no WhatsApp' : 'Escolher presentes';
      }

      let html, alerta = false;
      if (msg) { html = msg.html; alerta = !!msg.alerta; }
      else if (n === 0) html = DICA0;
      else if (ultimo && porId[ultimo] && sel.includes(ultimo)) html = `<b>${esc(porId[ultimo].titulo)}</b>: ${esc(porId[ultimo].curto)}`;
      else if (n >= inc) html = `<b>Caixa completa.</b> Quer mais? Cada extra é +${brl(extraV)}.`;
      else html = `<b>${n} na caixa.</b> Falta${inc - n === 1 ? '' : 'm'} ${inc - n} grátis.`;
      dica.innerHTML = html;
      dica.classList.toggle('alerta', alerta);
    }

    // Voo do presente: sai do ícone do cartão e cai no lugar da caixa
    function voa(id) {
      const tile = tileDe(id);
      const alvo = $(`.slot[data-id="${id}"]`, slotsBox);
      const aparece = () => {
        voando.delete(id);
        const s = $(`.slot[data-id="${id}"]`, slotsBox);
        if (!s) return;
        s.classList.remove('chegando');
        if (M) M.animate(s, { transform: ['scale(.82)', 'scale(1)'] }, { type: M.spring, stiffness: 420, damping: 14 });
        if (M && caixaImg) M.animate(caixaImg, { transform: ['scale(1.06,.9)', 'scale(1)'] }, { type: M.spring, stiffness: 520, damping: 11 });
        if (M && caixaN) M.animate(caixaN, { transform: ['scale(1.45)', 'scale(1)'] }, { type: M.spring, stiffness: 500, damping: 12 });
        const b = bSlots && ($(`[data-id="${id}"]`, bSlots) || $('.mais', bSlots));
        if (b) {
          b.classList.remove('chegando');
          if (M) M.animate(b, { transform: ['scale(.5)', 'scale(1)'] }, { type: M.spring, stiffness: 500, damping: 13 });
        }
      };
      if (!alvo) { aparece(); return; }
      if (!M || !tile) { aparece(); return; }
      const de = $('.tile-ic', tile).getBoundingClientRect();
      // Se a caixa estiver fora da tela, o presente voa para a mini caixa da barra
      const cx = caixaImg ? caixaImg.getBoundingClientRect() : null;
      const ic0 = cx ? { left: cx.left + cx.width * 0.4, top: cx.top + cx.height * 0.28, width: cx.width * 0.2, height: cx.width * 0.2, bottom: cx.bottom } : $('.slot-ic', alvo).getBoundingClientRect();
      const fora = ic0.bottom < 0 || ic0.top > innerHeight;
      const naBarra = fora && barra && barra.classList.contains('vis') ? ($(`[data-id="${id}"]`, bSlots) || $('.mais', bSlots)) : null;
      const ic = naBarra ? naBarra.getBoundingClientRect() : ic0;
      const x0 = de.left, y0 = de.top;
      const x1 = ic.left + ic.width / 2 - de.width / 2;
      const y1 = Math.max(-40, Math.min(innerHeight - 20, ic.top + ic.height / 2 - de.height / 2));
      const fim = naBarra ? ic.width / de.width : 0.55;
      const pico = Math.min(y0, y1) - 70;
      const v = document.createElement('div');
      v.className = 'voador' + (alvo.classList.contains('ex') ? ' ex' : '');
      v.innerHTML = icone(porId[id]);
      document.body.appendChild(v);
      const tr = (x, y, s, r) => `translate(${x.toFixed(1)}px,${y.toFixed(1)}px) scale(${s}) rotate(${r}deg)`;
      let feito = false;
      const pousa = () => { if (feito) return; feito = true; v.remove(); aparece(); };
      setTimeout(pousa, 1000); // se a aba congelar a animação, o presente aparece mesmo assim
      M.animate(v, { transform: [tr(x0, y0, 1, 0), tr((x0 + x1) / 2, pico, 1.12, -10), tr(x1, y1, fim, 0)], opacity: [1, 1, naBarra ? 1 : 0.35] }, { duration: 0.62, ease: [0.22, 1, 0.36, 1] })
        .finished.then(pousa, pousa);
    }

    function adiciona(id) {
      sel.push(id);
      ultimo = id;
      if (!jaAdicionou) { jaAdicionou = true; track('AddToCart', { content_name: porId[id].titulo, currency: 'BRL', value: cfg.preco }); }
      vibra(12);
      if (M) voando.add(id);
      render();
      const mais = $('.tile-mais', tileDe(id));
      if (M && mais) M.animate(mais, { transform: ['scale(.5) rotate(-90deg)', 'scale(1) rotate(0deg)'] }, { type: M.spring, stiffness: 500, damping: 16 });
      voa(id);
      if (sel.length === inc) setTimeout(() => burstEl($('#caixa'), 26), M ? 650 : 0);
    }

    function tira(id) {
      sel = sel.filter(x => x !== id);
      if (ultimo === id) ultimo = null;
      const s = $(`.slot[data-id="${id}"]`, slotsBox);
      if (!M || !s) { render(); return; }
      let feito = false;
      const some = () => { if (!feito) { feito = true; render(); } };
      setTimeout(some, 400);
      M.animate(s, { transform: ['scale(1)', 'scale(.4)'], opacity: [1, 0] }, { duration: 0.18, ease: 'easeIn' }).finished.then(some, some);
    }

    tilesBox.addEventListener('change', e => {
      const tile = e.target.closest('.tile');
      if (!tile) return;
      const id = tile.dataset.id;
      if (e.target.checked) adiciona(id); else tira(id);
    });

    btnSug.addEventListener('click', () => {
      if (sel.length) { sel = []; ultimo = null; render(); return; }
      const ids = (cfg.sugestao || []).filter(id => porId[id]).slice(0, inc);
      ids.forEach((id, k) => setTimeout(() => adiciona(id), M ? k * 260 : 0));
    });

    render();

    // Cartões entram em sequência quando a caixa aparece
    if (M && M.inView && M.stagger) {
      tiles.forEach(t => { t.style.opacity = '0'; });
      M.inView(tilesBox, () => {
        const limpa = () => tiles.forEach(t => { t.getAnimations().forEach(a => a.cancel()); t.style.opacity = ''; t.style.transform = ''; });
        setTimeout(limpa, 1400);
        M.animate(tiles, { opacity: [0, 1], transform: ['translateY(18px) scale(.96)', 'translateY(0) scale(1)'] }, { delay: M.stagger(0.05), duration: 0.45, ease: [0.22, 1, 0.36, 1] })
          .finished.then(limpa, limpa);
      }, { amount: 0.2 });
    }

    /* ----- Lead ----- */
    const dlg = $('#leadDlg');
    const form = $('#leadForm');
    const erro = $('#leadErro');
    const chips = $('#leadResumo');
    const submit = $('button[type=submit]', form);

    function mensagemWa(nome) {
      const extras = Math.max(0, sel.length - inc);
      const linhas = [
        `Olá! ${nome ? 'Sou ' + nome + '. ' : ''}Vim pela Promoção de Natal da Orvion e quero meu site por ${brl(cfg.preco)}.`,
        `Presentes: ${sel.length ? sel.map(id => porId[id].titulo).join(', ') : 'ainda vou escolher'}`
      ];
      if (extras) linhas.push(`Extras: ${extras} (+${brl(extras * extraV)})`);
      linhas.push(`Bônus ${cfg.bonus.titulo.toLowerCase()}: ${extras ? 'sim' : 'não'}`);
      linhas.push(`Total: ${brl(total())}`);
      return linhas.join('\n');
    }
    const urlWa = nome => `https://wa.me/${cfg.whatsapp}?text=${encodeURIComponent(mensagemWa(nome))}`;

    // Oferta: com exatamente os presentes grátis, mostra uma vez o 4º + bônus antes do envio
    const oDlg = $('#ofertaDlg');
    let ofertaVista = false;
    if (oDlg) {
      $('[data-oferta-extra]', oDlg).textContent = brl(extraV);
      $('[data-oferta-bonus]', oDlg).textContent = cfg.bonus.titulo.toLowerCase();
      $('[data-oferta-curto]', oDlg).textContent = cfg.bonus.curto;
      $('[data-oferta-valor]', oDlg).textContent = brl(cfg.bonus.valor);
      $('#ofertaT', oDlg).firstChild.textContent = `Escolha o ${inc + 1}º presente por `;
      $('[data-oferta-sim]', oDlg).textContent = `Quero escolher o ${inc + 1}º presente`;
      $('[data-oferta-nao]', oDlg).textContent = `Enviar só com os ${inc}`;
      $('.oferta-conta span:first-child small', oDlg).textContent = `Com ${inc} presentes`;
      $('.oferta-conta .on small', oDlg).textContent = `Com o ${inc + 1}º + bônus`;
      $('[data-oferta-sim]', oDlg).addEventListener('click', () => {
        oDlg.close();
        track('ViewContent', { content_name: 'oferta-4-presente' });
        render({ html: `<b>Toque em mais um presente.</b> O ${esc(cfg.bonus.titulo.toLowerCase())} vem junto, grátis.` });
        tilesBox.classList.remove('destaca');
        void tilesBox.offsetWidth;
        tilesBox.classList.add('destaca');
        setTimeout(() => tilesBox.classList.remove('destaca'), 2400);
        ($('.esc-cab') || tilesBox).scrollIntoView({ behavior: rm ? 'auto' : 'smooth', block: 'start' });
      });
      $('[data-oferta-nao]', oDlg).addEventListener('click', () => { oDlg.close(); abreLead(true); });
    }
    function abreOferta() {
      ofertaVista = true;
      $('[data-oferta-agora]', oDlg).textContent = brl(total());
      $('[data-oferta-depois]', oDlg).textContent = brl(total() + extraV);
      abre(oDlg);
      if (M) M.animate($('.oferta-mais', oDlg), { transform: ['scale(.3) rotate(-20deg)', 'scale(1) rotate(0deg)'] }, { type: M.spring, stiffness: 420, damping: 12, delay: 0.25 });
    }

    function abreLead(pulaOferta) {
      if (oDlg && pulaOferta !== true && !ofertaVista && sel.length === inc) { abreOferta(); return; }
      if (sel.length === 0) {
        document.getElementById('presentes').scrollIntoView({ behavior: rm ? 'auto' : 'smooth', block: 'start' });
        render({ html: 'Escolha pelo menos um presente para enviar o pacote.', alerta: true });
        vibra(30);
        return;
      }
      const extras = Math.max(0, sel.length - inc);
      const partes = sel.map((id, i) => `<span class="${i >= inc ? 'ex' : ''}" style="--i:${i}">${esc(porId[id].titulo)}${i >= inc ? ' +' + brl(extraV) : ''}</span>`);
      if (extras) partes.push(`<span style="--i:${sel.length}">Bônus: ${esc(cfg.bonus.titulo)}</span>`);
      partes.push(`<span class="tot" style="--i:${partes.length}">Total ${brl(total())}</span>`);
      chips.innerHTML = partes.join('');
      erro.hidden = true;
      submit.disabled = false;
      abre(dlg);
      const t = $('#leadT');
      t.tabIndex = -1;
      t.focus({ preventScroll: true });
    }
    $$('[data-enviar]').forEach(b => b.addEventListener('click', abreLead));
    if (fBtn) fBtn.addEventListener('click', e => {
      if (sel.length >= inc) { e.preventDefault(); abreLead(); }
    });
    if (bBtn) bBtn.addEventListener('click', () => {
      if (sel.length >= inc) { abreLead(); return; }
      $('#escolha').scrollIntoView({ behavior: rm ? 'auto' : 'smooth', block: 'start' });
    });

    const inpWhats = form.elements.whats;
    inpWhats.addEventListener('input', () => {
      let d = inpWhats.value.replace(/\D/g, '');
      if (d.length > 11 && d.startsWith('55')) d = d.slice(2);
      d = d.slice(0, 11);
      let o = d;
      if (d.length > 2) o = `(${d.slice(0, 2)}) ${d.slice(2, d.length > 10 ? 7 : 6)}${d.length > (d.length > 10 ? 7 : 6) ? '-' + d.slice(d.length > 10 ? 7 : 6) : ''}`;
      else if (d.length) o = `(${d}`;
      inpWhats.value = o;
    });

    const vaiWa = nome => { window.location.assign(urlWa(nome)); };

    form.addEventListener('submit', async e => {
      e.preventDefault();
      const nome = form.elements.nome.value.trim();
      let d = inpWhats.value.replace(/\D/g, '');
      if (d.length >= 12 && d.startsWith('55')) d = d.slice(2);
      if (nome.length < 2) { mostraErro('Escreva seu nome.'); form.elements.nome.focus(); return; }
      if (d.length < 10 || d.length > 11) { mostraErro('Confira o WhatsApp com DDD.'); inpWhats.focus(); return; }
      erro.hidden = true;
      submit.disabled = true;

      const corpo = JSON.stringify({ nome, whats: '55' + d, presentes: sel, utm, hp: form.elements.hp.value });
      try {
        await Promise.race([
          fetch('enviar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: corpo, keepalive: true }).catch(() => null),
          new Promise(r => setTimeout(r, 1800))
        ]);
      } catch (err) { /* segue para o WhatsApp mesmo assim */ }
      track('Lead', { value: total(), currency: 'BRL' });
      track('Contact');
      vaiWa(nome);
    });
    function mostraErro(t) { erro.textContent = t; erro.hidden = false; }

    $('#soWhats').addEventListener('click', () => { track('Contact'); vaiWa(''); });
    $$('[data-wa-direto]').forEach(b => b.addEventListener('click', () => { track('Contact'); vaiWa(''); }));
  }

  /* ---------- Cookies / Pixel (só se houver ID) ---------- */
  function consentimento(cfg) {
    if (!cfg.pixel) return;
    const bar = $('#cookies');
    let ck = null;
    try { ck = localStorage.getItem('orv_ck'); } catch (e) { ck = null; }
    if (ck === 'sim') { carregaPixel(cfg.pixel); return; }
    if (ck === 'nao') return;
    bar.hidden = false;
    $$('[data-ck]', bar).forEach(b => b.addEventListener('click', () => {
      const v = b.dataset.ck;
      try { localStorage.setItem('orv_ck', v); } catch (e) { /* sem storage */ }
      bar.hidden = true;
      if (v === 'sim') carregaPixel(cfg.pixel);
    }));
  }

  /* ---------- Vitrine do topo: slide dos mockups do portfólio ---------- */
  function vitrine() {
    const box = $('#vitrine');
    if (!box) return;
    const MAIS = [
      ['ciranda-celular', 'Ciranda', 'Site no celular'],
      ['colo-computador', 'Colo', 'Site no computador'],
      ['faro-celular', 'Faro', 'Site no celular'],
      ['meridiano-computador', 'Meridiano', 'Site no computador'],
      ['passada-outdoor', 'Passada', 'Outdoor']
    ];
    const imgs = $$('img', box);
    const pts = $$('.vitrine-pts i', box);
    const cli = $('[data-v-cli]', box);
    const tipo = $('[data-v-tipo]', box);
    let i = 0, timer = 0, visivel = true;
    // as outras imagens só carregam depois da primeira (não atrasa o carregamento da página)
    const carrega = () => {
      const ref = $('.vitrine-leg', box);
      MAIS.forEach(([id, c, t]) => {
        const im = new Image(720, 900);
        im.alt = ''; im.decoding = 'async'; im.dataset.cli = c; im.dataset.tipo = t; im.dataset.pronta = '0';
        im.addEventListener('load', () => { im.dataset.pronta = '1'; }, { once: true });
        im.src = `img/portfolio/${id}.webp`;
        box.insertBefore(im, ref);
        imgs.push(im);
      });
    };
    if (document.readyState === 'complete') setTimeout(carrega, 400); else addEventListener('load', () => setTimeout(carrega, 400), { once: true });
    const vai = k => {
      i = (k + imgs.length) % imgs.length;
      imgs.forEach((im, n) => im.classList.toggle('on', n === i));
      pts.forEach((p, n) => p.classList.toggle('on', n === i));
      cli.textContent = imgs[i].dataset.cli;
      tipo.textContent = imgs[i].dataset.tipo;
    };
    const roda = () => {
      clearInterval(timer);
      if (rm || !visivel || document.hidden) return;
      timer = setInterval(() => { const prox = imgs[(i + 1) % imgs.length]; if (imgs.length > 1 && prox.dataset.pronta !== '0') vai(i + 1); }, 3200);
    };
    if ('IntersectionObserver' in window) new IntersectionObserver(es => { visivel = es[0].isIntersecting; roda(); }).observe(box);
    document.addEventListener('visibilitychange', roda);
    roda();
  }

  /* ---------- Como funciona: os 3 passos entram um depois do outro ---------- */
  function comoFunciona() {
    const M = window.Motion;
    const lista = $('.como-passos');
    if (rm || !lista || !M || !M.inView) return;
    const itens = $$('li', lista);
    const vis = $$('.como-vis', lista);
    itens.forEach(li => { li.style.opacity = '0'; });
    M.inView(lista, () => {
      const limpa = () => itens.forEach(li => { li.getAnimations().forEach(a => a.cancel()); li.style.opacity = ''; li.style.transform = ''; });
      setTimeout(limpa, 1800);
      M.animate(itens, { opacity: [0, 1], transform: ['translateY(16px)', 'translateY(0)'] }, { delay: M.stagger(0.22), duration: 0.5, ease: [0.22, 1, 0.36, 1] })
        .finished.then(limpa, limpa);
      vis.forEach((v, k) => setTimeout(() => {
        M.animate(v, { transform: ['scale(.7)', 'scale(1)'] }, { type: M.spring, stiffness: 380, damping: 12 });
      }, 120 + k * 220));
      // o "+" do passo 2 faz um toque, como um dedo apertando
      const mais = $('.cv-mais', lista);
      if (mais) setTimeout(() => M.animate(mais, { transform: ['scale(1)', 'scale(.75)', 'scale(1.12)', 'scale(1)'] }, { duration: 0.6, ease: 'easeOut' }), 900);
    }, { amount: 0.5 });
  }

  /* ---------- Início ---------- */
  async function init() {
    dialogos();
    aparecer();
    portfolio();
    comoFunciona();
    vitrine();
    alturasRolagem();
    pacote();
    duvidas();
    flocos($('.flocos'), innerWidth < 640 ? 14 : 24, ['#8fc4f2', '#b9dcf7', '#5aa9ec']);
    flocos($('#neve'), innerWidth < 640 ? 14 : 22);
    cenas();
    estrelas();
    rolagem();

    let cfg;
    try {
      const r = await fetch('config.json', { cache: 'no-cache' });
      cfg = await r.json();
    } catch (e) {
      const d = $('#dica');
      if (d) d.textContent = 'Não foi possível carregar os presentes. Recarregue a página.';
      return;
    }
    faixaNatal(cfg);
    contagem(cfg);
    escolha(cfg);
    consentimento(cfg);
  }
  init();
})();
