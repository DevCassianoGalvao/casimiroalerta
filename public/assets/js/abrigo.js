(function () {
  const ab = CA.$('#ab'); if (!ab) return;
  let oc = Number(CA.$('#oc').textContent); const cap = Number(ab.dataset.cap);
  const pinta = () => { CA.$('#oc').textContent = oc; CA.$('#exato').value = oc; const s = cap <= 0 ? 'vagas' : (oc >= cap ? 'lotado' : (oc / cap >= .8 ? 'quase' : 'vagas')); const e = CA.$('#sit'); e.className = 'lotacao lot-' + s; e.textContent = { vagas: 'Vagas', quase: 'Quase lotado', lotado: 'Lotado' }[s]; };
  async function enviar(v) { oc = Math.max(0, v); pinta(); try { await CA.api('pub_abrigo_atualizar', { corpo: { t: ab.dataset.t, ocupacao: oc } }); CA.toast('Lotação atualizada: ' + oc); } catch (e) { CA.toast(e.message, true); } }
  CA.$$('[data-d]').forEach((b) => b.onclick = () => enviar(oc + Number(b.dataset.d)));
  CA.$('#salvar').onclick = () => enviar(Number(CA.$('#exato').value) || 0);
  pinta();
})();
