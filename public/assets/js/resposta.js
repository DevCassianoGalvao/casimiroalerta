(function () {
  const r = CA.$('#resp'); if (!r || !CA.$('#enviar')) return;
  let pos = null;
  if (navigator.geolocation) navigator.geolocation.getCurrentPosition((p) => { pos = { lat: p.coords.latitude, lng: p.coords.longitude }; CA.$('#gps').textContent = 'Localização recebida.'; },
    () => { CA.$('#gps').textContent = 'Sem GPS.'; CA.$('#bb').classList.remove('oculto'); }, { enableHighAccuracy: true, timeout: 12000 });
  else CA.$('#bb').classList.remove('oculto');
  CA.api('pub_mapa').then((d) => { CA.$('#bairro').innerHTML = d.bairros.map((b) => '<option value="' + b.id + '">' + CA.esc(b.nome) + '</option>').join(''); });
  CA.$('#enviar').onclick = async () => {
    const corpo = Object.assign({ tipo: r.dataset.tipo, token: r.dataset.t, telefone: CA.$('#tel').value, bairro_id: CA.$('#bairro').value }, pos || {});
    try {
      const d = await CA.api('pub_crise_resposta', { corpo });
      const ok = CA.$('#ok'); ok.classList.remove('oculto');
      ok.innerHTML = d.tipo === 'ajuda' ? 'Pedido recebido. Protocolo <strong>' + CA.esc(d.protocolo) + '</strong>. A Defesa Civil já vê o seu pedido como <strong>prioridade alta</strong>. <a href="' + d.url + '">Acompanhar</a>' : 'Obrigado! Registramos que você está seguro.';
      CA.$('#enviar').disabled = true;
    } catch (e) { CA.toast(e.message, true); }
  };
})();
