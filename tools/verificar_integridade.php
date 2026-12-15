<?php
/**
 * Confere a integridade: laudos selados (hash e corrente) e auditoria (corrente de hashes).
 * Uso: php tools/verificar_integridade.php   (sai com código 1 se houver problema)
 * O cron roda a mesma conferência uma vez por dia e a saúde (/saude.php) mostra o resultado.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$r = integridade_conferir();
echo "Laudos selados: {$r['laudos']}\n";
echo "Registros de auditoria selados: {$r['auditoria']}" . ($r['ultimo_selo'] ? " (último selo {$r['ultimo_selo']['seq']}: {$r['ultimo_selo']['hash']})" : '') . "\n";
if (!$r['problemas']) { echo "Tudo confere.\n"; exit(0); }
foreach ($r['problemas'] as $p) echo "PROBLEMA: $p\n";
exit(1);
