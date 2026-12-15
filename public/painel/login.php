<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$erro = null;
$volta = $_GET['volta'] ?? $_POST['volta'] ?? '';
if (!preg_match('#^/[^/\\\\]#', $volta) && $volta !== '/') $volta = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!limite_uso('login:' . ip_cliente(), 20, 600)) $erro = 'Muitas tentativas. Aguarde alguns minutos.';
    else {
        $u = q_row('SELECT * FROM usuarios WHERE email=? AND ativo=1', [$email]);
        if ($u && password_verify($_POST['senha'] ?? '', $u['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            q('UPDATE usuarios SET ultimo_acesso=? WHERE id=?', [agora(), $u['id']]);
            redirecionar($volta ?: ($u['perfil'] === 'agente' ? url('campo/') : url('painel/')));
        }
        $erro = 'E-mail ou senha inválidos.';
    }
}
if (usuario()) redirecionar(url(usuario()['perfil'] === 'agente' ? 'campo/' : 'painel/'));
cabecalho(['titulo' => 'Entrar no painel', 'area' => 'painel', 'sem_nav' => true, 'sem_emergencia' => false]);
$demo = demo_ativo() && cfg('demo_logins');
?>
<div class="wrap"><div class="login card">
  <div class="login-marca"><?= icone('escudo', 44) ?><div><strong><?= e(cfg('nome')) ?></strong><br><span class="peq"><?= e(cfg('orgao')) ?></span></div></div>
  <h1>Entrar no painel</h1>
  <p class="suave">Acesso da Defesa Civil de Casimiro de Abreu.</p>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_campo() ?><input type="hidden" name="volta" value="<?= e($volta) ?>">
    <div class="campo"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username"></div>
    <div class="campo"><label for="senha">Senha</label><input id="senha" name="senha" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-laranja btn-bloco" type="submit">Entrar</button>
  </form>
  <?php if ($demo): $us = q_all('SELECT email,nome,perfil FROM usuarios WHERE ativo=1 ORDER BY id'); ?>
  <hr style="margin:20px 0;border:0;border-top:1px solid var(--borda)">
  <h2 style="font-size:1.05rem">Demonstração: entrar como…</h2>
  <p class="peq">Cada perfil vê telas diferentes. A senha de todos é <strong><?= e(cfg('demo_senha')) ?></strong>.</p>
  <div class="demo-logins">
    <?php foreach ($us as $x): ?>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="volta" value="<?= e($volta) ?>"><input type="hidden" name="email" value="<?= e($x['email']) ?>"><input type="hidden" name="senha" value="<?= e(cfg('demo_senha')) ?>">
        <button class="btn btn-claro btn-bloco" type="submit"><?= icone('user', 18) ?> <span><?= e($x['nome']) ?> <small class="suave">· <?= e(PERFIL_ROTULO[$x['perfil']]) ?></small></span></button></form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div></div>
<?php rodape();
