/* Relatórios: gráficos (Chart.js) e mapa de calor (Leaflet.heat). */
(function () {
  const r = CA.$('#rel'); if (!r) return;
  CA.$('#dias').addEventListener('change', (e) => { location.search = '?dias=' + e.target.value; });
  const azul = '#4DA3FF', laranja = '#F28C28', vermelho = '#FF5252';
  const mes = (s) => { const [a, m] = s.split('-'); return ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'][m - 1] + '/' + a.slice(2); };
  Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif'; Chart.defaults.color = '#B4C3D6'; Chart.defaults.borderColor = '#1A3050';
  const barras = (id, d, cor, horiz) => new Chart(CA.$(id), { type: 'bar', data: { labels: d.map((x) => x.n), datasets: [{ data: d.map((x) => x.v), backgroundColor: typeof cor === 'function' ? d.map(cor) : cor }] }, options: { indexAxis: horiz ? 'y' : 'x', plugins: { legend: { display: false } }, scales: { x: { ticks: { precision: 0 } }, y: { ticks: { precision: 0 } } } } });

  CA.api('pn_relatorio', { query: { dias: r.dataset.dias } }).then((d) => {
    CA.$('#r-ind').innerHTML = [[d.total, 'avisos no período'], [d.tempo_medio == null ? '—' : d.tempo_medio + ' min', 'tempo médio até a 1ª resposta'], [d.pct_foto + '%', 'avisos com foto'], [d.alertas, 'alertas enviados'], [d.inscritos, 'inscritos confirmados']]
      .map((x) => '<div class="ind"><b>' + x[0] + '</b><span>' + x[1] + '</span></div>').join('');
    new Chart(CA.$('#c-mes'), { type: 'line', data: { labels: d.por_mes.map((x) => mes(x.n)), datasets: [{ data: d.por_mes.map((x) => x.v), borderColor: azul, backgroundColor: 'rgba(29,78,137,.15)', fill: true, tension: .3 }] }, options: { plugins: { legend: { display: false } }, scales: { y: { ticks: { precision: 0 }, beginAtZero: true } } } });
    new Chart(CA.$('#c-status'), { type: 'doughnut', data: { labels: d.por_status.map((x) => x.n), datasets: [{ data: d.por_status.map((x) => x.v), backgroundColor: ['#4DA3FF', '#F28C28', '#28935A', '#FF5252', '#7B6FD0', '#FFC83D', '#5B7A99', '#8D9BAD', '#2E8B8B'] }] }, options: { plugins: { legend: { position: 'right' } } } });
    barras('#c-cat', d.por_categoria, azul, true); barras('#c-bairro', d.por_bairro, laranja, true);
    const niv = ['informativo', 'amarelo', 'laranja', 'vermelho'], meses = Array.from(new Set(d.alertas_mes.map((x) => x.n)));
    new Chart(CA.$('#c-alertas'), { type: 'bar', data: { labels: meses.map(mes), datasets: niv.map((n) => ({ label: CA.nivelRot[n], backgroundColor: CA.cor[n], data: meses.map((m) => Number((d.alertas_mes.find((x) => x.n === m && x.nivel === n) || {}).v || 0)) })) }, options: { scales: { x: { stacked: true }, y: { stacked: true, ticks: { precision: 0 } } } } });
    barras('#c-insc', d.inscritos_bairro, (x) => (Number(x.areas) ? laranja : azul), true);
    const m = CA.mapa('mapa'); if (m && d.calor.length) { L.heatLayer(d.calor, { radius: 28, blur: 22, maxZoom: 14 }).addTo(m); m.fitBounds(d.calor.map((p) => [p[0], p[1]]), { padding: [30, 30] }); }
  });
})();
