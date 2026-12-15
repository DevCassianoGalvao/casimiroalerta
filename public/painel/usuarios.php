<?php
require __DIR__ . '/../../app/bootstrap.php';
$eu = exigir_login(['coordenador']);
$erro = null;
$temp = null;
$perfis = array_keys(PERFIL_ROTULO);

/** Impede ficar sem nenhum coordenador ativo. */
$ultimoCoord = function (int $id): bool {
    return (int) q_val("SELECT COUNT(*) FROM usuarios WHERE perfil='coordenador' AND ativo=1 AND id<>?", [$id]) === 0;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = $_POST['acao'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $alvo = $id ? q_row('SELECT * FROM usuarios WHERE id=?', [$id]) : null;
    try {
        if ($acao === 'criar') {
            $nome = trim((string) ($_POST['nome'] ?? '')); $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $mat = trim((string) ($_POST['matricula'] ?? '')); $perfil = (string) ($_POST['perfil'] ?? '');
            if (mb_strlen($nome) < 3) throw new InvalidArgumentException('Informe o nome completo.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('E-mail inválido.');
            if (!in_array($perfil, $perfis, true)) throw new InvalidArgumentException('Perfil inválido.');
            if (q_val('SELECT id FROM usuarios WHERE email=?', [$email])) throw new InvalidArgumentException('Já existe uma conta com esse e-mail.');
            $temp = senha_temporaria();
            $nid = q_ins('INSERT INTO usuarios (nome,email,matricula,senha_hash,perfil,ativo,troca_senha,criado_em) VALUES (?,?,?,?,?,1,1,?)',
                [mb_substr($nome, 0, 120), $email, $mat !== '' ? mb_substr($mat, 0, 30) : null, password_hash($temp, PASSWORD_DEFAULT), $perfil, agora()]);
            auditar('usuario_criar', 'usuarios', $nid, "$email · $perfil");
            $temp = ['nome' => $nome, 'email' => $email, 'senha' => $temp];
        } elseif (!$alvo) {
            throw new InvalidArgumentException('Usuário não encontrado.');
        } elseif ($acao === 'editar') {
            $perfil = (string) ($_POST['perfil'] ?? '');
            if (!in_array($perfil, $perfis, true)) throw new InvalidArgumentException('Perfil inválido.');
            if ($alvo['perfil'] === 'coordenador' && $perfil !== 'coordenador' && $ultimoCoord($id)) throw new InvalidArgumentException('É preciso manter ao menos um coordenador ativo.');
            q('UPDATE usuarios SET nome=?, matricula=?, perfil=? WHERE id=?', [mb_substr(trim((string) $_POST['nome']), 0, 120), trim((string) ($_POST['matricula'] ?? '')) ?: null, $perfil, $id]);
            if ($perfil !== $alvo['perfil']) sessoes_revogar($id);
            auditar('usuario_editar', 'usuarios', $id, $perfil !== $alvo['perfil'] ? "perfil: {$alvo['perfil']} → $perfil" : 'dados');
            flash('Usuário atualizado.');
        } elseif ($acao === 'desativar') {
            if ($id === (int) $eu['id']) throw new InvalidArgumentException('Você não pode desativar a própria conta.');
            if ($alvo['perfil'] === 'coordenador' && $ultimoCoord($id)) throw new InvalidArgumentException('É preciso manter ao menos um coordenador ativo.');
            q('UPDATE usuarios SET ativo=0 WHERE id=?', [$id]); $n = sessoes_revogar($id);
            auditar('usuario_desativar', 'usuarios', $id, "$n sessão(ões) encerrada(s)");
            flash('Conta desativada. O histórico do usuário continua no sistema.');
        } elseif ($acao === 'ativar') {
            q('UPDATE usuarios SET ativo=1, falhas=0, bloqueado_ate=NULL WHERE id=?', [$id]); auditar('usuario_ativar', 'usuarios', $id); flash('Conta reativada.');
        } elseif ($acao === 'senha') {
            $t = senha_temporaria(); senha_definir($id, $t, true); sessoes_revogar($id);
            auditar('usuario_senha_redefinir', 'usuarios', $id);
            $temp = ['nome' => $alvo['nome'], 'email' => $alvo['email'], 'senha' => $t];
        } elseif ($acao === '2fa') {
            q('UPDATE usuarios SET totp_segredo=NULL, totp_ativo=0, totp_ultimo=NULL WHERE id=?', [$id]);
            q('DELETE FROM codigos_recuperacao WHERE usuario_id=?', [$id]); sessoes_revogar($id);
            auditar('usuario_2fa_zerar', 'usuarios', $id); flash('Verificação em duas etapas zerada. No próximo login, a pessoa configura de novo.');
        } elseif ($acao === 'desbloquear') {
            q('UPDATE usuarios SET falhas=0, bloqueado_ate=NULL WHERE id=?', [$id]); auditar('usuario_desbloquear', 'usuarios', $id); flash('Conta desbloqueada.');
        } elseif ($acao === 'sessoes') {
            $n = sessoes_revogar($id); auditar('usuario_sessoes_encerrar', 'usuarios', $id, "$n"); flash("$n sessão(ões) encerrada(s).");
        }
        if (!$temp) redirecionar(url('painel/usuarios.php' . ($id ? '?id=' . $id : '')));
    } catch (InvalidArgumentException $e) { $erro = $e->getMessage(); }
}

$sel = isset($_GET['id']) ? q_row('SELECT * FROM usuarios WHERE id=?', [(int) $_GET['id']]) : null;
$lista = q_all("SELECT u.*, (SELECT COUNT(*) FROM sessoes s WHERE s.usuario_id=u.id AND s.revogada_em IS NULL AND s.visto_em > ?) AS sessoes FROM usuarios u ORDER BY u.ativo DESC, FIELD(u.perfil,'coordenador','operador','agente'), u.nome", [date('Y-m-d H:i:s', time() - 4 * 3600)]);
cabecalho(['titulo' => 'Usuários', 'area' => 'painel', 'nav' => 'painel/usuarios.php']);
$opcPerfil = fn(string $atual) => implode('', array_map(fn($p) => '<option value="' . e($p) . '"' . ($p === $atual ? ' selected' : '') . '>' . e(PERFIL_ROTULO[$p]) . '</option>', array_keys(PERFIL_ROTULO)));
$botao = fn(string $acao, int $id, string $rot, string $conf = '') => '<form method="post"' . ($conf ? ' data-confirmar="' . e($conf) . '"' : '') . '>' . csrf_campo() . '<input type="hidden" name="acao" value="' . e($acao) . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-claro btn-peq" type="submit">' . e($rot) . '</button></form>';
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('pessoas', 26) ?> Usuários do painel</h1><p class="peq">Contas da equipe. Cada pessoa tem a sua conta: não compartilhe senhas. Desative quem sair da equipe no mesmo dia.</p></div></div>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <?php if ($temp): ?>
  <section class="card espaco"><h2>Senha temporária de <?= e($temp['nome']) ?></h2>
    <p>Passe esta senha para <strong><?= e($temp['email']) ?></strong> por um canal seguro (pessoalmente ou por telefone). No primeiro acesso o sistema pede uma senha nova. <strong>Ela não será mostrada de novo.</strong></p>
    <p><code class="senha-temp"><?= e($temp['senha']) ?></code></p>
    <p><a class="btn btn-claro btn-peq" href="<?= e(url('painel/usuarios.php')) ?>">Pronto, anotei</a></p></section>
  <?php endif; ?>

  <div class="grade g2 espaco">
    <section class="card"><h2>Equipe</h2>
      <div class="rolagem"><table class="tab"><tr><th>Nome</th><th>Perfil</th><th>2FA</th><th>Situação</th><th>Último acesso</th></tr>
      <?php foreach ($lista as $x): $bloq = conta_bloqueada($x); ?>
        <tr><td><a href="?id=<?= (int) $x['id'] ?>"><?= e($x['nome']) ?></a><br><span class="peq"><?= e($x['email']) ?></span></td>
          <td><?= e(PERFIL_ROTULO[$x['perfil']] ?? $x['perfil']) ?></td>
          <td><?= $x['totp_ativo'] ? 'Sim' : 'Não' ?></td>
          <td><?= !$x['ativo'] ? 'Desativada' : ($bloq ? 'Bloqueada' : ($x['troca_senha'] ? 'Aguardando 1º acesso' : 'Ativa')) ?><?= $x['sessoes'] ? '<br><span class="peq">' . (int) $x['sessoes'] . ' sessão(ões)</span>' : '' ?></td>
          <td><?= $x['ultimo_acesso'] ? e(data_br($x['ultimo_acesso'])) : '—' ?></td></tr>
      <?php endforeach; ?></table></div></section>

    <?php if ($sel): $id = (int) $sel['id']; ?>
    <section class="card"><h2><?= e($sel['nome']) ?></h2>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="editar"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="campo"><label for="e-nome">Nome</label><input id="e-nome" type="text" name="nome" required value="<?= e($sel['nome']) ?>"></div>
        <div class="campo"><label for="e-mat">Matrícula</label><input id="e-mat" type="text" name="matricula" value="<?= e($sel['matricula']) ?>"></div>
        <div class="campo"><label for="e-perfil">Perfil</label><select id="e-perfil" name="perfil"><?= $opcPerfil($sel['perfil']) ?></select></div>
        <p class="peq">E-mail: <?= e($sel['email']) ?> (para trocar o e-mail, crie outra conta e desative esta).</p>
        <button class="btn btn-laranja btn-peq" type="submit">Salvar</button></form>
      <div class="linha-btn espaco">
        <?= $botao('senha', $id, 'Gerar senha temporária', 'Gerar uma senha temporária para ' . $sel['nome'] . '? A senha atual deixa de valer e as sessões abertas são encerradas.') ?>
        <?php if ($sel['totp_ativo']): ?><?= $botao('2fa', $id, 'Zerar 2FA', 'Zerar a verificação em duas etapas de ' . $sel['nome'] . '? Use só se a pessoa perdeu o celular e os códigos de recuperação.') ?><?php endif; ?>
        <?php if (conta_bloqueada($sel)): ?><?= $botao('desbloquear', $id, 'Desbloquear') ?><?php endif; ?>
        <?= $botao('sessoes', $id, 'Encerrar sessões') ?>
        <?php if ($sel['ativo'] && $id !== (int) $eu['id']): ?><?= $botao('desativar', $id, 'Desativar conta', 'Desativar a conta de ' . $sel['nome'] . '? Ela perde o acesso na hora.') ?><?php elseif (!$sel['ativo']): ?><?= $botao('ativar', $id, 'Reativar conta') ?><?php endif; ?>
      </div>
      <p class="peq espaco"><a href="<?= e(url('painel/auditoria.php?usuario=' . $id)) ?>">Ver as ações desta pessoa na auditoria →</a></p>
    </section>
    <?php else: ?>
    <section class="card"><h2>Nova conta</h2>
      <form method="post" autocomplete="off"><?= csrf_campo() ?><input type="hidden" name="acao" value="criar">
        <div class="campo"><label for="n-nome">Nome completo</label><input id="n-nome" type="text" name="nome" required></div>
        <div class="campo"><label for="n-email">E-mail institucional</label><input id="n-email" name="email" type="email" required></div>
        <div class="campo"><label for="n-mat">Matrícula</label><input id="n-mat" type="text" name="matricula"></div>
        <div class="campo"><label for="n-perfil">Perfil</label><select id="n-perfil" name="perfil"><?= $opcPerfil('operador') ?></select></div>
        <p class="peq"><strong>Coordenador:</strong> tudo, inclusive usuários e auditoria. <strong>Operador de plantão:</strong> fila, alertas, crise e relatórios. <strong>Agente de campo:</strong> vistorias e laudos.</p>
        <button class="btn btn-laranja" type="submit">Criar conta</button></form></section>
    <?php endif; ?>
  </div>
</div>
<?php rodape();
