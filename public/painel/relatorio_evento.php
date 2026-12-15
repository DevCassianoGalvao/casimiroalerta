<?php
/**
 * Relatório do evento nos blocos do FIDE (Formulário de Informações do Desastre, S2iD).
 * Parte dos números sai do sistema (famílias e danos cadastrados na Recuperação);
 * o resto a Defesa Civil preenche aqui e fica guardado por evento (eventos_fide).
 */
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
require_once APP_ROOT . '/app/api/rec.php';
$eventos = array_column(q_all('SELECT evento FROM (SELECT evento, MAX(criado_em) m FROM familias GROUP BY evento UNION ALL SELECT evento, MAX(criado_em) FROM danos GROUP BY evento UNION ALL SELECT evento, atualizado_em FROM eventos_fide) x GROUP BY evento ORDER BY MAX(m) DESC'), 'evento');
$ev = trim((string) ($_GET['evento'] ?? $_POST['evento'] ?? ''));
if ($ev === '') $ev = $eventos[0] ?? 'Evento atual';
$ev = mb_substr($ev, 0, 120);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    fide_salvar($ev, $_POST, $u);
    auditar('fide_salvar', 'eventos_fide', null, $ev);
    header('Location: ' . url('painel/relatorio_evento.php?evento=' . rawurlencode($ev) . '&salvo=1'));
    exit;
}
$fd = fide_dados($ev);
if ($fd['informante_nome'] === '') $fd['informante_nome'] = (string) $u['nome'];
$r = resumo_evento($ev); $h = $r['humanos']; $d = $r['danos'];
$n = fn($t, $g = null) => $g ? (int) ($d[$t][$g] ?? 0) : array_sum($d[$t] ?? []);
$bairrosAf = fide_bairros($ev);
$cobradeRot = COBRADE[$fd['cobrade']] ?? null;
$afetados = $h['pessoas'] + $fd['mortos'] + $fd['feridos'] + $fd['enfermos'] + $fd['desaparecidos'] + $fd['outros_afetados'];

if (($_GET['csv'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="fide-' . slug($ev) . '.csv"'); echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    log_acesso($u, 'familias', null, 'CSV do evento "' . mb_substr($ev, 0, 80) . '"');
    fputcsv($o, ['Bloco', 'Campo', 'Valor', 'Bairro', 'Detalhe'], ';');
    $linha = fn($b, $c, $v, $bairro = '', $det = '') => fputcsv($o, [$b, $c, $v, $bairro, $det], ';');
    $linha('1 Identificação', 'Município', cfg('cidade')); $linha('1 Identificação', 'Evento', $ev);
    $linha('1 Identificação', 'COBRADE', trim($fd['cobrade'] . ' ' . ($cobradeRot ?? ''))); $linha('1 Identificação', 'Data da ocorrência', $fd['data_ocorrencia']);
    $linha('2 Área afetada', 'Descrição', $fd['area']); $linha('2 Área afetada', 'Bairros com registro', implode(', ', $bairrosAf));
    $linha('3 Causas e efeitos', 'Descrição', $fd['descricao']);
    foreach (['mortos' => 'Mortos', 'feridos' => 'Feridos', 'enfermos' => 'Enfermos', 'desaparecidos' => 'Desaparecidos', 'outros_afetados' => 'Outros afetados'] as $k => $rot) $linha('4 Danos humanos', $rot, $fd[$k]);
    $linha('4 Danos humanos', 'Desalojados (pessoas)', $h['desalojadas']); $linha('4 Danos humanos', 'Desabrigados (pessoas)', $h['desabrigadas']); $linha('4 Danos humanos', 'Total de afetados', $afetados);
    $linha('5 Danos materiais', 'Unidades habitacionais danificadas', $n('residencia', 'leve') + $n('residencia', 'grave')); $linha('5 Danos materiais', 'Unidades habitacionais destruídas', $n('residencia', 'destruido'));
    $linha('5 Danos materiais', 'Instalações de saúde danificadas', $fd['saude_danificadas']); $linha('5 Danos materiais', 'Instalações de saúde destruídas', $fd['saude_destruidas']);
    $linha('5 Danos materiais', 'Instalações de ensino danificadas', $fd['ensino_danificadas']); $linha('5 Danos materiais', 'Instalações de ensino destruídas', $fd['ensino_destruidas']);
    $linha('5 Danos materiais', 'Instalações comunitárias danificadas', $n('equipamento', 'leve') + $n('equipamento', 'grave')); $linha('5 Danos materiais', 'Instalações comunitárias destruídas', $n('equipamento', 'destruido'));
    $linha('5 Danos materiais', 'Obras de infraestrutura danificadas', $n('via', 'leve') + $n('via', 'grave') + $n('ponte', 'leve') + $n('ponte', 'grave')); $linha('5 Danos materiais', 'Obras de infraestrutura destruídas', $n('via', 'destruido') + $n('ponte', 'destruido'));
    $linha('6 Danos ambientais', 'Descrição', $fd['ambientais']);
    $linha('7 Prejuízos econômicos', 'Públicos', $fd['prejuizo_publico']); $linha('7 Prejuízos econômicos', 'Privados', $fd['prejuizo_privado']);
    $linha('8 Informante', 'Nome', $fd['informante_nome']); $linha('8 Informante', 'Cargo', $fd['informante_cargo']); $linha('8 Informante', 'Telefone', $fd['informante_telefone']);
    foreach (decifrar_linhas(q_all('SELECT f.*,b.nome bairro FROM familias f LEFT JOIN bairros b ON b.id=f.bairro_id WHERE f.evento=?', [$ev]), 'familias') as $f) $linha('Anexo: famílias', $f['responsavel'], $f['pessoas'] . ' pessoas', (string) $f['bairro'], $f['situacao']);
    foreach (q_all('SELECT d.*,b.nome bairro FROM danos d LEFT JOIN bairros b ON b.id=d.bairro_id WHERE d.evento=?', [$ev]) as $x) $linha('Anexo: danos', $x['tipo'], $x['gravidade'], (string) $x['bairro'], (string) $x['descricao']);
    exit;
}

$campo = function (string $k) use ($fd): string {
    [$rot, $tipo] = FIDE_CAMPOS[$k];
    $v = $fd[$k];
    $in = match ($tipo) {
        'longo' => '<textarea id="f-' . $k . '" name="' . $k . '" rows="3" maxlength="3000">' . e($v) . '</textarea>',
        'num' => '<input id="f-' . $k . '" name="' . $k . '" type="number" min="0" inputmode="numeric" value="' . (int) $v . '">',
        'data' => '<input id="f-' . $k . '" name="' . $k . '" type="date" value="' . e($v) . '">',
        default => '<input id="f-' . $k . '" name="' . $k . '" type="text" maxlength="200" value="' . e($v) . '">',
    };
    return '<div class="campo"><label for="f-' . $k . '">' . e($rot) . '</label>' . $in . '</div>';
};
$ou = fn($v) => ($v === '' || $v === null) ? '<span class="peq">— (preencher)</span>' : nl2br(e((string) $v));
cabecalho(['titulo' => 'Relatório do evento (FIDE)', 'area' => 'painel', 'nav' => 'painel/recuperacao.php']);
?>
<div class="wrap">
  <div class="linha-btn nao-imprimir" style="margin-bottom:12px"><button class="btn btn-laranja" data-imprimir><?= icone('print', 18) ?> Imprimir / Salvar como PDF</button><a class="btn btn-claro" href="?evento=<?= urlencode($ev) ?>&amp;csv=1"><?= icone('download', 18) ?> Exportar CSV</a><a class="btn btn-claro" href="<?= e(url('painel/recuperacao.php')) ?>">Voltar</a>
    <?php if (count($eventos) > 1): ?><form method="get" class="linha-btn"><label for="sel-ev" class="peq">Evento</label><select id="sel-ev" name="evento" data-auto-envio><?php foreach ($eventos as $x): ?><option<?= $x === $ev ? ' selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></form><?php endif; ?></div>
  <?php if (!empty($_GET['salvo'])): ?><p class="caixa-info nao-imprimir" role="status">Dados do FIDE salvos.</p><?php endif; ?>

  <details class="card nao-imprimir" <?= $fd['cobrade'] === '' ? 'open' : '' ?>><summary><strong>Preencher os dados que não saem do sistema</strong></summary>
    <form method="post" class="grade espaco"><?= csrf_campo() ?><input type="hidden" name="evento" value="<?= e($ev) ?>">
      <div class="grade g2">
        <div class="campo"><label for="f-cobrade">Classificação (COBRADE)</label><select id="f-cobrade" name="cobrade"><option value="">Escolha…</option><?php foreach (COBRADE as $cod => $rot): ?><option value="<?= e($cod) ?>"<?= $fd['cobrade'] === $cod ? ' selected' : '' ?>><?= e($cod . ' · ' . $rot) ?></option><?php endforeach; ?><?php if ($fd['cobrade'] !== '' && !$cobradeRot): ?><option selected><?= e($fd['cobrade']) ?></option><?php endif; ?></select><span class="peq">Confira o código no S2iD.</span></div>
        <?= $campo('data_ocorrencia') ?>
      </div>
      <?= $campo('area') ?><?= $campo('descricao') ?>
      <h3>Danos humanos (desalojados e desabrigados vêm do cadastro de famílias)</h3>
      <div class="grade g3"><?= $campo('mortos') ?><?= $campo('feridos') ?><?= $campo('enfermos') ?><?= $campo('desaparecidos') ?><?= $campo('outros_afetados') ?></div>
      <h3>Instalações de saúde e ensino (o resto vem do cadastro de danos)</h3>
      <div class="grade g2"><?= $campo('saude_danificadas') ?><?= $campo('saude_destruidas') ?><?= $campo('ensino_danificadas') ?><?= $campo('ensino_destruidas') ?></div>
      <?= $campo('ambientais') ?><?= $campo('prejuizo_publico') ?><?= $campo('prejuizo_privado') ?>
      <div class="grade g3"><?= $campo('informante_nome') ?><?= $campo('informante_cargo') ?><?= $campo('informante_telefone') ?></div>
      <button class="btn btn-laranja" type="submit">Salvar dados do FIDE</button>
    </form>
  </details>

<div class="folha">
  <p style="margin:0;font-weight:700"><?= e(cfg('orgao')) ?> · <?= e(cfg('cidade')) ?></p>
  <h1>Relatório do evento: <?= e($ev) ?></h1>
  <p class="caixa-aviso">Documento de <strong>apoio ao preenchimento</strong> do FIDE no S2iD, na mesma ordem dos blocos. Não há integração com o S2iD: confira os números e lance no sistema federal.<?= demo_ativo() ? ' Dados fictícios de demonstração.' : '' ?></p>
  <h2>1 · Identificação</h2>
  <table><tr><th>Município</th><td><?= e(cfg('cidade')) ?></td><th>Evento</th><td><?= e($ev) ?></td></tr>
    <tr><th>COBRADE</th><td><?= $fd['cobrade'] !== '' ? e($fd['cobrade'] . ($cobradeRot ? ' · ' . $cobradeRot : '')) : $ou('') ?></td><th>Data da ocorrência</th><td><?= $fd['data_ocorrencia'] ? e(date('d/m/Y', strtotime($fd['data_ocorrencia']))) : $ou('') ?></td></tr></table>
  <h2>2 · Área afetada</h2>
  <table><tr><th style="width:28%">Descrição</th><td><?= $ou($fd['area']) ?></td></tr><tr><th>Bairros com famílias ou danos cadastrados</th><td><?= $bairrosAf ? e(implode(', ', $bairrosAf)) : '—' ?></td></tr></table>
  <h2>3 · Causas e efeitos do desastre</h2>
  <table><tr><td><?= $ou($fd['descricao']) ?></td></tr></table>
  <h2>4 · Danos humanos</h2>
  <table><tr><th>Mortos</th><th>Feridos</th><th>Enfermos</th><th>Desabrigados</th><th>Desalojados</th><th>Desaparecidos</th><th>Outros afetados</th><th>Total de afetados</th></tr>
    <tr><td><?= $fd['mortos'] ?></td><td><?= $fd['feridos'] ?></td><td><?= $fd['enfermos'] ?></td><td><?= $h['desabrigadas'] ?> <span class="peq">(<?= $h['fam_desabrigadas'] ?> famílias)</span></td><td><?= $h['desalojadas'] ?> <span class="peq">(<?= $h['fam_desalojadas'] ?> famílias)</span></td><td><?= $fd['desaparecidos'] ?></td><td><?= $fd['outros_afetados'] ?></td><td><strong><?= $afetados ?></strong></td></tr></table>
  <h2>5 · Danos materiais</h2>
  <table><tr><th>Tipo</th><th>Danificadas</th><th>Destruídas</th></tr>
    <tr><td>Unidades habitacionais</td><td><?= $n('residencia', 'leve') + $n('residencia', 'grave') ?></td><td><?= $n('residencia', 'destruido') ?></td></tr>
    <tr><td>Instalações públicas de saúde</td><td><?= $fd['saude_danificadas'] ?></td><td><?= $fd['saude_destruidas'] ?></td></tr>
    <tr><td>Instalações públicas de ensino</td><td><?= $fd['ensino_danificadas'] ?></td><td><?= $fd['ensino_destruidas'] ?></td></tr>
    <tr><td>Instalações públicas de uso comunitário</td><td><?= $n('equipamento', 'leve') + $n('equipamento', 'grave') ?></td><td><?= $n('equipamento', 'destruido') ?></td></tr>
    <tr><td>Obras de infraestrutura pública (vias e pontes)</td><td><?= $n('via', 'leve') + $n('via', 'grave') + $n('ponte', 'leve') + $n('ponte', 'grave') ?></td><td><?= $n('via', 'destruido') + $n('ponte', 'destruido') ?></td></tr></table>
  <p class="peq">"Danificadas" soma dano leve e grave do cadastro de danos.</p>
  <h2>6 · Danos ambientais</h2>
  <table><tr><td><?= $ou($fd['ambientais']) ?></td></tr></table>
  <h2>7 · Prejuízos econômicos</h2>
  <table><tr><th style="width:28%">Públicos</th><td><?= $ou($fd['prejuizo_publico']) ?></td></tr><tr><th>Privados</th><td><?= $ou($fd['prejuizo_privado']) ?></td></tr></table>
  <h2>8 · Instituição informante</h2>
  <table><tr><th>Órgão</th><td><?= e(cfg('orgao')) ?></td><th>Responsável</th><td><?= $ou($fd['informante_nome']) ?></td></tr><tr><th>Cargo</th><td><?= $ou($fd['informante_cargo']) ?></td><th>Telefone</th><td><?= $ou($fd['informante_telefone']) ?></td></tr></table>
  <h2>Anexo · Famílias por bairro</h2>
  <table><tr><th>Bairro</th><th>Famílias</th><th>Pessoas</th></tr><?php foreach ($r['por_bairro'] as $b): ?><tr><td><?= e($b['nome']) ?></td><td><?= (int) $b['n'] ?></td><td><?= (int) $b['p'] ?></td></tr><?php endforeach; ?><?= $r['por_bairro'] ? '' : '<tr><td colspan="3">—</td></tr>' ?></table>
  <p class="peq">Emitido em <?= e(data_br(agora())) ?> por <?= e(cfg('nome')) ?>.</p>
  <div class="assinatura"><?= e($fd['informante_nome'] ?: 'Responsável pela Defesa Civil') ?><?= $fd['informante_cargo'] ? '<br>' . e($fd['informante_cargo']) : '' ?></div>
</div></div>
<?php rodape();
