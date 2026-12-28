/* Sala de situação (TV): mapa ao vivo, fila, abrigos, alertas e chuva. Atualiza a cada 5 s. */
(function () {
  const raiz = CA.$('#sala'); if (!raiz) return;
  const t = raiz.dataset.t; const m = CA.mapa('mapa'); const g = L.layerGroup().addTo(m); let fit = false, ultima = '';
  const relogio = () => { CA.$('#relogio').textContent = new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); };
  setInterval(relogio, 1000); relogio();
  CA.api('pub_mapa').then((d) => {
    d.bairros.forEach((b) => L.geoJSON(b.geojson, { style: CA.estiloBairro(null) }).addTo(m));
    (d.areas || []).forEach((a) => L.geoJSON(a.geojson, { style: CA.estiloArea(a) }).addTo(m));
  }).catch(() => {});

  const lim = (d) => [d.limites.limite_1h, d.limites.limite_24h, d.limites.limite_72h];

  async function atualizar() {
    let d; try { d = await CA.api('pub_sala', t ? { query: { t } } : {}); } catch (e) { return; }
    const s = JSON.stringify(d); if (s === ultima) return; ultima = s;
    CA.$('#banner-crise').innerHTML = d.crise.ativo
      ? '<span class="nivel nivel-vermelho">MODO CRISE LIGADO</span> <span>' + CA.esc(d.crise.titulo) + '</span>'
      : '<span class="peq" style="color:#C3D3E5">Situação normal · modo crise desligado</span>';
    CA.$('#s-ind').innerHTML = [['abertos', 'casos abertos', 0], ['alta', 'prioridade alta', 1], ['escalados', 'alta parados +' + CA.escalonamento + ' min', 1], ['ajuda', 'pedidos de ajuda', 1]]
      .map((x) => '<div class="ind"><b style="' + (x[2] && d[x[0]] ? 'color:#FF8A80' : '') + '">' + d[x[0]] + '</b><span>' + x[1] + '</span></div>').join('');
    CA.$('#s-alertas').innerHTML = d.alertas.length
      ? d.alertas.map((a) => '<div style="margin-bottom:6px"><span class="nivel nivel-' + a.nivel + '">' + CA.nivelRot[a.nivel] + '</span> ' + CA.esc(a.assunto) + '</div>').join('')
      : '<span class="peq" style="color:#C3D3E5">Nenhum alerta ativo.</span>';
    CA.$('#s-fila').innerHTML = d.itens.slice(0, 8).map((a) => '<div class="fila-item p-' + a.prioridade + (a.escalado ? ' escalado' : '') + '"><div class="fila-topo"><span class="prio prio-' + a.prioridade + '">' + a.prioridade + '</span><span class="status status-' + a.status + '">' + CA.esc(a.status_rotulo) + '</span>' + (a.origem === 'crise' ? '<span class="etiqueta">Ajuda</span>' : '') + '</div><div class="fila-t">' + CA.esc(a.categoria) + ' · ' + CA.esc(a.bairro) + '</div><div class="fila-meta"><span>' + (a.status === 'novo' ? 'aguarda há ' + a.espera_txt : CA.tempoRel(a.criado_em)) + '</span>' + (a.agrupados ? '<span>+' + a.agrupados + ' somados</span>' : '') + '</div></div>').join('') || '<span class="peq">Fila vazia.</span>';
    CA.$('#s-pontos').innerHTML = d.pontos.map((p) => {
      const pc = p.capacidade ? Math.min(100, Math.round(p.ocupacao / p.capacidade * 100)) : 0;
      return '<div style="margin-bottom:8px"><div class="fila-topo"><strong>' + CA.esc(p.nome) + '</strong><span class="lotacao lot-' + p.situacao + '">' + p.ocupacao + '/' + p.capacidade + '</span></div><div class="barra ' + (p.situacao === 'lotado' ? 'l' : p.situacao === 'quase' ? 'q' : '') + '"><i style="width:' + pc + '%"></i></div></div>';
    }).join('');
    if (CA.$('#s-chuva')) CA.$('#s-chuva').innerHTML = d.estacoes.map((e) => '<div style="margin-bottom:8px"><strong class="peq">' + CA.esc(e.nome) + '</strong><div class="chuva-box">' +
      ['mm_1h', 'mm_24h', 'mm_72h'].map((k, i) => { const acima = e[k] >= lim(d)[i]; return '<div style="background:#143560"><b style="color:' + (acima ? '#FF8A80' : '#fff') + '">' + Number(e[k]).toFixed(0) + '</b><span class="peq">mm/' + ['1h', '24h', '72h'][i] + '</span></div>'; }).join('') + '</div></div>').join('');
    g.clearLayers(); const pts = [];
    d.itens.forEach((a) => { L.marker([a.lat, a.lng], { icon: CA.pino(a.prioridade), title: a.categoria }).addTo(g).bindTooltip(CA.esc(a.categoria)); pts.push([a.lat, a.lng]); });
    d.pontos.forEach((p) => L.marker([p.lat, p.lng], { icon: CA.ponto(p.situacao === 'lotado' ? '#FF5252' : p.situacao === 'quase' ? '#FFC83D' : '#28935A') }).addTo(g).bindTooltip(CA.esc(p.nome)));
    d.interdicoes.forEach((i) => L.geoJSON(i.geojson, { style: { color: i.tipo === 'rota' ? '#4DA3FF' : '#FF5252', weight: 6 } }).addTo(g));
    if (!fit && pts.length) { m.fitBounds(pts, { padding: [30, 30], maxZoom: 13 }); fit = true; }
  }
  atualizar(); setInterval(atualizar, 5000);
})();
