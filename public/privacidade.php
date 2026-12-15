<?php
require __DIR__ . '/../app/bootstrap.php';
$enc = (array) cfg('encarregado', []);
$dias = fn(string $k, int $p) => ret($k, $p);
$anos = fn(int $d) => $d % 365 === 0 ? ($d / 365) . ' ano' . ($d / 365 > 1 ? 's' : '') : $d . ' dias';
cabecalho(['titulo' => 'Privacidade e proteção de dados']);
?>
<div class="wrap estreito"><article class="card texto-longo">
  <h1>Privacidade e proteção de dados</h1>
  <p class="peq">Versão <?= e(cfg('privacidade_versao', '1')) ?> · atualizada em <?= e(cfg('privacidade_data', '')) ?></p>
  <p>O <?= e(cfg('nome')) ?> é o sistema da <?= e(cfg('orgao')) ?> para receber avisos de risco, enviar alertas preventivos e organizar a resposta a desastres. Esta página explica, em linguagem simples, quais dados pessoais o sistema usa, para quê e quais são os seus direitos, conforme a Lei Geral de Proteção de Dados (Lei 13.709/2018).</p>

  <h2>Quem cuida dos seus dados</h2>
  <p><strong>Controlador:</strong> <?= e(cfg('controlador', 'Prefeitura Municipal')) ?>.<br>
  <strong>Encarregado pelo tratamento de dados:</strong> <?= e($enc['nome'] ?? '') ?><?= !empty($enc['ato']) ? ' (' . e($enc['ato']) . ')' : '' ?>.
  <?php if (!empty($enc['email'])): ?><br>E-mail: <a href="mailto:<?= e($enc['email']) ?>"><?= e($enc['email']) ?></a><?php endif; ?>
  <?php if (!empty($enc['telefone'])): ?><br>Telefone: <?= e($enc['telefone']) ?><?php endif; ?>
  <?php if (!empty($enc['endereco'])): ?><br>Endereço: <?= e($enc['endereco']) ?><?php endif; ?></p>

  <h2>Quais dados, para quê e com que base na lei</h2>
  <div class="rolagem"><table class="tab">
    <tr><th>Situação</th><th>Dados</th><th>Para quê</th><th>Base legal (LGPD)</th></tr>
    <tr><td>Avisar um risco</td><td>Local, descrição e fotos. Nome, telefone e e-mail só se você quiser informar.</td><td>Atender o aviso, mandar a equipe e dar retorno a você.</td><td>Execução de política pública de proteção e defesa civil (art. 7º, III, e art. 23; Lei 12.608/2012).</td></tr>
    <tr><td>Pedido de ajuda e "estou seguro"</td><td>Localização no momento do pedido, nome e telefone se informados.</td><td>Socorro e contagem de pessoas em segurança durante a emergência.</td><td>Proteção da vida (art. 7º, VII) e política pública (art. 23).</td></tr>
    <tr><td>Alertas por e-mail</td><td>E-mail e bairros escolhidos; data, hora e versão do texto aceito.</td><td>Enviar avisos preventivos da Defesa Civil.</td><td>Consentimento (art. 7º, I). Você pode cancelar a qualquer momento.</td></tr>
    <tr><td>Pessoa que precisa de ajuda para sair de casa</td><td>Nome, endereço, contato e a condição (acamado, deficiência etc.), que é <strong>dado de saúde</strong>.</td><td>Priorizar a retirada dessas pessoas numa emergência.</td><td>Política pública e proteção da vida (art. 11, II, "b" e "e").</td></tr>
    <tr><td>Famílias atingidas</td><td>Nome do responsável, endereço, telefone, número de pessoas e necessidades.</td><td>Assistência humanitária e pedido de apoio federal (S2iD).</td><td>Política pública (art. 7º, III, e art. 23).</td></tr>
    <tr><td>Servidores que usam o painel</td><td>Nome, e-mail, matrícula e registros de acesso.</td><td>Controle de acesso e segurança.</td><td>Obrigação legal e política pública (art. 7º, II e III).</td></tr>
  </table></div>

  <h2>Quem acessa</h2>
  <p>Só servidores da Defesa Civil, cada um com sua conta e com acesso limitado ao que o trabalho exige. Os dados de pessoas vulneráveis e de famílias só aparecem para a coordenação e o plantão, e <strong>cada consulta fica registrada</strong>. Secretarias que recebem um caso encaminhado veem apenas aquele caso, por um link com validade.</p>
  <p>Os dados <strong>não são vendidos, nem usados para propaganda ou fins políticos</strong>. Podem ser compartilhados com outros órgãos públicos somente quando necessário para a resposta ao desastre ou por obrigação legal. O envio de e-mails usa um serviço contratado, que só processa os dados para fazer a entrega.</p>

  <h2>Por quanto tempo guardamos</h2>
  <ul>
    <li>Contato do morador em um aviso: <?= e($anos($dias('contato_aviso_dias', 730))) ?> depois do encerramento. Depois disso, o contato é apagado e o aviso fica só para estatística.</li>
    <li>Fotos de avisos: <?= e($anos($dias('fotos_dias', 1825))) ?> (as fotos de vistorias e laudos seguem as regras de guarda de documentos públicos).</li>
    <li>Cadastro de alertas não confirmado: <?= e($anos($dias('inscrito_nao_confirmado_dias', 7))) ?>. Ao cancelar o cadastro, o e-mail é apagado na hora.</li>
    <li>Pessoas que precisam de ajuda para sair de casa: revisão anual; sem revisão em <?= e($anos($dias('vulneravel_sem_revisao_dias', 730))) ?>, o cadastro é apagado.</li>
    <li>Famílias atingidas: <?= e($anos($dias('familias_dias', 1825))) ?>; depois, os dados pessoais são anonimizados.</li>
    <li>Registros de acesso: <?= e($anos($dias('auditoria_dias', 1825))) ?>.</li>
  </ul>

  <h2>Como protegemos</h2>
  <p>Conexão segura (HTTPS), contas individuais com senha forte e verificação em duas etapas, dados sensíveis cifrados no banco, fotos guardadas fora da área pública do site, registro de cada acesso a dados pessoais e cópias de segurança.</p>

  <h2>Cookies e armazenamento no aparelho</h2>
  <p>Usamos apenas o necessário para o site funcionar: um cookie de sessão (login e segurança dos formulários), um identificador aleatório do aparelho para evitar envios abusivos e, no seu navegador, o rascunho do aviso que você está preenchendo. Não usamos cookies de propaganda nem de rastreamento.</p>

  <h2>Seus direitos</h2>
  <p>Você pode pedir: confirmação de que tratamos seus dados, acesso a eles, correção, eliminação dos dados tratados com o seu consentimento, informação sobre compartilhamento e revogação do consentimento (art. 18).</p>
  <p><a class="btn btn-laranja" href="<?= e(url('meus-dados.php')) ?>">Fazer um pedido sobre meus dados</a></p>
  <p class="peq">A resposta vem do encarregado em até 15 dias. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

  <p class="caixa-aviso espaco"><strong>Emergência não é por aqui.</strong> Ligue 199 (Defesa Civil) ou 193 (Bombeiros).</p>
</article></div>
<?php rodape();
