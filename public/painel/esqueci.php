<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$enviado = false; $erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!limite_uso('esqueci:' . ip_cliente(), 5, 3600) || !limite_uso('esqueci:' . $email, 3, 3600)) $erro = 'Muitos pedidos. Tente de novo mais tarde ou fale com a coordenação.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erro = 'Informe um e-mail válido.';
    else { senha_pedir_link($email); $enviado = true; }
}
cabecalho(['titulo' => 'Esqueci minha senha', 'area' => 'painel', 'sem_nav' => true]);
?>
<div class="wrap"><div class="login card">
  <h1>Esqueci minha senha</h1>
  <?php if ($enviado): ?>
    <p class="aviso-flash flash-ok" role="status">Se o e-mail estiver cadastrado, você vai receber um link para criar uma senha nova. O link vale por 30 minutos.</p>
    <p class="peq">Não chegou? Confira a caixa de spam ou peça à coordenação uma senha temporária.</p>
    <?php if (demo_ativo()): ?><p class="caixa-info peq">Demonstração: o e-mail aparece na <a href="<?= e(url('demo/caixa.php?email=' . urlencode((string) $_POST['email']))) ?>">caixa de entrada de demonstração</a>.</p><?php endif; ?>
  <?php else: ?>
    <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post"><?= csrf_campo() ?>
      <div class="campo"><label for="email">E-mail da sua conta</label><input id="email" name="email" type="email" required autocomplete="username"></div>
      <button class="btn btn-laranja btn-bloco" type="submit">Enviar link</button></form>
  <?php endif; ?>
  <p class="peq espaco"><a href="<?= e(url('painel/login.php')) ?>">← Voltar ao login</a></p>
</div></div>
<?php rodape();
