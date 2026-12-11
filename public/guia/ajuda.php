<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
cabecalho(['titulo' => 'Cadastro de pessoa que precisa de ajuda', 'nav' => 'guia/', 'js' => ['vuln.js']]);
?>
<div class="wrap estreito">
  <h1>Pessoa que precisa de ajuda para sair de casa</h1>
  <p class="caixa-aviso">Este cadastro <strong>não é atendimento de emergência</strong>. Em perigo agora, ligue 199 ou 193.</p>
  <form id="f-vuln" class="card" novalidate>
    <div class="honeypot" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
    <div class="campo"><label for="nome">Nome da pessoa</label><input id="nome" name="nome" type="text" required></div>
    <div class="campo"><label for="nec">Situação</label><select id="nec" name="necessidade"><option value="acamado">Pessoa acamada</option><option value="idoso_sozinho">Idoso que mora sozinho</option><option value="deficiencia">Pessoa com deficiência</option><option value="outro">Outra necessidade</option></select></div>
    <div class="campo"><label for="end">Endereço</label><input id="end" name="endereco" type="text" required></div>
    <div class="campo"><label for="bairro">Bairro</label><select id="bairro" name="bairro_id"><?php foreach (bairros() as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option><?php endforeach; ?></select></div>
    <div class="grade g2"><div class="campo"><label for="contato">Nome de um contato</label><input id="contato" name="contato" type="text"></div><div class="campo"><label for="tel">Telefone do contato</label><input id="tel" name="telefone" type="tel"></div></div>
    <div class="campo"><label for="obs">Observações (ex.: usa cadeira de rodas, oxigênio)</label><textarea id="obs" name="observacao" rows="3"></textarea></div>
    <label class="check campo"><input type="checkbox" name="aceite" value="1"> <span>Concordo com o uso destes dados pela Defesa Civil, apenas para ajudar em situações de risco. Só a coordenação e o plantão têm acesso. <a href="<?= e(url('privacidade.php')) ?>">Privacidade</a>.</span></label>
    <p class="erro-campo" id="erro" role="alert"></p><button class="btn btn-laranja btn-grande" type="submit">Enviar cadastro</button>
  </form>
  <div id="ok" class="card oculto"><h2><?= icone('check', 24) ?> Cadastro recebido</h2><p>Obrigado. A Defesa Civil vai guardar estes dados com segurança.</p><a class="btn btn-claro" href="<?= e(url('guia/')) ?>">Voltar ao guia</a></div>
</div>
<?php rodape();
