/* Simulador: o navegador comanda os passos; o servidor aplica cada um. */
(function () {
  let cenarios = [], sim = null, simT = 0, vel = 1, rodando = false, passos = [], prox = 0, timer = null, ocupado = false;
  const sel = CA.$('#cenario');
  CA.api('co_sim_lista').then((d) => {
    cenarios = d.cenarios; sel.innerHTML = cenarios.map((c) => '<option value="' + c.id + '">' + CA.esc(c.nome) + '</option>').join(''); mostraDesc();
  });
  const mostraDesc = () => { const c = cenarios.find((x) => x.id === sel.value); CA.$('#cenario-desc').textContent = c ? c.desc + ' (' + c.passos + ' eventos, ~' + c.duracao + ' s em 1×)' : ''; };
  sel.addEventListener('change', mostraDesc);

  CA.$$('#vel button').forEach((b) => b.addEventListener('click', () => {
    vel = Number(b.dataset.v); CA.$$('#vel button').forEach((x) => x.classList.toggle('btn-claro', x !== b));
  }));
  const log = (t) => { const ol = CA.$('#log'); if (ol.firstChild && ol.firstChild.classList && ol.firstChild.classList.contains('suave')) ol.innerHTML = ''; const li = document.createElement('li'); li.textContent = new Date().toLocaleTimeString('pt-BR') + ' · ' + t; ol.prepend(li); };
  const botoes = (on) => { CA.$('#b-iniciar').disabled = on; CA.$('#b-pausa').disabled = !on; CA.$('#b-parar').disabled = !on; };

  async function iniciar() {
    try {
      const r = await CA.api('co_sim_iniciar', { corpo: { cenario: sel.value } });
      sim = r; passos = r.passos; prox = 0; simT = 0; rodando = true; botoes(true); log('Simulação iniciada: ' + sel.options[sel.selectedIndex].text);
      clearInterval(timer); timer = setInterval(tick, 250); setPausa(false);
    } catch (e) { CA.toast(e.message, true); }
  }
  async function tick() {
    if (!rodando || !sim || ocupado) return;
    simT += 0.25 * vel;
    CA.$('#prog').style.width = Math.min(100, simT / sim.duracao * 100) + '%';
    CA.$('#prog-txt').textContent = 'Passo ' + prox + ' de ' + passos.length + ' · ' + Math.floor(simT) + ' s simulados';
    if (prox < passos.length && passos[prox].t <= simT) {
      ocupado = true;
      try {
        const r = await CA.api('co_sim_passo', { corpo: { id: sim.id, idx: prox } });
        if (!r.ignorado) log(r.texto);
        prox++;
        if (r.fim || prox >= passos.length) { log('Fim do cenário.'); parar(false); }
      } catch (e) { CA.toast(e.message, true); parar(false); }
      ocupado = false;
    }
  }
  function setPausa(p) { rodando = !p; CA.$('#b-pausa').innerHTML = p ? 'Retomar' : 'Pausar'; }
  function parar(avisar) {
    clearInterval(timer); rodando = false; botoes(false); CA.$('#prog-txt').textContent = 'Parado.';
    if (avisar !== false && sim) { CA.api('co_sim_parar', { corpo: {} }); log('Simulação interrompida.'); }
  }
  CA.$('#b-iniciar').onclick = iniciar;
  CA.$('#b-pausa').onclick = () => setPausa(rodando);
  CA.$('#b-parar').onclick = () => parar(true);
  CA.$('#b-limpar').onclick = async () => {
    if (!(await CA.confirmar('Apagar os avisos, alertas e sugestões criados pela simulação e zerar chuva e abrigos?', 'Limpar simulação'))) return;
    parar(true); const r = await CA.api('co_sim_limpar', { corpo: {} }); log('Simulação limpa: ' + r.avisos + ' avisos e ' + r.alertas + ' alertas removidos.'); recarregar();
  };
  CA.$('#b-reset').onclick = async () => {
    if (!(await CA.confirmar('Voltar toda a demonstração ao estado inicial? Tudo o que foi criado depois será apagado.', 'Resetar demonstração'))) return;
    parar(true); await CA.api('co_sim_resetar', { corpo: {} }); log('Demonstração resetada.'); CA.toast('Demonstração resetada.'); recarregar();
  };
  function recarregar() { ['if-cel', 'if-pc'].forEach((i) => { const f = CA.$('#' + i); f.src = f.src; }); }
  CA.$('#url-cel').onchange = (e) => { CA.$('#if-cel').src = CA.url(e.target.value); };
  CA.$('#url-pc').onchange = (e) => { CA.$('#if-pc').src = CA.url(e.target.value); };
})();
