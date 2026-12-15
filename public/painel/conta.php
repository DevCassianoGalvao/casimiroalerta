<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login([], false, true);
$full = q_row('SELECT * FROM usuarios WHERE id=?', [$u['id']]);
$obrig = $_GET['obrigatorio'] ?? '';
$erro = null;
$sidAtual = sessao_id_atual();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = $_POST['acao'] ?? '';
    $senhaOk = fn() => password_verify((string) ($_POST['senha_atual'] ?? ''), $full['senha_hash']);
    if (!limite_uso('conta:' . $u['id'], 30, 600)) $erro = 'Muitas tentativas. Aguarde alguns minutos.';
    elseif ($acao === 'senha') {
        $nova = (string) ($_POST['nova'] ?? '');
        if (!$senhaOk()) $erro = 'A senha atual não confere.';
        elseif ($nova !== (string) ($_POST['nova2'] ?? '')) $erro = 'As senhas novas não conferem.';
        elseif (password_verify($nova, $full['senha_hash'])) $erro = 'A nova senha precisa ser diferente da atual.';
        elseif ($p = senha_problema($nova, $full)) $erro = $p;
        else {
            senha_definir((int) $u['id'], $nova);
            $n = sessoes_revogar((int) $u['id'], $sidAtual);
            auditar('senha_trocada', 'usuarios', (int) $u['id'], $n ? "$n outra(s) sessão(ões) encerrada(s)" : '');
            flash('Senha trocada.' . ($n ? ' As outras sessões abertas foram encerradas.' : ''));
            redirecionar(url('painel/conta.php'));
        }
    } elseif ($acao === '2fa_ativar') {
        $seg = (string) ($_SESSION['totp_novo'] ?? '');
        $passo = $seg !== '' ? totp_verificar($seg, (string) ($_POST['codigo'] ?? '')) : null;
        if (!$passo) $erro = 'Código inválido. Confira se o horário do celular está automático e tente de novo.';
        else {
            q('UPDATE usuarios SET totp_segredo=?, totp_ativo=1, totp_ultimo=? WHERE id=?', [cifrar($seg), $passo, $u['id']]);
            unset($_SESSION['totp_novo']);
            $_SESSION['codigos_mostrar'] = codigos_recuperacao_gerar((int) $u['id']);
            auditar('2fa_ativado', 'usuarios', (int) $u['id']);
            flash('Verificação em duas etapas ativada.');
            redirecionar(url('painel/conta.php'));
        }
    } elseif ($acao === 'codigos') {
        if (!$senhaOk()) $erro = 'A senha atual não confere.';
        else { $_SESSION['codigos_mostrar'] = codigos_recuperacao_gerar((int) $u['id']); auditar('2fa_codigos_novos', 'usuarios', (int) $u['id']); redirecionar(url('painel/conta.php')); }
    } elseif ($acao === '2fa_desativar') {
        if (exige_2fa($u)) $erro = 'Seu perfil exige a verificação em duas etapas.';
        elseif (!$senhaOk()) $erro = 'A senha atual não confere.';
        else {
            q('UPDATE usuarios SET totp_segredo=NULL, totp_ativo=0, totp_ultimo=NULL WHERE id=?', [$u['id']]);
            q('DELETE FROM codigos_recuperacao WHERE usuario_id=?', [$u['id']]);
            auditar('2fa_desativado', 'usuarios', (int) $u['id']);
            flash('Verificação em duas etapas desativada.');
            redirecionar(url('painel/conta.php'));
        }
    } elseif ($acao === 'sessao_encerrar') {
        $id = (string) ($_POST['sessao'] ?? '');
        if ($id === $sidAtual) $erro = 'Para encerrar esta sessão, use "Sair".';
        else { q('UPDATE sessoes SET revogada_em=? WHERE id=? AND usuario_id=? AND revogada_em IS NULL', [agora(), $id, $u['id']]); auditar('sessao_encerrada', 'usuarios', (int) $u['id']); flash('Sessão encerrada.'); redirecionar(url('painel/conta.php')); }
    } elseif ($acao === 'sessoes_outras') {
        $n = sessoes_revogar((int) $u['id'], $sidAtual); auditar('sessoes_encerradas', 'usuarios', (int) $u['id'], "$n"); flash("$n sessão(ões) encerrada(s)."); redirecionar(url('painel/conta.php'));
    }
    $full = q_row('SELECT * FROM usuarios WHERE id=?', [$u['id']]);
}

$pendSenha = (bool) $full['troca_senha'];
$pend2fa = !$full['totp_ativo'] && exige_2fa($full);
if (!$pendSenha && !$pend2fa && $obrig) redirecionar(url('painel/conta.php'));
if (!$full['totp_ativo'] && empty($_SESSION['totp_novo'])) $_SESSION['totp_novo'] = totp_novo_segredo();
$codigos = $_SESSION['codigos_mostrar'] ?? null; unset($_SESSION['codigos_mostrar']);
$restantes = (int) q_val('SELECT COUNT(*) FROM codigos_recuperacao WHERE usuario_id=? AND usado_em IS NULL', [$u['id']]);
$sessoes = q_all('SELECT * FROM sessoes WHERE usuario_id=? AND revogada_em IS NULL AND visto_em > ? ORDER BY visto_em DESC', [$u['id'], date('Y-m-d H:i:s', time() - 60 * sessao_limite_min($u['perfil']))]);
cabecalho(['titulo' => 'Minha conta', 'area' => 'painel', 'nav' => 'painel/conta.php', 'qr' => true, 'js' => ['conta.js'], 'sem_nav' => $pendSenha || $pend2fa]);
$campoSenhaAtual = '<div class="campo"><label for="sa-%s">Senha atual</label><input id="sa-%s" name="senha_atual" type="password" required autocomplete="current-password"></div>';
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('user', 26) ?> Minha conta</h1><p class="peq"><?= e($full['nome']) ?> · <?= e($full['email']) ?> · <?= e(PERFIL_ROTULO[$full['perfil']] ?? $full['perfil']) ?></p></div>
    <?php if ($pendSenha || $pend2fa): ?><a class="btn btn-claro btn-peq" href="<?= e(url('painel/sair.php')) ?>">Sair</a><?php endif; ?></div>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?php if ($pendSenha): ?><p class="caixa-aviso"><strong>Antes de continuar, troque a senha.</strong> Sua senha atual é temporária.</p>
  <?php elseif ($pend2fa): ?><p class="caixa-aviso"><strong>Antes de continuar, ative a verificação em duas etapas.</strong> O seu perfil tem acesso a dados pessoais e ao envio de alertas.</p><?php endif; ?>

  <?php if ($codigos): ?>
  <section class="card espaco"><h2>Códigos de recuperação</h2>
    <p>Guarde estes códigos num lugar seguro (impressos ou num gerenciador de senhas). Cada um vale <strong>uma vez</strong> para entrar sem o celular. <strong>Eles não serão mostrados de novo.</strong></p>
    <ul class="codigos-rec"><?php foreach ($codigos as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach; ?></ul>
    <button class="btn btn-claro btn-peq" type="button" data-imprimir><?= icone('print', 16) ?> Imprimir</button></section>
  <?php endif; ?>

  <div class="grade g2 espaco">
    <?php if (!$pend2fa || $pendSenha): ?>
    <section class="card"><h2>Trocar senha</h2>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="senha">
        <input type="email" name="email" value="<?= e($full['email']) ?>" autocomplete="username" hidden>
        <?= sprintf($campoSenhaAtual, 's', 's') ?>
        <div class="campo"><label for="nova">Nova senha</label><input id="nova" name="nova" type="password" required minlength="12" autocomplete="new-password" aria-describedby="dica-senha"></div>
        <div class="campo"><label for="nova2">Repita a nova senha</label><input id="nova2" name="nova2" type="password" required minlength="12" autocomplete="new-password"></div>
        <p class="peq" id="dica-senha">Mínimo de 12 caracteres. Dica: uma frase com quatro palavras, como "chuva forte no rio são joão". Não use seu nome, e-mail ou matrícula.</p>
        <button class="btn btn-laranja" type="submit">Trocar senha</button></form></section>
    <?php endif; ?>

    <?php if (!$pendSenha): ?>
    <section class="card"><h2>Verificação em duas etapas</h2>
      <?php if ($full['totp_ativo']): ?>
        <p><span class="etiqueta"><?= icone('shield', 14) ?> Ativa</span> Além da senha, o login pede o código do aplicativo autenticador.</p>
        <p class="peq">Códigos de recuperação disponíveis: <strong><?= $restantes ?></strong> de 10.</p>
        <form method="post" class="espaco"><?= csrf_campo() ?><input type="hidden" name="acao" value="codigos"><?= sprintf($campoSenhaAtual, 'c', 'c') ?><button class="btn btn-claro btn-peq" type="submit">Gerar novos códigos de recuperação</button></form>
        <?php if (!exige_2fa($full)): ?>
        <form method="post" class="espaco"><?= csrf_campo() ?><input type="hidden" name="acao" value="2fa_desativar"><?= sprintf($campoSenhaAtual, 'd', 'd') ?><button class="btn btn-claro btn-peq" type="submit">Desativar</button></form>
        <?php endif; ?>
      <?php else: $seg = $_SESSION['totp_novo']; ?>
        <ol class="passos-2fa">
          <li>Instale um aplicativo autenticador no celular (Google Authenticator, Microsoft Authenticator, Aegis ou 2FAS).</li>
          <li>No aplicativo, leia o QR Code abaixo. Se não conseguir, digite a chave manualmente.</li>
          <li>Digite o código de 6 dígitos que aparecer.</li>
        </ol>
        <div id="qr-2fa" class="qr-2fa" data-otpauth="<?= e(totp_uri($seg, $full['email'])) ?>" role="img" aria-label="QR Code para o aplicativo autenticador"></div>
        <p class="peq">Chave: <code class="chave-2fa"><?= e(trim(chunk_split($seg, 4, ' '))) ?></code></p>
        <form method="post" autocomplete="off"><?= csrf_campo() ?><input type="hidden" name="acao" value="2fa_ativar">
          <div class="campo"><label for="codigo">Código do aplicativo</label><input id="codigo" type="text" name="codigo" inputmode="numeric" maxlength="7" required autocomplete="one-time-code"></div>
          <button class="btn btn-laranja" type="submit">Ativar</button></form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

  <?php if (!$pendSenha && !$pend2fa): ?>
  <section class="card espaco"><h2>Sessões abertas</h2>
    <p class="peq">Lugares onde a sua conta está conectada. A sessão expira depois de <?= sessao_limite_min($u['perfil']) ?> minutos sem uso. Encerre o que você não reconhecer e troque a senha.</p>
    <div class="rolagem"><table class="tab"><tr><th>Aparelho</th><th>IP</th><th>Entrou</th><th>Último uso</th><th></th></tr>
      <?php foreach ($sessoes as $s): ?><tr><td><?= e(mb_strimwidth((string) $s['agente'], 0, 70, '…')) ?></td><td><?= e($s['ip']) ?></td><td><?= e(data_br($s['criado_em'])) ?></td><td><?= e(data_br($s['visto_em'])) ?></td>
        <td><?php if ($s['id'] === $sidAtual): ?><span class="etiqueta">Esta sessão</span><?php else: ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="sessao_encerrar"><input type="hidden" name="sessao" value="<?= e($s['id']) ?>"><button class="btn btn-claro btn-peq" type="submit">Encerrar</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?></table></div>
    <?php if (count($sessoes) > 1): ?><form method="post" class="espaco"><?= csrf_campo() ?><input type="hidden" name="acao" value="sessoes_outras"><button class="btn btn-claro btn-peq" type="submit">Encerrar todas as outras</button></form><?php endif; ?>
  </section>
  <?php endif; ?>
</div>
<?php rodape();
