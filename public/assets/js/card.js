/* E3: card do alerta para redes sociais, desenhado no navegador (1080×1080). */
(function () {
  const cores = { informativo: ['#1D4E89', '#FFFFFF'], amarelo: ['#FFC83D', '#3B2C00'], laranja: ['#F28C28', '#0B2A4A'], vermelho: ['#B3261E', '#FFFFFF'] };
  function quebrar(ctx, texto, larg) {
    const linhas = []; let atual = '';
    String(texto).split(/\s+/).forEach((p) => { const t = atual ? atual + ' ' + p : p; if (ctx.measureText(t).width > larg && atual) { linhas.push(atual); atual = p; } else atual = t; });
    if (atual) linhas.push(atual); return linhas;
  }
  /** dados: {nivel, bairros, assunto, orientacao, ponto} */
  CA.cardAlerta = function (canvas, dados) {
    const ctx = canvas.getContext('2d'); const W = canvas.width, H = canvas.height; const [bg, fg] = cores[dados.nivel] || cores.informativo;
    ctx.fillStyle = '#0B2A4A'; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = bg; ctx.fillRect(0, 0, W, 330);
    ctx.fillStyle = fg; ctx.font = '700 44px \"Barlow Semi Condensed\", Arial'; ctx.fillText('DEFESA CIVIL · CASIMIRO DE ABREU', 60, 90);
    ctx.font = '700 120px \"Barlow Semi Condensed\", Arial'; ctx.fillText((CA.nivelRot[dados.nivel] || 'ALERTA').toUpperCase(), 60, 220);
    ctx.font = '600 44px \"Atkinson Hyperlegible Next\", Arial'; ctx.fillText(String(dados.bairros || '').slice(0, 58), 60, 290);
    ctx.fillStyle = '#FFFFFF'; ctx.font = '700 58px \"Barlow Semi Condensed\", Arial';
    let y = 440; quebrar(ctx, dados.assunto || '', W - 120).slice(0, 4).forEach((l) => { ctx.fillText(l, 60, y); y += 72; });
    ctx.font = '400 44px \"Atkinson Hyperlegible Next\", Arial'; ctx.fillStyle = '#DCE6F2'; y += 20;
    quebrar(ctx, dados.orientacao || '', W - 120).slice(0, 5).forEach((l) => { ctx.fillText(l, 60, y); y += 58; });
    if (dados.ponto) { ctx.fillStyle = '#7BD39A'; ctx.font = '700 40px \"Barlow Semi Condensed\", Arial'; quebrar(ctx, 'Ponto de apoio: ' + dados.ponto, W - 120).slice(0, 2).forEach((l, i) => { ctx.fillText(l, 60, 860 + i * 50); }); }
    ctx.fillStyle = '#B3261E'; ctx.fillRect(0, H - 150, W, 150);
    ctx.fillStyle = '#fff'; ctx.font = '700 56px \"Barlow Semi Condensed\", Arial'; ctx.fillText('EMERGÊNCIA: 199 · 193', 60, H - 80);
    ctx.font = '500 34px \"Atkinson Hyperlegible Next\", Arial'; ctx.fillText('Alerta oficial por SMS: ' + (CA.tel ? CA.tel.sms_idap : '40199') + ' (IDAP) · ' + (CA.nome || ''), 60, H - 30);
    ctx.fillStyle = 'rgba(255,255,255,.7)'; ctx.font = '500 26px \"Atkinson Hyperlegible Next\", Arial'; ctx.fillText('Card de demonstração', W - 330, 380);
  };
  CA.baixarCanvas = function (canvas, nome) {
    canvas.toBlob((b) => { const a = document.createElement('a'); a.href = URL.createObjectURL(b); a.download = nome; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 2000); }, 'image/png');
  };
})();
