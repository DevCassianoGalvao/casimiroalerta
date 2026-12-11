<?php
require __DIR__ . '/../../app/bootstrap.php';
$n = cfg('telefones.sms_idap');
cabecalho(['titulo' => 'Cadastro no SMS ' . $n, 'nav' => 'alertas/', 'qr' => true, 'js' => ['sms.js']]);
?>
<div class="wrap estreito">
  <h1>Alerta oficial no celular: SMS <?= e($n) ?></h1>
  <p>O <strong>IDAP</strong> (Interface de Divulgação de Alertas Públicos) é o sistema nacional da Defesa Civil. É por ele que a Defesa Civil de Casimiro de Abreu envia alertas oficiais por <strong>SMS, WhatsApp, Telegram, TV por assinatura e cell broadcast</strong>.</p>
  <div class="card">
    <h2>Como se cadastrar (gratuito)</h2>
    <ol class="passos">
      <li><span>Abra as mensagens (SMS) do seu celular.</span></li>
      <li><span>Escreva o <strong>CEP</strong> da sua casa (só números) e envie para <strong style="font-size:1.4rem"><?= e($n) ?></strong>.</span></li>
      <li><span>Pronto: você passa a receber os alertas da sua região. Para cadastrar outro endereço (trabalho, escola), repita com o outro CEP.</span></li>
    </ol>
    <div class="centro espaco"><div id="qr" style="width:220px;margin:0 auto" data-sms="sms:<?= e($n) ?>"></div><p class="peq">Aponte a câmera para abrir o SMS já endereçado ao <?= e($n) ?> (celulares compatíveis).</p>
      <a class="btn btn-laranja btn-grande" href="sms:<?= e($n) ?>">Abrir SMS para <?= e($n) ?></a></div>
  </div>
  <p class="caixa-info espaco">O <strong><?= e(cfg('nome')) ?></strong> <em>complementa</em> o IDAP: traz o detalhe do seu bairro por e-mail e permite avisar riscos. <button class="btn btn-claro btn-peq" type="button" data-abrir-cadastro>Cadastrar meu e-mail</button></p>
  <p class="peq"><?= e(cfg('aviso_email')) ?></p>
</div>
<?php rodape(['js' => ['sms.js', 'cadastro.js']]);
