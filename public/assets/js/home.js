/* Página inicial: mapa público (alertas, áreas e, no modo crise, abrigos e interdições). */
(function () {
  const alvo = CA.$('#mapa'); if (!alvo) return;
  const crise = alvo.dataset.modo === 'crise';
  const m = CA.mapa('mapa'); if (!m) return;
  const grupo = L.layerGroup().addTo(m);

  async function carregar(primeira) {
    let d; try { d = await CA.api('pub_mapa'); } catch (e) { return; }
    grupo.clearLayers();
    const todos = [];
    d.bairros.forEach((b) => {
      const l = L.geoJSON(b.geojson, { style: CA.estiloBairro(b.nivel) }).addTo(grupo);
      l.bindTooltip(CA.esc(b.nome) + (b.nivel ? ' · ' + CA.nivelRot[b.nivel] : ''), { sticky: true });
      todos.push(l);
    });
    (d.areas || []).forEach((a) => {
      L.geoJSON(a.geojson, { style: CA.estiloArea(a) }).addTo(grupo)
        .bindPopup('<strong>' + CA.esc(a.nome) + '</strong><br>' + CA.esc(CA.tipoArea[a.tipo] || a.tipo) + ' · risco ' + (CA.nivelArea[a.nivel] || a.nivel) + (a.ilustrativo ? '<br><small>Área ilustrativa</small>' : ''));
    });
    if (crise) {
      (d.interdicoes || []).forEach((i) => {
        const rota = i.tipo === 'rota';
        const l = L.geoJSON(i.geojson, { style: { color: rota ? '#4DA3FF' : '#FF5252', weight: 6, opacity: .9, dashArray: rota ? '2 10' : null, lineCap: 'round' } }).addTo(grupo);
        l.bindPopup('<strong>' + (rota ? 'Rota recomendada: ' : 'Interditada: ') + CA.esc(i.nome) + '</strong>' + (i.motivo ? '<br>' + CA.esc(i.motivo) : ''));
      });
      (d.pontos || []).forEach((p) => {
        const cor = p.situacao === 'lotado' ? '#FF5252' : (p.situacao === 'quase' ? '#FFC83D' : '#28935A');
        L.marker([p.lat, p.lng], { icon: CA.ponto(cor), title: p.nome }).addTo(grupo)
          .bindPopup('<strong>' + CA.esc(p.nome) + '</strong><br>' + CA.esc(p.endereco || '') + '<br>' + (p.capacidade ? p.ocupacao + '/' + p.capacidade + ' vagas ocupadas' : 'Ponto de doações'));
      });
    }
    if (primeira) {
      const g = L.featureGroup(todos); if (g.getBounds().isValid()) m.fitBounds(g.getBounds().pad(0.1));
    }
  }
  carregar(true);

  if (crise) {
    // mantém a página atualizada: se o estado da crise mudar no painel, recarrega
    let hash = null;
    setInterval(async () => {
      try {
        const e = await CA.api('pub_crise_estado');
        if (hash === null) hash = e.hash;
        else if (e.hash !== hash) location.reload();
        if (!e.ativo) location.reload();
      } catch (x) { /* offline */ }
    }, 20000);
    CA.$$('[data-crise]').forEach((b) => b.addEventListener('click', () => responderCrise(b.dataset.crise)));
  } else {
    setInterval(() => carregar(false), 60000);
  }

  function responderCrise(tipo) {
    const ajuda = tipo === 'ajuda';
    const opts = CA.bairros || [];
    const modal = CA.abrirModal('<h2>' + (ajuda ? 'Pedir ajuda' : 'Avisar que estou seguro') + '</h2>' +
      '<p>' + (ajuda ? 'A Defesa Civil vai receber a sua localização com prioridade alta. <strong>Em risco de vida, ligue 199 ou 193.</strong>' : 'Isso ajuda a Defesa Civil a saber quem já está em segurança.') + '</p>' +
      '<form id="f-crise"><div class="campo"><label for="c-nome">Seu nome (opcional)</label><input id="c-nome" name="nome" type="text" autocomplete="name"></div>' +
      '<div class="campo"><label for="c-tel">Telefone para contato' + (ajuda ? '' : ' (opcional)') + '</label><input id="c-tel" name="telefone" type="tel" autocomplete="tel"></div>' +
      (ajuda ? '<div class="campo"><label for="c-msg">O que está acontecendo?</label><textarea id="c-msg" name="mensagem" rows="3"></textarea></div>' : '') +
      '<p class="peq" id="c-gps">Pedindo a localização do seu celular…</p>' +
      '<div class="campo oculto" id="c-bairro-box"><label for="c-bairro">Não conseguimos o GPS. Escolha o seu bairro:</label><select id="c-bairro" name="bairro_id"></select></div>' +
      '<button class="btn ' + (ajuda ? 'btn-ajuda' : 'btn-seguro') + ' btn-bloco btn-grande" type="submit">' + (ajuda ? 'Enviar pedido de ajuda' : 'Confirmar: estou seguro') + '</button></form>');
    let pos = null;
    CA.api('pub_mapa').then((d) => { const s = CA.$('#c-bairro', modal.el); if (s) s.innerHTML = d.bairros.map((b) => '<option value="' + b.id + '">' + CA.esc(b.nome) + '</option>').join(''); });
    if (navigator.geolocation) navigator.geolocation.getCurrentPosition(
      (p) => { pos = { lat: p.coords.latitude, lng: p.coords.longitude }; CA.$('#c-gps', modal.el).textContent = 'Localização recebida.'; },
      () => { CA.$('#c-gps', modal.el).textContent = 'Não foi possível usar o GPS.'; CA.$('#c-bairro-box', modal.el).classList.remove('oculto'); },
      { enableHighAccuracy: true, timeout: 12000 });
    else CA.$('#c-bairro-box', modal.el).classList.remove('oculto');
    CA.$('#f-crise', modal.el).addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const f = Object.fromEntries(new FormData(ev.target)); f.tipo = tipo; if (pos) Object.assign(f, pos);
      try {
        const r = await CA.api('pub_crise_resposta', { corpo: f });
        modal.el.querySelector('.modal').innerHTML = '<h2>' + (ajuda ? 'Pedido recebido' : 'Obrigado!') + '</h2><p>' + (ajuda ? 'A Defesa Civil recebeu o seu pedido de ajuda. Protocolo: <strong>' + CA.esc(r.protocolo) + '</strong>' + (r.codigo ? ' · código de consulta <strong>' + CA.esc(r.codigo) + '</strong>' : '') + '.' : 'Registramos que você está seguro.') + '</p>' + (r.url ? '<a class="btn btn-claro" href="' + r.url + '">Acompanhar</a>' : '') + '<button class="btn" type="button" data-fechar-modal>Fechar</button>';
      } catch (e) { CA.toast(e.message, true); }
    });
  }
})();
