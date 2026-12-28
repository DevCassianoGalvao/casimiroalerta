<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$a = q_row('SELECT * FROM alertas WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
if (!$a) { http_response_code(404); exit('Alerta não encontrado.'); }
$nomes = alerta_bairros_nomes((int) $a['id']);
$ponto = $a['ponto_apoio_id'] ? q_row('SELECT * FROM pontos_apoio WHERE id=?', [$a['ponto_apoio_id']]) : null;
$pendente = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status="fila"', [$a['id']]);
$exemplo = q_row('SELECT email FROM alerta_envios WHERE alerta_id=? AND status="entregue" ORDER BY aberto DESC, id LIMIT 1', [$a['id']]);
cabecalho(['titulo' => 'Alerta enviado', 'area' => 'painel', 'nav' => 'painel/alertas.php', 'js' => ['card.js', 'alerta.js']]);
$orient = trim(explode("\n\n", $a['corpo'])[1] ?? explode("\n\n", $a['corpo'])[0]);
?>
<div class="wrap" id="alerta" data-id="<?= (int) $a['id'] ?>" data-pendente="<?= $pendente ?>" data-total="<?= (int) $a['total'] ?>"
     data-nivel="<?= e($a['nivel']) ?>" data-bairros="<?= e(lista_bairros_txt($nomes)) ?>" data-assunto="<?= e($a['assunto']) ?>" data-orient="<?= e(preg_replace('/\s+/', ' ', $orient)) ?>" data-ponto="<?= e($ponto['nome'] ?? '') ?>">
  <p><a href="<?= e(url('painel/alertas.php')) ?>">← Alertas</a></p>
  <div class="cab-pagina"><div><h1><?= e($a['assunto']) ?></h1><div class="fila-topo"><?= emblema_nivel($a['nivel']) ?> <span class="status"><?= e(ucfirst($a['status'])) ?></span> <span class="peq"><?= e(data_br($a['criado_em'])) ?> · <?= $a['alcance'] === 'cidade' ? 'cidade inteira' : e(implode(', ', $nomes)) ?></span></div></div>
    <div class="linha-btn"><?php if ($a['status'] === 'enviado'): ?><a class="btn btn-claro btn-peq" href="<?= e(url('painel/alertas.php?retificar=' . $a['id'])) ?>">Retificar</a><button class="btn btn-claro btn-peq" id="b-cancelar" type="button">Cancelar alerta</button><?php endif; ?></div></div>
  <?php if (!empty($_GET['novo'])): ?><div class="aviso-flash flash-ok"><?= email_simulado() ? 'Alerta enviado (simulado: nenhum e-mail saiu).' : 'Alerta na fila de envio.' ?> Acompanhe abaixo.</div><?php endif; ?>

  <section class="card"><h2>Envio e entrega<?= email_simulado() ? ' (simulados)' : '' ?></h2>
    <div class="progresso" aria-hidden="true"><i id="prog" style="width:0"></i></div>
    <p class="peq" id="prog-txt">Preparando…</p>
    <div class="indicadores" style="margin-top:10px"><div class="ind"><b id="n-total"><?= (int) $a['total'] ?></b><span>destinatários</span></div><div class="ind"><b id="n-ent"><?= (int) $a['entregues'] ?></b><span>enviados</span></div><div class="ind"><b id="n-ab"><?= (int) $a['abertos'] ?></b><span>abertos</span></div><div class="ind"><b id="n-er"><?= (int) $a['erros'] ?></b><span>com erro</span></div></div>
    <?php if ($exemplo && demo_ativo()): ?><p><a class="btn btn-claro btn-peq" target="_blank" href="<?= e(url('demo/caixa.php?email=' . urlencode($exemplo['email']))) ?>"><?= icone('mail', 16) ?> Abrir o e-mail na caixa de entrada de demonstração (<?= e($exemplo['email']) ?>)</a></p><?php endif; ?>
  </section>
  <div class="grade g3 espaco">
    <section class="card"><h2>Texto pronto para o IDAP</h2><textarea id="idap" rows="5" readonly aria-label="Texto para o IDAP"><?= e($a['texto_idap']) ?></textarea><div class="linha-btn espaco"><span class="peq"><?= mb_strlen((string) $a['texto_idap']) ?> de <?= (int) cfg('idap_limite_caracteres') ?> caracteres</span><button class="btn btn-peq btn-claro" data-copiar="#idap" type="button"><?= icone('copy', 16) ?> Copiar</button></div></section>
    <section class="card"><h2>Card para redes sociais</h2><canvas id="card" width="1080" height="1080" style="width:100%;border-radius:10px;border:1px solid var(--borda)"></canvas><button class="btn btn-peq btn-claro espaco" id="b-card" type="button"><?= icone('download', 16) ?> Baixar PNG</button></section>
    <section class="card"><h2>O e-mail</h2><div class="celular"><iframe sandbox title="E-mail do alerta" srcdoc="<?= e(render_email_alerta($a, $nomes, $ponto, null, true)) ?>"></iframe></div></section>
  </div>
</div>
<?php rodape();
