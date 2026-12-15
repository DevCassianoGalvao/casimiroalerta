<?php
/**
 * Restaura um backup feito por tools/backup.php. APAGA os dados atuais do banco.
 *   php tools/restaurar.php storage/backups/20261215-030000
 *   php tools/restaurar.php <pasta> --sem-fotos
 *   php tools/restaurar.php <pasta> --sim        não pergunta (uso em teste/automação; recusado em produção)
 * Em produção, além de digitar RESTAURAR, é preciso passar --producao.
 * Depois de restaurar, confere a corrente dos laudos e a da auditoria (com o último selo guardado no manifesto).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$args = array_values(array_filter(array_slice($argv, 1), fn($a) => !str_starts_with($a, '--')));
$dir = $args[0] ?? '';
if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "Informe a pasta do backup. Backups disponíveis:\n"); foreach (backups_lista() as $b) fwrite(STDERR, "  {$b['pasta']}\n"); exit(1); }
$dir = rtrim(realpath($dir), '/');
$m = json_decode((string) @file_get_contents("$dir/manifesto.json"), true) ?: [];
echo "Backup de {$m['criado_em']} (ambiente {$m['ambiente']}), " . array_sum($m['tabelas'] ?? []) . " linhas, fotos: " . ($m['fotos'] ?? 'não') . ".\n";
echo 'Banco de destino: ' . cfg('db.nome') . ' em ' . cfg('db.host') . ' (ambiente ' . ambiente() . ").\n";
if ($p = backup_conferir($dir)) { fwrite(STDERR, "Backup com problema:\n - " . implode("\n - ", $p) . "\n"); exit(1); }
$sim = in_array('--sim', $argv, true);
if (em_producao() && (!in_array('--producao', $argv, true) || $sim)) { fwrite(STDERR, "Em produção, rode com --producao e confirme digitando RESTAURAR.\n"); exit(1); }
if (!$sim) {
    echo "Isto APAGA os dados atuais. Digite RESTAURAR para continuar: ";
    if (trim((string) fgets(STDIN)) !== 'RESTAURAR') { echo "Cancelado.\n"; exit(1); }
}
$r = backup_restaurar($dir, !in_array('--sem-fotos', $argv, true), fn($t) => print("$t\n"));
auditar('backup_restaurar', null, null, basename($dir) . ' (' . $r['comandos'] . ' comandos)');
echo "Laudos selados: {$r['laudos']['total']}. " . ($r['laudos']['problemas'] ? "PROBLEMAS:\n - " . implode("\n - ", $r['laudos']['problemas']) : 'Corrente confere.') . "\n";
echo "Auditoria: {$r['auditoria']['total']} registros selados. " . ($r['auditoria']['problemas'] ? "PROBLEMAS:\n - " . implode("\n - ", $r['auditoria']['problemas']) : 'Corrente confere.') . "\n";
echo "Pronto.\n";
