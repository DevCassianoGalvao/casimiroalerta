<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_exigir(); $b = (int) ($_POST['bairro_id'] ?? 0);
    $id = q_ins('INSERT INTO vulneraveis (nome,endereco,bairro_id,necessidade,contato,telefone,observacao,cadastrado_por,criado_em) VALUES (?,?,?,?,?,?,?,?,?)', [mb_substr(trim($_POST['nome'] ?? ''), 0, 120) ?: 'Sem nome', mb_substr((string) ($_POST['endereco'] ?? ''), 0, 200), $b ?: null,
        in_array($_POST['necessidade'] ?? '', ['acamado', 'idoso_sozinho', 'deficiencia', 'outro'], true) ? $_POST['necessidade'] : 'outro', mb_substr((string) ($_POST['contato'] ?? ''), 0, 120), mb_substr((string) ($_POST['telefone'] ?? ''), 0, 30), mb_substr((string) ($_POST['observacao'] ?? ''), 0, 300), 'defesa_civil', agora()]);
    log_acesso($u, 'vulneraveis', $id, 'cadastro de pessoa'); flash('Pessoa cadastrada.'); redirecionar(url('painel/vulneraveis.php')); }
$bid = (int) ($_GET['bairro_id'] ?? 0);
$rows = $bid ? q_all('SELECT v.*,b.nome bairro FROM vulneraveis v LEFT JOIN bairros b ON b.id=v.bairro_id WHERE v.bairro_id=? ORDER BY v.nome', [$bid]) : q_all('SELECT v.*,b.nome bairro FROM vulneraveis v LEFT JOIN bairros b ON b.id=v.bairro_id ORDER BY b.nome,v.nome');
log_acesso($u, 'vulneraveis', null, 'consulta da lista (' . count($rows) . ' registros' . ($bid ? ', filtro por bairro' : '') . ')');
$log = q_all('SELECT * FROM log_acesso WHERE recurso="vulneraveis" ORDER BY id DESC LIMIT 15');
$rot = ['acamado' => 'Acamado', 'idoso_sozinho' => 'Idoso sozinho', 'deficiencia' => 'Deficiência', 'outro' => 'Outro'];
cabecalho(['titulo' => 'Pessoas que precisam de ajuda', 'area' => 'painel', 'nav' => 'painel/prevencao.php']);
?>
<div class="wrap">
  <div class="cab-pagina"><h1>Pessoas que precisam de ajuda para sair de casa</h1><a class="btn btn-claro btn-peq" href="<?= e(url('painel/prevencao.php')) ?>">← Prevenção</a></div>
  <p class="caixa-aviso"><strong>Dado sensível (LGPD).</strong> Só a coordenação e o plantão veem esta lista. <strong>Cada acesso fica registrado</strong> (quem, quando, de onde). Base legal e encarregado de dados: a definir com a Prefeitura.</p>
  <form method="get" class="linha-btn" style="margin-bottom:10px"><label for="b" class="so-leitor">Bairro</label><select id="b" name="bairro_id" style="width:auto" onchange="this.form.submit()"><option value="">Todos os bairros</option><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $bid === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option><?php endforeach; ?></select><strong><?= count($rows) ?> pessoa(s)</strong></form>
  <div class="rolagem"><table class="tab"><tr><th>Nome</th><th>Situação</th><th>Endereço</th><th>Bairro</th><th>Contato</th><th>Observação</th><th>Origem</th></tr>
    <?php foreach ($rows as $v): ?><tr><td><?= e($v['nome']) ?></td><td><?= e($rot[$v['necessidade']]) ?></td><td><?= e($v['endereco']) ?></td><td><?= e($v['bairro']) ?></td><td><?= e($v['contato']) ?> <?= e($v['telefone']) ?></td><td><?= e($v['observacao']) ?></td><td><?= $v['cadastrado_por'] === 'morador' ? 'Morador' : 'Defesa Civil' ?></td></tr><?php endforeach; ?></table></div>
  <div class="grade g2 espaco">
    <section class="card"><h2>Cadastrar pessoa</h2><form method="post"><?= csrf_campo() ?>
      <div class="campo"><label for="n">Nome</label><input id="n" name="nome" required></div>
      <div class="grade g2"><div class="campo"><label for="nc">Situação</label><select id="nc" name="necessidade"><?php foreach ($rot as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div><div class="campo"><label for="bb">Bairro</label><select id="bb" name="bairro_id"><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?></select></div></div>
      <div class="campo"><label for="en">Endereço</label><input id="en" name="endereco"></div>
      <div class="grade g2"><div class="campo"><label for="co">Contato</label><input id="co" name="contato"></div><div class="campo"><label for="te">Telefone</label><input id="te" name="telefone" type="tel"></div></div>
      <div class="campo"><label for="ob">Observação</label><input id="ob" name="observacao"></div><button class="btn btn-peq" type="submit">Cadastrar</button></form></section>
    <section class="card"><h2>Registro de acessos</h2><div class="rolagem"><table class="tab"><tr><th>Quando</th><th>Quem</th><th>O quê</th><th>IP</th></tr><?php foreach ($log as $l): ?><tr><td><?= e(data_br($l['criado_em'])) ?></td><td><?= e($l['usuario_nome']) ?></td><td><?= e($l['detalhe']) ?></td><td><?= e($l['ip']) ?></td></tr><?php endforeach; ?></table></div></section>
  </div>
</div>
<?php rodape();
