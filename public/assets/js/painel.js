/* Painel: mapa, fila do plantão, notificações e chuva. Consulta a API a cada 5 s. */
(function () {
  const m = CA.mapa('mapa'); if (!m) return;
  const L_ = { avisos: L.layerGroup().addTo(m), areas: L.layerGroup().addTo(m), bairros: L.layerGroup().addTo(m), pontos: L.layerGroup(), interd: L.layerGroup() };
  let ultimoMax = null, ultimaFila = '', fitFeito = false, notifOn = false;
  const novosAgora = new Set();

  CA.$$('[data-camada]').forEach((c) => c.addEventListener('change', () => { const g = L_[c.dataset.camada]; c.checked ? g.addTo(m) : m.removeLayer(g); }));

  fetch0();
  async function fetch0() {
    try {
      const d = await CA.api('pn_camadas');
      d.bairros.forEach((b) => L.geoJSON(b.geojson, { style: CA.estiloBairro(null) }).bindTooltip(CA.esc(b.nome), { sticky: true }).addTo(L_.bairros));
      d.areas.forEach((a) => L.geoJSON(a.geojson, { style: CA.estiloArea(a) }).bindPopup('<strong>' + CA.esc(a.nome) + '</strong><br>' + CA.esc(CA.tipoArea[a.tipo] || a.tipo)).addTo(L_.areas));
      d.pontos.forEach((p) => L.marker([p.lat, p.lng], { icon: CA.ponto('#28935A'), title: p.nome }).bindPopup(CA.esc(p.nome)).addTo(L_.pontos));
      d.interdicoes.forEach((i) => L.geoJSON(i.geojson, { style: { color: i.tipo === 'rota' ? '#4DA3FF' : '#FF5252', weight: 5 } }).bindPopup(CA.esc(i.nome)).addTo(L_.interd));
    } catch (e) { /* ignora */ }
  }

  function filtros() {
    const q = { prioridade: CA.$('#f-prio').value, status: CA.$('#f-status').value, categoria_id: CA.$('#f-cat').value, bairro_id: CA.$('#f-bairro').value, dias: CA.$('#f-dias').value, q: CA.$('#f-q').value.trim() };
    if (CA.$('#f-todos').checked) q.todos = 1;
    Object.keys(q).forEach((k) => { if (!q[k]) delete q[k]; });
    return q;
  }
  CA.$$('#filtros select, #f-todos').forEach((e) => e.addEventListener('change', () => { ultimaFila = ''; atualizar(); }));
  let tq; CA.$('#f-q').addEventListener('input', () => { clearTimeout(tq); tq = setTimeout(() => { ultimaFila = ''; atualizar(); }, 300); });

  function indicadores(i) {
    CA.$('#ind').innerHTML =
      '<div class="ind"><b>' + i.abertos + '</b><span>casos abertos</span></div>' +
      '<div class="ind ' + (i.alta ? 'alerta' : '') + '"><b>' + i.alta + '</b><span>prioridade alta</span></div>' +
      '<div class="ind ' + (i.escalados ? 'alerta' : '') + '"><b>' + i.escalados + '</b><span>alta parados há +' + CA.escalonamento + ' min</span></div>' +
      '<div class="ind ' + (i.pedidos_ajuda ? 'alerta' : '') + '"><b>' + i.pedidos_ajuda + '</b><span>pedidos de ajuda abertos</span></div>' +
      '<div class="ind"><b>' + i.hoje + '</b><span>avisos hoje</span></div>' +
      '<div class="ind"><b>' + (i.tempo_medio == null ? '—' : i.tempo_medio + ' min') + '</b><span>tempo médio até a 1ª resposta (30 d)</span></div>';
  }

  function itemFila(a) {
    const cls = 'fila-item p-' + a.prioridade + (a.escalado ? ' escalado' : '') + (novosAgora.has(a.id) ? ' novo-agora' : '');
    return '<a class="' + cls + '" href="' + CA.url('painel/caso.php?id=' + a.id) + '" data-id="' + a.id + '">' +
      '<div class="fila-topo"><span class="prio prio-' + a.prioridade + '">' + { alta: 'Alta', media: 'Média', monitorar: 'Monitorar' }[a.prioridade] + '</span>' +
      '<span class="status status-' + a.status + '">' + CA.esc(a.status_rotulo) + '</span>' +
      (a.area ? '<span class="etiqueta etiqueta-area">Área de risco</span>' : '') +
      (a.agrupados ? '<span class="etiqueta">+' + a.agrupados + ' avisos somados</span>' : '') +
      (a.origem === 'crise' ? '<span class="etiqueta">Pedido de ajuda</span>' : '') + (a.origem === 'simulacao' ? '<span class="etiqueta">Simulação</span>' : '') + '</div>' +
      '<div class="fila-t">' + CA.esc(a.categoria) + ' · ' + CA.esc(a.bairro) + '</div>' +
      '<div class="fila-meta"><span>' + CA.esc(a.protocolo) + '</span><span class="' + (a.escalado ? 'espera-alta' : '') + '">' + (a.aberto ? (a.status === 'novo' ? 'aguarda há ' + a.espera_txt : 'aberto ' + CA.tempoRel(a.criado_em)) : 'encerrado') + '</span>' +
      (a.agente ? '<span>Agente: ' + CA.esc(a.agente) + '</span>' : '') + (a.secretaria ? '<span>→ ' + CA.esc(a.secretaria) + '</span>' : '') + '</div></a>';
  }

  function desenhar(d) {
    indicadores(d.ind);
    const f = CA.$('#fila');
    f.innerHTML = d.itens.length ? d.itens.map(itemFila).join('') : '<p class="suave">Nenhum caso com esses filtros.</p>';
    L_.avisos.clearLayers();
    const pts = [];
    d.itens.forEach((a) => {
      L.marker([a.lat, a.lng], { icon: CA.pino(a.prioridade, !a.aberto), title: a.categoria + ', ' + a.bairro + ' (' + a.protocolo + ')' }).addTo(L_.avisos)
        .bindPopup('<strong>' + CA.esc(a.categoria) + '</strong><br>' + CA.esc(a.bairro) + ' · ' + CA.esc(a.status_rotulo) + '<br><a href="' + CA.url('painel/caso.php?id=' + a.id) + '">Abrir caso ' + CA.esc(a.protocolo) + '</a>');
      pts.push([a.lat, a.lng]);
    });
    if (!fitFeito && pts.length) { m.fitBounds(pts, { padding: [30, 30], maxZoom: 14 }); fitFeito = true; }
  }

  async function atualizar() {
    let d; try { d = await CA.api('pn_fila', { query: filtros() }); } catch (e) { return; }
    if (ultimoMax !== null && d.max_id > ultimoMax) {
      d.itens.filter((a) => a.id > ultimoMax).forEach((a) => {
        novosAgora.add(a.id); setTimeout(() => { novosAgora.delete(a.id); ultimaFila = ''; }, 20000);
        if (a.prioridade === 'alta') avisoUrgente(a);
      });
    }
    ultimoMax = d.max_id;
    const chave = JSON.stringify(d.itens) + JSON.stringify(d.ind) + novosAgora.size;
    if (chave !== ultimaFila) { ultimaFila = chave; desenhar(d); }
  }

  function avisoUrgente(a) {
    CA.toast('Novo aviso de prioridade ALTA: ' + a.categoria + ' · ' + a.bairro);
    if (notifOn) {
      CA.beep();
      try { if (window.Notification && Notification.permission === 'granted') new Notification('Aviso urgente · ' + CA.nome, { body: a.categoria + ' em ' + a.bairro + (a.area ? ' (área de risco)' : ''), tag: 'aviso-' + a.id }); } catch (e) { /* ok */ }
    }
  }
  CA.$('#btn-notif').addEventListener('click', async () => {
    notifOn = !notifOn;
    CA.$('#btn-notif').lastChild.textContent = notifOn ? ' Aviso sonoro ligado (clique para desligar)' : ' Ativar aviso sonoro e notificações';
    if (notifOn) { CA.beep(); if (window.Notification && Notification.permission === 'default') await Notification.requestPermission(); }
  });

  // ---- Chuva e sugestões (E9)
  let ultimaChuva = '';
  async function chuva() {
    let d; try { d = await CA.api('pn_chuva'); } catch (e) { return; }
    const s = JSON.stringify(d); if (s === ultimaChuva) return; ultimaChuva = s;
    if (CA.$('#chuva')) CA.$('#chuva').innerHTML = d.estacoes.map((e) => '<div class="card" style="padding:12px"><strong>' + CA.esc(e.nome) + '</strong><div class="peq">' + CA.esc(e.bairro) + '</div><div class="chuva-box espaco">' +
      ['mm_1h', 'mm_24h', 'mm_72h'].map((k, i) => '<div class="' + (e[k] >= [d.limites.limite_1h, d.limites.limite_24h, d.limites.limite_72h][i] ? 'acima' : '') + '"><b>' + Number(e[k]).toFixed(0) + '</b><span class="peq">mm em ' + ['1 h', '24 h', '72 h'][i] + '</span></div>').join('') + '</div></div>').join('');
    CA.$('#sugestoes').innerHTML = d.sugestoes.map((g) => '<div class="sugestao" role="alert"><strong>' + CA.esc(g.titulo) + '</strong><p>' + CA.esc(g.texto) + '</p><div class="linha-btn">' +
      (g.tipo === 'alerta' ? '<a class="btn btn-laranja btn-peq" href="' + CA.url('painel/alertas.php?sug=' + g.id) + '">Preparar alerta</a>' : '<a class="btn btn-laranja btn-peq" href="' + CA.url('painel/crise.php') + '">Ir para o modo crise</a>') +
      '<button class="btn btn-claro btn-peq" data-ign="' + g.id + '" type="button">Ignorar</button></div></div>').join('');
    CA.$$('[data-ign]').forEach((b) => b.onclick = async () => { await CA.api('pn_sugestao_ignorar', { corpo: { id: Number(b.dataset.ign) } }); ultimaChuva = ''; chuva(); });
  }

  atualizar(); chuva();
  setInterval(atualizar, 5000); setInterval(chuva, 8000);
})();
