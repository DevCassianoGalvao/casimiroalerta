<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_demo();
exigir_login(['coordenador']);
cabecalho(['titulo' => 'Simulador de eventos', 'area' => 'painel', 'nav' => 'painel/simulador.php', 'js' => ['sim.js']]);
?>
<div class="wrap">
  <div class="cab-pagina"><h1>Simulador de eventos</h1><div class="linha-btn"><a class="btn btn-claro btn-peq" target="_blank" href="<?= e(url('painel/sala.php')) ?>"><?= icone('tv', 16) ?> Abrir sala de situação</a></div></div>
  <p class="caixa-info">O navegador de quem apresenta comanda a simulação, passo a passo. Nada sai de verdade: avisos, alertas e e-mails são fictícios e ficam marcados como simulação.</p>
  <div class="grade g3" style="align-items:start">
      <section class="card">
        <div class="campo"><label for="cenario">Cenário</label><select id="cenario"></select><p class="dica" id="cenario-desc"></p></div>
        <div class="campo"><label>Velocidade</label><div class="linha-btn" id="vel"><button type="button" class="btn btn-claro btn-peq" data-v="1">1×</button><button type="button" class="btn btn-peq" data-v="5">5×</button><button type="button" class="btn btn-claro btn-peq" data-v="20">20×</button></div></div>
        <div class="linha-btn"><button class="btn btn-laranja" id="b-iniciar" type="button"><?= icone('play', 18) ?> Iniciar</button><button class="btn btn-claro" id="b-pausa" type="button" disabled><?= icone('pause', 18) ?> Pausar</button><button class="btn btn-claro" id="b-parar" type="button" disabled>Parar</button></div>
        <div class="progresso espaco" aria-hidden="true"><i id="prog" style="width:0"></i></div>
        <p class="peq" id="prog-txt">Parado.</p>
      </section>
      <section class="card"><h2>O que está acontecendo</h2><ol class="sim-log" id="log" style="list-style:none;padding:0;margin:0" aria-live="polite"><li class="suave">Nenhum evento ainda.</li></ol></section>
      <section class="card"><h2>Dados da demonstração</h2>
        <div class="linha-btn"><button class="btn btn-claro btn-peq" id="b-limpar" type="button">Limpar simulação</button><button class="btn btn-perigo btn-peq" id="b-reset" type="button">Resetar demonstração</button></div>
        <p class="peq espaco"><strong>Limpar simulação</strong> apaga só o que a simulação criou. <strong>Resetar</strong> volta tudo ao estado inicial (inclusive o que foi criado à mão).</p></section>
  </div>
  <section class="card espaco"><h2>Tela dividida para apresentar</h2>
      <div class="sim-split">
        <div style="flex:0 0 380px;max-width:100%"><div class="linha-btn" style="margin-bottom:8px"><strong>Celular do morador</strong><select id="url-cel" aria-label="Tela do celular" style="width:auto;min-height:36px;padding:4px 8px"><option value="">Página inicial</option><option value="aviso/">Avisar um risco</option><option value="alertas/">Mural de alertas</option><option value="demo/caixa.php?email=morador.demo@exemplo.com">Caixa de e-mail (demo)</option></select></div>
          <div class="moldura-cel"><iframe id="if-cel" title="Celular do morador" src="<?= e(url('')) ?>"></iframe></div></div>
        <div class="moldura-pc" style="flex:1;min-width:320px"><div class="linha-btn" style="margin-bottom:8px"><strong>Painel</strong><select id="url-pc" aria-label="Tela do painel" style="width:auto;min-height:36px;padding:4px 8px"><option value="painel/">Fila e mapa</option><option value="painel/sala.php">Sala de situação</option><option value="painel/alertas.php">Alertas</option><option value="painel/crise.php">Modo crise</option></select></div>
          <iframe id="if-pc" title="Painel" src="<?= e(url('painel/')) ?>"></iframe></div>
      </div></section>
</div>
<?php rodape();
