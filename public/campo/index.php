<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login();
$in = implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS));
$todos = $u['perfil'] !== 'agente' && !empty($_GET['todos']);
$sql = "SELECT * FROM avisos WHERE caso_pai_id IS NULL AND status IN ($in) AND " . ($todos ? '1=1' : 'agente_id=?') . " ORDER BY FIELD(prioridade,'alta','media','monitorar'), criado_em";
$casos = $todos ? q_all($sql) : q_all($sql, [$u['id']]);
cabecalho(['titulo' => 'Meus casos', 'area' => 'campo', 'js' => ['campo.js']]);
?>
<div class="wrap estreito">
  <h1>Meus casos</h1>
  <p class="suave"><?= e($u['nome']) ?> · <?= count($casos) ?> caso(s) <?= $todos ? 'atribuídos a agentes' : 'atribuídos a você' ?>.
    <?php if ($u['perfil'] !== 'agente'): ?><a href="?<?= $todos ? '' : 'todos=1' ?>"><?= $todos ? 'ver só os meus' : 'ver os de todos' ?></a><?php endif; ?></p>
  <?php if (!$casos): ?><div class="caixa-info">Nenhum caso atribuído no momento. A coordenação atribui os casos pelo painel.</div><?php endif; ?>
  <div class="grade">
  <?php foreach ($casos as $a): $c = categoria((int) $a['categoria_id']); $ll = $a['lat'] . ',' . $a['lng']; ?>
    <article class="card">
      <div class="fila-topo"><?= emblema_prio($a['prioridade']) ?> <?= emblema_status($a['status']) ?> <?php if ($a['area_risco_id']): ?><span class="etiqueta etiqueta-area">Área de risco</span><?php endif; ?></div>
      <h2><?= icone($c['icone'], 24) ?> <?= e($c['nome']) ?></h2>
      <p><?= e(bairro_nome((int) $a['bairro_id'])) ?><?= $a['endereco'] ? ' · ' . e($a['endereco']) : '' ?></p>
      <p class="peq"><?= e(mb_substr(aviso_relato($a), 0, 160)) ?></p>
      <div class="linha-btn">
        <a class="btn btn-claro btn-peq" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($ll) ?>"><?= icone('route', 16) ?> Google Maps</a>
        <a class="btn btn-claro btn-peq" target="_blank" rel="noopener" href="https://waze.com/ul?ll=<?= e($ll) ?>&navigate=yes">Waze</a>
        <?php if ($a['status'] !== 'equipe_a_caminho'): ?><button class="btn btn-claro btn-peq" type="button" data-caminho="<?= (int) $a['id'] ?>">Estou a caminho</button><?php endif; ?>
        <a class="btn btn-laranja btn-peq" href="<?= e(url('campo/vistoria.php?id=' . $a['id'])) ?>"><?= icone('camera', 16) ?> Vistoriar</a>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</div>
<?php rodape();
