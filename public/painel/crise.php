<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
cabecalho(['titulo' => 'Modo crise', 'area' => 'painel', 'nav' => 'painel/crise.php', 'mapa' => true, 'js' => ['crise.js']]);
?>
<div class="wrap" id="crise-admin" data-coord="<?= $u['perfil'] === 'coordenador' ? 1 : 0 ?>">
  <div class="cab-pagina"><h1>Modo crise</h1><a class="btn btn-claro btn-peq" target="_blank" href="<?= e(url('')) ?>">Ver a página pública</a></div>
  <section class="card" id="c-estado"></section>
  <section class="card espaco"><h2>Página leve para divulgar</h2>
    <p>Em pico de acesso, divulgue <a href="<?= e(url('crise.html')) ?>" target="_blank"><strong><?= e(url_abs('crise.html')) ?></strong></a> (nas redes, no texto do IDAP, no rádio). É uma página simples, sem mapa, que o servidor entrega sem consultar o banco. Ela se atualiza sozinha quando você muda o texto, os abrigos ou as interdições.</p>
    <p class="peq">Última geração: <?= e(($x = meta_get('crise_estatica_em')) ? data_br($x) : 'ainda não gerada') ?>.</p></section>
  <div class="grade g2 espaco">
    <section class="card"><h2>Texto da página pública</h2>
      <form id="f-crise">
        <div class="campo"><label for="nivel">Nível</label><select id="nivel" name="nivel"><?php foreach (NIVEIS as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label for="titulo">Título do aviso no topo</label><input id="titulo" name="titulo" type="text" maxlength="160"></div>
        <div class="campo"><label for="texto">Texto curto</label><textarea id="texto" name="texto" rows="3"></textarea></div>
        <div class="campo"><label for="doar">Onde doar</label><textarea id="doar" name="doar" rows="3"></textarea></div>
        <div class="campo"><label for="voluntario">Como ser voluntário</label><textarea id="voluntario" name="voluntario" rows="3"></textarea></div>
        <button class="btn btn-laranja" type="submit">Salvar texto</button></form></section>
    <section class="card"><h2>Interdições e rotas no mapa</h2>
      <div id="mapa" class="mapa" style="height:300px"></div>
      <form id="f-interd" class="espaco"><div class="grade g2"><div class="campo"><label for="i-tipo">Tipo</label><select id="i-tipo"><option value="interdicao">Rua interditada</option><option value="rota">Rota recomendada</option></select></div>
        <div class="campo"><label for="i-nome">Nome</label><input id="i-nome" type="text" placeholder="Ex.: Rua da Ponte"></div></div>
        <div class="campo"><label for="i-motivo">Motivo (opcional)</label><input id="i-motivo" type="text"></div>
        <p class="dica" id="i-info">Clique no mapa para marcar os pontos do traçado (1 ponto = local; 2 ou mais = trecho).</p>
        <div class="linha-btn"><button class="btn btn-peq" type="submit">Salvar traçado</button><button class="btn btn-peq btn-claro" type="button" id="i-limpar">Limpar pontos</button></div></form>
      <div class="rolagem espaco"><table class="tab" id="t-interd"></table></div></section>
  </div>
  <section class="card espaco"><div class="cab-pagina"><h2 style="margin:0">Pontos de apoio e abrigos</h2><button class="btn btn-peq" type="button" id="b-novo-ponto"><?= icone('plus', 16) ?> Novo ponto</button></div>
    <p class="peq">O responsável pelo abrigo atualiza a lotação sem login, pelo link secreto de cada ponto.</p>
    <div class="rolagem"><table class="tab" id="t-pontos"></table></div></section>
</div>
<?php rodape();
