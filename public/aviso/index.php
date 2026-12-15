<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$area = null;
if (!empty($_GET['area'])) $area = q_row('SELECT * FROM areas_risco WHERE slug=?', [(string) $_GET['area']]);
$catPre = $_GET['cat'] ?? null;
if ($area) $catPre = $catPre ?: ['inundacao' => 'rio', 'deslizamento' => 'barranco', 'erosao' => 'erosao', 'alagamento' => 'alagamento'][$area['tipo']] ?? null;
$cats = array_values(array_filter(categorias(), fn($c) => $c['slug'] !== 'pedido-ajuda'));
$centro = null;
if ($area) { $g = json_decode($area['geojson'], true)['coordinates'][0]; $n = count($g) - 1; $centro = [array_sum(array_column(array_slice($g, 0, $n), 1)) / $n, array_sum(array_column(array_slice($g, 0, $n), 0)) / $n]; }
cabecalho(['titulo' => 'Avisar um risco', 'nav' => 'aviso/', 'mapa' => true, 'js' => ['aviso.js', 'cadastro.js']]);
?>
<div class="wrap estreito">
  <h1>Avisar um risco</h1>
  <p class="caixa-perigo"><strong>Perigo agora?</strong> Não use este formulário: ligue <a href="tel:199"><strong>199</strong></a> ou <a href="tel:193"><strong>193</strong></a>.</p>
  <?php if ($area): ?><div class="caixa-info">Você chegou pela placa da área <strong><?= e($area['nome']) ?></strong>. O local já veio marcado no mapa; ajuste se estiver em outro ponto.</div><?php endif; ?>

  <ol class="etapas" id="etapas" aria-label="Etapas do aviso"><li class="on"><b>1</b><span>O que é?</span></li><li><b>2</b><span>Onde?</span></li><li><b>3</b><span>Detalhes</span></li></ol>

  <form id="form-aviso" novalidate data-cat="<?= e($catPre ?? '') ?>" <?php if ($centro): ?>data-lat="<?= e($centro[0]) ?>" data-lng="<?= e($centro[1]) ?>" data-area="<?= e($area['nome']) ?>"<?php endif; ?>>
    <div class="honeypot" aria-hidden="true"><label>Não preencha <input name="website" tabindex="-1" autocomplete="off"></label></div>

    <section data-passo="1" class="card passo">
      <h2>Que tipo de risco você viu?</h2>
      <div class="cats" role="group" aria-label="Tipo de risco">
        <?php foreach ($cats as $c): ?>
          <button type="button" class="cat" data-id="<?= (int) $c['id'] ?>" data-slug="<?= e($c['slug']) ?>" data-orient="<?= e($c['orientacao']) ?>" aria-pressed="false"><?= icone($c['icone'], 34) ?><span><?= e($c['nome']) ?></span></button>
        <?php endforeach; ?>
      </div>
      <p class="erro-campo" id="e1" role="alert"></p>
      <div id="orientacao" class="caixa-info oculto"></div>
      <div class="linha-btn acoes-passo"><button class="btn btn-laranja btn-grande" type="button" data-prox="2">Continuar <?= icone('seta', 22) ?></button></div>
    </section>

    <section data-passo="2" class="card passo oculto">
      <h2>Onde fica o risco?</h2>
      <button class="btn btn-claro btn-bloco btn-grande btn-gps" type="button" id="btn-gps"><?= icone('gps', 22) ?> Usar a minha localização</button>
      <p class="dica" id="gps-msg">Ou toque no mapa / arraste o marcador até o local exato.</p>
      <div id="mapa-aviso" class="mapa" style="height:360px;margin:10px 0"></div>
      <div class="caixa-info" id="local-info" aria-live="polite">Toque no mapa para marcar o local.</div>
      <div id="dup" class="caixa-aviso oculto"></div>
      <div class="campo"><label for="endereco">Rua e número ou ponto de referência (opcional)</label><input id="endereco" name="endereco" type="text" maxlength="200" placeholder="Ex.: perto da escola, rua de baixo"></div>
      <p class="erro-campo" id="e2" role="alert"></p>
      <div class="linha-btn acoes-passo"><button class="btn btn-claro btn-grande" type="button" data-volta="1" aria-label="Voltar"><?= icone('voltar', 22) ?></button><button class="btn btn-laranja btn-grande" type="button" data-prox="3">Continuar <?= icone('seta', 22) ?></button></div>
    </section>

    <section data-passo="3" class="card passo oculto">
      <h2>Mostre e conte o que está acontecendo</h2>
      <div class="campo"><label for="fotos">Fotos (até 4)</label>
        <input id="fotos" type="file" accept="image/*" multiple>
        <div class="dica">As fotos são reduzidas no seu celular antes do envio, para gastar menos internet.</div>
        <div class="previa-fotos" id="previa"></div></div>
      <div class="campo"><label for="descricao">Descreva o risco</label><textarea id="descricao" name="descricao" maxlength="2000" placeholder="O que você viu? Há pessoas em risco?"></textarea></div>
      <fieldset><legend>Contato para retorno (opcional)</legend>
        <div class="campo"><label for="nome">Nome</label><input id="nome" name="nome" type="text" maxlength="120" autocomplete="name"></div>
        <div class="campo"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel" maxlength="30" autocomplete="tel"></div>
        <div class="campo"><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="160" autocomplete="email"></div>
        <p class="dica">Usamos seus dados só para falar sobre este aviso (veja a <a href="<?= e(url('privacidade.php')) ?>">política de privacidade</a>).</p></fieldset>
      <p class="erro-campo" id="e3" role="alert"></p>
      <div class="linha-btn acoes-passo"><button class="btn btn-claro btn-grande" type="button" data-volta="2" aria-label="Voltar"><?= icone('voltar', 22) ?></button><button class="btn btn-laranja btn-grande" type="submit" id="btn-enviar"><?= icone('send', 22) ?> Enviar aviso</button></div>
      <p class="dica" id="rascunho-msg"></p>
    </section>
  </form>

  <section id="sucesso" class="card oculto" aria-live="polite">
    <div class="sucesso-ic"><?= icone('check', 38) ?></div>
    <h2>Aviso enviado</h2>
    <p>Guarde o seu número de protocolo:</p>
    <div class="protocolo-grande" id="protocolo-num"></div>
    <p class="espaco">Código de consulta: <strong class="codigo-consulta" id="codigo-num"></strong><br><span class="peq">Para ver o andamento só com o número, você vai precisar deste código.</span></p>
    <p id="aviso-area" class="caixa-aviso oculto espaco"></p>
    <p class="espaco">Acompanhe o andamento a qualquer momento pelo link abaixo (salve nos favoritos ou tire um print).</p>
    <div class="linha-btn"><a class="btn btn-laranja" id="link-acompanhar" href="#"><?= icone('list', 20) ?> Acompanhar o aviso</a><button type="button" class="btn btn-claro" data-abrir-cadastro><?= icone('bell', 18) ?> Receber alertas do meu bairro</button><a class="btn btn-claro" href="<?= e(url('')) ?>">Voltar ao início</a></div>
  </section>
</div>
<?php rodape();
