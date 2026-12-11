<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
$cats = array_values(array_filter(categorias(), fn($c) => $c['slug'] !== 'pedido-ajuda'));
cabecalho(['titulo' => 'Aviso por telefone', 'area' => 'painel', 'nav' => 'painel/novo.php', 'mapa' => true, 'js' => ['novo.js']]);
?>
<div class="wrap estreito">
  <h1>Registrar aviso recebido por telefone</h1>
  <p class="peq">O operador registra em nome do morador. O aviso entra na fila e recebe protocolo normalmente.</p>
  <form id="f-tel" class="card">
    <div class="campo"><label for="categoria_id">Tipo de risco</label><select id="categoria_id" name="categoria_id" required><option value="">Escolha…</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label>Local (clique no mapa)</label><div id="mapa-tel" class="mapa" style="height:320px"></div><div class="caixa-info espaco" id="local-info">Clique no mapa para marcar o local informado.</div><div id="dup" class="caixa-aviso oculto"></div></div>
    <div class="campo"><label for="endereco">Endereço ou referência</label><input id="endereco" name="endereco" type="text" maxlength="200"></div>
    <div class="campo"><label for="descricao">O que a pessoa relatou</label><textarea id="descricao" name="descricao" required></textarea></div>
    <div class="grade g2"><div class="campo"><label for="nome">Nome de quem ligou</label><input id="nome" name="nome" type="text"></div><div class="campo"><label for="telefone">Telefone</label><input id="telefone" name="telefone" type="tel"></div></div>
    <p class="erro-campo" id="erro" role="alert"></p>
    <button class="btn btn-laranja" type="submit">Registrar aviso</button>
  </form>
</div>
<?php rodape();
