(function () {
  const s = CA.$('#sec'); if (!s) return;
  CA.$('#env').onclick = async () => { try { await CA.api('pub_secretaria_atualizar', { corpo: { t: s.dataset.t, situacao: CA.$('#sit').value, mensagem: CA.$('#msg').value } }); CA.toast('Atualização enviada. O morador já vê no protocolo.'); setTimeout(() => location.reload(), 900); } catch (e) { CA.toast(e.message, true); } };
})();
