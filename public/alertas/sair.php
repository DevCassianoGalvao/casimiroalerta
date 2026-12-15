<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$i = null;
$e = (string) ($_GET['e'] ?? $_POST['e'] ?? ''); $t = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
if ($e !== '') $i = q_row('SELECT i.* FROM alerta_envios ae JOIN inscritos i ON i.id=ae.inscrito_id WHERE ae.token=?', [$e]);
elseif ($t !== '') $i = q_row('SELECT * FROM inscritos WHERE token=?', [$t]);
$feito = false;
// Só descadastra com POST: leitores de e-mail que abrem links sozinhos não cancelam o cadastro por engano.
if ($i && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['List-Unsubscribe']) || csrf_ok()) { inscrito_descadastrar($i); $feito = true; }
}
cabecalho(['titulo' => 'Cancelar cadastro', 'nav' => 'alertas/']);
?>
<div class="wrap estreito"><div class="card">
<?php if (!$i && !$feito): ?>
  <h1>Link inválido</h1><p>Este link de descadastro não é válido ou o cadastro já foi cancelado.</p>
<?php elseif ($feito): ?>
  <h1>Cadastro cancelado</h1>
  <p>Você não receberá mais alertas por e-mail da Defesa Civil. Seu e-mail foi apagado do cadastro. Em emergência, continue contando com o 199, o 193 e o SMS <?= e(cfg('telefones.sms_idap')) ?>.</p>
<?php else: ?>
  <h1>Cancelar o cadastro?</h1>
  <p>O e-mail <strong><?= e($i['email']) ?></strong> deixa de receber os alertas da Defesa Civil e é apagado do cadastro.</p>
  <form method="post"><?= csrf_campo() ?><input type="hidden" name="e" value="<?= e($e) ?>"><input type="hidden" name="t" value="<?= e($t) ?>">
    <button class="btn btn-laranja" type="submit">Sim, cancelar</button></form>
<?php endif; ?>
<p class="espaco"><a class="btn btn-claro" href="<?= e(url('')) ?>">Voltar ao início</a></p></div></div>
<?php rodape();
