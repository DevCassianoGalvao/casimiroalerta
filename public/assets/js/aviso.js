/* Aviso de risco em 3 passos: categoria → local → fotos e descrição. Rascunho salvo no navegador. */
(function () {
  const form = CA.$('#form-aviso'); if (!form) return;
  const CHAVE = 'ca_rascunho_v1';
  const estado = { cat: null, lat: null, lng: null, somar_ao: null, fotos: [], cid: Math.random().toString(36).slice(2) + Date.now().toString(36), t: Date.now(), passo: 1 };
  let mapa, marcador, enviando = false;

  const secs = CA.$$('[data-passo]');
  function ir(p) {
    estado.passo = p;
    secs.forEach((s) => s.classList.toggle('oculto', Number(s.dataset.passo) !== p));
    CA.$$('#etapas li').forEach((li, i) => { li.className = i + 1 === p ? 'on' : (i + 1 < p ? 'ok' : ''); });
    if (p === 2) iniciarMapa();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    salvar();
  }
  CA.$$('[data-prox]').forEach((b) => b.addEventListener('click', () => { if (valida(estado.passo)) ir(Number(b.dataset.prox)); }));
  CA.$$('[data-volta]').forEach((b) => b.addEventListener('click', () => ir(Number(b.dataset.volta))));

  function valida(p) {
    CA.$('#e' + p).textContent = '';
    if (p === 1 && !estado.cat) { CA.$('#e1').textContent = 'Escolha o tipo de risco para continuar.'; return false; }
    if (p === 2 && estado.lat == null) { CA.$('#e2').textContent = 'Marque o local no mapa ou use a sua localização.'; return false; }
    return true;
  }

  // ---- Passo 1: categoria
  function escolher(btn) {
    CA.$$('.cat').forEach((c) => c.setAttribute('aria-pressed', c === btn ? 'true' : 'false'));
    estado.cat = Number(btn.dataset.id);
    const o = CA.$('#orientacao'); o.textContent = btn.dataset.orient || ''; o.classList.toggle('oculto', !btn.dataset.orient);
    CA.$('#e1').textContent = ''; salvar(); checarDuplicado();
  }
  CA.$$('.cat').forEach((b) => b.addEventListener('click', () => escolher(b)));
  if (form.dataset.cat) { const b = CA.$('.cat[data-slug="' + form.dataset.cat + '"]'); if (b) escolher(b); }

  // ---- Passo 2: mapa
  function iniciarMapa() {
    if (mapa) { setTimeout(() => mapa.invalidateSize(), 50); return; }
    const ini = estado.lat != null ? [estado.lat, estado.lng] : null;
    mapa = CA.mapa('mapa-aviso', { lat: ini ? ini[0] : undefined, lng: ini ? ini[1] : undefined, zoom: ini ? 17 : 12 }); if (!mapa) return;
    // camada das áreas de risco (referência)
    CA.api('pub_mapa').then((d) => (d.areas || []).forEach((a) => L.geoJSON(a.geojson, { style: Object.assign(CA.estiloArea(a), { interactive: false }) }).addTo(mapa))).catch(() => {});
    mapa.on('click', (e) => definir(e.latlng.lat, e.latlng.lng, true));
    if (ini) definir(ini[0], ini[1], false);
    setTimeout(() => mapa.invalidateSize(), 80);
  }
  function definir(lat, lng, centrar) {
    estado.lat = lat; estado.lng = lng; estado.somar_ao = null;
    if (!marcador) {
      marcador = L.marker([lat, lng], { draggable: true, icon: CA.pino('alta') }).addTo(mapa);
      marcador.on('dragend', () => { const p = marcador.getLatLng(); definir(p.lat, p.lng, false); });
    } else marcador.setLatLng([lat, lng]);
    if (centrar) mapa.panTo([lat, lng]);
    CA.$('#e2').textContent = '';
    clearTimeout(definir.t); definir.t = setTimeout(() => { localizar(); checarDuplicado(); }, 350); salvar();
  }
  async function localizar() {
    const box = CA.$('#local-info');
    try {
      const r = await CA.api('pub_localizar', { query: { lat: estado.lat, lng: estado.lng } });
      let h = '<strong>Local marcado.</strong> ';
      h += r.bairro ? 'Bairro: <strong>' + CA.esc(r.bairro.nome) + '</strong>.' : 'Não identificamos o bairro; a equipe confere pelo mapa.';
      if (r.area) h += '<br>Este ponto está em uma <strong>área de risco mapeada</strong> (' + CA.esc(r.area.nome) + '). O aviso terá mais prioridade.';
      if (r.fora) h += '<br><strong>Atenção:</strong> este ponto parece fora de Casimiro de Abreu.';
      box.innerHTML = h;
    } catch (e) { box.textContent = 'Local marcado.'; }
  }
  async function checarDuplicado() {
    const box = CA.$('#dup'); box.classList.add('oculto');
    if (!estado.cat || estado.lat == null) return;
    try {
      const r = await CA.api('pub_duplicado', { query: { cat: estado.cat, lat: estado.lat, lng: estado.lng } });
      if (!r.duplicado) return;
      box.innerHTML = '<strong>Já existe um aviso parecido a ' + r.duplicado.distancia + ' m daqui</strong> (protocolo ' + CA.esc(r.duplicado.protocolo) + ', ' + CA.tempoRel(r.duplicado.criado_em) + '). É o mesmo problema?' +
        '<div class="linha-btn espaco"><button class="btn btn-peq" type="button" id="dup-sim">Sim, somar ao caso existente</button><button class="btn btn-peq btn-claro" type="button" id="dup-nao">Não, é outro local</button></div>';
      box.classList.remove('oculto');
      CA.$('#dup-sim').onclick = () => { estado.somar_ao = r.duplicado.id; box.innerHTML = '✔ O seu aviso será somado ao caso <strong>' + CA.esc(r.duplicado.protocolo) + '</strong>. Isso aumenta a prioridade do caso.'; };
      CA.$('#dup-nao').onclick = () => { estado.somar_ao = null; box.classList.add('oculto'); };
    } catch (e) { /* sem conexão: segue sem a sugestão */ }
  }
  CA.$('#btn-gps').addEventListener('click', () => {
    const msg = CA.$('#gps-msg');
    if (!navigator.geolocation) { msg.textContent = 'Seu navegador não tem GPS. Toque no mapa para marcar o local.'; return; }
    msg.textContent = 'Buscando a sua localização…';
    navigator.geolocation.getCurrentPosition((p) => {
      msg.textContent = 'Localização encontrada (precisão de cerca de ' + Math.round(p.coords.accuracy) + ' m). Ajuste o marcador se precisar.';
      iniciarMapa(); mapa.setView([p.coords.latitude, p.coords.longitude], 18); definir(p.coords.latitude, p.coords.longitude, false);
    }, (err) => {
      msg.textContent = (location.protocol !== 'https:' && location.hostname !== 'localhost' ? 'O GPS só funciona em conexão segura (HTTPS). ' : 'Não foi possível pegar o GPS. ') + 'Toque no mapa para marcar o local.';
    }, { enableHighAccuracy: true, timeout: 15000 });
  });
  if (form.dataset.lat) { estado.lat = parseFloat(form.dataset.lat); estado.lng = parseFloat(form.dataset.lng); }

  // ---- Passo 3: fotos
  const previa = CA.$('#previa');
  CA.$('#fotos').addEventListener('change', async (ev) => {
    for (const f of Array.from(ev.target.files)) {
      if (estado.fotos.length >= 4) { CA.toast('Máximo de 4 fotos.', true); break; }
      estado.fotos.push(await CA.comprimirImagem(f));
    }
    ev.target.value = ''; desenharFotos();
  });
  function desenharFotos() {
    previa.innerHTML = '';
    estado.fotos.forEach((f, i) => {
      const d = document.createElement('div'); d.className = 'f';
      const im = document.createElement('img'); im.alt = 'Foto ' + (i + 1); im.src = URL.createObjectURL(f);
      const b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Remover foto'); b.textContent = '✕';
      b.onclick = () => { estado.fotos.splice(i, 1); desenharFotos(); };
      d.append(im, b); previa.appendChild(d);
    });
  }

  // ---- Rascunho no navegador (texto e local; fotos não ficam salvas)
  function salvar() {
    try { localStorage.setItem(CHAVE, JSON.stringify({ cat: estado.cat, lat: estado.lat, lng: estado.lng, desc: CA.$('#descricao').value, end: CA.$('#endereco').value, nome: CA.$('#nome').value, tel: CA.$('#telefone').value, em: CA.$('#email').value, cid: estado.cid, quando: Date.now() })); } catch (e) { /* sem storage */ }
  }
  form.addEventListener('input', salvar);
  try {
    const r = JSON.parse(localStorage.getItem(CHAVE) || 'null');
    if (r && Date.now() - r.quando < 6 * 3600 * 1000 && !form.dataset.lat) {
      const m = CA.$('#rascunho-msg');
      if (r.cat) { const b = CA.$('.cat[data-id="' + r.cat + '"]'); if (b) escolher(b); }
      if (r.lat != null) { estado.lat = r.lat; estado.lng = r.lng; }
      CA.$('#descricao').value = r.desc || ''; CA.$('#endereco').value = r.end || ''; CA.$('#nome').value = r.nome || ''; CA.$('#telefone').value = r.tel || ''; CA.$('#email').value = r.em || '';
      estado.cid = r.cid || estado.cid;
      if (r.desc || r.lat != null) m.textContent = 'Recuperamos o rascunho do seu aviso que ficou salvo neste aparelho.';
    }
  } catch (e) { /* ignora */ }

  // ---- Envio (com nova tentativa se a conexão cair)
  async function enviar() {
    if (enviando) return; enviando = true;
    const btn = CA.$('#btn-enviar'); const rotulo = btn.innerHTML; btn.disabled = true; btn.innerHTML = '<span class="carregando">Enviando…</span>';
    const fd = new FormData();
    fd.append('categoria_id', estado.cat); fd.append('lat', estado.lat); fd.append('lng', estado.lng);
    ['descricao', 'endereco', 'nome', 'telefone', 'email', 'website'].forEach((n) => fd.append(n, form.elements[n].value));
    if (estado.somar_ao) fd.append('somar_ao', estado.somar_ao);
    fd.append('cid', estado.cid); fd.append('t', estado.t);
    estado.fotos.forEach((f, i) => fd.append('fotos[]', f, 'foto' + i + '.jpg'));
    try {
      const r = await CA.api('pub_aviso_criar', { corpo: fd });
      try { localStorage.removeItem(CHAVE); } catch (e) { /* ok */ }
      CA.$('#protocolo-num').textContent = r.protocolo;
      CA.$('#codigo-num').textContent = r.codigo || '';
      CA.$('#link-acompanhar').href = r.url;
      if (r.area) { const a = CA.$('#aviso-area'); a.textContent = 'O local está em área de risco mapeada: o aviso entrou com prioridade elevada.'; a.classList.remove('oculto'); }
      form.classList.add('oculto'); CA.$('#etapas').classList.add('oculto'); CA.$('#sucesso').classList.remove('oculto'); window.scrollTo({ top: 0 });
    } catch (e) {
      btn.disabled = false; btn.innerHTML = rotulo;
      if (e.rede) {
        CA.$('#e3').textContent = 'Sem conexão. O seu aviso está salvo neste aparelho e vamos tentar enviar de novo em instantes.';
        salvar(); clearTimeout(enviar.t); enviar.t = setTimeout(() => { enviando = false; if (estado.passo === 3 && !CA.$('#sucesso').offsetParent) enviar(); }, 12000);
      } else CA.$('#e3').textContent = e.message;
    }
    enviando = false;
  }
  window.addEventListener('online', () => { if (CA.$('#e3').textContent.indexOf('Sem conexão') === 0) enviar(); });
  form.addEventListener('submit', (ev) => {
    ev.preventDefault(); CA.$('#e3').textContent = '';
    if (!estado.cat) { ir(1); valida(1); return; }
    if (estado.lat == null) { ir(2); valida(2); return; }
    if (CA.$('#descricao').value.trim().length < 5) { CA.$('#e3').textContent = 'Descreva o que está acontecendo (mínimo de 5 letras).'; CA.$('#descricao').focus(); return; }
    enviar();
  });
  ir(1);
})();
