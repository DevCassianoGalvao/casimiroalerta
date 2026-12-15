/*
 * Testes de ponta a ponta no navegador (Playwright + Chromium).
 *
 *   npm install            (uma vez; instala o Playwright)
 *   npx playwright install chromium
 *   node tests/e2e/run.js
 *
 * Sobe o servidor PHP na porta 8790 com tests/config.teste.php (banco ca_teste),
 * recria os dados de demonstração e percorre os fluxos principais como o usuário faz.
 * Sai com código 1 se algum passo falhar.
 */
const { chromium } = require('playwright');
const { execFileSync, spawn } = require('child_process');
const fs = require('fs');
const path = require('path');
const AXE = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const RAIZ = path.resolve(__dirname, '../..');
const PORTA = 8790;
const B = `http://127.0.0.1:${PORTA}/`;
const ENV = { ...process.env, CASIMIRO_CONFIG: path.join(RAIZ, 'tests/config.teste.php') };
const php = (...a) => execFileSync('php', [path.join(RAIZ, 'tests/e2e/sql.php'), ...a], { env: ENV }).toString();
const sql = (q) => JSON.parse(php(q));
const val = (q) => { const r = sql(q); return r.length ? String(r[0][0] ?? '') : ''; };
const FIX = path.join(RAIZ, 'tests/fixtures');

const ok = []; const falha = [];
const t = (nome, cond, extra = '') => { (cond ? ok : falha).push(nome + (cond || !extra ? '' : ' :: ' + extra)); console.log((cond ? '  ok    ' : '  FALHA ') + nome + (cond || !extra ? '' : ' :: ' + extra)); };
const espera = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
  console.log('Preparando o banco de teste...');
  php('--reset');
  const srv = spawn('php', ['-S', `127.0.0.1:${PORTA}`, '-t', path.join(RAIZ, 'public')], { env: ENV, stdio: 'ignore' });
  for (let i = 0; i < 50; i++) { try { await fetch(B + 'saude.php'); break; } catch (e) { await espera(100); } }

  const b = await chromium.launch();
  const ctx = await b.newContext(); const pg = await ctx.newPage();
  const anon = await b.newContext(); const pp = await anon.newPage();
  const errs = [];
  const ignorar = /tile\.openstreetmap|ERR_TUNNEL|ERR_PROXY|ERR_NAME_NOT_RESOLVED|Failed to load resource/;
  for (const p of [pg, pp]) {
    p.on('pageerror', (e) => errs.push(p.url() + ' :: ' + e.message));
    p.on('console', (m) => { if (m.type() === 'error' && !ignorar.test(m.text())) errs.push(p.url() + ' :: ' + m.text()); });
    p.on('dialog', (d) => d.accept());
  }
  const login = async (email) => {
    await pg.goto(B + 'painel/sair.php'); await pg.goto(B + 'painel/login.php');
    await pg.fill('input[name=email]', email); await pg.fill('input[name=senha]', 'demo123');
    await Promise.all([pg.waitForNavigation(), pg.click('form button[type=submit]')]);
  };
  const api = (p, acao, corpo) => p.evaluate(async ([a, c]) => CA.api(a, c ? { corpo: c } : undefined).catch((e) => ({ erro: String(e.message || e) })), [acao, corpo]);

  try {
    // ---------- 1. Morador avisa com foto e acompanha ----------
    console.log('Morador');
    await pp.goto(B + 'aviso/');
    const av = await pp.evaluate(async () => {
      const c = document.createElement('canvas'); c.width = 64; c.height = 64; const x = c.getContext('2d'); x.fillStyle = '#c33'; x.fillRect(0, 0, 64, 64);
      const blob = await new Promise((res) => c.toBlob(res, 'image/jpeg'));
      const fd = new FormData();
      fd.append('categoria_id', '1'); fd.append('lat', '-22.48'); fd.append('lng', '-42.20');
      fd.append('descricao', 'Barranco cedendo atrás da escola'); fd.append('nome', 'Morador Teste'); fd.append('email', 'morador.teste@exemplo.com'); fd.append('telefone', '22999990000');
      fd.append('fotos[]', blob, 'a.jpg');
      return (await fetch('/api/?a=pub_aviso_criar', { method: 'POST', body: fd, headers: { 'X-CSRF': CA.csrf } })).json();
    });
    t('aviso criado com protocolo e código', av.ok && /^[A-Z]+-\d{4}-\d+$/.test(av.protocolo) && av.codigo && av.codigo.length === 6, JSON.stringify(av));
    const [aid, nomeCif, tok] = sql(`select id, nome, token from avisos where protocolo='${av.protocolo}'`)[0];
    t('contato do morador cifrado no banco', String(nomeCif).startsWith('v1:'));
    t('foto guardada com hash', val(`select length(sha256) from aviso_fotos where aviso_id=${aid}`) === '64');
    await pp.goto(B + 'protocolo/?t=' + tok);
    t('protocolo mostra o aviso e a foto', (await pp.content()).includes('Barranco cedendo') && (await pp.$$('.fotos img')).length === 1);
    const st = await pp.evaluate(async (p) => (await fetch('/api/?a=pub_protocolo&p=' + p)).status, av.protocolo);
    t('consulta por número exige o código', st === 404, st);

    // ---------- 2. Operador responde ----------
    console.log('Operador');
    await login('operador1@exemplo.com');
    await pg.goto(B + 'painel/caso.php?id=' + aid);
    await pg.fill('#resposta', 'Equipe a caminho. Afaste-se do barranco.');
    await Promise.all([pg.waitForNavigation(), pg.click('[data-acao=resposta]')]);
    t('resposta pública gravada', val(`select resposta_publica from avisos where id=${aid}`).startsWith('Equipe a caminho'));
    t('morador recebe e-mail da resposta', +val(`select count(*) from emails_saida where tipo='morador'`) >= 1, val(`select group_concat(tipo) from emails_saida`));
    await pg.selectOption('#agente', { label: val(`select nome from usuarios where email='agente1@exemplo.com'`) });
    await Promise.all([pg.waitForNavigation(), pg.click('[data-acao=atribuir]')]);
    t('caso atribuído ao agente', val(`select u.email from avisos a join usuarios u on u.id=a.agente_id where a.id=${aid}`) === 'agente1@exemplo.com');

    // ---------- 3. Agente vistoria, laudo selado e conferência pública ----------
    console.log('Agente e laudo');
    await login('agente1@exemplo.com');
    await pg.goto(B + 'campo/');
    t('caso aparece para o agente', (await pg.content()).includes('Barranco cedendo atrás da escola'));
    await pg.goto(B + 'campo/vistoria.php?id=' + aid);
    await pg.fill('#laudo', 'Trinca de 3 m no talude, solo encharcado.');
    await pg.selectOption('#decisao', 'interditado');
    await Promise.all([pg.waitForNavigation(), pg.click('#f-vist button[type=submit]')]);
    const [vnum, vcod] = sql(`select numero, codigo from vistorias where aviso_id=${aid}`)[0];
    t('laudo selado e impresso', /^LV-\d{4}-\d{5}$/.test(vnum) && (await pg.content()).includes(vcod));
    await pp.goto(B + 'verificar/?c=' + vcod);
    t('conferência pública do laudo', (await pp.content()).includes('Laudo autêntico'));
    t('status do caso virou interditado', val(`select status from avisos where id=${aid}`) === 'interditado');

    // ---------- 4. Coordenador: moderação, FIDE, crise, cadastros ----------
    console.log('Coordenador');
    await login('coordenador@exemplo.com');
    await pg.goto(B + 'painel/caso.php?id=' + aid);
    await pg.fill('#mod-motivo', 'Foto mostra rosto de vizinho');
    const foto = val(`select id from aviso_fotos where aviso_id=${aid} and origem='morador'`);
    await Promise.all([pg.waitForNavigation(), pg.click(`[data-moderar=foto][data-foto="${foto}"]`)]);
    await pp.goto(B + 'protocolo/?t=' + tok);
    t('foto moderada some do protocolo', (await pp.$$('.fotos img')).length === 0);

    await pg.goto(B + 'painel/relatorio_evento.php');
    await pg.selectOption('#f-cobrade', '1.2.1.0.0');
    await pg.evaluate(() => { document.getElementById('f-feridos').value = '2'; });
    await Promise.all([pg.waitForNavigation(), pg.click('details form button[type=submit]')]);
    t('FIDE salvo e impresso', (await pg.content()).includes('1.2.1.0.0 · Inundações'));

    await pg.goto(B + 'painel/crise.php');
    await api(pg, 'co_crise_toggle', { ativo: 1, nivel: 'laranja' });
    await api(pg, 'pn_crise_salvar', { nivel: 'laranja', titulo: 'Rio São João em elevação', texto: 'Evite as margens.', doar: '', voluntario: '' });
    const crise = JSON.parse(php('--crise-arquivo'));
    t('página leve de crise gerada', fs.existsSync(crise) && fs.readFileSync(crise, 'utf8').includes('Rio São João em elevação'));
    await pp.goto(B);
    t('site público em modo crise', (await pp.content()).includes('Rio São João em elevação'));
    await api(pg, 'co_crise_toggle', { ativo: 0 });

    await pg.goto(B + 'painel/cadastros.php?aba=bairros');
    await pg.setInputFiles('#i-arq', path.join(FIX, 'bairros.geojson'));
    await pg.fill('#i-fonte', 'Teste automático');
    await Promise.all([pg.waitForNavigation(), pg.click('form[enctype] button')]);
    t('importação mostra prévia sem gravar', (await pg.content()).includes('Vila Teste Nova') && val(`select count(*) from bairros where nome='Vila Teste Nova'`) === '0');
    await Promise.all([pg.waitForNavigation(), pg.click('form:has(input[name=tk]) button.btn-laranja')]);
    t('importação gravada', val(`select count(*) from bairros where nome='Vila Teste Nova'`) === '1');

    // ---------- 5. Alerta por e-mail (motor simulado) ----------
    console.log('Alerta');
    await pg.goto(B + 'painel/alertas.php');
    const env = await api(pg, 'pn_alerta_enviar', { nivel: 'amarelo', alcance: 'cidade', confirma_cidade: 1, tipo: 'chuva', assunto: 'Chuva forte nas próximas horas', corpo: 'Fique atento aos avisos da Defesa Civil.' });
    php('--cron');
    t('alerta enviado pela fila', env && env.id && +val(`select count(*) from alerta_envios where alerta_id=${env.id} and status in ('entregue','enviado','aberto')`) > 0, JSON.stringify(env));

    // ---------- 6. Páginas sem erro de JavaScript nem de CSP ----------
    console.log('Varredura de páginas');
    const pub = ['', 'aviso/', 'alertas/', 'guia/', 'privacidade.php', 'meus-dados.php', 'verificar/', 'protocolo/?t=' + tok];
    const a11y = [];
    const axe = async (page, u) => {
      // axe-core (WCAG 2.0/2.1 A e AA). Roda pelo canal de teste do navegador, sem furar a CSP da página.
      await page.evaluate(AXE);
      const r = await page.evaluate(() => window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] }, resultTypes: ['violations'] }));
      for (const v of r.violations) if (['serious', 'critical'].includes(v.impact)) a11y.push(`${u}: ${v.id} (${v.impact}, ${v.nodes.length}x) ${v.nodes[0].target.join(' ')}`);
    };
    for (const u of pub) { const r = await pp.goto(B + u); if (r.status() >= 400) errs.push(u + ' HTTP ' + r.status()); await pp.waitForTimeout(300); await axe(pp, u || '/'); }
    const priv = ['painel/', 'painel/caso.php?id=' + aid, 'painel/novo.php', 'painel/alertas.php', 'painel/crise.php', 'painel/sala.php', 'painel/relatorios.php', 'painel/recuperacao.php',
      'painel/prevencao.php', 'painel/vulneraveis.php', 'painel/boletim.php', 'painel/placas.php', 'painel/relatorio_evento.php', 'campo/', 'campo/laudo.php?id=' + aid,
      'painel/titular.php', 'painel/conta.php', 'painel/usuarios.php', 'painel/auditoria.php', 'painel/cadastros.php', 'painel/cadastros.php?aba=config', 'painel/envios.php'];
    for (const u of priv) { const r = await pg.goto(B + u); if (r.status() >= 400) errs.push(u + ' HTTP ' + r.status()); await pg.waitForTimeout(400); await axe(pg, u); }
    t('nenhum erro de JavaScript ou CSP', errs.length === 0, errs.slice(0, 8).join(' | '));
    t('acessibilidade (axe, WCAG 2.1 AA): nenhuma falha séria ou crítica', a11y.length === 0, '\n      ' + a11y.join('\n      '));
  } catch (e) {
    t('execução', false, e.stack || String(e));
  } finally {
    await b.close(); srv.kill();
  }
  console.log(`\n${ok.length} passaram, ${falha.length} falharam.`);
  process.exit(falha.length ? 1 : 0);
})();
