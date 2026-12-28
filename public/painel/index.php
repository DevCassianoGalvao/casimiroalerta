<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
cabecalho(['titulo' => 'Painel', 'area' => 'painel', 'nav' => 'painel/', 'mapa' => true, 'js' => ['painel.js']]);
?>
<div class="wrap">
  <div class="cab-pagina"><h1>Fila do plantão</h1>
    <div class="linha-btn"><button class="btn btn-claro btn-peq" type="button" id="btn-notif"><?= icone('bell', 16) ?> Ativar aviso sonoro e notificações</button><a class="btn btn-laranja btn-peq" href="<?= e(url('painel/novo.php')) ?>"><?= icone('phone', 16) ?> Aviso por telefone</a></div></div>
  <div class="indicadores" id="ind" aria-live="polite"></div>
  <div id="sugestoes"></div>
  <div class="painel-grade">
    <section class="card">
      <h2 class="so-leitor">Mapa</h2>
      <div class="controles-camadas" id="camadas">
        <label><input type="checkbox" data-camada="avisos" checked> Avisos</label>
        <label><input type="checkbox" data-camada="areas" checked> Áreas de risco</label>
        <label><input type="checkbox" data-camada="bairros" checked> Bairros</label>
        <label><input type="checkbox" data-camada="pontos"> Pontos de apoio</label>
        <label><input type="checkbox" data-camada="interd"> Interdições</label>
      </div>
      <div id="mapa" class="mapa mapa-alto"></div>
      <div class="legenda"><span><i style="background:#E53935"></i>Prioridade alta</span><span><i style="background:#F28C28"></i>Média</span><span><i style="background:#3E8BFF"></i>Monitorar</span><span>Fechados aparecem esmaecidos ("Mostrar encerrados")</span></div>
    </section>
    <section>
      <div class="filtros" id="filtros">
        <select id="f-prio" aria-label="Prioridade"><option value="">Prioridade</option><?php foreach (PRIORIDADES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select>
        <select id="f-status" aria-label="Status"><option value="">Status</option><?php foreach (STATUS as $k => $v) if ($k !== 'agrupado'): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endif; ?></select>
        <select id="f-cat" aria-label="Categoria"><option value="">Categoria</option><?php foreach (categorias() as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select>
        <select id="f-bairro" aria-label="Bairro"><option value="">Bairro</option><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?></select>
        <select id="f-dias" aria-label="Período"><option value="">Todo o período</option><option value="1">Últimas 24 h</option><option value="7">7 dias</option><option value="30">30 dias</option></select>
        <input id="f-q" type="search" placeholder="Buscar protocolo ou texto" aria-label="Buscar">
      </div>
      <label class="check peq" style="margin-bottom:8px"><input type="checkbox" id="f-todos"> Mostrar também os casos encerrados</label>
      <div class="fila" id="fila" aria-live="polite"><p class="suave">Carregando…</p></div>
    </section>
  </div>
  <?php if (chuva_disponivel()): ?><section class="card espaco"><h2><?= icone('chuva', 22) ?> Chuva acumulada (simulada)</h2><div class="grade g4" id="chuva"></div>
    <p class="peq espaco">Os valores vêm do simulador e só aparecem na demonstração.</p></section><?php endif; ?>
</div>
<?php rodape();
