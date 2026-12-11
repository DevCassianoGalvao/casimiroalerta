<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
cabecalho(['titulo' => 'Recuperação', 'area' => 'painel', 'nav' => 'painel/recuperacao.php', 'mapa' => true, 'js' => ['recuperacao.js']]);
$bs = bairros();
?>
<div class="wrap" id="rec">
  <div class="cab-pagina"><h1>Recuperação pós-desastre</h1>
    <div class="linha-btn"><label for="evento" class="so-leitor">Evento</label><select id="evento" style="width:auto"></select><button class="btn btn-claro btn-peq" id="b-novo-ev" type="button">Novo evento</button>
      <a class="btn btn-laranja btn-peq" id="b-rel" href="#"><?= icone('print', 16) ?> Relatório do evento (FIDE)</a></div></div>
  <div class="indicadores" id="r-ind"></div>
  <div class="grade g2">
    <section class="card"><h2>Famílias atingidas</h2>
      <form id="f-fam"><div class="grade g2"><div class="campo"><label for="fr">Responsável</label><input id="fr" name="responsavel" type="text"></div><div class="campo"><label for="ft">Telefone</label><input id="ft" name="telefone" type="tel"></div></div>
        <div class="grade g2"><div class="campo"><label for="fe">Endereço</label><input id="fe" name="endereco" type="text"></div><div class="campo"><label for="fb">Bairro</label><select id="fb" name="bairro_id"><option value="">—</option><?php foreach ($bs as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?></select></div></div>
        <div class="grade g2"><div class="campo"><label for="fp">Nº de pessoas</label><input id="fp" name="pessoas" type="number" min="1" value="1"></div><div class="campo"><label for="fs">Situação</label><select id="fs" name="situacao"><option value="desalojada">Desalojada (casa de parentes)</option><option value="desabrigada">Desabrigada (abrigo)</option></select></div></div>
        <div class="campo"><label for="fn">Necessidades</label><input id="fn" name="necessidades" type="text" placeholder="colchões, alimentos, aluguel social…"></div>
        <button class="btn btn-peq" type="submit">Cadastrar família</button></form>
      <div class="rolagem espaco" style="max-height:320px;overflow:auto"><table class="tab" id="t-fam"></table></div></section>
    <section class="card"><h2>Danos</h2>
      <form id="f-dano"><div class="grade g2"><div class="campo"><label for="dt">Tipo</label><select id="dt" name="tipo"><option value="residencia">Residência</option><option value="via">Via</option><option value="ponte">Ponte</option><option value="equipamento">Equipamento público</option></select></div>
        <div class="campo"><label for="dg">Gravidade</label><select id="dg" name="gravidade"><option value="leve">Leve</option><option value="grave">Grave</option><option value="destruido">Destruído</option></select></div></div>
        <div class="campo"><label for="dd">Descrição</label><input id="dd" name="descricao" type="text"></div>
        <div class="campo"><label>Local (clique no mapa)</label><div id="mapa" class="mapa" style="height:220px"></div></div>
        <button class="btn btn-peq" type="submit">Registrar dano</button></form>
      <div class="rolagem espaco" style="max-height:260px;overflow:auto"><table class="tab" id="t-dano"></table></div></section>
  </div>
</div>
<?php rodape();
