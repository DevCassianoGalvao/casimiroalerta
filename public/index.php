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
    <p style="max-width:70ch;font-size:1.15rem"><?= e($crise['texto']) ?></p>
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
    <div class="legenda" aria-hidden="false"><span><i style="background:#28935A"></i>Ponto de apoio com vagas</span><span><i style="background:#FFC83D"></i>Quase lotado</span><span><i style="background:#E53935"></i>Lotado</span><span><i style="background:#FF5252;height:4px;width:18px"></i>Rua interditada</span><span><i style="background:#4DA3FF;height:4px;width:18px"></i>Rota recomendada</span></div>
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

<?php else: $n = count($ativos); $tel = cfg('telefones'); ?>
<section class="heroi">
  <div class="wrap">
    <a class="situacao<?= $n ? ' ativa' : '' ?>" href="<?= $n ? '#h-al' : e(url('alertas/')) ?>"><i></i><?= $n ? ($n === 1 ? '1 alerta ativo agora · ver' : $n . ' alertas ativos agora · ver') : 'Nenhum alerta ativo agora' ?></a>
    <h1 class="sem-marca">Viu um risco? <em>Avise a Defesa Civil.</em></h1>
    <p>Pelo celular, em 3 passos: diga o que é, marque o local e mande uma foto. Você recebe um número de protocolo e acompanha a resposta.</p>
    <div class="linha-btn">
      <a class="btn btn-laranja btn-grande" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 24) ?> Avisar um risco</a>
      <button class="btn btn-claro btn-grande" type="button" data-abrir-cadastro><?= icone('bell', 24) ?> Receber alertas do meu bairro</button>
    </div>
    <ul class="heroi-garantias">
      <li><?= icone('check', 18) ?> Gratuito</li>
      <li><?= icone('check', 18) ?> Sem baixar aplicativo</li>
      <li><?= icone('check', 18) ?> Feito pela <?= e(cfg('orgao')) ?></li>
    </ul>
  </div>
  <?= arte_paisagem() ?>
</section>

<div class="wrap">
  <section aria-labelledby="h-atalhos">
    <h2 id="h-atalhos" class="so-leitor">O que você precisa agora?</h2>
    <div class="atalhos">
      <a class="atalho atalho-principal revela" href="<?= e(url('aviso/')) ?>"><span class="icone-caixa"><?= icone('alert', 24) ?></span><strong>Avisar um risco <?= icone('seta-cima', 20) ?></strong><span>Barranco, rachadura, árvore, rio subindo, rua alagada, bueiro, erosão.</span></a>
      <a class="atalho atalho-emergencia revela" href="tel:<?= e($tel['defesa_civil']) ?>"><span class="icone-caixa"><?= icone('telefone', 24) ?></span><strong>Perigo agora? Ligue <?= e($tel['defesa_civil']) ?> <?= icone('seta-cima', 20) ?></strong><span>Se há gente em risco, não use o site: ligue <?= e($tel['defesa_civil']) ?> (Defesa Civil) ou <?= e($tel['bombeiros']) ?> (Bombeiros).</span></a>
      <a class="atalho revela" href="<?= e(url('alertas/')) ?>"><span class="icone-caixa"><?= icone('bell', 24) ?></span><strong>Ver os alertas <?= icone('seta-cima', 20) ?></strong><span>Todos os alertas da Defesa Civil e como receber os do seu bairro.</span></a>
      <a class="atalho revela" href="<?= e(url('guia/')) ?>"><span class="icone-caixa"><?= icone('shield', 24) ?></span><strong>O que fazer <?= icone('seta-cima', 20) ?></strong><span>Enchente, deslizamento, ventania e ressaca: antes, durante e depois.</span></a>
      <a class="atalho revela" href="<?= e(url('protocolo/')) ?>"><span class="icone-caixa"><?= icone('list', 24) ?></span><strong>Acompanhar meu aviso <?= icone('seta-cima', 20) ?></strong><span>Digite o número do protocolo e veja a resposta da Defesa Civil.</span></a>
    </div>
  </section>

  <?php if ($ativos): ?><section class="secao" aria-labelledby="h-al"><div class="secao-cab"><div><p class="kicker">Agora</p><h2 id="h-al">Alertas ativos</h2></div><a href="<?= e(url('alertas/')) ?>">Ver o mural de alertas <?= icone('seta', 16) ?></a></div><div class="grade"><?php bloco_alertas($ativos); ?></div></section>
  <?php else: ?><div class="estado-calmo secao"><?= icone('check', 28) ?><div><strong>Nenhum alerta ativo neste momento.</strong><p>A Defesa Civil monitora o tempo e os rios. Se perceber qualquer sinal de risco, avise.</p></div></div><?php endif; ?>

  <section class="secao" aria-labelledby="h-mapa">
    <div class="secao-centro revela"><p class="kicker">Mapa</p><h2 id="h-mapa">Alertas e áreas de risco <span class="tom2">na sua cidade</span></h2><p>Veja os bairros com alerta e as áreas de risco mapeadas. Toque numa área para ver o nome.</p></div>
    <div id="mapa" class="mapa mapa-alto" data-modo="normal"></div>
    <div class="legenda"><span><i style="background:#3E8BFF"></i>Bairro com alerta informativo</span><span><i style="background:#FFC83D"></i>Atenção</span><span><i style="background:#F28C28"></i>Alerta</span><span><i style="background:#E53935"></i>Máximo</span><span><i style="background:repeating-linear-gradient(-45deg,#E53935 0 3px,transparent 3px 6px);border:1px dashed #FF8A80"></i>Área de risco</span></div>
    <p class="peq"><?php if ((int) q_val('SELECT (SELECT COUNT(*) FROM bairros WHERE ilustrativo=1) + (SELECT COUNT(*) FROM areas_risco WHERE ilustrativo=1 AND ativo=1)')): ?>Alguns limites de bairros e áreas de risco são <strong>ilustrativos</strong>. <?php endif; ?>O mapa não mostra avisos individuais de moradores.</p>
  </section>

  <section class="secao" aria-labelledby="h-como">
    <div class="secao-centro revela"><p class="kicker">Como funciona</p><h2 id="h-como">Avisar leva um minuto. <span class="tom2">A resposta chega até você.</span></h2></div>
    <ol class="passos-cards">
      <li class="revela"><span class="icone-caixa"><?= icone('cat-barranco', 24) ?></span><h3>Diga o que você viu</h3><p>Escolha o tipo de risco: barranco, rachadura, árvore, rio, alagamento, bueiro ou erosão.</p></li>
      <li class="revela"><span class="icone-caixa"><?= icone('pin', 24) ?></span><h3>Marque o local e tire uma foto</h3><p>O GPS do celular ajuda. A foto é reduzida no aparelho para gastar pouca internet.</p></li>
      <li class="revela"><span class="icone-caixa"><?= icone('list', 24) ?></span><h3>Guarde o protocolo</h3><p>Com o número você acompanha a vistoria e lê a resposta da Defesa Civil.</p></li>
    </ol>
    <div class="linha-btn espaco" style="justify-content:center"><a class="btn btn-laranja btn-grande" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 22) ?> Avisar um risco agora</a></div>
  </section>

  <section class="secao grade g2" aria-label="Canais de alerta">
    <div class="card canal-oficial revela"><p class="kicker">Alerta oficial</p><h2><?= icone('onda', 24) ?> Alerta no celular por SMS</h2>
      <p>A Defesa Civil envia os alertas oficiais por <strong>SMS, WhatsApp e TV</strong> pelo sistema nacional IDAP. Cadastre o seu CEP mandando um SMS para:</p>
      <div class="numero-sms"><b><?= e($tel['sms_idap']) ?></b><span>mensagem com o seu CEP</span></div>
      <div class="linha-btn"><a class="btn" href="<?= e(url('alertas/sms.php')) ?>"><?= icone('qr', 20) ?> Passo a passo e QR Code</a></div></div>
    <div class="card revela"><p class="kicker">Por e-mail</p><h2><?= icone('mail', 24) ?> Avisos do seu bairro</h2>
      <p>Receba por e-mail os avisos preventivos dos bairros que você escolher, com o que fazer e o ponto de apoio mais próximo.</p>
      <div class="linha-btn"><button class="btn btn-laranja" type="button" data-abrir-cadastro><?= icone('bell', 20) ?> Quero receber</button><a class="btn btn-claro" href="<?= e(url('alertas/')) ?>">Mural de alertas</a></div>
      <p class="peq espaco"><?= e(cfg('aviso_email')) ?></p></div>
  </section>

  <section class="secao" aria-labelledby="h-faq">
    <div class="secao-centro revela"><p class="kicker">Dúvidas</p><h2 id="h-faq">Perguntas frequentes</h2></div>
    <div class="faq">
      <details><summary>Preciso baixar algum aplicativo?</summary><div><p>Não. Tudo funciona aqui no site, pelo navegador do celular ou do computador. É gratuito.</p></div></details>
      <details><summary>O site substitui o <?= e($tel['defesa_civil']) ?> e o <?= e($tel['bombeiros']) ?>?</summary><div><p>Não. Em perigo agora, com gente em risco, ligue <a href="tel:<?= e($tel['defesa_civil']) ?>"><?= e($tel['defesa_civil']) ?></a> (Defesa Civil) ou <a href="tel:<?= e($tel['bombeiros']) ?>"><?= e($tel['bombeiros']) ?></a> (Bombeiros). O site é para avisar riscos e acompanhar a resposta.</p></div></details>
      <details><summary>Como sei se a Defesa Civil viu o meu aviso?</summary><div><p>Ao enviar, você recebe um número de protocolo. Na página <a href="<?= e(url('protocolo/')) ?>">Acompanhar meu aviso</a> você vê cada passo e a resposta da equipe.</p></div></details>
      <details><summary>Preciso me identificar?</summary><div><p>Não é obrigatório. Se deixar telefone ou e-mail, a equipe pode falar com você sobre o aviso. Seus dados são usados só para isso e ficam protegidos (<a href="<?= e(url('privacidade.php')) ?>">política de privacidade</a>).</p></div></details>
      <details><summary>Como recebo alertas do meu bairro?</summary><div><p>Toque em <strong>Receber alertas do meu bairro</strong>, informe o seu e-mail e escolha os bairros. Para o alerta oficial por SMS, mande o seu CEP para <strong><?= e($tel['sms_idap']) ?></strong>.</p></div></details>
      <details><summary>Funciona com internet fraca?</summary><div><p>Sim. As páginas são leves, a foto é reduzida no celular e, se a internet cair, o aviso fica guardado e é enviado de novo. O guia "O que fazer" abre mesmo sem internet depois da primeira visita.</p></div></details>
    </div>
  </section>

  <section class="secao chamada-final revela">
    <h2>Viu algo estranho? <span class="destaque-txt">Avise.</span></h2>
    <p>Um aviso rápido pode evitar uma tragédia. A Defesa Civil de Casimiro de Abreu está de plantão.</p>
    <div class="linha-btn"><a class="btn btn-laranja btn-grande" href="<?= e(url('aviso/')) ?>"><?= icone('alert', 22) ?> Avisar um risco</a><a class="btn btn-claro btn-grande" href="tel:<?= e($tel['defesa_civil']) ?>"><?= icone('telefone', 22) ?> Ligar <?= e($tel['defesa_civil']) ?></a></div>
  </section>
</div>
<?php endif;
rodape(); ?>
