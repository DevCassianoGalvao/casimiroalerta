<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
header('Referrer-Policy: no-referrer');
$t = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$u = senha_token_valido($t);
$erro = null;
if ($u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $nova = (string) ($_POST['nova'] ?? '');
    if ($nova !== (string) ($_POST['nova2'] ?? '')) $erro = 'As senhas não conferem.';
    elseif ($p = senha_problema($nova, $u)) $erro = $p;
    else {
        $st = q('UPDATE senha_tokens SET usado_em=? WHERE id=? AND usado_em IS NULL', [agora(), $u['token_id']]);
        if ($st->rowCount() === 1) {
            senha_definir((int) $u['id'], $nova);
            sessoes_revogar((int) $u['id']);
            auditar('senha_redefinida_link', 'usuarios', (int) $u['id'], '', $u);
            flash('Senha criada. Entre com a senha nova.');
            redirecionar(url('painel/login.php'));
        }
        $u = null;
    }
}
cabecalho(['titulo' => 'Criar nova senha', 'area' => 'painel', 'sem_nav' => true]);
?>
<div class="wrap"><div class="login card">
  <h1>Criar nova senha</h1>
  <?php if (!$u): ?>
    <p class="aviso-flash flash-erro" role="alert">Este link é inválido, já foi usado ou passou de 30 minutos.</p>
    <p><a class="btn btn-claro" href="<?= e(url('painel/esqueci.php')) ?>">Pedir outro link</a></p>
  <?php else: ?>
    <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <p>Conta: <strong><?= e($u['email']) ?></strong></p>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="t" value="<?= e($t) ?>">
      <input type="email" name="email" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
      <div class="campo"><label for="nova">Nova senha</label><input id="nova" name="nova" type="password" required minlength="12" autocomplete="new-password"></div>
      <div class="campo"><label for="nova2">Repita a nova senha</label><input id="nova2" name="nova2" type="password" required minlength="12" autocomplete="new-password"></div>
      <p class="peq">Mínimo de 12 caracteres. Não use seu nome, e-mail ou matrícula.</p>
      <button class="btn btn-laranja btn-bloco" type="submit">Salvar senha</button></form>
  <?php endif; ?>
</div></div>
<?php rodape();
