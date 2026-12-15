<?php
require __DIR__ . '/../app/bootstrap.php';
require_once APP_ROOT . '/app/api/publico.php';
require_once APP_ROOT . '/app/lib/arte.php';
$crise = crise_estado();
$emCrise = (bool) $crise['ativo'];
$ativos = alertas_ativos();
cabecalho(['titulo' => $emCrise ? 'Situação de emergência' : null, 'nav' => '', 'mapa' => true, 'qr' => false, 'js' => ['home.js', 'cadastro.js']]);

function bloco_alertas(array $ativos): void { foreach ($ativos as $a): ?>
  <article class="card alerta-ativo nivel-b-<?= e($a['nivel']) ?>" id="al<?= (int) $a['id'] ?>">
    <div class="alerta-meta"><?= emblema_nivel($a['nivel']) ?> <span><?= icone('clock', 15) ?> <?= e(data_br($a['criado_em'])) ?></span> <span><?= icone('pin', 15) ?> <?= $a['alcance'] === 'cidade' ? 'Cidade inteira' : e(implode(', ', $a['bairros'])) ?></span></div>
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
    <h1 class="sem-marca"><?= e($crise['titulo']) ?></h1>
    <p style="max-width:70ch;font-size:1.125rem"><?= e($crise['texto']) ?></p>
    <p class="peq">Atualizado <?= e(tempo_rel($crise['atualizado_em'])) ?>. Em risco imediato ligue <a href="tel:199" style="color:inherit;font-weight:800">199</a> ou <a href="tel:193" style="color:inherit;font-weight:800">193</a>. Alerta oficial por SMS: <strong><?= e(cfg('telefones.sms_idap')) ?></strong> (IDAP). Internet lenta? Abra a <a href="<?= e(url('crise.html')) ?>" style="color:inherit;font-weight:800">versão leve</a>.</p>
  </div>
</div>
<div class="wrap" id="modo-crise" data-hash="">
  <div class="grade g2 espaco">
    <button class="btn btn-grande btn-seguro" type="button" data-crise="seguro"><?= icone('check', 22) ?> Estou seguro</button>
    <button class="btn btn-grande btn-ajuda" type="button" data-crise="ajuda"><?= icone('help', 22) ?> Preciso de ajuda</button>
  </div>
  <p class="peq">“Preciso de ajuda” envia a sua localização para a Defesa Civil, com prioridade alta. Em risco de vida, ligue 199 ou 193.</p>

  <section class="secao"><h2>Mapa da emergência</h2>
    <div id="mapa" class="mapa mapa-alto" data-modo="crise"></div>
    <div class="legenda" aria-hidden="false"><span><i style="background:#1B6E3C;border-radius:4px"></i>Ponto de apoio com vagas</span><span><i style="background:#C99700;border-radius:4px"></i>Quase lotado</span><span><i style="background:#B3261E;border-radius:4px"></i>Lotado</span><span><i style="background:#B3261E;height:4px;width:18px"></i>Rua interditada</span><span><i style="background:#1D4E89;height:4px;width:18px"></i>Rota recomendada</span></div>
  </section>

  <section class="secao"><h2>Pontos de apoio e abrigos</h2>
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

  <?php if ($ativos): ?><section class="secao"><h2>Alertas ativos</h2><div class="grade"><?php bloco_alertas($ativos); ?></div></section><?php endif; ?>
  <section class="secao linha-btn"><a class="btn btn-laranja" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 20) ?> Avisar outro risco</a><a class="btn btn-claro" href="<?= e(url('guia/')) ?>"><?= icone('shield', 20) ?> O que fazer agora</a><a class="btn btn-claro" href="<?= e(url('alertas/sms.php')) ?>"><?= icone('phone', 20) ?> Cadastro no SMS <?= e(cfg('telefones.sms_idap')) ?></a></section>
</div>

<?php else: $n = count($ativos); ?>
<section class="heroi">
  <div class="wrap heroi-grade">
    <div>
      <a class="situacao<?= $n ? ' ativa' : '' ?>" href="<?= $n ? '#h-al' : e(url('alertas/')) ?>"><i></i><?= $n ? ($n === 1 ? '1 alerta ativo agora' : $n . ' alertas ativos agora') : 'Nenhum alerta ativo agora' ?></a>
      <p class="kicker"><?= e(cfg('orgao')) ?></p>
      <h1 class="sem-marca">Viu um risco? <em>Avise a Defesa Civil.</em></h1>
      <p>Mande a localização e uma foto pelo celular, receba o protocolo e acompanhe a resposta. Receba também alertas do seu bairro por e-mail.</p>
      <div class="linha-btn">
        <a class="btn btn-laranja btn-grande" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 24) ?> Avisar um risco</a>
        <button class="btn btn-claro btn-grande" type="button" data-abrir-cadastro><?= icone('bell', 24) ?> Receber alertas</button>
      </div>
    </div>
    <form class="heroi-protocolo" method="get" action="<?= e(url('protocolo/')) ?>">
      <label for="hp"><?= icone('list', 20) ?> Já avisou? Acompanhe pelo protocolo</label>
      <div class="linha-campo"><input id="hp" name="p" type="text" placeholder="CA-2026-000123" autocapitalize="characters" required><button class="btn btn-laranja" type="submit">Consultar</button></div>
    </form>
  </div>
  <?= arte_paisagem() ?>
</section>

<div class="wrap">
  <?php if ($ativos): ?><section class="secao" aria-labelledby="h-al"><div class="secao-cab"><h2 id="h-al">Alertas ativos agora</h2><a href="<?= e(url('alertas/')) ?>">Ver o mural de alertas <?= icone('seta', 16) ?></a></div><div class="grade"><?php bloco_alertas($ativos); ?></div></section>
  <?php else: ?><div class="estado-calmo secao"><?= icone('check', 28) ?><div><strong>Nenhum alerta ativo neste momento.</strong><p>A Defesa Civil monitora o tempo e os rios. Se perceber qualquer sinal de risco, avise.</p></div></div><?php endif; ?>

  <section class="secao"><div class="secao-cab"><h2>Mapa de alertas e áreas de risco</h2></div>
    <div id="mapa" class="mapa mapa-alto" data-modo="normal"></div>
    <div class="legenda"><span><i style="background:#1D4E89;opacity:.5"></i>Bairro com alerta informativo</span><span><i style="background:#FFC83D"></i>Atenção</span><span><i style="background:#F28C28"></i>Alerta</span><span><i style="background:#B3261E"></i>Máximo</span><span><i style="background:repeating-linear-gradient(-45deg,#B3261E 0 3px,#F6D3D0 3px 6px);border:1px dashed #7A1F18"></i>Área de risco</span></div>
    <p class="peq"><?php if ((int) q_val('SELECT (SELECT COUNT(*) FROM bairros WHERE ilustrativo=1) + (SELECT COUNT(*) FROM areas_risco WHERE ilustrativo=1 AND ativo=1)')): ?>Alguns limites de bairros e áreas de risco são <strong>ilustrativos</strong>. <?php endif; ?>O mapa não mostra avisos individuais de moradores.</p>
  </section>

  <section class="secao grade g2">
    <div class="card"><h2>Como funciona</h2>
      <ol class="passos"><li><span><strong>Escolha o tipo de risco</strong><br>barranco, árvore, rio, alagamento…</span></li><li><span><strong>Marque o local e mande uma foto</strong><br>o GPS do celular ajuda.</span></li><li><span><strong>Guarde o protocolo</strong><br>e acompanhe a resposta da Defesa Civil.</span></li></ol>
      <a class="btn btn-laranja espaco" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 20) ?> Avisar um risco</a></div>
    <div class="card canal-oficial"><h2><?= icone('onda', 24) ?> Alerta oficial no celular</h2>
      <p>A Defesa Civil envia alertas oficiais por <strong>SMS, WhatsApp e TV</strong> pelo sistema nacional IDAP. Cadastre o seu CEP mandando um SMS para:</p>
      <div class="numero-sms"><b><?= e(cfg('telefones.sms_idap')) ?></b><span>mensagem com o seu CEP</span></div>
      <div class="linha-btn"><a class="btn btn-claro" href="<?= e(url('alertas/sms.php')) ?>"><?= icone('qr', 20) ?> Passo a passo e QR Code</a><a class="btn btn-claro" href="<?= e(url('alertas/')) ?>"><?= icone('bell', 20) ?> Mural de alertas</a></div>
      <p class="peq espaco"><?= e(cfg('aviso_email')) ?></p></div>
  </section>
</div>
<?php endif;
rodape(); ?>
