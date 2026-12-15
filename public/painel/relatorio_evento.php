<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
require_once APP_ROOT . '/app/api/rec.php';
$ev = (string) ($_GET['evento'] ?? '');
if ($ev === '') { $x = q_val('SELECT evento FROM familias ORDER BY id DESC LIMIT 1'); $ev = $x ?: 'Evento atual'; }
if (($_GET['csv'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="evento-familias-danos.csv"'); echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    fputcsv($o, ['Bloco', 'Evento', 'Item', 'Bairro', 'Detalhe 1', 'Detalhe 2'], ';');
    log_acesso(usuario(), 'familias', null, 'CSV do evento "' . mb_substr($ev, 0, 80) . '"');
    foreach (decifrar_linhas(q_all('SELECT f.*,b.nome bairro FROM familias f LEFT JOIN bairros b ON b.id=f.bairro_id WHERE f.evento=?', [$ev]), 'familias') as $f) fputcsv($o, ['Danos humanos', $ev, $f['responsavel'], $f['bairro'], $f['situacao'], $f['pessoas'] . ' pessoas'], ';');
    foreach (q_all('SELECT d.*,b.nome bairro FROM danos d LEFT JOIN bairros b ON b.id=d.bairro_id WHERE d.evento=?', [$ev]) as $d) fputcsv($o, [in_array($d['tipo'], ['residencia']) ? 'Danos materiais (habitações)' : 'Danos em infraestrutura pública', $ev, $d['tipo'], $d['bairro'], $d['gravidade'], $d['descricao']], ';');
    exit;
}
$r = resumo_evento($ev); $h = $r['humanos']; $d = $r['danos'];
$n = fn($t, $g = null) => $g ? (int) ($d[$t][$g] ?? 0) : array_sum($d[$t] ?? []);
cabecalho(['titulo' => 'Relatório do evento', 'area' => 'painel', 'nav' => 'painel/recuperacao.php']);
?>
<div class="wrap"><div class="linha-btn nao-imprimir" style="margin-bottom:12px"><button class="btn btn-laranja" data-imprimir><?= icone('print', 18) ?> Imprimir / Salvar como PDF</button><a class="btn btn-claro" href="?evento=<?= urlencode($ev) ?>&csv=1"><?= icone('download', 18) ?> Exportar CSV</a><a class="btn btn-claro" href="<?= e(url('painel/recuperacao.php')) ?>">Voltar</a></div>
<div class="folha">
  <p style="margin:0;font-weight:700"><?= e(cfg('orgao')) ?> · <?= e(cfg('cidade')) ?></p>
  <h1>Relatório do evento: <?= e($ev) ?></h1>
  <p class="caixa-aviso">Documento de <strong>apoio ao preenchimento</strong> do FIDE / S2iD, organizado nos mesmos blocos. Não há integração com o S2iD: os dados devem ser conferidos e lançados pela Defesa Civil. Dados fictícios de demonstração.</p>
  <h2>Bloco 1 · Identificação</h2>
  <table><tr><th>Município</th><td><?= e(cfg('cidade')) ?></td><th>Evento</th><td><?= e($ev) ?></td></tr><tr><th>Emitido em</th><td><?= e(data_br(agora())) ?></td><th>Fonte</th><td><?= e(cfg('nome')) ?></td></tr></table>
  <h2>Bloco 2 · Danos humanos</h2>
  <table><tr><th>Famílias cadastradas</th><th>Pessoas afetadas</th><th>Desalojadas (pessoas)</th><th>Desabrigadas (pessoas)</th></tr><tr><td><?= $h['familias'] ?></td><td><?= $h['pessoas'] ?></td><td><?= $h['desalojadas'] ?> (<?= $h['fam_desalojadas'] ?> famílias)</td><td><?= $h['desabrigadas'] ?> (<?= $h['fam_desabrigadas'] ?> famílias)</td></tr></table>
  <h2>Bloco 3 · Danos materiais (habitações)</h2>
  <table><tr><th>Residências com dano leve</th><th>Com dano grave</th><th>Destruídas</th><th>Total</th></tr><tr><td><?= $n('residencia', 'leve') ?></td><td><?= $n('residencia', 'grave') ?></td><td><?= $n('residencia', 'destruido') ?></td><td><?= $n('residencia') ?></td></tr></table>
  <h2>Bloco 4 · Infraestrutura pública e equipamentos</h2>
  <table><tr><th>Tipo</th><th>Leve</th><th>Grave</th><th>Destruído</th><th>Total</th></tr>
    <?php foreach (['via' => 'Vias', 'ponte' => 'Pontes', 'equipamento' => 'Equipamentos públicos (escolas, postos, praças)'] as $t => $rot): ?><tr><td><?= e($rot) ?></td><td><?= $n($t, 'leve') ?></td><td><?= $n($t, 'grave') ?></td><td><?= $n($t, 'destruido') ?></td><td><?= $n($t) ?></td></tr><?php endforeach; ?></table>
  <h2>Famílias por bairro</h2>
  <table><tr><th>Bairro</th><th>Famílias</th><th>Pessoas</th></tr><?php foreach ($r['por_bairro'] as $b): ?><tr><td><?= e($b['nome']) ?></td><td><?= (int) $b['n'] ?></td><td><?= (int) $b['p'] ?></td></tr><?php endforeach; ?></table>
  <div class="assinatura">Responsável pela Defesa Civil</div>
</div></div>
<?php rodape();
