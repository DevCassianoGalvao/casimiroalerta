(function () {
  const r = CA.$('#rec'); if (!r) return;
  const m = CA.mapa('mapa'); const g = L.layerGroup().addTo(m); let marc = null, lat = null, lng = null, ev = '';
  const rotSit = { desalojada: 'Desalojada', desabrigada: 'Desabrigada' }, rotTipo = { residencia: 'Residência', via: 'Via', ponte: 'Ponte', equipamento: 'Equipamento' }, rotGrav = { leve: 'Leve', grave: 'Grave', destruido: 'Destruído' };
  m.on('click', (e) => { lat = e.latlng.lat; lng = e.latlng.lng; if (!marc) marc = L.marker(e.latlng).addTo(m); else marc.setLatLng(e.latlng); });
  async function carregar() {
    const d = await CA.api('pn_rec_dados', { query: ev ? { evento: ev } : {} }); ev = d.evento;
    CA.$('#evento').innerHTML = d.eventos.map((x) => '<option' + (x === ev ? ' selected' : '') + '>' + CA.esc(x) + '</option>').join('') || '<option>' + CA.esc(ev) + '</option>';
    CA.$('#b-rel').href = CA.url('painel/relatorio_evento.php?evento=' + encodeURIComponent(ev));
    const h = d.resumo.humanos;
    CA.$('#r-ind').innerHTML = [[h.familias, 'famílias'], [h.pessoas, 'pessoas afetadas'], [h.desalojadas, 'desalojadas'], [h.desabrigadas, 'desabrigadas'], [d.danos.length, 'danos registrados']].map((x) => '<div class="ind"><b>' + x[0] + '</b><span>' + x[1] + '</span></div>').join('');
    CA.$('#t-fam').innerHTML = '<tr><th>Responsável</th><th>Bairro</th><th>Pessoas</th><th>Situação</th><th></th></tr>' + d.familias.map((f) => '<tr><td>' + CA.esc(f.responsavel) + '<div class="peq">' + CA.esc(f.necessidades || '') + '</div></td><td>' + CA.esc(f.bairro || '—') + '</td><td>' + f.pessoas + '</td><td>' + rotSit[f.situacao] + '</td><td><button class="btn btn-peq btn-claro" data-del="familia" data-id="' + f.id + '" aria-label="Excluir" type="button">✕</button></td></tr>').join('');
    CA.$('#t-dano').innerHTML = '<tr><th>Tipo</th><th>Bairro</th><th>Gravidade</th><th></th></tr>' + d.danos.map((x) => '<tr><td>' + rotTipo[x.tipo] + '<div class="peq">' + CA.esc(x.descricao || '') + '</div></td><td>' + CA.esc(x.bairro || '—') + '</td><td>' + rotGrav[x.gravidade] + '</td><td><button class="btn btn-peq btn-claro" data-del="dano" data-id="' + x.id + '" aria-label="Excluir" type="button">✕</button></td></tr>').join('');
    g.clearLayers(); const pts = [];
    d.danos.forEach((x) => { if (x.lat) { L.circleMarker([x.lat, x.lng], { radius: 7, color: x.gravidade === 'destruido' ? '#B3261E' : x.gravidade === 'grave' ? '#F28C28' : '#1D4E89' }).bindTooltip(rotTipo[x.tipo] + ' · ' + rotGrav[x.gravidade]).addTo(g); pts.push([x.lat, x.lng]); } });
    if (pts.length && !carregar.fit) { m.fitBounds(pts, { padding: [20, 20] }); carregar.fit = true; }
    CA.$$('[data-del]').forEach((b) => b.onclick = async () => { if (await CA.confirmar('Excluir este registro?', 'Excluir')) { await CA.api('pn_rec_excluir', { corpo: { tipo: b.dataset.del, id: Number(b.dataset.id) } }); carregar(); } });
  }
  CA.$('#evento').onchange = (e) => { ev = e.target.value; carregar.fit = false; carregar(); };
  CA.$('#b-novo-ev').onclick = () => { const n = prompt('Nome do novo evento (ex.: Chuvas de dezembro/2026):'); if (n) { ev = n; CA.$('#evento').innerHTML = '<option>' + CA.esc(n) + '</option>'; carregar(); } };
  CA.$('#f-fam').addEventListener('submit', async (e) => { e.preventDefault(); try { await CA.api('pn_familia_salvar', { corpo: Object.assign(Object.fromEntries(new FormData(e.target)), { evento: ev }) }); e.target.reset(); CA.toast('Família cadastrada.'); carregar(); } catch (x) { CA.toast(x.message, true); } });
  CA.$('#f-dano').addEventListener('submit', async (e) => { e.preventDefault(); try { await CA.api('pn_dano_salvar', { corpo: Object.assign(Object.fromEntries(new FormData(e.target)), { evento: ev, lat, lng }) }); e.target.reset(); CA.toast('Dano registrado.'); carregar(); } catch (x) { CA.toast(x.message, true); } });
  carregar();
})();
