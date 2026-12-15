<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador']);
$f = [
    'usuario' => (int) ($_GET['usuario'] ?? 0),
    'acao' => trim((string) ($_GET['acao'] ?? '')),
    'recurso' => trim((string) ($_GET['recurso'] ?? '')),
    'de' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['de'] ?? '')) ? $_GET['de'] : date('Y-m-d', strtotime('-7 days')),
    'ate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['ate'] ?? '')) ? $_GET['ate'] : date('Y-m-d'),
];
$w = ['criado_em >= ?', 'criado_em < ?']; $p = [$f['de'] . ' 00:00:00', date('Y-m-d', strtotime($f['ate'] . ' +1 day')) . ' 00:00:00'];
if ($f['usuario']) { $w[] = 'usuario_id = ?'; $p[] = $f['usuario']; }
if ($f['acao'] !== '') { $w[] = 'acao LIKE ?'; $p[] = '%' . $f['acao'] . '%'; }
if ($f['recurso'] !== '') { $w[] = 'recurso = ?'; $p[] = $f['recurso']; }
$where = implode(' AND ', $w);

if (($_GET['formato'] ?? '') === 'csv') {
    auditar('exportar', 'auditoria', null, 'CSV da auditoria ' . $f['de'] . ' a ' . $f['ate']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="auditoria-' . $f['de'] . '-' . $f['ate'] . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['quando', 'usuario', 'acao', 'recurso', 'registro', 'detalhe', 'ip'], ';');
    foreach (q('SELECT * FROM auditoria WHERE ' . $where . ' ORDER BY id DESC LIMIT 50000', $p) as $r)
        fputcsv($out, [$r['criado_em'], $r['usuario_nome'], $r['acao'], $r['recurso'], $r['registro_id'], $r['detalhe'], $r['ip']], ';');
    exit;
}

$pag = max(1, (int) ($_GET['pag'] ?? 1)); $porPag = 100;
$total = (int) q_val('SELECT COUNT(*) FROM auditoria WHERE ' . $where, $p);
$rows = q_all('SELECT * FROM auditoria WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . $porPag . ' OFFSET ' . (($pag - 1) * $porPag), $p);
$usuarios = q_all('SELECT id,nome FROM usuarios ORDER BY nome');
$recursos = array_column(q_all('SELECT DISTINCT recurso FROM auditoria WHERE recurso IS NOT NULL ORDER BY recurso'), 'recurso');
$falhas = (int) q_val("SELECT COUNT(*) FROM auditoria WHERE acao IN ('login_falhou','conta_bloqueada') AND criado_em > ?", [date('Y-m-d H:i:s', time() - 86400)]);
$qs = fn(array $extra) => '?' . http_build_query(array_merge($f, $extra));
cabecalho(['titulo' => 'Auditoria', 'area' => 'painel', 'nav' => 'painel/auditoria.php']);
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('lupa', 26) ?> Auditoria</h1><p class="peq">Quem fez o quê e quando: logins, ações no painel e toda consulta a dados pessoais (LGPD, art. 37). Os registros não podem ser editados nem apagados pelo painel.</p></div>
    <a class="btn btn-claro btn-peq" href="<?= e($qs(['formato' => 'csv'])) ?>"><?= icone('download', 16) ?> Exportar CSV</a></div>
  <?php if ($falhas >= 10): ?><p class="caixa-aviso"><strong><?= $falhas ?> tentativas de login falharam nas últimas 24 horas.</strong> Confira se alguém está tentando adivinhar senhas.</p><?php endif; ?>
  <form method="get" class="card filtros-aud">
    <div class="campo"><label for="f-u">Pessoa</label><select id="f-u" name="usuario"><option value="0">Todas</option><?php foreach ($usuarios as $x): ?><option value="<?= (int) $x['id'] ?>"<?= $f['usuario'] === (int) $x['id'] ? ' selected' : '' ?>><?= e($x['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label for="f-r">Área</label><select id="f-r" name="recurso"><option value="">Todas</option><?php foreach ($recursos as $r): ?><option<?= $f['recurso'] === $r ? ' selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label for="f-a">Ação contém</label><input id="f-a" type="text" name="acao" value="<?= e($f['acao']) ?>" placeholder="ex.: login, ver"></div>
    <div class="campo"><label for="f-de">De</label><input id="f-de" name="de" type="date" value="<?= e($f['de']) ?>"></div>
    <div class="campo"><label for="f-ate">Até</label><input id="f-ate" name="ate" type="date" value="<?= e($f['ate']) ?>"></div>
    <button class="btn btn-laranja btn-peq" type="submit">Filtrar</button>
  </form>
  <section class="card espaco"><p class="peq"><?= $total ?> registro(s).</p>
    <div class="rolagem"><table class="tab"><tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Área</th><th>Registro</th><th>Detalhe</th><th>IP</th></tr>
    <?php foreach ($rows as $r): ?><tr><td><?= e(data_br($r['criado_em'])) ?></td><td><?= e($r['usuario_nome'] ?? '—') ?></td><td><code><?= e($r['acao']) ?></code></td><td><?= e($r['recurso']) ?></td><td><?= $r['registro_id'] ? (int) $r['registro_id'] : '' ?></td><td><?= e($r['detalhe']) ?></td><td><?= e($r['ip']) ?></td></tr><?php endforeach; ?>
    </table></div>
    <?php if ($total > $porPag): ?><div class="linha-btn espaco"><?php if ($pag > 1): ?><a class="btn btn-claro btn-peq" href="<?= e($qs(['pag' => $pag - 1])) ?>">← Mais recentes</a><?php endif; ?><?php if ($pag * $porPag < $total): ?><a class="btn btn-claro btn-peq" href="<?= e($qs(['pag' => $pag + 1])) ?>">Mais antigos →</a><?php endif; ?></div><?php endif; ?>
  </section>
</div>
<?php rodape();
