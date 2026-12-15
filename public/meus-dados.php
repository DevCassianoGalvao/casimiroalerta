<?php
require __DIR__ . '/../app/bootstrap.php';
sessao();
const TIPOS_TITULAR = ['confirmacao' => 'Saber se vocês têm dados meus', 'acesso' => 'Receber uma cópia dos meus dados', 'correcao' => 'Corrigir dados', 'exclusao' => 'Apagar meus dados',
    'informacao' => 'Saber com quem meus dados foram compartilhados', 'revogacao' => 'Retirar meu consentimento', 'outro' => 'Outro pedido'];
$erro = null; $feito = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $d = $_POST;
    try {
        if (!empty($d['website'])) throw new RuntimeException('ok');
        if (!limite_uso('titular:' . ip_cliente(), 5, 3600)) throw new InvalidArgumentException('Muitos pedidos deste aparelho. Tente mais tarde.');
        $tipo = (string) ($d['tipo'] ?? '');
        if (!isset(TIPOS_TITULAR[$tipo])) throw new InvalidArgumentException('Escolha o tipo de pedido.');
        $nome = trim((string) ($d['nome'] ?? '')); $contato = trim((string) ($d['contato'] ?? '')); $desc = trim((string) ($d['descricao'] ?? ''));
        if (mb_strlen($nome) < 3) throw new InvalidArgumentException('Informe seu nome completo.');
        if (!filter_var($contato, FILTER_VALIDATE_EMAIL) && strlen(preg_replace('/\D/', '', $contato)) < 10) throw new InvalidArgumentException('Informe um e-mail ou telefone com DDD para receber a resposta.');
        if (mb_strlen($desc) < 10) throw new InvalidArgumentException('Explique o pedido (por exemplo: o protocolo do aviso, o e-mail cadastrado ou o endereço).');
        $id = q_ins('INSERT INTO pedidos_titular (protocolo,tipo,nome,contato,descricao,ip,criado_em,prazo_em) VALUES (?,?,?,?,?,?,?,?)',
            ['tmp-' . bin2hex(random_bytes(6)), $tipo, cifrar(mb_substr($nome, 0, 120)), cifrar(mb_substr($contato, 0, 160)), cifrar(mb_substr($desc, 0, 3000)), ip_cliente(), agora(), date('Y-m-d H:i:s', time() + 15 * 86400)]);
        $prot = 'LGPD-' . date('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        q('UPDATE pedidos_titular SET protocolo=? WHERE id=?', [$prot, $id]);
        auditar('titular_pedido', 'pedidos_titular', $id, TIPOS_TITULAR[$tipo], ['id' => null, 'nome' => 'Titular (site)']);
        $feito = $prot;
    } catch (RuntimeException $e) { $feito = 'LGPD-' . date('Y') . '-00000'; }
    catch (InvalidArgumentException $e) { $erro = $e->getMessage(); }
}
cabecalho(['titulo' => 'Pedido sobre meus dados']);
?>
<div class="wrap estreito"><div class="card">
  <h1>Pedido sobre meus dados</h1>
  <?php if ($feito): ?>
    <p class="aviso-flash flash-ok" role="status">Pedido registrado. Protocolo <strong><?= e($feito) ?></strong>.</p>
    <p>O encarregado de dados responde em até <strong>15 dias</strong> pelo contato que você informou. Para sua segurança, podemos pedir que confirme a sua identidade antes de entregar ou apagar dados.</p>
  <?php else: ?>
    <p>Use este formulário para exercer os direitos da LGPD (art. 18). Quem responde é o encarregado de dados da Prefeitura. <a href="<?= e(url('privacidade.php')) ?>">Leia a política de privacidade</a>.</p>
    <p class="peq"><strong>Quer só parar de receber alertas por e-mail?</strong> Use o link "Cancelar o cadastro" no fim de qualquer alerta: é imediato.</p>
    <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post"><?= csrf_campo() ?>
      <div class="campo"><label for="tipo">O que você quer?</label><select id="tipo" name="tipo" required><option value="">Escolha</option><?php foreach (TIPOS_TITULAR as $k => $v): ?><option value="<?= e($k) ?>"<?= ($_POST['tipo'] ?? '') === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label for="nome">Nome completo</label><input id="nome" type="text" name="nome" required value="<?= e((string) ($_POST['nome'] ?? '')) ?>" autocomplete="name"></div>
      <div class="campo"><label for="contato">E-mail ou telefone para a resposta</label><input id="contato" type="text" name="contato" required value="<?= e((string) ($_POST['contato'] ?? '')) ?>"></div>
      <div class="campo"><label for="descricao">Explique o pedido</label><textarea id="descricao" name="descricao" rows="4" required placeholder="Ex.: protocolo CA-2026-000123, e-mail cadastrado nos alertas, endereço..."><?= e((string) ($_POST['descricao'] ?? '')) ?></textarea></div>
      <div class="honeypot" aria-hidden="true"><label for="website">Não preencha</label><input id="website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
      <p class="peq">Os dados deste formulário são usados só para responder ao seu pedido.</p>
      <button class="btn btn-laranja" type="submit">Enviar pedido</button>
    </form>
  <?php endif; ?>
</div></div>
<?php rodape();
