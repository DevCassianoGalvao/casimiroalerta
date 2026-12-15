<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login();
$a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { http_response_code(404); exit('Caso não encontrado.'); }
$versoes = q_all('SELECT id,versao,numero,hash,selado_em,criado_em,assinatura_nome FROM vistorias WHERE aviso_id=? ORDER BY versao, id', [$a['id']]);
$selId = (int) ($_GET['v'] ?? 0);
$v = null;
foreach ($versoes as $x) if (!$selId || (int) $x['id'] === $selId) $v = $x;
if ($v && !$v['hash']) laudo_selar((int) $v['id']); // laudo anterior ao selo: sela na primeira abertura
$v = $v ? q_row('SELECT * FROM vistorias WHERE id=?', [$v['id']]) : null;
$doc = $v ? (json_decode((string) $v['conteudo'], true) ?: []) : null;
$conf = $v ? laudo_conferir($v) : null;
$ultima = $versoes ? end($versoes) : null;
$substituida = $v && $ultima && (int) $ultima['id'] !== (int) $v['id'];
$fotosCaso = [];
foreach (q_all('SELECT id,arquivo,origem,oculta FROM aviso_fotos WHERE aviso_id=?', [$a['id']]) as $f) $fotosCaso[(int) $f['id']] = $f;
if ($v) log_acesso($u, 'vistorias', (int) $v['id'], 'abriu o laudo ' . $v['numero']);
$verificar = url_abs('verificar/');
$origens = ['web' => 'site', 'telefone' => 'telefone', 'crise' => 'modo crise', 'simulacao' => 'simulação'];
cabecalho(['titulo' => 'Laudo ' . ($v['numero'] ?? $a['protocolo']), 'area' => 'campo']);
?>
<div class="wrap">
  <div class="linha-btn nao-imprimir" style="margin-bottom:12px"><button class="btn btn-laranja" data-imprimir><?= icone('print', 18) ?> Imprimir / Salvar como PDF</button><a class="btn btn-claro" href="<?= e(url($u['perfil'] === 'agente' ? 'campo/' : 'painel/caso.php?id=' . $a['id'])) ?>">Voltar</a>
    <?php if (count($versoes) > 1): ?><span class="peq">Versões: <?php foreach ($versoes as $x): ?><a href="?id=<?= (int) $a['id'] ?>&amp;v=<?= (int) $x['id'] ?>"<?= (int) $x['id'] === (int) $v['id'] ? ' aria-current="page" style="font-weight:800"' : '' ?>><?= (int) $x['versao'] ?></a> <?php endforeach; ?></span><?php endif; ?></div>
  <?php if ($conf && !$conf['ok']): ?><div class="caixa-perigo nao-imprimir" role="alert"><strong>Atenção: este laudo não passou na conferência.</strong><ul><?php foreach ($conf['problemas'] as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>Avise o coordenador. O registro da auditoria mostra quem mexeu.</div><?php endif; ?>
  <?php if ($substituida): ?><div class="caixa-aviso" role="note"><strong>Versão substituída.</strong> Esta é a versão <?= (int) $v['versao'] ?>. A versão em vigor é a <a href="?id=<?= (int) $a['id'] ?>&amp;v=<?= (int) $ultima['id'] ?>"><?= (int) $ultima['versao'] ?></a>.</div><?php endif; ?>
  <div class="folha">
    <p style="margin:0;font-weight:700"><?= e($doc['orgao'] ?? cfg('orgao')) ?> · <?= e($doc['cidade'] ?? cfg('cidade')) ?></p>
    <?php if (!$doc): ?>
      <h1>Laudo de vistoria · <?= e($a['protocolo']) ?></h1>
      <p>Vistoria ainda não realizada.</p>
    <?php else: $cs = $doc['caso']; $vs = $doc['vistoria']; $as = $doc['assinatura']; ?>
    <h1>Laudo de vistoria nº <?= e($doc['numero']) ?></h1>
    <p class="peq" style="margin-top:-6px">Versão <?= (int) $doc['versao'] ?><?= $doc['substitui'] ? ' · substitui o laudo ' . e($doc['substitui']) : '' ?> · caso <?= e($cs['protocolo']) ?></p>
    <?php if ($doc['motivo_retificacao']): ?><p class="caixa-aviso"><strong>Motivo da nova versão:</strong> <?= e($doc['motivo_retificacao']) ?></p><?php endif; ?>
    <table>
      <tr><th style="width:28%">Tipo de risco</th><td><?= e($cs['categoria']) ?></td></tr>
      <tr><th>Local</th><td><?= e($cs['bairro']) ?><?= $cs['endereco'] ? ' · ' . e($cs['endereco']) : '' ?><br><span class="peq">Coordenadas: <?= e($cs['lat'] . ', ' . $cs['lng']) ?><?= $cs['area_risco'] ? ' · área de risco: ' . e($cs['area_risco']) : '' ?></span></td></tr>
      <tr><th>Aviso recebido em</th><td><?= e(data_br($cs['recebido_em'])) ?> (<?= e($origens[$cs['origem']] ?? $cs['origem']) ?>) · prioridade <?= e($cs['prioridade']) ?></td></tr>
      <tr><th>Relato do morador</th><td><?= !empty($a['descricao_oculta']) ? '<em>Relato oculto pela moderação (o texto original segue guardado no laudo selado).</em>' : e($cs['relato']) ?></td></tr>
      <tr><th>Vistoria realizada em</th><td><?= e(data_br($vs['realizada_em'])) ?></td></tr>
      <tr><th>Checklist</th><td><?php foreach ($vs['checklist'] as $it => $ok): ?>[<?= $ok ? 'x' : ' ' ?>] <?= e($it) ?><br><?php endforeach; ?><?= $vs['checklist'] ? '' : '—' ?></td></tr>
      <tr><th>Laudo</th><td><?= nl2br(e($vs['laudo'])) ?></td></tr>
      <tr><th>Decisão</th><td><strong><?= e($vs['decisao_rotulo']) ?></strong></td></tr>
    </table>
    <?php if ($doc['fotos']): ?><h2>Fotos (<?= count($doc['fotos']) ?>)</h2><div class="fotos"><?php foreach ($doc['fotos'] as $i => $f): $fc = $fotosCaso[$f['id']] ?? null; $st = $conf['fotos'][$f['id']] ?? 'indisponivel'; ?>
      <figure style="margin:0">
        <?php if ($fc && !$fc['oculta'] && $st !== 'indisponivel'): ?><img src="<?= e(foto_url($fc['arquivo'])) ?>" alt="Foto <?= $i + 1 ?> (<?= e($f['origem']) ?>)"><?php else: ?><div class="foto-indisponivel"><?= $fc && $fc['oculta'] ? 'Foto oculta pela moderação' : 'Arquivo não disponível' ?></div><?php endif; ?>
        <figcaption class="peq">Foto <?= $i + 1 ?> · <?= e($f['origem']) ?><?= $st === 'alterada' ? ' · <strong>ALTERADA</strong>' : '' ?><br><span class="hash">SHA-256 <?= e(substr((string) $f['sha256'], 0, 16)) ?>…</span></figcaption>
      </figure><?php endforeach; ?></div><?php endif; ?>
    <div class="assinatura"><?= e($as['nome']) ?><br>Matrícula <?= e($as['matricula'] ?: '—') ?> · <?= e(data_br($as['em'])) ?><br><span class="peq">Assinado eletronicamente com login pessoal no sistema (assinatura eletrônica simples, Lei 14.063/2020).</span></div>
    <div class="selo-laudo">
      <p><strong>Documento selado em <?= e(data_br($doc['selado_em'])) ?>.</strong> Depois do selo o laudo não pode ser alterado; correções geram nova versão.</p>
      <p>Código de verificação: <strong class="codigo-consulta"><?= e($doc['codigo']) ?></strong> · confira em <?= e($verificar) ?></p>
      <p class="hash">SHA-256: <?= e($v['hash']) ?></p>
    </div>
    <?php endif; ?>
    <p class="peq" style="margin-top:20px">Impresso por <?= e(cfg('nome')) ?> em <?= e(data_br(agora())) ?>.<?= demo_ativo() ? ' Dados fictícios de demonstração.' : '' ?></p>
  </div>
</div>
<?php rodape();
