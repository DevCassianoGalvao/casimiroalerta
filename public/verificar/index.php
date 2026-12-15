<?php
/** Conferência pública de laudo pelo código impresso. Não mostra relato, fotos nem dados do morador. */
require __DIR__ . '/../../app/bootstrap.php';
$cod = laudo_codigo_normalizar((string) ($_GET['c'] ?? ''));
$v = null; $limite = false;
if ($cod !== '') {
    if (!limite_uso('verificar:' . ip_cliente(), 30, 3600)) $limite = true;
    else $v = q_row('SELECT v.*, a.protocolo FROM vistorias v JOIN avisos a ON a.id=v.aviso_id WHERE v.codigo=?', [$cod]);
}
$doc = $v ? (json_decode((string) $v['conteudo'], true) ?: []) : null;
$conf = $v ? laudo_conferir($v) : null;
$vigente = $v ? !q_val('SELECT 1 FROM vistorias WHERE substitui_id=?', [$v['id']]) : false;
cabecalho(['titulo' => 'Conferir laudo', 'area' => 'publico']);
?>
<div class="wrap estreito">
  <h1>Conferir laudo de vistoria</h1>
  <p>Digite o código de verificação impresso no laudo.</p>
  <form method="get" class="linha-btn"><label class="so-leitor" for="c">Código</label><input id="c" name="c" type="text" value="<?= e($cod ?: ($_GET['c'] ?? '')) ?>" placeholder="XXXX-XXXX-XXXX" autocomplete="off" style="max-width:220px"><button class="btn" type="submit">Conferir</button></form>
  <?php if ($limite): ?><p class="caixa-perigo">Muitas consultas seguidas. Tente de novo mais tarde.</p>
  <?php elseif ($cod !== '' && !$v): ?><p class="caixa-perigo" role="alert">Código não encontrado. Confira as letras e os números.</p>
  <?php elseif (isset($_GET['c']) && $cod === ''): ?><p class="caixa-perigo" role="alert">O código tem 12 letras e números.</p>
  <?php elseif ($v): ?>
    <section class="card espaco">
      <p class="<?= $conf['ok'] ? 'caixa-info' : 'caixa-perigo' ?>" role="status"><strong><?= $conf['ok'] ? 'Laudo autêntico: o conteúdo confere com o selo.' : 'Atenção: o conteúdo deste laudo não confere com o selo.' ?></strong></p>
      <div class="rolagem"><table class="tab">
        <tr><th>Laudo</th><td><?= e($v['numero']) ?> · versão <?= (int) $v['versao'] ?> <?= $vigente ? '(em vigor)' : '<strong>(substituído por versão mais nova)</strong>' ?></td></tr>
        <tr><th>Caso</th><td><?= e($v['protocolo']) ?> · <?= e($doc['caso']['categoria'] ?? '') ?> · <?= e($doc['caso']['bairro'] ?? '') ?></td></tr>
        <tr><th>Vistoria</th><td><?= e(data_br($doc['vistoria']['realizada_em'] ?? '')) ?></td></tr>
        <tr><th>Decisão</th><td><?= e($doc['vistoria']['decisao_rotulo'] ?? '') ?></td></tr>
        <tr><th>Assinado por</th><td><?= e($doc['assinatura']['nome'] ?? '') ?></td></tr>
        <tr><th>Selado em</th><td><?= e(data_br($v['selado_em'])) ?></td></tr>
        <tr><th>SHA-256</th><td class="hash"><?= e($v['hash']) ?></td></tr>
      </table></div>
      <p class="peq">Compare estes dados com o papel. O laudo completo fica com a <?= e(cfg('orgao')) ?>.</p>
    </section>
  <?php endif; ?>
</div>
<?php rodape();
