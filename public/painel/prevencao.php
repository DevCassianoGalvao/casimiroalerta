<?php
require __DIR__ . '/../../app/bootstrap.php';
exigir_login(['coordenador', 'operador']);
cabecalho(['titulo' => 'Prevenção', 'area' => 'painel', 'nav' => 'painel/prevencao.php']);
?>
<div class="wrap">
  <h1>Prevenção</h1>
  <div class="grade g3">
    <a class="card" style="text-decoration:none;color:inherit" href="<?= e(url('guia/')) ?>" target="_blank"><h2><?= icone('shield', 24) ?> Guia “o que fazer”</h2><p>Enchente, deslizamento, ventania e ressaca: antes, durante e depois. Kit de emergência e telefones.</p></a>
    <a class="card" style="text-decoration:none;color:inherit" href="<?= e(url('painel/placas.php')) ?>"><h2><?= icone('qr', 24) ?> Placas com QR Code</h2><p>Uma placa para imprimir por área de risco: o QR abre o aviso com o local preenchido e divulga os alertas.</p></a>
    <a class="card" style="text-decoration:none;color:inherit" href="<?= e(url('painel/vulneraveis.php')) ?>"><h2><?= icone('user', 24) ?> Pessoas que precisam de ajuda para sair</h2><p>Cadastro sensível (LGPD). Visível só para coordenação e plantão, com registro de cada acesso.</p></a>
  </div>
</div>
<?php rodape();
