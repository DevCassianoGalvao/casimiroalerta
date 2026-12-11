<?php
require __DIR__ . '/../../app/bootstrap.php';
$i = null;
if (!empty($_GET['e'])) $i = q_row('SELECT i.* FROM alerta_envios e JOIN inscritos i ON i.id=e.inscrito_id WHERE e.token=?', [(string) $_GET['e']]);
elseif (!empty($_GET['t'])) $i = q_row('SELECT * FROM inscritos WHERE token=?', [(string) $_GET['t']]);
if ($i) { q('DELETE FROM inscrito_bairros WHERE inscrito_id=?', [$i['id']]); q('UPDATE inscritos SET confirmado=0 WHERE id=?', [$i['id']]); }
cabecalho(['titulo' => 'Cancelar cadastro', 'nav' => 'alertas/']);
?>
<div class="wrap estreito"><div class="card"><h1><?= $i ? 'Cadastro cancelado' : 'Link inválido' ?></h1>
<p><?= $i ? 'Você não receberá mais alertas por e-mail da Defesa Civil. Em emergência, continue contando com o 199, o 193 e o SMS ' . e(cfg('telefones.sms_idap')) . '.' : 'Este link de descadastro não é válido ou já foi usado.' ?></p>
<a class="btn btn-claro" href="<?= e(url('')) ?>">Voltar ao início</a></div></div>
<?php rodape();
