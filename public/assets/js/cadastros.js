/* Cadastros: mapa dos bairros/áreas e prévia da importação. */
(function () {
  'use strict';
  const fonte = document.getElementById('geo-dados');
  if (!fonte || !document.getElementById('mapa-cad')) return;
  const d = JSON.parse(fonte.textContent || '{}');
  const m = CA.mapa('mapa-cad', { scroll: false });
  if (!m || !d.itens || !d.itens.length) return;
  const grupo = L.featureGroup().addTo(m);
  let foco = null;
  d.itens.forEach((it) => {
    if (!it.g) return;
    let estilo;
    if (it.acao) estilo = { color: it.acao === 'criar' ? '#1B6B3A' : '#1D4E89', weight: 2, fillOpacity: 0.18, fillColor: it.acao === 'criar' ? '#2E9E5B' : '#1D4E89' };
    else if (it.area) estilo = Object.assign(CA.estiloArea(it), it.ativo === false ? { dashArray: '2 6', fillOpacity: 0.05 } : {});
    else estilo = CA.estiloBairro(null);
    if (d.sel && it.id === d.sel) estilo = Object.assign({}, estilo, { weight: 4, fillOpacity: 0.35 });
    const camada = L.geoJSON(it.g, { style: estilo });
    const rotulo = CA.esc(it.nome) + (it.acao ? '<br><small>' + (it.acao === 'criar' ? 'Novo' : 'Atualiza o limite') + '</small>' : '') + (it.ilus ? '<br><small>Ilustrativo</small>' : '');
    camada.bindTooltip(rotulo, { sticky: true });
    if (it.id) camada.on('click', () => { location.href = '?aba=' + (it.area ? 'areas' : 'bairros') + '&id=' + it.id; });
    camada.addTo(grupo);
    if (d.sel && it.id === d.sel) foco = camada;
  });
  const alvo = foco || grupo;
  if (alvo.getBounds && alvo.getBounds().isValid()) m.fitBounds(alvo.getBounds(), { padding: [16, 16] });
})();
