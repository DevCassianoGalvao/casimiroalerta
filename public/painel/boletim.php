<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$h = date('Y-m-d 00:00:00'); $hoje = date('d/m/Y');
$novos = q_all('SELECT a.*,c.nome cat FROM avisos a JOIN categorias c ON c.id=a.categoria_id WHERE a.criado_em>=? AND a.caso_pai_id IS NULL ORDER BY a.criado_em', [$h]);
$vist = q_all('SELECT v.*,a.protocolo FROM vistorias v JOIN avisos a ON a.id=v.aviso_id WHERE v.criado_em>=?', [$h]);
$als = q_all('SELECT * FROM alertas WHERE criado_em>=? AND status<>"teste" ORDER BY criado_em', [$h]);
$in = implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS));
$abertos = q_all("SELECT a.*,c.nome cat FROM avisos a JOIN categorias c ON c.id=a.categoria_id WHERE a.caso_pai_id IS NULL AND a.status IN ($in) ORDER BY FIELD(a.prioridade,'alta','media','monitorar'), a.criado_em");
$enc = (int) q_val('SELECT COUNT(*) FROM avisos WHERE encerrado_em>=?', [$h]);
$cr = crise_estado();
cabecalho(['titulo' => 'Boletim do dia', 'area' => 'painel', 'nav' => 'painel/relatorios.php']);
?>
<div class="wrap"><div class="linha-btn nao-imprimir" style="margin-bottom:12px"><button class="btn btn-laranja" data-imprimir><?= icone('print', 18) ?> Imprimir / Salvar como PDF</button><a class="btn btn-claro" href="<?= e(url('painel/relatorios.php')) ?>">Voltar</a></div>
<div class="folha">
  <p style="margin:0;font-weight:700"><?= e(cfg('orgao')) ?> · <?= e(cfg('cidade')) ?></p>
  <h1>Boletim do dia · <?= e($hoje) ?></h1>
  <p>Emitido às <?= date('H:i') ?>. <?= $cr['ativo'] ? '<strong>MODO CRISE LIGADO: ' . e($cr['titulo']) . '</strong>' : 'Situação normal (modo crise desligado).' ?></p>
  <table><tr><th>Avisos recebidos hoje</th><th>Vistorias feitas</th><th>Alertas enviados</th><th>Casos encerrados hoje</th><th>Casos abertos agora</th></tr>
    <tr><td><?= count($novos) ?></td><td><?= count($vist) ?></td><td><?= count($als) ?></td><td><?= $enc ?></td><td><?= count($abertos) ?></td></tr></table>
  <h2>Alertas enviados hoje</h2>
  <?php if (!$als): ?><p>Nenhum.</p><?php else: ?><table><tr><th>Hora</th><th>Nível</th><th>Alcance</th><th>Assunto</th><th>Enviados</th></tr><?php foreach ($als as $a): ?><tr><td><?= date('H:i', strtotime($a['criado_em'])) ?></td><td><?= e(NIVEIS[$a['nivel']]) ?></td><td><?= $a['alcance'] === 'cidade' ? 'Cidade' : e(implode(', ', alerta_bairros_nomes((int) $a['id']))) ?></td><td><?= e($a['assunto']) ?></td><td><?= (int) $a['total'] ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <h2>Avisos recebidos hoje</h2>
  <?php if (!$novos): ?><p>Nenhum.</p><?php else: ?><table><tr><th>Hora</th><th>Protocolo</th><th>Tipo</th><th>Bairro</th><th>Prioridade</th><th>Status</th></tr><?php foreach ($novos as $a): ?><tr><td><?= date('H:i', strtotime($a['criado_em'])) ?></td><td><?= e($a['protocolo']) ?></td><td><?= e($a['cat']) ?></td><td><?= e(bairro_nome((int) $a['bairro_id'])) ?></td><td><?= e(PRIORIDADES[$a['prioridade']]) ?></td><td><?= e(STATUS[$a['status']]) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <h2>Vistorias de hoje</h2>
  <?php if (!$vist): ?><p>Nenhuma.</p><?php else: ?><table><tr><th>Caso</th><th>Decisão</th><th>Agente</th></tr><?php foreach ($vist as $v): ?><tr><td><?= e($v['protocolo']) ?></td><td><?= e(STATUS[$v['decisao']] ?? $v['decisao']) ?></td><td><?= e($v['assinatura_nome']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  <h2>Casos em aberto (<?= count($abertos) ?>)</h2>
  <table><tr><th>Protocolo</th><th>Tipo</th><th>Bairro</th><th>Prioridade</th><th>Status</th><th>Aberto há</th></tr><?php foreach ($abertos as $a): ?><tr><td><?= e($a['protocolo']) ?></td><td><?= e($a['cat']) ?></td><td><?= e(bairro_nome((int) $a['bairro_id'])) ?></td><td><?= e(PRIORIDADES[$a['prioridade']]) ?></td><td><?= e(STATUS[$a['status']]) ?></td><td><?= e(dur((int) floor((time() - strtotime($a['criado_em'])) / 60))) ?></td></tr><?php endforeach; ?></table>
  <?php if (demo_ativo()): ?><p class="peq" style="margin-top:16px">Dados fictícios de demonstração.</p><?php endif; ?>
</div></div>
<?php rodape();
