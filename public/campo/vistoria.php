<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login();
$a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { http_response_code(404); exit('Caso não encontrado.'); }
$c = categoria((int) $a['categoria_id']);
$itens = json_decode_arr($c['checklist']);
cabecalho(['titulo' => 'Vistoria', 'area' => 'campo', 'js' => ['campo.js']]);
?>
<div class="wrap estreito">
  <p><a href="<?= e(url('campo/')) ?>">← Meus casos</a></p>
  <h1>Vistoria · <?= e($a['protocolo']) ?></h1>
  <p><?= icone($c['icone'], 20) ?> <strong><?= e($c['nome']) ?></strong> · <?= e(bairro_nome((int) $a['bairro_id'])) ?> · <?= emblema_prio($a['prioridade']) ?></p>
  <p class="peq"><?= e($a['descricao']) ?></p>
  <form id="f-vist" class="grade" data-id="<?= (int) $a['id'] ?>">
    <section class="card checklist"><h2>Checklist</h2><?php foreach ($itens as $i => $it): ?><label><input type="checkbox" name="checklist[]" value="<?= e($it) ?>"> <span><?= e($it) ?></span></label><?php endforeach; ?></section>
    <section class="card"><h2>Fotos da vistoria</h2><input id="fotos" type="file" accept="image/*" capture="environment" multiple><div class="previa-fotos" id="previa"></div><p class="dica">As fotos são reduzidas no celular antes do envio.</p></section>
    <section class="card"><h2>Laudo</h2><div class="campo"><label for="laudo">Descreva o que foi encontrado e as providências</label><textarea id="laudo" name="laudo" rows="6"></textarea></div>
      <div class="campo"><label for="decisao">Decisão</label><select id="decisao" name="decisao"><option value="">Escolha…</option><option value="interditado">Interditar</option><option value="monitorar">Monitorar</option><option value="sem_risco">Sem risco</option><option value="encaminhado">Encaminhar a outro órgão</option></select></div></section>
    <section class="card"><h2>Assinatura do agente</h2><div class="grade g2"><div class="campo"><label for="an">Nome</label><input id="an" name="assinatura_nome" type="text" value="<?= e($u['nome']) ?>"></div><div class="campo"><label for="am">Matrícula</label><input id="am" name="assinatura_matricula" type="text" value="<?= e($u['matricula']) ?>"></div></div>
      <p class="dica">Nesta demonstração a assinatura é o nome e a matrícula. Na versão final: assinatura gov.br, se a Prefeitura exigir.</p></section>
    <p class="erro-campo" id="erro" role="alert"></p>
    <button class="btn btn-laranja btn-grande btn-bloco" type="submit">Salvar vistoria e gerar laudo</button>
  </form>
</div>
<?php rodape();
