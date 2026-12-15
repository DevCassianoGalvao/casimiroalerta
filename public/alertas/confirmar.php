<?php
require __DIR__ . '/../../app/bootstrap.php';
$i = q_row('SELECT * FROM inscritos WHERE token=?', [(string) ($_GET['t'] ?? '')]);
if ($i) { q('UPDATE inscritos SET confirmado=1, confirmado_em=COALESCE(confirmado_em, ?) WHERE id=?', [agora(), $i['id']]); q('DELETE FROM descadastros WHERE email_hash=?', [email_hash($i['email'])]); }
cabecalho(['titulo' => 'Cadastro confirmado', 'nav' => 'alertas/']);
?>
<div class="wrap estreito"><div class="card"><h1><?= $i ? icone('check', 28) . ' Cadastro confirmado' : 'Link inválido' ?></h1>
<p><?= $i ? 'Pronto! Você vai receber os alertas dos bairros escolhidos em <strong>' . e($i['email']) . '</strong>. Para sair, use o link no fim de cada e-mail.' : 'Este link de confirmação não é válido.' ?></p>
<div class="linha-btn"><a class="btn btn-laranja" href="<?= e(url('alertas/')) ?>">Ver o mural de alertas</a><a class="btn btn-claro" href="<?= e(url('')) ?>">Início</a></div></div></div>
<?php rodape();
