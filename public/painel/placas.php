<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$areas = areas_risco();
cabecalho(['titulo' => 'Placas com QR Code', 'area' => 'painel', 'nav' => 'painel/prevencao.php', 'qr' => true, 'js' => ['placas.js']]);
?>
<div class="wrap">
  <div class="cab-pagina nao-imprimir"><div><h1>Placas das áreas de risco</h1><p class="suave">Cada placa tem um QR Code que abre o aviso com o local já preenchido e divulga o cadastro de alertas.</p></div><button class="btn btn-laranja" data-imprimir><?= icone('print', 18) ?> Imprimir todas</button></div>
  <div class="grade g2" id="placas">
  <?php foreach ($areas as $a): $link = url_abs('aviso/?area=' . $a['slug']); ?>
    <article class="card placa" style="text-align:center;break-inside:avoid;border:4px solid var(--azul)">
      <div style="background:var(--vermelho);color:#fff;font-weight:800;letter-spacing:.06em;padding:8px;border-radius:8px">ÁREA DE RISCO</div>
      <h2 style="margin:12px 0 4px"><?= e($a['nome']) ?></h2>
      <p style="margin:0 0 8px"><strong>Viu rachadura, barranco cedendo, rio subindo ou alagamento?</strong><br>Aponte a câmera do celular e avise a Defesa Civil.</p>
      <div class="qr" data-link="<?= e($link) ?>" style="width:220px;margin:0 auto"></div>
      <p class="peq" style="word-break:break-all;margin:6px 0"><?= e($link) ?></p>
      <p style="margin:6px 0"><strong>Receba alertas do seu bairro:</strong> <?= e(url_abs('alertas/')) ?><br>Alerta oficial por SMS: <strong><?= e(cfg('telefones.sms_idap')) ?></strong> (IDAP)</p>
      <p style="background:var(--vermelho);color:#fff;font-weight:800;padding:8px;border-radius:8px;margin:8px 0 0">EMERGÊNCIA: 199 · 193</p>
      <p class="peq"><?= demo_ativo() ? 'Placa de demonstração · ' : '' ?><?= e(cfg('orgao')) ?></p>
    </article>
  <?php endforeach; ?>
  </div>
</div>
<?php rodape();
