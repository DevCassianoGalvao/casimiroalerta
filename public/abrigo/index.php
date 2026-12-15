<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$p = q_row('SELECT * FROM pontos_apoio WHERE token=? AND (token_expira_em IS NULL OR token_expira_em > NOW())', [(string) ($_GET['t'] ?? '')]);
cabecalho(['titulo' => 'Lotação do abrigo', 'area' => 'simples', 'sem_emergencia' => false, 'js' => ['abrigo.js']]);
?>
<div class="wrap estreito">
<?php if (!$p): ?><div class="card"><h1>Link inválido</h1><p>Peça um novo link à Defesa Civil.</p></div>
<?php else: ?>
  <div class="card" id="ab" data-t="<?= e($p['token']) ?>" data-cap="<?= (int) $p['capacidade'] ?>">
    <h1><?= e($p['nome']) ?></h1><p class="peq"><?= e($p['endereco']) ?></p>
    <p>Atualize quantas pessoas estão no abrigo agora. A mudança aparece na hora na página pública da Defesa Civil.</p>
    <div class="centro"><div style="font-size:4.5rem;line-height:1;font-weight:800;letter-spacing:-.04em;color:#fff" id="oc"><?= (int) $p['ocupacao'] ?></div><div>de <strong><?= (int) $p['capacidade'] ?></strong> vagas</div><div class="espaco"><span class="lotacao" id="sit"></span></div></div>
    <div class="grade g2 espaco"><button class="btn btn-grande btn-claro" data-d="-5" type="button">− 5</button><button class="btn btn-grande btn-claro" data-d="5" type="button">+ 5</button><button class="btn btn-grande" data-d="-1" type="button">− 1</button><button class="btn btn-grande" data-d="1" type="button">+ 1</button></div>
    <div class="campo espaco"><label for="exato">Ou informe o número exato</label><input id="exato" type="number" min="0" value="<?= (int) $p['ocupacao'] ?>"><button class="btn btn-laranja espaco" id="salvar" type="button">Salvar número</button></div>
    <p class="peq">Atualizado <?= e(tempo_rel($p['atualizado_em'])) ?>. Este link é secreto: não compartilhe.</p>
  </div>
<?php endif; ?></div>
<?php rodape();
