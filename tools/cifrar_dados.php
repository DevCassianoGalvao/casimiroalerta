<?php
/**
 * Cifra os dados pessoais que ainda estão em texto aberto (registros anteriores à Etapa 3).
 * Rode uma vez, depois de configurar 'chave_app':  php tools/cifrar_dados.php
 * É seguro rodar de novo: o que já está cifrado é ignorado.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
if (em_producao() && (string) cfg('chave_app', '') === '') { fwrite(STDERR, "Configure 'chave_app' antes.\n"); exit(1); }
foreach (cifrar_pendentes() as $tab => $n) echo "$tab: $n registro(s) cifrado(s)\n";
