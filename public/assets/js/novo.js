/* Aviso por telefone (operador). */
(function () {
  const form = CA.$('#f-tel'); if (!form) return;
  const m = CA.mapa('mapa-tel', { zoom: 12 }); let marc = null, lat = null, lng = null, somar = null;
  async function checar() {
    const cat = form.categoria_id.value, box = CA.$('#dup'); box.classList.add('oculto'); somar = null;
    if (lat == null) return;
    try { const r = await CA.api('pub_localizar', { query: { lat, lng } }); CA.$('#local-info').innerHTML = 'Bairro: <strong>' + CA.esc(r.bairro ? r.bairro.nome : '—') + '</strong>' + (r.area ? ' · <strong>área de risco: ' + CA.esc(r.area.nome) + '</strong> (prioridade elevada)' : ''); } catch (e) { /* ok */ }
    if (!cat) return;
    try {
      const r = await CA.api('pub_duplicado', { query: { cat, lat, lng } });
      if (r.duplicado) {
        box.innerHTML = 'Já existe o caso <strong>' + CA.esc(r.duplicado.protocolo) + '</strong> a ' + r.duplicado.distancia + ' m. <label class="check" style="margin-top:6px"><input type="checkbox" id="somar"> Somar a este caso</label>';
        box.classList.remove('oculto'); CA.$('#somar').onchange = (e) => { somar = e.target.checked ? r.duplicado.id : null; };
      }
    } catch (e) { /* ok */ }
  }
  m.on('click', (e) => { lat = e.latlng.lat; lng = e.latlng.lng; if (!marc) marc = L.marker(e.latlng, { icon: CA.pino('alta') }).addTo(m); else marc.setLatLng(e.latlng); checar(); });
  form.categoria_id.addEventListener('change', checar);
  form.addEventListener('submit', async (ev) => {
    ev.preventDefault(); CA.$('#erro').textContent = '';
    try {
      const r = await CA.api('pn_aviso_telefone', { corpo: Object.assign(Object.fromEntries(new FormData(form)), { lat, lng, somar_ao: somar }) });
      location.href = CA.url('painel/caso.php?id=' + r.id);
    } catch (e) { CA.$('#erro').textContent = e.message; }
  });
})();
