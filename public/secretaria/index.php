<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$a = q_row('SELECT * FROM avisos WHERE secretaria_token=? AND (secretaria_token_expira_em IS NULL OR secretaria_token_expira_em > NOW())', [(string) ($_GET['t'] ?? '')]);
cabecalho(['titulo' => 'Caso encaminhado', 'area' => 'simples', 'js' => ['secretaria.js']]);
?>
<div class="wrap estreito">
<?php if (!$a): ?><div class="card"><h1>Link inválido</h1><p>Peça um novo link à Defesa Civil.</p></div>
<?php else: $c = categoria((int) $a['categoria_id']); $fotos = q_all('SELECT arquivo FROM aviso_fotos WHERE aviso_id=?', [$a['id']]); $hist = q_all('SELECT * FROM aviso_historico WHERE aviso_id=? AND publico=1 ORDER BY id DESC', [$a['id']]); ?>
  <div class="card" id="sec" data-t="<?= e($a['secretaria_token']) ?>">
    <p class="peq">Secretaria de <strong><?= e($a['secretaria']) ?></strong> · Defesa Civil de Casimiro de Abreu</p>
    <h1><?= icone($c['icone'], 28) ?> <?= e($c['nome']) ?></h1>
    <p><strong><?= e($a['protocolo']) ?></strong> · <?= e(bairro_nome((int) $a['bairro_id'])) ?><?= $a['endereco'] ? ' · ' . e($a['endereco']) : '' ?> · situação atual: <strong><?= e($a['secretaria_status']) ?></strong></p>
    <p><?= e($a['descricao']) ?></p>
    <?php if ($fotos): ?><div class="fotos"><?php foreach ($fotos as $f): ?><img src="<?= e(foto_url($f['arquivo'])) ?>" alt="Foto do caso"><?php endforeach; ?></div><?php endif; ?>
    <p class="espaco"><a class="btn btn-claro btn-peq" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= e($a['lat'] . ',' . $a['lng']) ?>"><?= icone('pin', 16) ?> Ver no mapa</a></p>
    <h2 class="espaco">Atualizar o caso</h2>
    <div class="campo"><label for="sit">Situação</label><select id="sit"><?php foreach (['Recebido', 'Em andamento', 'Resolvido'] as $s): ?><option <?= $s === $a['secretaria_status'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label for="msg">Mensagem ao morador (aparece no protocolo)</label><textarea id="msg" rows="3"></textarea></div>
    <button class="btn btn-laranja" id="env" type="button">Enviar atualização</button>
    <h2 class="espaco">Andamento</h2><ol class="linha hist"><?php foreach ($hist as $h): ?><li><time><?= e(data_br($h['criado_em'])) ?></time><?= e($h['detalhe']) ?></li><?php endforeach; ?></ol>
  </div>
<?php endif; ?></div>
<?php rodape();
