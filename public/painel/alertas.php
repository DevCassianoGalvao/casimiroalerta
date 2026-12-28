<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$lista = q_all('SELECT a.*, (SELECT GROUP_CONCAT(b.nome SEPARATOR ", ") FROM alerta_bairros ab JOIN bairros b ON b.id=ab.bairro_id WHERE ab.alerta_id=a.id) AS bairros_txt FROM alertas a WHERE a.status<>"teste" ORDER BY a.criado_em DESC LIMIT 40');
cabecalho(['titulo' => 'Alertas por e-mail', 'area' => 'painel', 'nav' => 'painel/alertas.php', 'js' => ['card.js', 'alertas-admin.js']]);
?>
<div class="wrap">
  <div class="cab-pagina"><h1>Alertas por e-mail</h1><a class="btn btn-claro btn-peq" href="<?= e(url('alertas/')) ?>" target="_blank">Ver o mural público</a></div>
  <div class="caixa-info">O e-mail é <strong>complemento</strong> do IDAP (SMS 40199, WhatsApp, TV, cell broadcast), não substitui. Use para aviso preventivo e detalhe por bairro.<?php if (email_simulado()): ?> <strong>O envio está simulado: nenhum e-mail sai de verdade.</strong><?= demo_ativo() ? ' Tudo vai para a caixa de entrada de demonstração.' : ' Configure o Brevo antes de contar com este canal (tela Envios).' ?><?php endif; ?></div>
  <div id="aviso-sug"></div>

  <form id="f-alerta" class="painel-grade" autocomplete="off">
    <div class="grade">
      <section class="card">
        <h2>1. Quem recebe</h2>
        <div class="linha-btn" role="radiogroup" aria-label="Alcance">
          <label class="check"><input type="radio" name="alcance" value="bairros" checked> Bairros escolhidos</label>
          <label class="check"><input type="radio" name="alcance" value="cidade"> Cidade inteira</label>
        </div>
        <div class="bairros-check espaco" id="bairros-box" aria-label="Bairros"></div>
        <p class="peq espaco"><strong id="total-dest">0</strong> destinatários confirmados (de <span id="total-geral">0</span> inscritos na cidade).</p>
      </section>
      <section class="card">
        <h2>2. Nível e mensagem</h2>
        <div class="grade g2">
          <div class="campo"><label for="nivel">Nível</label><select id="nivel" name="nivel"><?php foreach (NIVEIS as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
          <div class="campo"><label for="modelo">Modelo pronto</label><select id="modelo"><option value="">Texto livre (escrevo agora)</option></select></div>
        </div>
        <div class="campo"><label for="ponto">Ponto de apoio de referência</label><select id="ponto"><option value="">— nenhum —</option></select></div>
        <div class="campo"><label for="assunto">Assunto do e-mail</label><input id="assunto" name="assunto" type="text" maxlength="160"></div>
        <div class="campo"><label for="corpo">Mensagem</label><textarea id="corpo" name="corpo" rows="9"></textarea><div class="dica">Pode editar o modelo antes de enviar.</div></div>
        <p class="erro-campo" id="erro" role="alert"></p>
        <div class="linha-btn"><button class="btn btn-laranja btn-grande" type="submit" id="b-enviar"><?= icone('send', 20) ?> Enviar alerta</button><button class="btn btn-claro" type="button" id="b-teste">Enviar teste só para mim</button></div>
      </section>
    </div>
    <div class="grade">
      <section class="card"><h2>Como o morador vê o e-mail</h2><div class="celular"><iframe id="previa" title="Pré-visualização do e-mail" sandbox></iframe></div></section>
      <section class="card"><h2>Texto pronto para o IDAP</h2>
        <p class="peq">Versão curta do mesmo alerta, para colar no IDAP (o envio por SMS, WhatsApp e TV é feito lá).</p>
        <textarea id="idap" rows="4" readonly aria-label="Texto para o IDAP"></textarea>
        <div class="linha-btn espaco"><span class="peq" id="idap-cont"></span><button class="btn btn-peq btn-claro" type="button" data-copiar="#idap"><?= icone('copy', 16) ?> Copiar</button></div></section>
      <section class="card"><h2>Card para redes sociais</h2><canvas id="card" width="1080" height="1080" style="width:100%;border-radius:10px;border:1px solid var(--borda)"></canvas>
        <button class="btn btn-peq btn-claro espaco" type="button" id="b-card"><?= icone('download', 16) ?> Baixar imagem (PNG)</button></section>
    </div>
  </form>

  <section class="espaco"><h2>Alertas enviados</h2>
    <div class="rolagem"><table class="tab">
      <tr><th>Data</th><th>Nível</th><th>Alcance</th><th>Assunto</th><th>Enviados</th><th>Entregues</th><th>Abertos</th><th>Erros</th><th>Situação</th></tr>
      <?php foreach ($lista as $a): ?><tr>
        <td><?= e(data_br($a['criado_em'])) ?></td><td><?= emblema_nivel($a['nivel']) ?></td><td><?= $a['alcance'] === 'cidade' ? 'Cidade inteira' : e($a['bairros_txt']) ?></td>
        <td><a href="<?= e(url('painel/alerta.php?id=' . $a['id'])) ?>"><?= e($a['assunto']) ?></a></td><td><?= (int) $a['total'] ?></td><td><?= (int) $a['entregues'] ?></td><td><?= (int) $a['abertos'] ?></td><td><?= (int) $a['erros'] ?></td><td><?= e(ucfirst($a['status'])) ?></td></tr>
      <?php endforeach; ?>
    </table></div></section>
</div>
<?php rodape();
