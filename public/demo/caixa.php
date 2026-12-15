<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_demo();
sessao();
$email = strtolower(trim((string) ($_GET['email'] ?? '')));
$msgs = []; $insc = null;
if ($email !== '') {
    $insc = q_row('SELECT * FROM inscritos WHERE email=?', [$email]);
    $envios = q_all('SELECT e.id,e.token,e.status,e.aberto,e.criado_em,a.assunto,a.nivel,a.id AS alerta_id FROM alerta_envios e JOIN alertas a ON a.id=e.alerta_id WHERE e.email=? AND e.status<>"erro" ORDER BY e.criado_em DESC LIMIT 40', [$email]);
    foreach ($envios as $v) $msgs[] = ['tipo' => 'alerta', 'k' => 'a' . $v['id'], 'assunto' => $v['assunto'], 'quando' => $v['criado_em'], 'aberto' => (bool) $v['aberto'], 'nivel' => $v['nivel'], 'v' => $v];
    foreach (q_all('SELECT id,assunto,criado_em FROM emails_saida WHERE para=? ORDER BY id DESC LIMIT 30', [$email]) as $t) $msgs[] = ['tipo' => 'tx', 'k' => 't' . $t['id'], 'assunto' => $t['assunto'], 'quando' => $t['criado_em'], 'aberto' => true, 'nivel' => null, 'id' => (int) $t['id']];
    usort($msgs, fn($x, $y) => strcmp((string) $y['quando'], (string) $x['quando']));
    if ($insc && !$insc['confirmado'] && !q_val("SELECT id FROM emails_saida WHERE para=? AND tipo='confirmacao'", [$email])) array_unshift($msgs, ['tipo' => 'conf', 'k' => 'conf', 'assunto' => 'Confirme o seu cadastro nos alertas', 'quando' => $insc['criado_em'], 'aberto' => false, 'nivel' => null]);
}
$sel = $_GET['m'] ?? ($msgs[0]['k'] ?? null);
$html = null;
foreach ($msgs as $m) if ($m['k'] === $sel) {
    if ($m['tipo'] === 'tx') { $html = (string) q_val('SELECT html FROM emails_saida WHERE id=?', [$m['id']]); }
    elseif ($m['tipo'] === 'conf') { $nomes = array_column(q_all('SELECT b.nome FROM inscrito_bairros ib JOIN bairros b ON b.id=ib.bairro_id WHERE ib.inscrito_id=?', [$insc['id']]), 'nome'); $html = render_email_confirmacao($insc, $nomes); }
    else {
        $v = $m['v']; $al = q_row('SELECT * FROM alertas WHERE id=?', [$v['alerta_id']]);
        $ponto = $al['ponto_apoio_id'] ? q_row('SELECT * FROM pontos_apoio WHERE id=?', [$al['ponto_apoio_id']]) : null;
        $html = render_email_alerta($al, alerta_bairros_nomes((int) $al['id']), $ponto, $v['token']);
        q('UPDATE alerta_envios SET aberto=1 WHERE id=?', [$v['id']]);
    }
}
cabecalho(['titulo' => 'Caixa de entrada de demonstração', 'area' => 'simples']);
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('mail', 26) ?> Caixa de entrada (demonstração)</h1><p class="peq">Aqui aparecem os e-mails que o sistema <strong>simula</strong> enviar. Nada sai de verdade.</p></div></div>
  <form method="get" class="linha-btn" style="margin-bottom:12px"><label for="email" class="so-leitor">E-mail</label><input id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="seu@exemplo.com" style="max-width:340px"><button class="btn btn-peq" type="submit">Abrir caixa</button>
    <a class="btn btn-claro btn-peq" href="?email=morador.demo%40exemplo.com">Usar morador.demo@exemplo.com</a></form>
  <?php if ($email === ''): ?><p class="caixa-info">Informe o e-mail usado no cadastro para ver as mensagens.</p>
  <?php elseif (!$msgs): ?><p class="caixa-aviso">Nenhuma mensagem para <?= e($email) ?>. Cadastre-se nos alertas ou aguarde o próximo envio.</p>
  <?php else: ?>
  <div class="painel-grade" style="grid-template-columns:minmax(0,1fr) minmax(0,1.6fr)">
    <div class="fila"><?php foreach ($msgs as $m): ?>
      <a class="fila-item <?= $m['k'] === $sel ? 'novo-agora' : '' ?>" href="?email=<?= urlencode($email) ?>&m=<?= e($m['k']) ?>"><div class="fila-topo"><?= $m['nivel'] ? emblema_nivel($m['nivel']) : '<span class="etiqueta">Cadastro</span>' ?></div><div class="fila-t" style="font-weight:<?= $m['aberto'] ? 400 : 700 ?>"><?= e($m['assunto']) ?></div><div class="fila-meta"><?= e(data_br($m['quando'])) ?></div></a>
    <?php endforeach; ?></div>
    <div class="celular" style="max-width:none;border-radius:16px"><iframe title="E-mail" style="height:640px" srcdoc="<?= e($html ?? '') ?>"></iframe></div>
  </div>
  <?php endif; ?>
</div>
<?php rodape(['sem_emergencia' => false]);
