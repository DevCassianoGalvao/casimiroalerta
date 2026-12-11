<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$dias = (int) ($_GET['dias'] ?? 365);
cabecalho(['titulo' => 'Relatórios', 'area' => 'painel', 'nav' => 'painel/relatorios.php', 'mapa' => true, 'heat' => true, 'chart' => true, 'js' => ['relatorios.js']]);
?>
<div class="wrap" id="rel" data-dias="<?= $dias ?>">
  <div class="cab-pagina"><h1>Relatórios e indicadores</h1>
    <div class="linha-btn nao-imprimir"><label for="dias" class="so-leitor">Período</label><select id="dias" style="width:auto"><?php foreach ([30 => '30 dias', 90 => '90 dias', 180 => '6 meses', 365 => '12 meses'] as $k => $v): ?><option value="<?= $k ?>" <?= $k === $dias ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
      <a class="btn btn-laranja btn-peq" href="<?= e(url('painel/boletim.php')) ?>" target="_blank"><?= icone('list', 16) ?> Boletim do dia</a>
      <button class="btn btn-claro btn-peq" onclick="window.print()"><?= icone('print', 16) ?> Imprimir / PDF</button></div></div>
  <div class="indicadores" id="r-ind"></div>
  <div class="grade g2">
    <section class="card"><h2>Avisos por mês</h2><canvas id="c-mes" height="200" aria-label="Avisos por mês"></canvas></section>
    <section class="card"><h2>Casos por status</h2><canvas id="c-status" height="200" aria-label="Casos por status"></canvas></section>
    <section class="card"><h2>Avisos por categoria</h2><canvas id="c-cat" height="220" aria-label="Avisos por categoria"></canvas></section>
    <section class="card"><h2>Avisos por bairro</h2><canvas id="c-bairro" height="220" aria-label="Avisos por bairro"></canvas></section>
    <section class="card"><h2>Alertas enviados por mês</h2><canvas id="c-alertas" height="200" aria-label="Alertas por mês"></canvas></section>
    <section class="card"><h2>Inscritos por bairro</h2><canvas id="c-insc" height="220" aria-label="Inscritos por bairro"></canvas><p class="peq">Em laranja, os bairros com área de risco mapeada: é onde mais importa ter moradores cadastrados.</p></section>
  </div>
  <section class="card espaco"><h2>Mapa de calor dos avisos</h2><div id="mapa" class="mapa mapa-alto"></div></section>
  <section class="card espaco nao-imprimir"><h2>Exportar (CSV)</h2><div class="linha-btn"><a class="btn btn-claro" href="<?= e(url('painel/exportar.php?t=avisos&dias=' . $dias)) ?>"><?= icone('download', 18) ?> Avisos</a><a class="btn btn-claro" href="<?= e(url('painel/exportar.php?t=alertas')) ?>"><?= icone('download', 18) ?> Alertas enviados</a><a class="btn btn-claro" href="<?= e(url('painel/exportar.php?t=inscritos')) ?>"><?= icone('download', 18) ?> Inscritos por bairro</a></div>
    <p class="peq">Arquivos em CSV (separador “;”, acentos corretos), abrem direto no Excel. Inscritos: só contagem por bairro, sem e-mails.</p></section>
</div>
<?php rodape();
