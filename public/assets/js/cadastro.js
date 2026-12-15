/* Pop-up de cadastro nos alertas por e-mail (e-mail + bairros + aceite LGPD). */
(function () {
  let bairros = null;
  async function carregar() { if (!bairros) bairros = (await CA.api('pub_mapa')).bairros; return bairros; }

  async function abrir() {
    const bs = await carregar();
    const m = CA.abrirModal('<h2>Receber alertas por e-mail</h2><p>Avisos preventivos e detalhes do seu bairro, enviados pela Defesa Civil.</p>' +
      '<div class="caixa-aviso peq">O e-mail não é canal de emergência. Em emergência ligue <strong>199</strong> ou <strong>193</strong> e cadastre-se no SMS <strong>' + CA.esc((CA.tel || {}).sms_idap || '40199') + '</strong> (IDAP).</div>' +
      '<form id="f-cad" novalidate><div class="honeypot" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>' +
      '<div class="campo"><label for="cad-email">Seu e-mail</label><input id="cad-email" name="email" type="email" required autocomplete="email" inputmode="email"></div>' +
      '<fieldset><legend>Bairros (pode marcar vários)</legend><div class="bairros-check">' + bs.map((b) => '<label class="check"><input type="checkbox" name="bairros" value="' + b.id + '"> <span>' + CA.esc(b.nome) + '</span></label>').join('') + '</div></fieldset>' +
      '<label class="check campo"><input type="checkbox" name="aceite" value="1"> <span>Concordo que a Defesa Civil use o meu e-mail e os bairros escolhidos para enviar alertas. Posso sair a qualquer momento. <a href="' + CA.url('privacidade.php') + '" target="_blank">Política de privacidade</a>.</span></label>' +
      '<p class="erro-campo" id="cad-erro" role="alert"></p><button class="btn btn-laranja btn-bloco btn-grande" type="submit">Cadastrar</button></form>');
    m.el.querySelector('#f-cad').addEventListener('submit', async (ev) => {
      ev.preventDefault(); const f = ev.target; const erro = m.el.querySelector('#cad-erro'); erro.textContent = '';
      const corpo = { email: f.email.value, website: f.website.value, aceite: f.aceite.checked, bairros: Array.from(f.querySelectorAll('input[name=bairros]:checked')).map((i) => Number(i.value)) };
      try {
        const r = await CA.api('pub_inscrever', { corpo });
        try { localStorage.setItem('ca_cadastro_visto', '1'); } catch (e) { /* ok */ }
        m.el.querySelector('.modal').innerHTML = '<button class="fechar" type="button" aria-label="Fechar" data-fechar-modal>✕</button><h2>Quase lá!</h2><p>Enviamos um e-mail para <strong>' + CA.esc(corpo.email) + '</strong> pedindo a confirmação do cadastro. Abra o link do e-mail para começar a receber os avisos.</p>' +
          (r.caixa ? '<p class="caixa-info peq"><strong>Demonstração:</strong> nenhum e-mail real foi enviado. Abra a caixa de entrada de demonstração para confirmar.</p><a class="btn btn-laranja btn-bloco" target="_blank" href="' + CA.esc(r.caixa) + '">Abrir caixa de entrada de demonstração</a>' : '');
      } catch (e) { erro.textContent = e.message; }
    });
  }
  document.addEventListener('click', (ev) => { if (ev.target.closest('[data-abrir-cadastro]')) { ev.preventDefault(); abrir(); } });
  // primeira visita: abre sozinho uma vez na página inicial (fora do modo crise)
  try {
    if (location.pathname.replace(/\/index\.php$/, '').replace(/\/$/, '') === (CA.base || '') && !document.querySelector('.crise-topo') && !localStorage.getItem('ca_cadastro_visto') && !navigator.webdriver) {
      setTimeout(() => { if (!document.querySelector('.fundo-modal')) { localStorage.setItem('ca_cadastro_visto', '1'); abrir(); } }, 7000);
    }
  } catch (e) { /* sem storage */ }
})();
