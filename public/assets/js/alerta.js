/* Detalhe do alerta: progresso da fila de envio e card. */
(function () {
  const r = CA.$('#alerta'); if (!r) return;
  const id = Number(r.dataset.id), total = Number(r.dataset.total);
  CA.cardAlerta(CA.$('#card'), { nivel: r.dataset.nivel, bairros: r.dataset.bairros, assunto: r.dataset.assunto, orientacao: r.dataset.orient.slice(0, 220), ponto: r.dataset.ponto });
  CA.$('#b-card').onclick = () => CA.baixarCanvas(CA.$('#card'), 'alerta-casimiro.png');
  const b = CA.$('#b-cancelar');
  if (b) b.onclick = async () => { if (await CA.confirmar('Cancelar este alerta? Ele será marcado como cancelado no mural público.', 'Cancelar alerta')) { await CA.api('pn_alerta_acao', { corpo: { id, acao: 'cancelar' } }); location.reload(); } };
  async function passo() {
    let d; try { d = await CA.api('pn_alerta_progresso', { query: { id } }); } catch (e) { return; }
    CA.$('#n-ent').textContent = d.entregues; CA.$('#n-ab').textContent = d.abertos; CA.$('#n-er').textContent = d.erros;
    const feito = d.entregues + d.erros; CA.$('#prog').style.width = (total ? feito / total * 100 : 100) + '%';
    CA.$('#prog-txt').textContent = d.fila ? 'Na fila de envio: ' + d.fila + ' e-mails restantes.' : 'Envio concluído. ' + (CA.emailSimulado ? 'As aberturas são simuladas.' : 'As aberturas continuam chegando.');
    if (CA.emailSimulado) { if (d.fila || (CA.demo && d.abertos < d.entregues * 0.44)) setTimeout(passo, d.fila ? 900 : 2500); }
    else setTimeout(passo, d.fila ? 2000 : 30000); // envio real: aberturas e erros chegam aos poucos pelo webhook
  }
  passo();
})();
