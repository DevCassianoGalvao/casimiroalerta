<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
$a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { http_response_code(404); cabecalho(['area' => 'painel']); echo '<div class="wrap"><p>Caso não encontrado.</p></div>'; rodape(); exit; }
foreach (['nome', 'telefone', 'email'] as $k) $a[$k] = decifrar($a[$k]);
if ($a['nome'] || $a['telefone'] || $a['email']) log_acesso($u, 'avisos', (int) $a['id'], 'abriu o caso ' . $a['protocolo'] . ' (contato do morador)');
$cat = categoria((int) $a['categoria_id']);
$fotos = q_all('SELECT id,arquivo,origem,oculta,oculta_motivo FROM aviso_fotos WHERE aviso_id=? ORDER BY id', [$a['id']]);
$hist = q_all('SELECT * FROM aviso_historico WHERE aviso_id=? ORDER BY id DESC', [$a['id']]);
$filhos = q_all('SELECT id,protocolo,criado_em,descricao,descricao_oculta FROM avisos WHERE caso_pai_id=? ORDER BY id', [$a['id']]);
$agentes = q_all("SELECT id,nome FROM usuarios WHERE perfil IN ('agente','operador') AND ativo=1 ORDER BY perfil='agente' DESC, nome");
$vist = q_row('SELECT * FROM vistorias WHERE aviso_id=? ORDER BY id DESC LIMIT 1', [$a['id']]);
$area = $a['area_risco_id'] ? q_row('SELECT nome FROM areas_risco WHERE id=?', [$a['area_risco_id']]) : null;
$ag = $a['agente_id'] ? q_val('SELECT nome FROM usuarios WHERE id=?', [$a['agente_id']]) : null;
cabecalho(['titulo' => 'Caso ' . $a['protocolo'], 'area' => 'painel', 'nav' => 'painel/', 'mapa' => true, 'js' => ['caso.js']]);
?>
<div class="wrap" id="caso" data-id="<?= (int) $a['id'] ?>" data-lat="<?= e($a['lat']) ?>" data-lng="<?= e($a['lng']) ?>" data-prio="<?= e($a['prioridade']) ?>">
  <p><a href="<?= e(url('painel/')) ?>">← Voltar à fila</a></p>
  <div class="cab-pagina"><div><h1><?= icone($cat['icone'], 28) ?> <?= e($cat['nome']) ?></h1>
    <div class="fila-topo"><?= emblema_prio($a['prioridade']) ?> <?= emblema_status($a['status']) ?> <?php if ($area): ?><span class="etiqueta etiqueta-area">Área de risco</span><?php endif; ?><strong><?= e($a['protocolo']) ?></strong></div></div>
    <div class="linha-btn"><a class="btn btn-claro btn-peq" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= e($a['lat'] . ',' . $a['lng']) ?>"><?= icone('route', 16) ?> Abrir rota</a>
      <a class="btn btn-claro btn-peq" target="_blank" href="<?= e(url('campo/laudo.php?id=' . $a['id'])) ?>"><?= icone('print', 16) ?> Laudo</a></div></div>

  <div class="painel-grade">
    <div class="grade">
      <section class="card">
        <h2>O aviso</h2>
        <?php if ($a['descricao_oculta']): ?><div class="caixa-aviso"><strong>Relato oculto pela moderação</strong> (<?= e($a['descricao_oculta_motivo']) ?>). Só a equipe vê o original:<p class="moderada" style="margin:6px 0 0"><?= e($a['descricao']) ?></p></div><?php else: ?><p><?= e($a['descricao']) ?></p><?php endif; ?>
        <p class="peq">Recebido em <?= e(data_br($a['criado_em'])) ?> (<?= e(tempo_rel($a['criado_em'])) ?>) · origem: <?= e($a['origem']) ?> · bairro: <strong><?= e(bairro_nome((int) $a['bairro_id'])) ?></strong><?= $a['endereco'] ? ' · ' . e($a['endereco']) : '' ?></p>
        <?php if ($area): ?><p class="caixa-aviso">Local dentro de área de risco mapeada: <strong><?= e($area['nome']) ?></strong>.</p><?php endif; ?>
        <p class="peq">Código de consulta do morador: <strong class="codigo-consulta"><?= e(protocolo_codigo($a['token'])) ?></strong> (informe junto com o protocolo a quem avisou por telefone).</p>
        <?php if ($a['trote']): ?><p class="caixa-perigo">Marcado como <strong>aviso falso (trote)</strong>.</p><?php endif; ?>
        <?php if ($a['nome'] || $a['telefone'] || $a['email']): ?><p class="peq"><strong>Contato do morador:</strong> <?= e(trim(($a['nome'] ?: '') . ' ' . ($a['telefone'] ?: '') . ' ' . ($a['email'] ?: ''))) ?></p><?php else: ?><p class="peq">Aviso anônimo (sem contato).</p><?php endif; ?>
        <?php if ($fotos): ?><div class="fotos"><?php foreach ($fotos as $f): ?><figure style="margin:0"><a href="<?= e(foto_url($f['arquivo'])) ?>" target="_blank"><img src="<?= e(foto_url($f['arquivo'])) ?>" alt="Foto do caso (<?= e($f['origem']) ?>)" loading="lazy"<?= $f['oculta'] ? ' class="moderada"' : '' ?>></a>
          <figcaption class="peq"><?= e($f['origem']) ?><?= $f['oculta'] ? ' · <strong>oculta</strong> (' . e($f['oculta_motivo']) . ')' : '' ?><br><button class="btn btn-peq btn-claro" type="button" data-moderar="foto" data-foto="<?= (int) $f['id'] ?>" data-ocultar="<?= $f['oculta'] ? 0 : 1 ?>"><?= $f['oculta'] ? 'Mostrar de novo' : 'Ocultar' ?></button></figcaption></figure><?php endforeach; ?></div><?php endif; ?>
      </section>
      <section class="card"><h2>Local</h2><div id="mapa-caso" class="mapa" style="height:280px"></div></section>
      <?php if ($filhos): ?><section class="card"><h2><?= count($filhos) ?> aviso(s) de outros moradores somados</h2><ul><?php foreach ($filhos as $f): ?><li><strong><?= e($f['protocolo']) ?></strong> · <?= e(tempo_rel($f['criado_em'])) ?> · <?= e(mb_substr(aviso_relato($f), 0, 100)) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
      <?php if ($vist): ?><section class="card"><h2>Vistoria<?= $vist['numero'] ? ' · laudo ' . e($vist['numero']) : '' ?></h2><p><strong>Decisão:</strong> <?= e(STATUS[$vist['decisao']] ?? $vist['decisao']) ?></p><p><?= e($vist['laudo']) ?></p><p class="peq">Assinado por <?= e($vist['assinatura_nome']) ?> (<?= e($vist['assinatura_matricula']) ?>) em <?= e(data_br($vist['criado_em'])) ?></p></section><?php endif; ?>
    </div>

    <div class="grade">
      <section class="card">
        <h2>Ações</h2>
        <div class="campo"><label for="novo-status">Mudar status</label>
          <select id="novo-status"><?php foreach (STATUS as $k => $v): if ($k === 'agrupado') continue; ?><option value="<?= e($k) ?>" <?= $k === $a['status'] ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-peq" type="button" data-acao="status">Atualizar status</button>
        <?php if (!$a['trote']): ?><button class="btn btn-peq btn-claro" type="button" data-acao="trote" data-confirma="Marcar este aviso como falso (trote)? O caso é encerrado e, se o mesmo aparelho repetir, ele fica impedido de enviar avisos pelo site.">Marcar como trote</button><?php endif; ?>
        <hr style="border:0;border-top:1px solid var(--borda);margin:14px 0">
        <div class="campo"><label for="agente">Atribuir a um agente</label>
          <select id="agente"><option value="">— ninguém —</option><?php foreach ($agentes as $g): ?><option value="<?= (int) $g['id'] ?>" <?= (int) $a['agente_id'] === (int) $g['id'] ? 'selected' : '' ?>><?= e($g['nome']) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-peq" type="button" data-acao="atribuir">Atribuir</button>
        <hr style="border:0;border-top:1px solid var(--borda);margin:14px 0">
        <div class="campo"><label for="prioridade">Prioridade</label>
          <select id="prioridade"><?php foreach (PRIORIDADES as $k => $v): ?><option value="<?= e($k) ?>" <?= $k === $a['prioridade'] ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn-peq btn-claro" type="button" data-acao="prioridade">Alterar prioridade</button>
      </section>
      <section class="card">
        <h2>Resposta pública ao morador</h2>
        <p class="peq">Aparece na página de protocolo do morador.</p>
        <div class="campo"><textarea id="resposta" rows="4" aria-label="Resposta pública"><?= e($a['resposta_publica']) ?></textarea></div>
        <button class="btn btn-peq btn-laranja" type="button" data-acao="resposta">Publicar resposta</button>
        <p class="peq espaco">Link do morador: <a href="<?= e(url('protocolo/?t=' . $a['token'])) ?>" target="_blank">abrir acompanhamento</a></p>
      </section>
      <section class="card" id="encaminhar">
        <h2>Encaminhar a outra secretaria</h2>
        <?php if ($a['secretaria']): $lk = url_abs('secretaria/?t=' . $a['secretaria_token']); ?>
          <p>Encaminhado a <strong><?= e($a['secretaria']) ?></strong> · situação: <strong><?= e($a['secretaria_status']) ?></strong></p>
          <div class="campo"><label for="lk">Link sem login para a secretaria</label><input id="lk" type="text" readonly value="<?= e($lk) ?>"><?php if ($a['secretaria_token_expira_em']): ?><span class="peq">Vale até <?= e(data_br($a['secretaria_token_expira_em'])) ?>. Encaminhar de novo gera outro link e cancela este.</span><?php endif; ?></div>
          <div class="linha-btn"><button class="btn btn-peq btn-claro" type="button" data-copiar="#lk"><?= icone('copy', 16) ?> Copiar link</a></button><a class="btn btn-peq btn-claro" target="_blank" href="<?= e($lk) ?>">Abrir como a secretaria</a></div>
        <?php else: ?>
          <div class="campo"><label for="sec">Secretaria</label><select id="sec"><?php foreach (secretarias() as $s): ?><option><?= e($s['nome']) ?></option><?php endforeach; ?></select></div>
          <button class="btn btn-peq" type="button" data-acao="encaminhar">Encaminhar e gerar link</button>
          <p class="peq espaco">A secretaria recebe um link sem login para atualizar o caso. O morador vê a resposta no protocolo.</p>
        <?php endif; ?>
      </section>
      <section class="card" id="moderacao"><h2>Moderação</h2>
        <p class="peq">Oculte o relato ou uma foto que exponha terceiros (rosto, placa, casa), tenha ofensa ou nada a ver com o risco. Nada é apagado: a equipe continua vendo o original, e fica registrado quem ocultou e por quê. O morador, a secretaria e a TV deixam de ver.</p>
        <div class="campo"><label for="mod-motivo">Motivo</label><input id="mod-motivo" type="text" maxlength="200" placeholder="Ex.: foto mostra o rosto de um vizinho"></div>
        <button class="btn btn-peq btn-claro" type="button" data-moderar="relato" data-ocultar="<?= $a['descricao_oculta'] ? 0 : 1 ?>"><?= $a['descricao_oculta'] ? 'Mostrar o relato de novo' : 'Ocultar o relato' ?></button>
        <?php if ($fotos): ?><p class="peq espaco">Para as fotos, use o botão embaixo de cada uma.</p><?php endif; ?>
      </section>
      <section class="card"><h2>Nota interna</h2><div class="campo"><textarea id="nota" rows="2" aria-label="Nota interna"></textarea></div><button class="btn btn-peq btn-claro" type="button" data-acao="nota">Registrar nota</button></section>
      <section class="card"><h2>Histórico completo</h2><ol class="linha hist"><?php foreach ($hist as $h): ?><li class="<?= $h['publico'] ? '' : 'priv' ?>"><time><?= e(data_br($h['criado_em'])) ?> · <?= e($h['autor']) ?> <?= $h['publico'] ? '· visível ao morador' : '· interno' ?></time><?= e($h['detalhe']) ?></li><?php endforeach; ?></ol></section>
    </div>
  </div>
</div>
<?php rodape();
