<?php
/**
 * Aplica as migrações pendentes do banco (sql/migrations).
 *   php tools/migrar.php            aplica
 *   php tools/migrar.php --status   só lista o que falta
 * Rode depois de cada deploy. É seguro rodar várias vezes.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';

$pend = migracoes_pendentes();
if (in_array('--status', $argv, true)) {
    echo $pend ? "Pendentes:\n  " . implode("\n  ", array_keys($pend)) . "\n" : "Banco em dia.\n";
    exit(0);
}
$feitas = migrar(fn(string $m) => print("$m\n"));
echo $feitas ? 'Migrações aplicadas: ' . count($feitas) . "\n" : "Nada a aplicar: banco em dia.\n";
