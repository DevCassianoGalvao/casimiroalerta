<?php
require __DIR__ . '/../app/bootstrap.php';
require_once APP_ROOT . '/app/api/publico.php';
$crise = crise_estado();
$emCrise = (bool) $crise['ativo'];
$ativos = alertas_ativos();
cabecalho(['titulo' => $emCrise ? 'Situação de emergência' : null, 'nav' => '', 'mapa' => true, 'qr' => false, 'js' => ['home.js', 'cadastro.js']]);

function bloco_alertas(array $ativos): void { foreach ($ativos as $a): ?>
  <article class="card alerta-ativo nivel-b-<?= e($a['nivel']) ?>" id="al<?= (int) $a['id'] ?>">
    <div class="alerta-meta"><?= emblema_nivel($a['nivel']) ?> <span><?= e(data_br($a['criado_em'])) ?></span> <span>· <?= $a['alcance'] === 'cidade' ? 'Cidade inteira' : e(implode(', ', $a['bairros'])) ?></span></div>
    <h3><?= e($a['assunto']) ?></h3>
    <div class="corpo-alerta" id="alc<?= (int) $a['id'] ?>"><?= e($a['corpo']) ?></div>
    <div><button class="btn btn-claro btn-peq" type="button" data-ouvir="#alc<?= (int) $a['id'] ?>"><?= icone('volume', 16) ?> Ouvir</button></div>
  </article>
<?php endforeach; }

if ($emCrise):
    $pontos = q_all('SELECT * FROM pontos_apoio ORDER BY tipo, nome');
    $sit = ['vagas' => ['Vagas', 'lot-vagas', ''], 'quase' => ['Quase lotado', 'lot-quase', 'q'], 'lotado' => ['Lotado', 'lot-lotado', 'l']];
?>
<div class="crise-topo n-<?= e($crise['nivel']) ?>" role="alert">
  <div class="wrap">
    <?= emblema_nivel($crise['nivel']) ?>
    <h1><?= e($crise['titulo']) ?></h1>
    <p style="max-width:70ch;font-size:1.08rem"><?= e($crise['texto']) ?></p>
    <p class="peq" style="color:inherit">Atualizado <?= e(tempo_rel($crise['atualizado_em'])) ?>. Em risco imediato ligue <a href="tel:199" style="color:inherit;font-weight:800">199</a> ou <a href="tel:193" style="color:inherit;font-weight:800">193</a>. Alerta oficial por SMS: <strong><?= e(cfg('telefones.sms_idap')) ?></strong> (IDAP).</p>
  </div>
</div>
<div class="wrap" id="modo-crise" data-hash="">
  <div class="grade g2 espaco">
    <button class="btn btn-grande btn-seguro" type="button" data-crise="seguro"><?= icone('check', 22) ?> Estou seguro</button>
    <button class="btn btn-grande btn-ajuda" type="button" data-crise="ajuda"><?= icone('help', 22) ?> Preciso de ajuda</button>
  </div>
  <p class="peq">“Preciso de ajuda” envia a sua localização para a Defesa Civil, com prioridade alta. Em risco de vida, ligue 199 ou 193.</p>

  <section class="espaco"><h2>Mapa da emergência</h2>
    <div id="mapa" class="mapa mapa-alto" data-modo="crise"></div>
    <div class="legenda" aria-hidden="false"><span><i style="background:#1B6E3C"></i>Ponto de apoio com vagas</span><span><i style="background:#C99700"></i>Quase lotado</span><span><i style="background:#B3261E"></i>Lotado</span><span><i style="background:#B3261E;height:4px;width:18px"></i>Rua interditada</span><span><i style="background:#1D4E89;height:4px;width:18px"></i>Rota recomendada</span></div>
  </section>

  <section class="espaco"><h2>Pontos de apoio e abrigos</h2>
    <div class="grade g2" id="lista-pontos">
    <?php foreach ($pontos as $p): if ($p['tipo'] === 'doacao') continue; $s = lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao']); [$rot, $cls, $b] = $sit[$s]; $pc = $p['capacidade'] > 0 ? min(100, round($p['ocupacao'] / $p['capacidade'] * 100)) : 0; ?>
      <div class="card" data-ponto="<?= (int) $p['id'] ?>">
        <div class="fila-topo"><strong><?= e($p['nome']) ?></strong><span class="lotacao <?= $cls ?>"><?= $rot ?></span></div>
        <div class="peq"><?= e($p['endereco']) ?> · <?= $p['tipo'] === 'abrigo' ? 'Abrigo' : 'Ponto de apoio' ?></div>
        <div class="barra <?= $b ?>" style="margin:8px 0" aria-hidden="true"><i style="width:<?= $pc ?>%"></i></div>
        <div class="peq"><?= (int) $p['ocupacao'] ?> de <?= (int) $p['capacidade'] ?> vagas ocupadas · Atualizado <?= e(tempo_rel($p['atualizado_em'])) ?></div>
        <a class="btn btn-claro btn-peq espaco" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($p['lat'] . ',' . $p['lng']) ?>"><?= icone('route', 16) ?> Como chegar</a>
      </div>
    <?php endforeach; ?>
    </div>
  </section>

  <div class="grade g2 espaco">
    <section class="card"><h2><?= icone('abrigo', 22) ?> Onde doar</h2><p style="white-space:pre-line"><?= e($crise['doar']) ?></p></section>
    <section class="card"><h2><?= icone('user', 22) ?> Seja voluntário</h2><p style="white-space:pre-line"><?= e($crise['voluntario']) ?></p></section>
  </div>

  <?php if ($ativos): ?><section class="espaco"><h2>Alertas ativos</h2><div class="grade"><?php bloco_alertas($ativos); ?></div></section><?php endif; ?>
  <section class="espaco linha-btn"><a class="btn btn-laranja" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 20) ?> Avisar outro risco</a><a class="btn btn-claro" href="<?= e(url('guia/')) ?>"><?= icone('shield', 20) ?> O que fazer agora</a><a class="btn btn-claro" href="<?= e(url('alertas/sms.php')) ?>">Cadastro no SMS 40199</a></div>
</div>

<?php else: ?>
<section class="heroi"><div class="wrap">
  <h1>Viu um risco? Avise a Defesa Civil.</h1>
  <p>Mande a localização e uma foto pelo celular, receba o protocolo e acompanhe a resposta. Receba também alertas do seu bairro por e-mail.</p>
  <div class="linha-btn">
    <a class="btn btn-laranja btn-grande" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 22) ?> Avisar um risco</a>
    <button class="btn btn-claro btn-grande" type="button" data-abrir-cadastro><?= icone('bell', 22) ?> Receber alertas</button>
  </div>
</div></section>

<div class="wrap">
  <?php if ($ativos): ?><section class="espaco" aria-labelledby="h-al"><h2 id="h-al">Alertas ativos agora</h2><div class="grade"><?php bloco_alertas($ativos); ?></div></section>
  <?php else: ?><div class="caixa-info espaco"><strong>Nenhum alerta ativo neste momento.</strong> A Defesa Civil monitora o tempo e os rios. Se perceber qualquer sinal de risco, avise.</div><?php endif; ?>

  <section class="espaco"><h2>Mapa de alertas e áreas de risco</h2>
    <div id="mapa" class="mapa mapa-alto" data-modo="normal"></div>
    <div class="legenda"><span><i style="background:#1D4E89;opacity:.5"></i>Bairro com alerta informativo</span><span><i style="background:#FFC83D"></i>Atenção</span><span><i style="background:#F28C28"></i>Alerta</span><span><i style="background:#B3261E"></i>Máximo</span><span><i style="background:#B3261E;opacity:.4;border:1px dashed #7A1F18"></i>Área de risco</span></div>
    <p class="peq">Limites de bairros e áreas de risco <strong>ilustrativos</strong>, para demonstração. O mapa não mostra avisos individuais de moradores.</p>
  </section>

  <section class="espaco grade g2">
    <div class="card"><h2>Como funciona</h2>
      <ol class="passos"><li><span><strong>Escolha o tipo de risco</strong><br>barranco, árvore, rio, alagamento…</span></li><li><span><strong>Marque o local e mande uma foto</strong><br>o GPS do celular ajuda.</span></li><li><span><strong>Guarde o protocolo</strong><br>e acompanhe a resposta da Defesa Civil.</span></li></ol></div>
    <div class="card"><h2><?= icone('phone', 22) ?> Alerta oficial no celular</h2>
      <p>A Defesa Civil envia alertas oficiais por <strong>SMS, WhatsApp e TV</strong> pelo sistema nacional IDAP. Cadastre o seu CEP mandando um SMS para <strong style="font-size:1.4rem;color:var(--azul)"><?= e(cfg('telefones.sms_idap')) ?></strong>.</p>
      <div class="linha-btn"><a class="btn btn-claro" href="<?= e(url('alertas/sms.php')) ?>">Passo a passo e QR Code</a><a class="btn btn-claro" href="<?= e(url('alertas/')) ?>">Mural de alertas</a></div>
      <p class="peq espaco"><?= e(cfg('aviso_email')) ?></p></div>
  </section>
</div>
<?php endif;
rodape(); ?>
