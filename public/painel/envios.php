<?php
/** Envios (coordenador): situação do e-mail e do aviso ao plantão, filas, erros e testes. */
require __DIR__ . '/../../app/bootstrap.php';
$eu = exigir_login(['coordenador']);
$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = (string) ($_POST['acao'] ?? '');
    try {
        if ($acao === 'teste_email') {
            email_enviar($eu['email'], 'Teste de envio · ' . cfg('nome'), email_simples('Teste de envio', '<p>Se você recebeu esta mensagem, o envio de e-mail do sistema está funcionando.</p><p style="font-size:13px;color:#555">Motor: ' . e(email_motor()) . ' · ' . e(data_br(agora())) . '</p>'), 'teste');
            $r = email_motor() === 'brevo' ? fila_emails_processar(5) : 'simulado (veja na caixa de demonstração)';
            auditar('envios_teste_email', 'emails_saida', null, $r);
            flash('E-mail de teste para ' . $eu['email'] . ': ' . $r . '.');
        } elseif ($acao === 'teste_telegram') {
            if (!telegram_ativo()) throw new InvalidArgumentException('Telegram desligado ou sem bot_token/chat_id no config.');
            $r = telegram_enviar('Teste do ' . cfg('nome') . ': o aviso ao plantão pelo Telegram está funcionando. (' . data_br(agora()) . ')');
            auditar('envios_teste_telegram', 'plantao_avisos', null, $r['ok'] ? 'ok' : (string) $r['erro']);
            if (!$r['ok']) throw new InvalidArgumentException('O Telegram recusou: ' . $r['erro']);
            flash('Mensagem de teste enviada ao grupo do plantão.');
        } elseif ($acao === 'processar') {
            $r = rotinas_executar(false);
            auditar('envios_processar', 'rotinas', null, json_encode($r, JSON_UNESCAPED_UNICODE));
            flash('Filas processadas: ' . ($r ? implode(' · ', array_map(fn($k, $v) => "$k: $v", array_keys($r), $r)) : 'nada vencido') . '.');
        } elseif ($acao === 'repetir') {
            $n = q("UPDATE emails_saida SET status='pendente', tentativas=0, proxima_em=NULL WHERE status='erro' AND criado_em > ?", [date('Y-m-d H:i:s', time() - 86400)])->rowCount();
            $n += q("UPDATE plantao_avisos SET status='fila', tentativas=0 WHERE status='erro' AND criado_em > ?", [date('Y-m-d H:i:s', time() - 86400)])->rowCount();
            auditar('envios_repetir', 'emails_saida', null, (string) $n);
            flash("$n envio(s) com erro nas últimas 24 h voltaram para a fila.");
        }
        redirecionar(url('painel/envios.php'));
    } catch (InvalidArgumentException $e) { $erro = $e->getMessage(); }
}
$motor = email_motor();
$falta = email_pronto_para_enviar();
$cnt = fn(string $sql, array $p = []) => array_column(q_all($sql, $p), 'n', 'status');
$desde = date('Y-m-d H:i:s', time() - 7 * 86400);
$tx = $cnt('SELECT status, COUNT(*) n FROM emails_saida WHERE criado_em > ? GROUP BY status', [$desde]);
$al = $cnt('SELECT status, COUNT(*) n FROM alerta_envios WHERE criado_em > ? GROUP BY status', [$desde]);
$pl = $cnt('SELECT status, COUNT(*) n FROM plantao_avisos WHERE criado_em > ? GROUP BY status', [$desde]);
$rot = q_all('SELECT * FROM rotinas ORDER BY nome');
$ultCron = q_val('SELECT MAX(ultima_em) FROM rotinas');
$erros = q_all("(SELECT 'E-mail' canal, tipo, erro, criado_em FROM emails_saida WHERE status='erro' AND criado_em > ? ORDER BY id DESC LIMIT 15)
    UNION ALL (SELECT 'Alerta', CONCAT('alerta ', alerta_id), erro, criado_em FROM alerta_envios WHERE status='erro' AND erro IS NOT NULL AND criado_em > ? ORDER BY id DESC LIMIT 15)
    UNION ALL (SELECT 'Plantão', canal, erro, criado_em FROM plantao_avisos WHERE status='erro' AND criado_em > ? ORDER BY id DESC LIMIT 15) ORDER BY criado_em DESC LIMIT 25", [$desde, $desde, $desde]);
$eventos = q_all('SELECT evento, COUNT(*) n FROM webhook_eventos WHERE criado_em > ? GROUP BY evento ORDER BY n DESC', [$desde]);
$rotulos = ['simulado' => 'Simulado', 'pendente' => 'Na fila', 'fila' => 'Na fila', 'enviando' => 'Enviando', 'enviado' => 'Aceito pelo provedor', 'entregue' => 'Entregue', 'erro' => 'Erro'];
$tabela = function (array $c) use ($rotulos) {
    if (!$c) return '<p class="peq">Nada nos últimos 7 dias.</p>';
    $h = '<table class="tab"><tr><th>Situação</th><th>Qtd.</th></tr>';
    foreach ($c as $s => $n) $h .= '<tr><td>' . e($rotulos[$s] ?? $s) . '</td><td>' . (int) $n . '</td></tr>';
    return $h . '</table>';
};
$botao = fn(string $acao, string $rot, string $cls = 'btn-claro') => '<form method="post">' . csrf_campo() . '<input type="hidden" name="acao" value="' . e($acao) . '"><button class="btn ' . $cls . ' btn-peq" type="submit">' . e($rot) . '</button></form>';
cabecalho(['titulo' => 'Envios', 'area' => 'painel', 'nav' => 'painel/envios.php']);
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('send', 26) ?> Envios</h1><p class="peq">E-mail (alertas, confirmações, avisos ao morador) e aviso ao plantão. Números dos últimos 7 dias.</p></div>
    <div class="linha-btn"><?= $botao('teste_email', 'Enviar e-mail de teste para mim', 'btn-laranja') ?><?= $botao('teste_telegram', 'Testar Telegram') ?><?= $botao('processar', 'Processar filas agora') ?></div></div>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

  <div class="grade g3">
    <section class="card"><h2>E-mail</h2>
      <p>Motor: <strong><?= $motor === 'brevo' ? 'Brevo (envio real)' : 'Simulado (nada sai)' ?></strong></p>
      <?php if ($falta): ?><p class="caixa-aviso"><?= e($falta) ?></p><?php endif; ?>
      <?php if ($motor === 'simulado' && em_producao()): ?><p class="caixa-aviso">Produção com e-mail simulado: nenhum alerta chega aos moradores.</p><?php endif; ?>
      <p class="peq">Remetente: <?= e(email_remetente()['email'] ?: '—') ?><br>Webhook: <?= (string) cfg('brevo.webhook_token', '') !== '' ? 'configurado' : 'sem token (entregas e aberturas não voltam)' ?></p></section>
    <section class="card"><h2>Plantão</h2>
      <p>Telegram: <strong><?= telegram_ativo() ? 'ligado' : 'desligado' ?></strong><br>E-mails do plantão: <strong><?= count(array_filter((array) cfg('plantao.emails', []))) ?></strong></p>
      <p class="peq">Avisa caso novo de prioridade alta e caso alto sem resposta há mais de <?= (int) cfg('escalonamento_min', 10) ?> min. A mensagem não leva dados do morador.</p></section>
    <section class="card"><h2>Cron</h2>
      <p>Última execução: <strong><?= $ultCron ? e(data_br($ultCron)) . ' (' . e(tempo_rel($ultCron)) . ')' : 'nunca' ?></strong></p>
      <?php if (!$ultCron || strtotime((string) $ultCron) < time() - 600): ?><p class="caixa-aviso">O cron não roda há mais de 10 minutos. Sem ele, e-mails e avisos ao plantão ficam parados. Veja o README (cron a cada minuto).</p><?php endif; ?>
      <p class="peq"><code>* * * * * php <?= e(APP_ROOT) ?>/tools/cron.php</code></p></section>
  </div>

  <div class="grade g3 espaco">
    <section class="card"><h2>E-mails do sistema</h2><?= $tabela($tx) ?></section>
    <section class="card"><h2>E-mails de alerta</h2><?= $tabela($al) ?></section>
    <section class="card"><h2>Avisos ao plantão</h2><?= $tabela($pl) ?></section>
  </div>

  <div class="grade g2 espaco">
    <section class="card"><h2>Erros recentes</h2>
      <?php if (!$erros): ?><p class="peq">Nenhum erro nos últimos 7 dias.</p><?php else: ?>
      <div class="rolagem"><table class="tab"><tr><th>Quando</th><th>Canal</th><th>Erro</th></tr>
      <?php foreach ($erros as $x): ?><tr><td class="peq"><?= e(data_br($x['criado_em'])) ?></td><td><?= e($x['canal']) ?> <span class="peq"><?= e((string) $x['tipo']) ?></span></td><td class="peq"><?= e((string) $x['erro']) ?></td></tr><?php endforeach; ?></table></div>
      <div class="linha-btn espaco"><?= $botao('repetir', 'Tentar de novo os erros das últimas 24 h') ?></div><?php endif; ?></section>
    <section class="card"><h2>Rotinas e retorno do provedor</h2>
      <div class="rolagem"><table class="tab"><tr><th>Rotina</th><th>Última</th><th>Resultado</th></tr>
      <?php foreach ($rot as $r): ?><tr><td><?= e($r['nome']) ?></td><td class="peq"><?= e(tempo_rel($r['ultima_em'])) ?></td><td class="peq"><?= e((string) $r['resultado']) ?></td></tr><?php endforeach; ?></table></div>
      <?php if ($eventos): ?><p class="peq espaco">Eventos do Brevo: <?= e(implode(' · ', array_map(fn($x) => $x['evento'] . ' ' . $x['n'], $eventos))) ?></p><?php endif; ?></section>
  </div>
</div>
<?php rodape();
