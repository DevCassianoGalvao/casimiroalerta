/* Detalhe do caso no painel. */
(function () {
  const raiz = CA.$('#caso'); if (!raiz) return;
  const id = Number(raiz.dataset.id), lat = +raiz.dataset.lat, lng = +raiz.dataset.lng;
  const m = CA.mapa('mapa-caso', { lat, lng, zoom: 16 });
  if (m) { L.marker([lat, lng], { icon: CA.pino(raiz.dataset.prio), title: 'Local do aviso' }).addTo(m); CA.api('pn_camadas').then((d) => d.areas.forEach((a) => L.geoJSON(a.geojson, { style: CA.estiloArea(a) }).addTo(m))).catch(() => {}); }
  const val = (s) => { const e = CA.$(s); return e ? e.value : ''; };
  const dados = {
    status: () => ({ status: val('#novo-status') }), atribuir: () => ({ agente_id: val('#agente') }), prioridade: () => ({ prioridade: val('#prioridade') }),
    resposta: () => ({ texto: val('#resposta') }), nota: () => ({ texto: val('#nota') }), encaminhar: () => ({ secretaria: val('#sec') }), trote: () => ({}),
  };
  CA.$$('[data-acao]').forEach((b) => b.addEventListener('click', async () => {
    const acao = b.dataset.acao;
    if (b.dataset.confirma && !(await CA.confirmar(b.dataset.confirma, b.textContent))) return;
    try { await CA.api('pn_caso_acao', { corpo: Object.assign({ id, acao }, dados[acao]()) }); location.reload(); }
    catch (e) { CA.toast(e.message, true); }
  }));
  CA.$$('[data-moderar]').forEach((b) => b.addEventListener('click', async () => {
    const ocultar = b.dataset.ocultar === '1';
    const corpo = { id, alvo: b.dataset.moderar, foto_id: b.dataset.foto || 0, ocultar: ocultar ? 1 : 0, motivo: val('#mod-motivo') };
    if (ocultar && corpo.motivo.trim().length < 5) { CA.toast('Escreva o motivo no campo "Motivo" da caixa Moderação.', true); const m = CA.$('#mod-motivo'); if (m) m.focus(); return; }
    try { await CA.api('pn_moderar', { corpo }); location.reload(); } catch (e) { CA.toast(e.message, true); }
  }));
})();
