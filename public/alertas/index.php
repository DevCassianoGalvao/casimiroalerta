<?php
require __DIR__ . '/../../app/bootstrap.php';
$al = q_all('SELECT a.*, (SELECT GROUP_CONCAT(b.nome SEPARATOR ", ") FROM alerta_bairros ab JOIN bairros b ON b.id=ab.bairro_id WHERE ab.alerta_id=a.id) AS bairros_txt FROM alertas a WHERE a.status IN ("enviado","retificado","cancelado") ORDER BY a.criado_em DESC LIMIT 40');
cabecalho(['titulo' => 'Mural de alertas', 'nav' => 'alertas/', 'js' => ['cadastro.js']]);
?>
<div class="wrap estreito">
  <h1>Mural de alertas</h1>
  <p>Todos os alertas enviados pela Defesa Civil ficam publicados aqui.</p>
  <div class="grade g2">
    <div class="card"><h2><?= icone('mail', 22) ?> Alertas por e-mail</h2><p>Receba avisos do seu bairro. Gratuito, e você sai quando quiser.</p><button class="btn btn-laranja" type="button" data-abrir-cadastro>Quero receber alertas</button></div>
    <div class="card"><h2><?= icone('phone', 22) ?> Alerta oficial: SMS <?= e(cfg('telefones.sms_idap')) ?></h2><p>O alerta oficial chega por SMS, WhatsApp e TV (IDAP).</p><a class="btn btn-claro" href="<?= e(url('alertas/sms.php')) ?>">Como se cadastrar</a></div>
  </div>
  <p class="caixa-aviso espaco"><?= e(cfg('aviso_email')) ?></p>
  <div class="grade espaco">
  <?php foreach ($al as $a): $cancel = $a['status'] === 'cancelado'; ?>
    <article class="card alerta-ativo nivel-b-<?= e($a['nivel']) ?>" style="<?= $cancel ? 'opacity:.7' : '' ?>">
      <div class="alerta-meta"><?= emblema_nivel($a['nivel']) ?> <span><?= e(data_br($a['criado_em'])) ?></span> <span>· <?= $a['alcance'] === 'cidade' ? 'Cidade inteira' : e($a['bairros_txt']) ?></span>
        <?php if ($cancel): ?><span class="etiqueta">CANCELADO</span><?php elseif ($a['status'] === 'retificado'): ?><span class="etiqueta">RETIFICADO por novo alerta</span><?php endif; ?></div>
      <h3 style="<?= $cancel ? 'text-decoration:line-through' : '' ?>"><?= e($a['assunto']) ?></h3>
      <div class="corpo-alerta" id="m<?= (int) $a['id'] ?>"><?= e($a['corpo']) ?></div>
      <div><button class="btn btn-claro btn-peq" type="button" data-ouvir="#m<?= (int) $a['id'] ?>"><?= icone('volume', 16) ?> Ouvir</button></div>
    </article>
  <?php endforeach; ?>
  </div>
</div>
<?php rodape();
