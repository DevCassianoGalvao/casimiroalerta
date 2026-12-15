<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$a = null; $erro = null; $completo = false;
if (!empty($_GET['t'])) { $a = q_row('SELECT * FROM avisos WHERE token=?', [(string) $_GET['t']]); $completo = (bool) $a; if (!$a) $erro = 'Link de acompanhamento inválido.'; }
$parou = false;
if ($a && $completo && $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && ($_POST['acao'] ?? '') === 'parar_email') {
    q('UPDATE avisos SET notificar_email=0 WHERE id=?', [$a['id']]); $a['notificar_email'] = 0; $parou = true;
}
elseif (!empty($_GET['p'])) {
    if (!limite_uso('protocolo:' . ip_cliente(), 30, 3600)) $erro = 'Muitas consultas deste aparelho. Aguarde um pouco ou use o link de acompanhamento.';
    else {
        $a = q_row('SELECT * FROM avisos WHERE protocolo=?', [strtoupper(trim((string) $_GET['p']))]);
        if ($a && !hash_equals(protocolo_codigo($a['token']), strtoupper(trim((string) ($_GET['c'] ?? ''))))) $a = null;
        if (!$a) $erro = 'Protocolo ou código não conferem. Confira os dois (ex.: CA-2026-000123 e o código de 6 letras e números).';
    }
}
cabecalho(['titulo' => 'Meu protocolo', 'nav' => 'protocolo/', 'mapa' => (bool) ($a && $completo), 'js' => ['cadastro.js', 'protocolo.js']]);
?>
<div class="wrap estreito">
  <h1>Acompanhar um aviso</h1>
  <?php if (!$a): ?>
    <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form class="card" method="get"><div class="campo"><label for="p">Número do protocolo</label><input id="p" name="p" type="text" placeholder="CA-2026-000123" required autocapitalize="characters" value="<?= e((string) ($_GET['p'] ?? '')) ?>"></div>
      <div class="campo"><label for="c">Código de consulta</label><input id="c" name="c" type="text" placeholder="6 letras e números" required autocapitalize="characters" maxlength="6" autocomplete="off"><span class="peq">Aparece junto com o protocolo quando o aviso é registrado.</span></div><button class="btn btn-laranja" type="submit">Consultar</button>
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
    <?php if ($completo && $a['email'] && !$a['contato_apagado_em']): ?>
      <?php if ($parou): ?><p class="aviso-flash flash-ok espaco" role="status">Pronto. Você não recebe mais e-mails sobre este aviso; o andamento continua nesta página.</p>
      <?php elseif ($a['notificar_email']): ?><form method="post" class="espaco"><?= csrf_campo() ?><input type="hidden" name="acao" value="parar_email"><p class="peq">Você recebe por e-mail as mudanças deste aviso. <button class="btn btn-claro btn-peq" type="submit">Parar de receber e-mails</button></p></form><?php endif; ?>
    <?php endif; ?>
    <p class="peq espaco">Esta página atualiza sozinha a cada minuto. <a href="<?= e($_SERVER['REQUEST_URI']) ?>">Atualizar agora</a></p>
  </div>
  <?php endif; ?>
</div>
<?php rodape();
