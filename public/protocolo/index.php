<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$a = null; $erro = null; $completo = false;
if (!empty($_GET['t'])) { $a = q_row('SELECT * FROM avisos WHERE token=?', [(string) $_GET['t']]); $completo = (bool) $a; if (!$a) $erro = 'Link de acompanhamento inválido.'; }
elseif (!empty($_GET['p'])) { $a = q_row('SELECT * FROM avisos WHERE protocolo=?', [strtoupper(trim((string) $_GET['p']))]); if (!$a) $erro = 'Protocolo não encontrado. Confira o número (ex.: CA-2026-000123).'; }
cabecalho(['titulo' => 'Meu protocolo', 'nav' => 'protocolo/', 'mapa' => (bool) ($a && $completo), 'js' => ['cadastro.js']]);
?>
<div class="wrap estreito">
  <h1>Acompanhar um aviso</h1>
  <?php if (!$a): ?>
    <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form class="card" method="get"><div class="campo"><label for="p">Número do protocolo</label><input id="p" name="p" type="text" placeholder="CA-2026-000123" required autocapitalize="characters"></div><button class="btn btn-laranja" type="submit">Consultar</button>
      <p class="dica espaco">Dica: use o link que apareceu quando você enviou o aviso para ver todos os detalhes.</p></form>
  <?php else:
    $cat = categoria((int) $a['categoria_id']);
    $hist = q_all('SELECT acao,detalhe,autor,criado_em FROM aviso_historico WHERE aviso_id=? AND publico=1 ORDER BY id', [$a['id']]);
    $fotos = $completo ? q_all('SELECT arquivo FROM aviso_fotos WHERE aviso_id=? ORDER BY id', [$a['id']]) : [];
    $pai = $a['caso_pai_id'] ? q_row('SELECT protocolo FROM avisos WHERE id=?', [$a['caso_pai_id']]) : null;
  ?>
  <div class="card">
    <div class="alerta-meta"><?= icone($cat['icone'], 22) ?> <strong><?= e($cat['nome']) ?></strong> · <?= emblema_status($a['status']) ?></div>
    <div class="protocolo-grande espaco"><?= e($a['protocolo']) ?></div>
    <p class="peq espaco">Registrado em <?= e(data_br($a['criado_em'])) ?> · Bairro: <?= e(bairro_nome((int) $a['bairro_id'])) ?><?= $pai ? ' · Somado ao caso ' . e($pai['protocolo']) : '' ?></p>
    <?php if ($a['resposta_publica']): ?><div class="resposta espaco"><strong>Resposta da Defesa Civil</strong><br><?= e($a['resposta_publica']) ?></div><?php endif; ?>
    <?php if ($a['secretaria']): ?><p class="caixa-info espaco">Encaminhado à secretaria de <strong><?= e($a['secretaria']) ?></strong><?= $a['secretaria_status'] ? ' · situação: ' . e($a['secretaria_status']) : '' ?>.</p><?php endif; ?>
    <h2 class="espaco">Andamento</h2>
    <ol class="linha" id="linha"><?php foreach ($hist as $h): ?><li><time><?= e(data_br($h['criado_em'])) ?></time><?= e($h['detalhe']) ?></li><?php endforeach; ?></ol>
    <?php if ($completo): ?>
      <h2 class="espaco">Seu aviso</h2>
      <p><?= e($a['descricao']) ?></p>
      <?php if ($fotos): ?><div class="fotos"><?php foreach ($fotos as $f): ?><img src="<?= e(foto_url($f['arquivo'])) ?>" alt="Foto enviada no aviso" loading="lazy"><?php endforeach; ?></div><?php endif; ?>
      <div id="mapa-prot" class="mapa espaco" style="height:260px" data-lat="<?= e($a['lat']) ?>" data-lng="<?= e($a['lng']) ?>"></div>
    <?php endif; ?>
    <p class="peq espaco">Esta página atualiza sozinha a cada minuto. <a href="<?= e($_SERVER['REQUEST_URI']) ?>">Atualizar agora</a></p>
  </div>
  <script>
    (function(){ const m = document.getElementById('mapa-prot'); window.addEventListener('load', function(){ if(m && window.CA && CA.mapa){ const lat=+m.dataset.lat,lng=+m.dataset.lng; const mp=CA.mapa('mapa-prot',{lat:lat,lng:lng,zoom:16}); if(mp) L.marker([lat,lng],{icon:CA.pino('alta')}).addTo(mp); } setTimeout(function(){ location.reload(); }, 60000); }); })();
  </script>
  <?php endif; ?>
</div>
<?php rodape();
