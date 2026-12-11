<?php
require __DIR__ . '/../../app/bootstrap.php';
$t = cfg('telefones');
$guias = [
 'enchente' => ['Enchente e alagamento', 'cat-alagamento', [
   'Antes' => ['Saiba qual é o ponto de apoio mais próximo e o caminho mais seguro até ele.', 'Guarde documentos, remédios e carregador em uma sacola de fácil acesso.', 'Cadastre o seu e-mail nos alertas e o seu CEP no SMS ' . $t['sms_idap'] . '.', 'Não jogue lixo em ruas, valas e bueiros.'],
   'Durante' => ['Vá para um lugar alto. Não espere a água subir dentro de casa.', 'Desligue a energia e o gás se der tempo, sem tocar em nada molhado.', 'Nunca atravesse rua alagada, a pé ou de carro: a correnteza engana.', 'Ligue 199 ou 193 se houver gente em risco.'],
   'Depois' => ['Só volte para casa quando a Defesa Civil liberar.', 'Cuidado com água suja, fios caídos e animais. Use bota e luvas ao limpar.', 'Jogue fora alimentos que tocaram na água.', 'Registre os danos e procure a Defesa Civil para o cadastro da sua família.']]],
 'deslizamento' => ['Deslizamento de terra', 'cat-barranco', [
   'Antes' => ['Fique atento a trincas no chão e nas paredes, árvores ou postes inclinados e água barrenta saindo do morro.', 'Não construa nem jogue entulho e lixo em encostas.', 'Combine com a família para onde ir se for preciso sair.'],
   'Durante' => ['Saia da casa assim que ouvir estalos ou ver terra caindo. Não espere.', 'Afaste-se da encosta e das casas logo abaixo dela.', 'Ajude idosos, crianças e pessoas com dificuldade para andar.', 'Ligue 199.'],
   'Depois' => ['Não volte antes da vistoria da Defesa Civil: pode haver novos deslizamentos.', 'Avise sobre pessoas desaparecidas ou presas.', 'Peça a vistoria do imóvel pelo site.']]],
 'ventania' => ['Ventania e queda de árvores', 'cat-arvore', [
   'Antes' => ['Peça a poda de árvores com galhos secos ou sobre fios pelo site.', 'Prenda ou guarde objetos soltos no quintal e na varanda.'],
   'Durante' => ['Fique dentro de casa, longe de janelas.', 'Não se abrigue debaixo de árvores, postes ou placas.', 'Fios caídos: não encoste e ligue 193.'],
   'Depois' => ['Cuidado com galhos pendurados e fios. Não ande por ruas com árvore caída.', 'Avise pelo site qualquer árvore em risco.']]],
 'ressaca' => ['Ressaca e erosão na orla', 'cat-erosao', [
   'Antes' => ['Acompanhe os alertas de ressaca e de ondas altas.', 'Retire barcos, quiosques móveis e objetos da faixa de areia.'],
   'Durante' => ['Não entre no mar nem fique na beira da água.', 'Afaste-se do calçadão, de escadas e de estruturas danificadas.', 'Em risco, ligue 193.'],
   'Depois' => ['Mantenha distância de áreas isoladas e de estruturas abaladas.', 'Avise pelo site sobre buracos, erosão e imóveis ameaçados.']]],
];
cabecalho(['titulo' => 'O que fazer', 'nav' => 'guia/', 'js' => ['cadastro.js']]);
?>
<div class="wrap estreito">
  <h1>O que fazer em caso de risco</h1>
  <p>Escolha o tipo de situação. Os conselhos valem para <strong>antes, durante e depois</strong>. Você pode ouvir qualquer um deles em voz alta.</p>
  <div class="caixa-aviso"><strong>Perigo agora?</strong> Ligue <a href="tel:<?= e($t['defesa_civil']) ?>"><strong><?= e($t['defesa_civil']) ?></strong></a> (Defesa Civil) ou <a href="tel:<?= e($t['bombeiros']) ?>"><strong><?= e($t['bombeiros']) ?></strong></a> (Bombeiros).</div>
  <?php foreach ($guias as $k => [$tit, $ic, $fases]): ?>
    <details class="card espaco" id="<?= e($k) ?>" <?= $k === 'enchente' ? 'open' : '' ?>>
      <summary style="cursor:pointer;font-weight:800;font-size:1.15rem;color:var(--azul);min-height:44px;display:flex;align-items:center;gap:10px"><?= icone($ic, 28) ?> <?= e($tit) ?></summary>
      <div id="g-<?= e($k) ?>">
        <?php foreach ($fases as $fase => $itens): ?><h3><?= e($fase) ?></h3><ul><?php foreach ($itens as $i): ?><li><?= e($i) ?></li><?php endforeach; ?></ul><?php endforeach; ?>
      </div>
      <button class="btn btn-claro btn-peq" type="button" data-ouvir="#g-<?= e($k) ?>"><?= icone('volume', 16) ?> Ouvir</button>
    </details>
  <?php endforeach; ?>

  <section class="card espaco" id="kit"><h2><?= icone('abrigo', 24) ?> Kit de emergência</h2>
    <div id="g-kit"><ul><li>Documentos pessoais em saco plástico</li><li>Remédios de uso contínuo e receitas</li><li>Água e alimentos que não estragam (para 3 dias)</li><li>Lanterna, pilhas e carregador portátil</li><li>Roupas, cobertor e itens de higiene</li><li>Telefones importantes anotados no papel</li></ul></div>
    <button class="btn btn-claro btn-peq" type="button" data-ouvir="#g-kit"><?= icone('volume', 16) ?> Ouvir</button></section>

  <section class="card espaco"><h2><?= icone('phone', 24) ?> Telefones úteis</h2>
    <table class="tab"><tr><td>Defesa Civil</td><td><a href="tel:199"><strong>199</strong></a></td></tr><tr><td>Bombeiros</td><td><a href="tel:193"><strong>193</strong></a></td></tr><tr><td>SAMU</td><td><a href="tel:192"><strong>192</strong></a></td></tr><tr><td>Polícia Militar</td><td><a href="tel:190"><strong>190</strong></a></td></tr><tr><td>Alerta oficial por SMS (IDAP)</td><td><a href="<?= e(url('alertas/sms.php')) ?>"><strong><?= e($t['sms_idap']) ?></strong></a></td></tr></table></section>

  <section class="card espaco"><h2>Alguém em casa precisa de ajuda para sair?</h2><p>Pessoas acamadas, idosos que moram sozinhos ou com deficiência podem ser cadastrados para que a Defesa Civil saiba onde agir primeiro. Só a coordenação e o plantão veem esses dados.</p><a class="btn btn-laranja" href="<?= e(url('guia/ajuda.php')) ?>">Cadastrar pessoa que precisa de ajuda</a></section>
</div>
<?php rodape();
