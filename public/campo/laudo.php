<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login();
$a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { http_response_code(404); exit('Caso não encontrado.'); }
$v = q_row('SELECT * FROM vistorias WHERE aviso_id=? ORDER BY id DESC LIMIT 1', [$a['id']]);
$c = categoria((int) $a['categoria_id']);
$fotos = q_all('SELECT arquivo,origem FROM aviso_fotos WHERE aviso_id=? ORDER BY origem DESC,id', [$a['id']]);
$area = $a['area_risco_id'] ? q_val('SELECT nome FROM areas_risco WHERE id=?', [$a['area_risco_id']]) : null;
cabecalho(['titulo' => 'Laudo ' . $a['protocolo'], 'area' => 'campo']);
?>
<div class="wrap">
  <div class="linha-btn nao-imprimir" style="margin-bottom:12px"><button class="btn btn-laranja" onclick="window.print()"><?= icone('print', 18) ?> Imprimir / Salvar como PDF</button><a class="btn btn-claro" href="<?= e(url('campo/')) ?>">Voltar</a></div>
  <div class="folha">
    <p style="margin:0;font-weight:700"><?= e(cfg('orgao')) ?> · <?= e(cfg('cidade')) ?></p>
    <h1>Laudo de vistoria · <?= e($a['protocolo']) ?></h1>
    <table>
      <tr><th style="width:28%">Tipo de risco</th><td><?= e($c['nome']) ?></td></tr>
      <tr><th>Local</th><td><?= e(bairro_nome((int) $a['bairro_id'])) ?><?= $a['endereco'] ? ' · ' . e($a['endereco']) : '' ?><br><span class="peq">Coordenadas: <?= e(round((float) $a['lat'], 5) . ', ' . round((float) $a['lng'], 5)) ?><?= $area ? ' · área de risco: ' . e($area) : '' ?></span></td></tr>
      <tr><th>Aviso recebido em</th><td><?= e(data_br($a['criado_em'])) ?> (<?= e(['web' => 'site', 'telefone' => 'telefone', 'crise' => 'modo crise', 'simulacao' => 'simulação'][$a['origem']] ?? $a['origem']) ?>) · prioridade <?= e(PRIORIDADES[$a['prioridade']]) ?></td></tr>
      <tr><th>Relato do morador</th><td><?= e($a['descricao']) ?></td></tr>
      <?php if ($v): $chk = json_decode_arr($v['checklist']); ?>
      <tr><th>Checklist</th><td><?php foreach ($chk as $it => $ok): ?>[<?= $ok ? 'x' : ' ' ?>] <?= e($it) ?><br><?php endforeach; ?></td></tr>
      <tr><th>Laudo</th><td><?= nl2br(e($v['laudo'])) ?></td></tr>
      <tr><th>Decisão</th><td><strong><?= e(STATUS[$v['decisao']] ?? $v['decisao']) ?></strong></td></tr>
      <?php else: ?><tr><th>Vistoria</th><td>Ainda não realizada.</td></tr><?php endif; ?>
    </table>
    <?php if ($fotos): ?><h2>Fotos</h2><div class="fotos"><?php foreach ($fotos as $f): ?><figure style="margin:0"><img src="<?= e(foto_url($f['arquivo'])) ?>" alt="Foto (<?= e($f['origem']) ?>)"><figcaption class="peq"><?= e($f['origem']) ?></figcaption></figure><?php endforeach; ?></div><?php endif; ?>
    <?php if ($v): ?><div class="assinatura"><?= e($v['assinatura_nome']) ?><br>Matrícula <?= e($v['assinatura_matricula']) ?> · <?= e(data_br($v['criado_em'])) ?><br><span class="peq">Assinatura de demonstração (nome e matrícula).</span></div><?php endif; ?>
    <p class="peq" style="margin-top:20px">Documento gerado por <?= e(cfg('nome')) ?> em <?= e(data_br(agora())) ?>. Dados fictícios de demonstração.</p>
  </div>
</div>
<?php rodape();
