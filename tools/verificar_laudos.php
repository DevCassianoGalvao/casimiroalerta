<?php
/**
 * Confere todos os laudos selados: o hash de cada um e a corrente entre eles.
 * Uso: php tools/verificar_laudos.php   (sai com código 1 se houver problema)
 * Rode depois de restaurar um backup e, de vez em quando, pelo cron.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$r = laudos_conferir_corrente();
echo "Laudos selados: {$r['total']}\n";
if (!$r['problemas']) { echo "Tudo confere.\n"; exit(0); }
foreach ($r['problemas'] as $p) echo "PROBLEMA: $p\n";
exit(1);
