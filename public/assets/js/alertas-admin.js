/* Painel: compor e enviar alerta (modelos, pré-visualização, IDAP, card, confirmação dupla). */
(function () {
  const f = CA.$('#f-alerta'); if (!f) return;
  const qs = new URLSearchParams(location.search);
  let modelos = [], pontos = [], inscritos = null, editado = false, tipo = '', sugId = null, retifica = null, tp;

  const bairrosSel = () => CA.$$('#bairros-box input:checked').map((i) => Number(i.value));
  const alcance = () => f.alcance.value;
  const nomesSel = () => CA.$$('#bairros-box input:checked').map((i) => i.dataset.nome);
  const lista = (n) => !n.length ? 'toda a cidade' : (n.length === 1 ? n[0] : n.slice(0, -1).join(', ') + ' e ' + n[n.length - 1]);
  const ponto = () => { const s = CA.$('#ponto'); return s.value ? s.options[s.selectedIndex].text : ''; };
  const preencher = (t) => t.replace(/\{bairros\}/g, lista(alcance() === 'cidade' ? [] : nomesSel())).replace(/\{ponto_apoio\}/g, ponto() || 'consulte o ponto de apoio mais próximo no site');

  async function iniciar() {
    const d = await CA.api('pn_alerta_modelos'); modelos = d.modelos; pontos = d.pontos; inscritos = d.inscritos;
    CA.$('#total-geral').textContent = d.inscritos.total;
    CA.$('#bairros-box').innerHTML = d.inscritos.por_bairro.map((b) => '<label class="check"><input type="checkbox" value="' + b.id + '" data-nome="' + CA.esc(b.nome) + '"> <span>' + CA.esc(b.nome) + ' <small class="suave">(' + b.n + ')</small></span></label>').join('');
    CA.$('#modelo').innerHTML += modelos.map((m) => '<option value="' + m.id + '">' + CA.esc(m.titulo) + ' (' + CA.nivelRot[m.nivel] + ')</option>').join('');
    CA.$('#ponto').innerHTML += pontos.map((p) => '<option value="' + p.id + '">' + CA.esc(p.nome) + '</option>').join('');
    if (qs.get('sug') || qs.get('retificar')) {
      const ini = await CA.api('pn_alerta_inicial', { query: { sug: qs.get('sug') || '', retificar: qs.get('retificar') || '' } });
      if (ini.sugestao) {
        const s = ini.sugestao; sugId = s.id; (s.bairros || []).forEach((b) => { const c = CA.$('#bairros-box input[value="' + b + '"]'); if (c) c.checked = true; });
        f.nivel.value = s.nivel || 'laranja'; CA.$('#modelo').value = s.modelo || ''; aplicarModelo();
        CA.$('#aviso-sug').innerHTML = '<div class="sugestao"><strong>Sugestão do sistema:</strong> ' + CA.esc(s.titulo) + '<br><span class="peq">Revise e envie. O coordenador decide.</span></div>';
      }
      if (ini.retificar) {
        const a = ini.retificar; retifica = a.id; f.alcance.value = a.alcance; (a.bairros || []).forEach((b) => { const c = CA.$('#bairros-box input[value="' + b + '"]'); if (c) c.checked = true; });
        f.nivel.value = a.nivel; f.assunto.value = 'RETIFICAÇÃO: ' + a.assunto; f.corpo.value = a.corpo; editado = true;
        CA.$('#aviso-sug').innerHTML = '<div class="caixa-aviso"><strong>Retificando um alerta enviado.</strong> Edite o texto: o novo alerta será enviado e o anterior ficará marcado como retificado.</div>';
      }
    }
    sync(); previa();
  }

  function aplicarModelo() {
    const m = modelos.find((x) => String(x.id) === CA.$('#modelo').value);
    tipo = m ? m.tipo : ''; editado = false;
    if (m) { f.nivel.value = m.nivel; f.assunto.value = preencher(m.assunto); f.corpo.value = preencher(m.corpo); }
    previa();
  }
  function regenerar() {
    const m = modelos.find((x) => String(x.id) === CA.$('#modelo').value);
    if (m && !editado) { f.assunto.value = preencher(m.assunto); f.corpo.value = preencher(m.corpo); }
  }
  function sync() {
    const cidade = alcance() === 'cidade';
    CA.$$('#bairros-box input').forEach((i) => { i.disabled = cidade; });
    CA.$('#bairros-box').style.opacity = cidade ? .45 : 1;
  }

  async function previa() {
    clearTimeout(tp);
    tp = setTimeout(async () => {
      try {
        const r = await CA.api('pn_alerta_previa', { corpo: dados() });
        CA.$('#previa').srcdoc = r.html; CA.$('#total-dest').textContent = r.total;
        CA.$('#idap').value = r.idap; const lim = r.idap_limite;
        CA.$('#idap-cont').innerHTML = '<strong style="color:' + (r.idap.length > lim ? 'var(--vermelho-txt)' : 'var(--verde-txt)') + '">' + r.idap.length + '</strong> de ' + lim + ' caracteres';
        CA.cardAlerta(CA.$('#card'), { nivel: f.nivel.value, bairros: r.bairros_txt, assunto: f.assunto.value, orientacao: (f.corpo.value.split(/\n\s*\n/)[1] || f.corpo.value.split(/\n\s*\n/)[0] || '').replace(/\n/g, ' ').slice(0, 220), ponto: r.ponto });
      } catch (e) { /* ignora */ }
    }, 350);
  }
  const dados = () => ({ alcance: alcance(), bairros: bairrosSel(), nivel: f.nivel.value, assunto: f.assunto.value, corpo: f.corpo.value, ponto_apoio_id: CA.$('#ponto').value, tipo, sugestao_id: sugId, retifica_id: retifica });

  CA.$('#modelo').addEventListener('change', aplicarModelo);
  f.addEventListener('change', (e) => { if (e.target.name === 'alcance') sync(); if (e.target.closest('#bairros-box') || e.target.id === 'ponto' || e.target.name === 'alcance') regenerar(); previa(); });
  ['assunto', 'corpo'].forEach((n) => f[n].addEventListener('input', () => { editado = true; previa(); }));
  CA.$('#b-card').onclick = () => CA.baixarCanvas(CA.$('#card'), 'alerta-casimiro.png');

  function valida() {
    CA.$('#erro').textContent = '';
    if (alcance() === 'bairros' && !bairrosSel().length) { CA.$('#erro').textContent = 'Escolha ao menos um bairro (ou "Cidade inteira").'; return false; }
    if (!f.assunto.value.trim() || !f.corpo.value.trim()) { CA.$('#erro').textContent = 'Escreva o assunto e a mensagem (ou escolha um modelo).'; return false; }
    return true;
  }
  CA.$('#b-teste').onclick = async () => {
    if (!valida()) return;
    try { const r = await CA.api('pn_alerta_enviar', { corpo: Object.assign(dados(), { teste: true }) }); CA.toast('Teste enviado só para você.'); if (r.caixa) window.open(r.caixa, '_blank'); } catch (e) { CA.$('#erro').textContent = e.message; }
  };
  f.addEventListener('submit', async (ev) => {
    ev.preventDefault(); if (!valida()) return;
    const total = Number(CA.$('#total-dest').textContent);
    const cidade = alcance() === 'cidade';
    const ok1 = await CA.confirmar((cidade ? 'ENVIAR PARA A CIDADE INTEIRA? ' : 'Enviar o alerta ' + CA.nivelRot[f.nivel.value] + ' para ' + lista(nomesSel()) + '? ') + total + ' pessoas receberão o e-mail' + (CA.emailSimulado ? ' (simulado)' : '') + '. Esta ação não pode ser desfeita.', 'Continuar');
    if (!ok1) return;
    if (cidade) {
      const ok2 = await CA.confirmar('Confirmação dupla: o alerta vai para TODA a cidade (' + total + ' destinatários). Confirma o envio?', 'Sim, enviar para a cidade inteira');
      if (!ok2) return;
    }
    try {
      const r = await CA.api('pn_alerta_enviar', { corpo: Object.assign(dados(), { confirma_cidade: cidade }) });
      location.href = CA.url('painel/alerta.php?id=' + r.id + '&novo=1');
    } catch (e) { CA.$('#erro').textContent = e.message; }
  });
  iniciar();
})();
