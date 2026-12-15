<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_exigir();
    $acao = $_POST['acao'] ?? 'cadastrar';
    if ($acao === 'revisar' || $acao === 'excluir') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($acao === 'revisar') { q('UPDATE vulneraveis SET revisado_em=? WHERE id=?', [agora(), $id]); auditar('vulneravel_revisado', 'vulneraveis', $id); flash('Cadastro marcado como revisado.'); }
        else { q('DELETE FROM vulneraveis WHERE id=?', [$id]); auditar('vulneravel_excluido', 'vulneraveis', $id); flash('Cadastro excluído.'); }
        redirecionar(url('painel/vulneraveis.php'));
    }
    $id = vulneravel_inserir($_POST, 'defesa_civil');
    log_acesso($u, 'vulneraveis', $id, 'cadastro de pessoa'); flash('Pessoa cadastrada.'); redirecionar(url('painel/vulneraveis.php')); }
$bid = (int) ($_GET['bairro_id'] ?? 0);
$rows = decifrar_linhas($bid ? q_all('SELECT v.*,b.nome bairro FROM vulneraveis v LEFT JOIN bairros b ON b.id=v.bairro_id WHERE v.bairro_id=?', [$bid]) : q_all('SELECT v.*,b.nome bairro FROM vulneraveis v LEFT JOIN bairros b ON b.id=v.bairro_id'), 'vulneraveis');
usort($rows, fn($x, $y) => [(string) $x['bairro'], mb_strtolower((string) $x['nome'])] <=> [(string) $y['bairro'], mb_strtolower((string) $y['nome'])]); // nome cifrado: ordena aqui
log_acesso($u, 'vulneraveis', null, 'consulta da lista (' . count($rows) . ' registros' . ($bid ? ', filtro por bairro' : '') . ')');
$log = q_all("SELECT * FROM auditoria WHERE recurso='vulneraveis' ORDER BY id DESC LIMIT 15");
$rot = ['acamado' => 'Acamado', 'idoso_sozinho' => 'Idoso sozinho', 'deficiencia' => 'Deficiência', 'outro' => 'Outro'];
cabecalho(['titulo' => 'Pessoas que precisam de ajuda', 'area' => 'painel', 'nav' => 'painel/prevencao.php']);
?>
<div class="wrap">
  <div class="cab-pagina"><h1>Pessoas que precisam de ajuda para sair de casa</h1><a class="btn btn-claro btn-peq" href="<?= e(url('painel/prevencao.php')) ?>">← Prevenção</a></div>
  <p class="caixa-aviso"><strong>Dado sensível (LGPD).</strong> Só a coordenação e o plantão veem esta lista. <strong>Cada acesso fica registrado</strong> (quem, quando, de onde). Base legal: LGPD art. 11, II, "b" e "e" (política pública e proteção da vida). Os dados ficam cifrados no banco. Revise cada cadastro uma vez por ano: sem revisão em <?= (int) ceil(ret('vulneravel_sem_revisao_dias', 730) / 365) ?> anos, o cadastro é apagado automaticamente.</p>
  <form method="get" class="linha-btn" style="margin-bottom:10px"><label for="b" class="so-leitor">Bairro</label><select id="b" name="bairro_id" style="width:auto" data-auto-envio><option value="">Todos os bairros</option><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bid === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option><?php endforeach; ?></select><strong><?= count($rows) ?> pessoa(s)</strong></form>
  <div class="rolagem"><table class="tab"><tr><th>Nome</th><th>Situação</th><th>Endereço</th><th>Bairro</th><th>Contato</th><th>Observação</th><th>Origem</th><th>Revisado</th><th></th></tr>
    <?php foreach ($rows as $v): ?><tr><td><?= e($v['nome']) ?></td><td><?= e($rot[$v['necessidade']]) ?></td><td><?= e($v['endereco']) ?></td><td><?= e($v['bairro']) ?></td><td><?= e($v['contato']) ?> <?= e($v['telefone']) ?></td><td><?= e($v['observacao']) ?></td><td><?= $v['cadastrado_por'] === 'morador' ? 'Morador' : 'Defesa Civil' ?></td><td><?= e(data_br($v['revisado_em'] ?? $v['criado_em'])) ?></td>
      <td><div class="linha-btn"><form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="revisar"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><button class="btn btn-claro btn-peq" type="submit" title="Confirmei que os dados continuam certos">Revisado</button></form>
        <form method="post" data-confirmar="Excluir este cadastro? A pessoa deixa de aparecer na lista de prioridade."><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int) $v['id'] ?>"><button class="btn btn-claro btn-peq" type="submit" aria-label="Excluir">✕</button></form></div></td></tr><?php endforeach; ?></table></div>
  <div class="grade g2 espaco">
    <section class="card"><h2>Cadastrar pessoa</h2><form method="post"><?= csrf_campo() ?>
      <div class="campo"><label for="n">Nome</label><input id="n" type="text" name="nome" required></div>
      <div class="grade g2"><div class="campo"><label for="nc">Situação</label><select id="nc" name="necessidade"><?php foreach ($rot as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div><div class="campo"><label for="bb">Bairro</label><select id="bb" name="bairro_id"><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?></select></div></div>
      <div class="campo"><label for="en">Endereço</label><input id="en" name="endereco"></div>
      <div class="grade g2"><div class="campo"><label for="co">Contato</label><input id="co" name="contato"></div><div class="campo"><label for="te">Telefone</label><input id="te" name="telefone" type="tel"></div></div>
      <div class="campo"><label for="ob">Observação</label><input id="ob" name="observacao"></div><button class="btn btn-peq" type="submit">Cadastrar</button></form></section>
    <section class="card"><h2>Registro de acessos</h2><div class="rolagem"><table class="tab"><tr><th>Quando</th><th>Quem</th><th>O quê</th><th>IP</th></tr><?php foreach ($log as $l): ?><tr><td><?= e(data_br($l['criado_em'])) ?></td><td><?= e($l['usuario_nome']) ?></td><td><?= e($l['detalhe']) ?></td><td><?= e($l['ip']) ?></td></tr><?php endforeach; ?></table></div></section>
  </div>
</div>
<?php rodape();
