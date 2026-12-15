/* Casimiro Alerta · utilitários comuns (JS puro). */
(function () {
  'use strict';
  const CA = window.CA || {};
  window.CA = CA;
  CA.mapa_cfg = (CA.mapa && typeof CA.mapa === 'object') ? CA.mapa : { lat: -22.5, lng: -42.15, zoom: 11 };

  CA.$ = (s, r) => (r || document).querySelector(s);
  CA.$$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  CA.esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  CA.url = (p) => (CA.base || '') + '/' + String(p || '').replace(/^\//, '');

  /** Chamada à API. Para POST envie `corpo` (objeto, FormData ou null). */
  CA.api = async function (acao, opts) {
    opts = opts || {};
    const qs = new URLSearchParams(Object.assign({ a: acao }, opts.query || {})).toString();
    const init = { method: opts.corpo !== undefined ? 'POST' : 'GET', headers: { 'X-CSRF': CA.csrf }, credentials: 'same-origin' };
    if (opts.corpo !== undefined) {
      if (opts.corpo instanceof FormData) init.body = opts.corpo;
      else { init.headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(opts.corpo || {}); }
    }
    let r;
    try { r = await fetch(CA.url('api/') + '?' + qs, init); }
    catch (e) { const er = new Error('Sem conexão com o servidor.'); er.rede = true; throw er; }
    let j = null;
    try { j = await r.json(); } catch (e) { /* resposta não JSON */ }
    if (!r.ok || (j && j.erro)) { const er = new Error((j && j.erro) || 'Erro ' + r.status); er.status = r.status; throw er; }
    return j;
  };

  CA.toast = function (msg, erro) {
    const t = document.createElement('div');
    t.className = 'toast' + (erro ? ' erro' : '');
    t.setAttribute('role', 'status');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => t.remove(), erro ? 6000 : 3500);
  };

  CA.copiar = async function (texto) {
    try { await navigator.clipboard.writeText(texto); CA.toast('Copiado!'); }
    catch (e) {
      const ta = document.createElement('textarea'); ta.value = texto; document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); CA.toast('Copiado!'); } catch (e2) { CA.toast('Não foi possível copiar.', true); }
      ta.remove();
    }
  };

  /** E10: leitura em voz alta (recurso do próprio navegador). */
  CA.ouvir = function (texto) {
    if (!('speechSynthesis' in window)) { CA.toast('Seu navegador não tem leitura em voz alta.', true); return; }
    speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(texto); u.lang = 'pt-BR'; u.rate = 0.95;
    speechSynthesis.speak(u);
  };
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-ouvir]');
    if (!b) return;
    const alvo = document.querySelector(b.getAttribute('data-ouvir'));
    if (alvo) CA.ouvir(alvo.innerText);
  });
  document.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-copiar]');
    if (!b) return;
    const alvo = b.getAttribute('data-copiar');
    const el = document.querySelector(alvo);
    CA.copiar(el ? (el.value !== undefined ? el.value : el.innerText) : alvo);
  });

  CA.tempoRel = function (iso) {
    if (!iso) return '—';
    const s = Math.max(0, (Date.now() - new Date(iso.replace(' ', 'T')).getTime()) / 1000);
    if (s < 60) return 'agora há pouco';
    if (s < 3600) return 'há ' + Math.floor(s / 60) + ' min';
    if (s < 86400) return 'há ' + Math.floor(s / 3600) + ' h';
    return 'há ' + Math.floor(s / 86400) + ' d';
  };
  CA.dataBr = function (iso) {
    if (!iso) return '—';
    const d = new Date(iso.replace(' ', 'T'));
    return d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  };

  CA.cor = { informativo: '#3E8BFF', amarelo: '#FFC83D', laranja: '#F28C28', vermelho: '#E53935', alta: '#E53935', media: '#F28C28', monitorar: '#3E8BFF' };
  CA.nivelRot = { informativo: 'Informativo', amarelo: 'Atenção', laranja: 'Alerta', vermelho: 'Máximo' };
  CA.statusRot = { novo: 'Novo', em_analise: 'Em análise', equipe_a_caminho: 'Equipe a caminho', vistoriado: 'Vistoriado', interditado: 'Interditado', monitorar: 'Em monitoramento', sem_risco: 'Sem risco', encaminhado: 'Encaminhado', encerrado: 'Encerrado', agrupado: 'Somado a outro caso' };

  /** Cria um mapa Leaflet com a camada OpenStreetMap. */
  CA.mapa = function (id, opts) {
    opts = opts || {};
    if (typeof L === 'undefined') { const e = document.getElementById(id); if (e) e.innerHTML = '<p class="caixa-aviso">O mapa não pôde ser carregado.</p>'; return null; }
    L.Icon.Default.imagePath = CA.url('assets/vendor/leaflet/images/');
    const m = L.map(id, { zoomControl: true, scrollWheelZoom: opts.scroll !== false, tap: true }).setView([opts.lat || CA.mapa_cfg.lat, opts.lng || CA.mapa_cfg.lng], opts.zoom || CA.mapa_cfg.zoom);
    const t = CA.tiles || {};
    L.tileLayer(t.url, { maxZoom: t.max_zoom || 19, subdomains: t.subdominios || 'abc', attribution: t.atribuicao || '' }).addTo(m);
    return m;
  };

  CA.estiloBairro = function (nivel) {
    if (!nivel) return { color: '#6F9BD6', weight: 1.4, fillColor: '#3E8BFF', fillOpacity: 0.06, dashArray: '4 4' };
    return { color: CA.cor[nivel], weight: 2.5, fillColor: CA.cor[nivel], fillOpacity: 0.28 };
  };
  CA.estiloArea = function (a) {
    const alto = a.nivel === 'alto' || a.nivel === 'muito_alto';
    return { color: alto ? '#FF8A80' : '#FFB066', weight: a.nivel === 'muito_alto' ? 3 : 2, fillColor: alto ? '#E53935' : '#F28C28', fillOpacity: 0.3, dashArray: '6 4' };
  };
  CA.nivelArea = { muito_alto: 'muito alto', alto: 'alto', medio: 'médio' };
  CA.tipoArea = { inundacao: 'Inundação', deslizamento: 'Deslizamento', erosao: 'Erosão / ressaca', alagamento: 'Alagamento' };

  // Acessibilidade: marcador clicável sem nome vira "botão sem nome" para o leitor de tela.
  if (window.L && L.Marker && !L.Marker._casimiroTitulo) {
    L.Marker._casimiroTitulo = true;
    L.Marker.addInitHook(function () { if (!this.options.title) this.options.title = this.options.alt && this.options.alt !== 'Marker' ? this.options.alt : 'Ponto no mapa'; });
  }
  CA.pino = function (prio, fechado) {
    return L.divIcon({ className: '', html: '<div class="pino ' + prio + (fechado ? ' fechado' : '') + '"></div>', iconSize: [26, 26], iconAnchor: [13, 26], popupAnchor: [0, -24] });
  };
  CA.ponto = function (cor) {
    return L.divIcon({ className: '', html: '<div class="pino-ponto" style="background:' + cor + '"></div>', iconSize: [18, 18], iconAnchor: [9, 9] });
  };

  CA.abrirModal = function (html, opts) {
    const f = document.createElement('div');
    f.className = 'fundo-modal';
    f.innerHTML = '<div class="modal" role="dialog" aria-modal="true"><button class="fechar" type="button" aria-label="Fechar">✕</button>' + html + '</div>';
    document.body.appendChild(f);
    const fechar = () => { f.remove(); if (opts && opts.aoFechar) opts.aoFechar(); };
    f.querySelector('.fechar').onclick = fechar;
    f.addEventListener('click', (e) => { if (e.target === f) fechar(); });
    document.addEventListener('keydown', function esc(e) { if (e.key === 'Escape') { fechar(); document.removeEventListener('keydown', esc); } });
    const foco = f.querySelector('input,button.btn,select,textarea'); if (foco) foco.focus();
    return { el: f, fechar };
  };

  CA.confirmar = function (msg, rotulo) {
    return new Promise((res) => {
      const m = CA.abrirModal('<h2>Confirmar</h2><p>' + CA.esc(msg) + '</p><div class="linha-btn"><button class="btn btn-laranja" data-ok type="button">' + CA.esc(rotulo || 'Confirmar') + '</button><button class="btn btn-claro" data-no type="button">Cancelar</button></div>', { aoFechar: () => res(false) });
      m.el.querySelector('[data-ok]').onclick = () => { m.el.remove(); res(true); };
      m.el.querySelector('[data-no]').onclick = () => { m.el.remove(); res(false); };
    });
  };

  /** Comprime uma imagem no navegador antes do envio (máx. 1280 px, JPEG). */
  CA.comprimirImagem = function (file, max, qual) {
    max = max || 1280; qual = qual || 0.72;
    return new Promise((res) => {
      if (!/^image\//.test(file.type)) return res(file);
      const url = URL.createObjectURL(file); const img = new Image();
      img.onload = () => {
        let { width: w, height: h } = img; const r = Math.min(1, max / Math.max(w, h));
        w = Math.round(w * r); h = Math.round(h * r);
        const c = document.createElement('canvas'); c.width = w; c.height = h;
        c.getContext('2d').drawImage(img, 0, 0, w, h);
        c.toBlob((b) => { URL.revokeObjectURL(url); res(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', qual);
      };
      img.onerror = () => { URL.revokeObjectURL(url); res(file); };
      img.src = url;
    });
  };

  CA.beep = function () {
    try {
      const ac = new (window.AudioContext || window.webkitAudioContext)(); const o = ac.createOscillator(); const g = ac.createGain();
      o.type = 'square'; o.frequency.value = 880; g.gain.value = 0.15; o.connect(g); g.connect(ac.destination); o.start();
      setTimeout(() => { o.frequency.value = 660; }, 180); setTimeout(() => { o.stop(); ac.close(); }, 420);
    } catch (e) { /* sem áudio */ }
  };
})();

/* E11: service worker (só nas páginas públicas) e aviso de "sem internet". */
(function () {
  if (!document.body.classList.contains('area-publico')) return;
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => navigator.serviceWorker.register(CA.url('sw.js'), { scope: (CA.base || '') + '/' }).catch(() => {}));
  }
  const faixa = document.createElement('div');
  faixa.className = 'caixa-aviso oculto'; faixa.style.cssText = 'margin:0;border-radius:0;text-align:center;font-weight:700';
  faixa.textContent = 'Você está sem internet. Mostrando a última versão salva neste aparelho. Em emergência, ligue 199 ou 193.';
  document.body.insertBefore(faixa, document.body.firstChild);
  const atualiza = () => faixa.classList.toggle('oculto', navigator.onLine);
  window.addEventListener('online', atualiza); window.addEventListener('offline', atualiza); atualiza();
})();

/* Ações declarativas (sem JavaScript dentro do HTML, por causa da política de segurança CSP). */
document.addEventListener('click', function (e) {
  const imp = e.target.closest('[data-imprimir]');
  if (imp) { e.preventDefault(); window.print(); return; }
  const fm = e.target.closest('[data-fechar-modal]');
  if (fm) { const f = fm.closest('.fundo-modal'); if (f) f.remove(); }
});
document.addEventListener('change', function (e) {
  if (e.target.matches('[data-auto-envio]') && e.target.form) e.target.form.submit();
});
// Formulários com data-confirmar="mensagem": pedem confirmação antes de enviar.
document.addEventListener('submit', async function (e) {
  const f = e.target;
  if (!f.matches || !f.matches('form[data-confirmar]') || f.dataset.confirmado) return;
  e.preventDefault();
  if (await CA.confirmar(f.dataset.confirmar, 'Confirmar')) { f.dataset.confirmado = '1'; f.submit(); }
});

/* Entrada suave dos blocos ao rolar (respeita "reduzir movimento"). */
(function () {
  const els = document.querySelectorAll('.revela');
  if (!els.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  document.documentElement.classList.add('js-revela');
  const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('visivel'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
  els.forEach((el) => io.observe(el));
})();
