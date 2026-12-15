<?php
declare(strict_types=1);
/**
 * Troca da chave_app (dados pessoais cifrados).
 *   1. Gere a nova:  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 *   2. No config: 'chave_app' => NOVA e 'chave_app_anterior' => VELHA (o sistema segue funcionando com as duas).
 *   3. php tools/trocar_chave.php            confere (não muda nada)
 *      php tools/trocar_chave.php --aplicar  recifra tudo com a nova
 *   4. Quando sair "0 pendentes", apague 'chave_app_anterior' do config.
 * Os backups antigos continuam cifrados com a chave velha: guarde-a junto com eles.
 * Os hashes de e-mail (descadastros, eventos do Brevo) e os links de foto em aberto mudam; nada se perde.
 */
require __DIR__ . '/../app/bootstrap.php';

$aplicar = in_array('--aplicar', $argv, true);
try {
    if ($aplicar) { echo "Recifrando...\n"; $r = recifrar_tudo(true); }
    $r = recifrar_tudo(false);
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }

$pend = 0; $falhas = 0;
foreach ($r as $tab => $c) {
    printf("%-18s na chave nova: %5d   pendentes: %5d   não abrem: %d\n", $tab, $c['ja_na_nova'], $c['recifrados'], $c['falhas']);
    $pend += $c['recifrados']; $falhas += $c['falhas'];
}
echo $pend === 0 ? "0 pendentes." . ($falhas ? '' : " Pode apagar 'chave_app_anterior' do config.") . "\n" : "$pend pendentes. Rode com --aplicar.\n";
if ($falhas) echo "ATENÇÃO: $falhas valores não abrem com nenhuma das duas chaves (chave errada?). Não apague a chave anterior.\n";
if ($aplicar) auditar('chave_trocar', null, null, "pendentes=$pend falhas=$falhas", ['id' => null, 'nome' => 'sistema (tools/trocar_chave.php)']);
exit($falhas ? 1 : 0);
