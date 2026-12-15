<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador']);
const STATUS_TITULAR = ['aberto' => 'Aberto', 'andamento' => 'Em andamento', 'respondido' => 'Respondido', 'indeferido' => 'Indeferido'];
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    csrf_exigir();
    $st = (string) ($_POST['status'] ?? '');
    if (isset(STATUS_TITULAR[$st])) {
        $resp = trim((string) ($_POST['resposta'] ?? ''));
        $fim = in_array($st, ['respondido', 'indeferido'], true);
        q('UPDATE pedidos_titular SET status=?, resposta=?, responsavel_id=?, respondido_em=? WHERE id=?', [$st, $resp !== '' ? cifrar($resp) : null, $u['id'], $fim ? agora() : null, $id]);
        auditar('titular_' . $st, 'pedidos_titular', $id);
        $p = decifrar_linha(q_row('SELECT * FROM pedidos_titular WHERE id=?', [$id]), 'pedidos_titular');
        if ($fim && $resp !== '' && !empty($_POST['enviar']) && filter_var($p['contato'], FILTER_VALIDATE_EMAIL)) {
            email_enviar($p['contato'], 'Resposta ao seu pedido ' . $p['protocolo'], email_simples('Resposta ao pedido ' . $p['protocolo'], '<p>Olá, ' . e($p['nome']) . '.</p><p>' . nl2br(e($resp)) . '</p><p style="font-size:13px;color:#444">Encarregado de dados · ' . e(cfg('controlador')) . '</p>'), 'titular');
            flash('Situação salva e resposta enviada por e-mail.');
        } else flash('Situação salva.');
    }
    redirecionar(url('painel/titular.php?id=' . $id));
}
$sel = $id ? decifrar_linha(q_row('SELECT * FROM pedidos_titular WHERE id=?', [$id]), 'pedidos_titular') : null;
if ($sel) { $sel['resposta'] = decifrar($sel['resposta']); log_acesso($u, 'pedidos_titular', $id, 'abriu o pedido ' . $sel['protocolo']); }
$lista = q_all("SELECT id,protocolo,tipo,status,criado_em,prazo_em,respondido_em FROM pedidos_titular ORDER BY status IN ('respondido','indeferido'), prazo_em LIMIT 300");
cabecalho(['titulo' => 'Pedidos de titulares (LGPD)', 'area' => 'painel', 'nav' => 'painel/titular.php']);
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('shield', 26) ?> Pedidos de titulares (LGPD)</h1><p class="peq">Pedidos feitos pelo site com base no art. 18 da LGPD. Prazo de resposta: 15 dias. Encaminhe ao encarregado (<?= e((string) cfg('encarregado.nome')) ?>) e registre aqui a resposta.</p></div></div>
  <div class="grade g2">
    <section class="card"><h2>Pedidos</h2>
      <?php if (!$lista): ?><p class="peq">Nenhum pedido.</p><?php else: ?>
      <div class="rolagem"><table class="tab"><tr><th>Protocolo</th><th>Tipo</th><th>Situação</th><th>Prazo</th></tr>
      <?php foreach ($lista as $p): $atras = !$p['respondido_em'] && strtotime($p['prazo_em']) < time(); ?>
        <tr><td><a href="?id=<?= (int) $p['id'] ?>"><?= e($p['protocolo']) ?></a><br><span class="peq"><?= e(data_br($p['criado_em'])) ?></span></td><td><?= e($p['tipo']) ?></td><td><?= e(STATUS_TITULAR[$p['status']] ?? $p['status']) ?></td>
          <td<?= $atras ? ' class="espera-alta"' : '' ?>><?= e(data_br($p['prazo_em'])) ?><?= $atras ? ' (atrasado)' : '' ?></td></tr>
      <?php endforeach; ?></table></div><?php endif; ?>
    </section>
    <?php if ($sel): ?>
    <section class="card"><h2><?= e($sel['protocolo']) ?></h2>
      <p><strong>Tipo:</strong> <?= e($sel['tipo']) ?><br><strong>Nome:</strong> <?= e($sel['nome']) ?><br><strong>Contato:</strong> <?= e($sel['contato']) ?><br><strong>Recebido:</strong> <?= e(data_br($sel['criado_em'])) ?> · <strong>Prazo:</strong> <?= e(data_br($sel['prazo_em'])) ?></p>
      <p class="caixa-info"><?= nl2br(e($sel['descricao'])) ?></p>
      <p class="peq">Antes de entregar ou apagar dados, confirme a identidade da pessoa. Pedidos de exclusão de dados de política pública (avisos, famílias) podem ser negados com justificativa (LGPD art. 16).</p>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $sel['id'] ?>">
        <div class="campo"><label for="st">Situação</label><select id="st" name="status"><?php foreach (STATUS_TITULAR as $k => $v): ?><option value="<?= e($k) ?>"<?= $sel['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="resp">Resposta</label><textarea id="resp" name="resposta" rows="5"><?= e((string) $sel['resposta']) ?></textarea></div>
        <?php if (filter_var($sel['contato'], FILTER_VALIDATE_EMAIL)): ?><label class="check"><input type="checkbox" name="enviar" value="1"> Enviar a resposta por e-mail ao titular (ao marcar Respondido ou Indeferido)</label><?php endif; ?>
        <button class="btn btn-laranja btn-peq espaco" type="submit">Salvar</button></form>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php rodape();
