/* Painel do modo crise: liga/desliga, texto, abrigos e interdições. */
(function () {
  const raiz = CA.$('#crise-admin'); if (!raiz) return;
  const coord = raiz.dataset.coord === '1';
  const m = CA.mapa('mapa'); const camada = L.layerGroup().addTo(m); const rascunho = L.layerGroup().addTo(m); let pts = [], dados = null;

  async function carregar() {
    dados = await CA.api('pn_crise_dados'); const c = dados.crise;
    CA.$('#c-estado').innerHTML = '<div class="cab-pagina" style="margin:0"><div><h2 style="margin:0">Estado: <span style="color:' + (c.ativo === '1' || c.ativo === 1 ? 'var(--vermelho-txt)' : 'var(--verde-txt)') + '">' + (Number(c.ativo) ? 'MODO CRISE LIGADO' : 'Normal (desligado)') + '</span></h2>' +
      '<p class="peq" style="margin:4px 0 0">' + dados.respostas.seguro + ' pessoas disseram "estou seguro" · ' + dados.respostas.ajuda + ' pedidos de ajuda recebidos' + (Number(c.por_simulacao) ? ' · ligado pela simulação' : '') + '</p></div>' +
      (coord ? '<button class="btn ' + (Number(c.ativo) ? 'btn-claro' : 'btn-perigo') + ' btn-grande" id="b-toggle" type="button">' + (Number(c.ativo) ? 'Desligar modo crise' : 'Ligar modo crise') + '</button>' : '<span class="peq">Só o coordenador liga ou desliga o modo crise.</span>') + '</div>';
    if (coord) CA.$('#b-toggle').onclick = alternar;
    const f = CA.$('#f-crise'); ['nivel', 'titulo', 'texto', 'doar', 'voluntario'].forEach((k) => { if (document.activeElement !== f[k]) f[k].value = c[k] || ''; });
    desenharPontos(); desenharInterd();
  }
  async function alternar() {
    const ligar = !Number(dados.crise.ativo);
    const ok = await CA.confirmar(ligar ? 'Ligar o modo crise? A página inicial pública vai mudar para o modo emergência agora.' : 'Desligar o modo crise e voltar a página pública ao normal?', ligar ? 'Ligar modo crise' : 'Desligar');
    if (!ok) return;
    await CA.api('co_crise_toggle', { corpo: { ativo: ligar, nivel: CA.$('#nivel').value } }); CA.toast(ligar ? 'Modo crise LIGADO.' : 'Modo crise desligado.'); carregar();
  }
  CA.$('#f-crise').addEventListener('submit', async (ev) => { ev.preventDefault(); try { await CA.api('pn_crise_salvar', { corpo: Object.fromEntries(new FormData(ev.target)) }); CA.toast('Texto salvo. A página pública já mostra a mudança.'); carregar(); } catch (e) { CA.toast(e.message, true); } });

  function desenharPontos() {
    const t = CA.$('#t-pontos'), foco = document.activeElement && document.activeElement.closest('#t-pontos');
    if (foco) return; // não apaga o que está sendo digitado
    t.innerHTML = '<tr><th>Nome</th><th>Tipo</th><th>Capacidade</th><th>Ocupação</th><th>Situação</th><th>Link do responsável</th><th></th></tr>' + dados.pontos.map((p) =>
      '<tr data-id="' + p.id + '"><td><input type="text" data-k="nome" value="' + CA.esc(p.nome) + '" aria-label="Nome"><input type="text" data-k="endereco" value="' + CA.esc(p.endereco || '') + '" aria-label="Endereço" style="margin-top:4px"></td>' +
      '<td><select data-k="tipo" aria-label="Tipo">' + [['abrigo', 'Abrigo'], ['apoio', 'Ponto de apoio'], ['doacao', 'Doações']].map((o) => '<option value="' + o[0] + '"' + (o[0] === p.tipo ? ' selected' : '') + '>' + o[1] + '</option>').join('') + '</select></td>' +
      '<td><input type="number" min="0" data-k="capacidade" value="' + p.capacidade + '" style="width:90px" aria-label="Capacidade"></td><td><input type="number" min="0" data-k="ocupacao" value="' + p.ocupacao + '" style="width:90px" aria-label="Ocupação"></td>' +
      '<td><span class="lotacao lot-' + p.situacao + '">' + { vagas: 'Vagas', quase: 'Quase lotado', lotado: 'Lotado' }[p.situacao] + '</span></td>' +
      '<td><div class="linha-btn"><button class="btn btn-peq btn-claro" type="button" data-link="' + CA.esc(p.link) + '">Copiar link</button><button class="btn btn-peq btn-claro" type="button" data-novo-link title="O link atual deixa de funcionar">Novo link</button></div>' + (p.link_vale_ate ? '<span class="peq">Vale até ' + CA.esc(p.link_vale_ate) + '</span>' : '') + '</td>' +
      '<td><div class="linha-btn"><button class="btn btn-peq" data-salvar type="button">Salvar</button><button class="btn btn-peq btn-claro" data-del type="button" aria-label="Excluir">✕</button></div>' +
      '<input type="hidden" data-k="responsavel" value="' + CA.esc(p.responsavel || '') + '"><input type="hidden" data-k="telefone" value="' + CA.esc(p.telefone || '') + '"></td></tr>').join('');
    CA.$$('[data-link]', t).forEach((b) => b.onclick = () => CA.copiar(b.dataset.link));
    CA.$$('[data-novo-link]', t).forEach((b) => b.onclick = async () => {
      if (!(await CA.confirmar('Gerar um novo link para este ponto? O link atual deixa de funcionar na hora.', 'Gerar novo link'))) return;
      try { await CA.api('pn_ponto_novo_link', { corpo: { id: Number(b.closest('tr').dataset.id) } }); CA.toast('Novo link gerado. Envie ao responsável.'); carregar(); } catch (e) { CA.toast(e.message, true); }
    });
    CA.$$('[data-salvar]', t).forEach((b) => b.onclick = async () => {
      const tr = b.closest('tr'); const o = { id: Number(tr.dataset.id) }; CA.$$('[data-k]', tr).forEach((i) => { o[i.dataset.k] = i.value; });
      try { await CA.api('pn_ponto_salvar', { corpo: o }); CA.toast('Ponto salvo.'); carregar(); } catch (e) { CA.toast(e.message, true); }
    });
    CA.$$('[data-del]', t).forEach((b) => b.onclick = async () => { if (await CA.confirmar('Excluir este ponto?', 'Excluir')) { await CA.api('pn_ponto_excluir', { corpo: { id: Number(b.closest('tr').dataset.id) } }); carregar(); } });
  }
  CA.$('#b-novo-ponto').onclick = async () => {
    const nome = prompt('Nome do novo ponto de apoio:'); if (!nome) return;
    await CA.api('pn_ponto_salvar', { corpo: { nome, tipo: 'abrigo', capacidade: 50, ocupacao: 0 } }); carregar();
  };

  function desenharInterd() {
    camada.clearLayers();
    dados.interdicoes.forEach((i) => { if (Number(i.ativa)) L.geoJSON(i.geojson, { style: { color: i.tipo === 'rota' ? '#4DA3FF' : '#FF5252', weight: 5 }, pointToLayer: (f, ll) => L.circleMarker(ll, { radius: 8, color: '#FF5252' }) }).bindTooltip(CA.esc(i.nome)).addTo(camada); });
    dados.pontos.forEach((p) => L.marker([p.lat, p.lng], { icon: CA.ponto('#28935A'), title: p.nome }).bindTooltip(CA.esc(p.nome)).addTo(camada));
    CA.$('#t-interd').innerHTML = '<tr><th>Nome</th><th>Tipo</th><th>Ativa</th><th></th></tr>' + (dados.interdicoes.map((i) => '<tr data-id="' + i.id + '"><td>' + CA.esc(i.nome) + '<div class="peq">' + CA.esc(i.motivo || '') + '</div></td><td>' + (i.tipo === 'rota' ? 'Rota' : 'Interdição') + '</td><td><label class="check"><input type="checkbox" data-tog ' + (Number(i.ativa) ? 'checked' : '') + ' aria-label="Ativa"></label></td><td><button class="btn btn-peq btn-claro" data-del type="button" aria-label="Excluir">✕</button></td></tr>').join('') || '<tr><td colspan="4">Nenhuma ainda.</td></tr>');
    CA.$$('#t-interd [data-tog]').forEach((c) => c.onchange = async () => { await CA.api('pn_interd_toggle', { corpo: { id: Number(c.closest('tr').dataset.id) } }); carregar(); });
    CA.$$('#t-interd [data-del]').forEach((b) => b.onclick = async () => { await CA.api('pn_interd_excluir', { corpo: { id: Number(b.closest('tr').dataset.id) } }); carregar(); });
    if (!desenharInterd.fit) { desenharInterd.fit = true; const g = L.featureGroup(camada.getLayers()); if (g.getLayers().length) m.fitBounds(g.getBounds().pad(.3)); }
  }
  m.on('click', (e) => { pts.push([e.latlng.lat, e.latlng.lng]); redesenhar(); });
  function redesenhar() { rascunho.clearLayers(); pts.forEach((p) => L.circleMarker(p, { radius: 5, color: '#F28C28' }).addTo(rascunho)); if (pts.length > 1) L.polyline(pts, { color: '#F28C28', dashArray: '4 6' }).addTo(rascunho); CA.$('#i-info').textContent = pts.length + ' ponto(s) marcado(s).'; }
  CA.$('#i-limpar').onclick = () => { pts = []; redesenhar(); };
  CA.$('#f-interd').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try { await CA.api('pn_interd_salvar', { corpo: { tipo: CA.$('#i-tipo').value, nome: CA.$('#i-nome').value, motivo: CA.$('#i-motivo').value, pontos: pts } }); pts = []; redesenhar(); CA.$('#i-nome').value = ''; CA.toast('Traçado salvo.'); carregar(); }
    catch (e) { CA.toast(e.message, true); }
  });
  carregar(); setInterval(carregar, 10000);
})();
