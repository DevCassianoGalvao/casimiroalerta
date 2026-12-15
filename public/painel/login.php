<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$erro = null;
$info = null;
$volta = $_GET['volta'] ?? $_POST['volta'] ?? ($_SESSION['volta'] ?? '');
if (!preg_match('#^/[^/\\\\]#', $volta) && $volta !== '/') $volta = '';
if (!empty($_SESSION['expirou'])) { $info = 'Sua sessão expirou por inatividade. Entre de novo.'; unset($_SESSION['expirou']); }
if (isset($_GET['cancelar'])) { unset($_SESSION['pre_uid'], $_SESSION['pre_t']); redirecionar(url('painel/login.php')); }

$destino = fn(array $u) => $volta ?: ($u['perfil'] === 'agente' ? url('campo/') : url('painel/'));

// Segunda etapa: código do app autenticador ou código de recuperação.
$pre = null;
if (!empty($_SESSION['pre_uid']) && time() - (int) ($_SESSION['pre_t'] ?? 0) < 300) $pre = q_row('SELECT * FROM usuarios WHERE id=? AND ativo=1', [$_SESSION['pre_uid']]);
elseif (!empty($_SESSION['pre_uid'])) { unset($_SESSION['pre_uid'], $_SESSION['pre_t']); $info = 'O tempo para digitar o código acabou. Entre de novo.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    if (!limite_uso('login:' . ip_cliente(), 20, 600)) $erro = 'Muitas tentativas. Aguarde alguns minutos.';
    elseif ($pre && isset($_POST['codigo'])) {
        $cod = trim((string) $_POST['codigo']);
        $passo = totp_verificar((string) decifrar($pre['totp_segredo']), $cod, $pre['totp_ultimo'] !== null ? (int) $pre['totp_ultimo'] : null);
        $porRecuperacao = !$passo && codigo_recuperacao_usar((int) $pre['id'], $cod);
        if ($passo || $porRecuperacao) {
            if ($passo) q('UPDATE usuarios SET totp_ultimo=? WHERE id=?', [$passo, $pre['id']]);
            sessao_abrir($pre);
            if ($porRecuperacao) { auditar('2fa_codigo_recuperacao', 'usuarios', (int) $pre['id'], 'entrou com código de recuperação'); flash('Você entrou com um código de recuperação. Cada código vale uma vez: gere novos em Minha conta se estiverem acabando.', 'aviso'); }
            redirecionar($destino($pre));
        }
        conta_registrar_falha($pre);
        $pre = q_row('SELECT * FROM usuarios WHERE id=?', [$pre['id']]);
        if (conta_bloqueada($pre)) { unset($_SESSION['pre_uid'], $_SESSION['pre_t']); $pre = null; $erro = 'Conta bloqueada por excesso de tentativas. Aguarde ' . (int) cfg('login_bloqueio_min', 15) . ' minutos ou fale com a coordenação.'; }
        else $erro = 'Código inválido. Confira o horário do celular e tente de novo.';
    } else {
        unset($_SESSION['pre_uid'], $_SESSION['pre_t']); $pre = null;
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $u = q_row('SELECT * FROM usuarios WHERE email=? AND ativo=1', [$email]);
        if ($u && conta_bloqueada($u)) {
            $erro = 'Conta bloqueada temporariamente por excesso de tentativas. Tente mais tarde ou fale com a coordenação.';
            auditar('login_conta_bloqueada', 'usuarios', (int) $u['id'], '', $u);
        } elseif ($u && password_verify((string) ($_POST['senha'] ?? ''), $u['senha_hash'])) {
            if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) q('UPDATE usuarios SET senha_hash=? WHERE id=?', [password_hash((string) $_POST['senha'], PASSWORD_DEFAULT), $u['id']]);
            if ($u['totp_ativo']) {
                session_regenerate_id(true);
                $_SESSION['pre_uid'] = (int) $u['id']; $_SESSION['pre_t'] = time(); $_SESSION['volta'] = $volta;
                redirecionar(url('painel/login.php'));
            }
            sessao_abrir($u);
            redirecionar($destino($u));
        } else {
            if ($u) conta_registrar_falha($u); else auditar('login_falhou', 'usuarios', null, 'e-mail não cadastrado');
            $erro = 'E-mail ou senha inválidos.';
        }
    }
}
if (usuario()) redirecionar(url(usuario()['perfil'] === 'agente' ? 'campo/' : 'painel/'));
cabecalho(['titulo' => 'Entrar no painel', 'area' => 'painel', 'sem_nav' => true, 'sem_emergencia' => false]);
$demo = demo_ativo() && cfg('demo_logins') && !$pre;
?>
<div class="wrap"><div class="login card">
  <div class="login-marca"><?= icone('escudo', 44) ?><div><strong><?= e(cfg('nome')) ?></strong><br><span class="peq"><?= e(cfg('orgao')) ?></span></div></div>
  <h1>Entrar no painel</h1>
  <p class="suave">Acesso da Defesa Civil de Casimiro de Abreu.</p>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?php if ($info): ?><div class="aviso-flash" role="status"><?= e($info) ?></div><?php endif; ?>
  <?php if ($pre): ?>
  <form method="post" autocomplete="off">
    <?= csrf_campo() ?>
    <p>Olá, <?= e($pre['nome']) ?>. Digite o código de 6 dígitos do aplicativo autenticador.</p>
    <div class="campo"><label for="codigo">Código</label><input id="codigo" type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="12" style="font-size:1.4rem;letter-spacing:.2em"></div>
    <p class="peq">Sem o celular? Use um dos códigos de recuperação (formato abcde-12345).</p>
    <button class="btn btn-laranja btn-bloco" type="submit">Confirmar</button>
    <p class="peq espaco"><a href="?cancelar=1">Cancelar e voltar</a></p>
  </form>
  <?php else: ?>
  <form method="post" autocomplete="on">
    <?= csrf_campo() ?><input type="hidden" name="volta" value="<?= e($volta) ?>">
    <div class="campo"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username"></div>
    <div class="campo"><label for="senha">Senha</label><input id="senha" name="senha" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-laranja btn-bloco" type="submit">Entrar</button>
    <p class="peq espaco"><a href="<?= e(url('painel/esqueci.php')) ?>">Esqueci minha senha</a></p>
  </form>
  <?php endif; ?>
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
