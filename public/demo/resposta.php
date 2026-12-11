<?php
require __DIR__ . '/../../app/bootstrap.php';
$tipo = ($_GET['r'] ?? '') === 'ajuda' ? 'ajuda' : 'seguro';
$envio = q_row('SELECT e.*, i.email AS iemail FROM alerta_envios e JOIN inscritos i ON i.id=e.inscrito_id WHERE e.token=?', [(string) ($_GET['t'] ?? '')]);
cabecalho(['titulo' => $tipo === 'ajuda' ? 'Preciso de ajuda' : 'Estou seguro', 'js' => ['resposta.js']]);
?>
<div class="wrap estreito"><div class="card" id="resp" data-tipo="<?= e($tipo) ?>" data-t="<?= e($_GET['t'] ?? '') ?>">
<?php if (!$envio): ?><h1>Link inválido</h1><p>Este link não é válido. Em emergência ligue 199 ou 193.</p>
<?php else: ?>
  <h1><?= $tipo === 'ajuda' ? 'Pedir ajuda à Defesa Civil' : 'Confirmar: estou seguro' ?></h1>
  <p><?= $tipo === 'ajuda' ? 'Vamos enviar a sua localização com <strong>prioridade alta</strong>. Em risco de vida, ligue <a href="tel:199">199</a> ou <a href="tel:193">193</a>.' : 'Avisamos a Defesa Civil que você está em segurança.' ?></p>
  <div class="campo"><label for="tel">Telefone para contato</label><input id="tel" type="tel" autocomplete="tel"></div>
  <p class="peq" id="gps">Pedindo a localização do celular…</p>
  <div class="campo oculto" id="bb"><label for="bairro">Escolha o seu bairro:</label><select id="bairro"></select></div>
  <button class="btn btn-grande <?= $tipo === 'ajuda' ? 'btn-ajuda' : 'btn-seguro' ?>" id="enviar" type="button"><?= $tipo === 'ajuda' ? 'Enviar pedido de ajuda' : 'Confirmar que estou seguro' ?></button>
  <p id="ok" class="caixa-info oculto espaco" role="status"></p>
<?php endif; ?></div></div>
<?php rodape();
