<?php
require __DIR__ . '/../../app/bootstrap.php';
$tok = (string) cfg('sala_token', '');
$porToken = $tok !== '' && hash_equals($tok, (string) ($_GET['t'] ?? ''));
if (!$porToken) exigir_login(['coordenador', 'operador']);
cabecalho(['titulo' => 'Sala de situação', 'area' => 'sala', 'sem_nav' => true, 'sem_emergencia' => true, 'classe' => 'sala', 'mapa' => true, 'js' => ['sala.js']]);
?>
<div class="sala" id="sala" data-t="<?= e($porToken ? $tok : '') ?>">
  <div class="sala-topo"><div><h1 style="margin:0"><?= icone('escudo', 30) ?> Sala de situação · <?= e(cfg('orgao')) ?></h1><div id="banner-crise"></div></div>
    <div style="text-align:right"><div class="relogio" id="relogio">--:--</div><a class="peq" style="color:#C3D3E5" href="<?= e(url('painel/')) ?>">← painel</a></div></div>
  <div class="indicadores" id="s-ind"></div>
  <div class="sala-grade">
    <div id="mapa" class="mapa" aria-label="Mapa ao vivo"></div>
    <div class="sala-col" tabindex="0" role="region" aria-label="Casos e alertas">
      <section class="card"><h3>Alertas ativos</h3><div id="s-alertas"></div></section>
      <section class="card"><h3>Fila do plantão</h3><div class="fila" id="s-fila" style="max-height:none"></div></section>
      <section class="card"><h3>Abrigos e pontos de apoio</h3><div id="s-pontos"></div></section>
      <?php if (chuva_disponivel()): ?><section class="card"><h3>Chuva acumulada (simulada)</h3><div id="s-chuva"></div></section><?php endif; ?>
    </div>
  </div>
</div>
<?php rodape(['area' => 'sala', 'sem_emergencia' => true]);
