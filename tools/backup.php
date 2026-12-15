<?php
/**
 * Backup do banco e das fotos.
 *   php tools/backup.php            faz um backup agora (storage/backups/AAAAMMDD-HHMMSS)
 *   php tools/backup.php --sem-fotos
 *   php tools/backup.php --listar   lista os backups e confere cada um
 * O cron faz um por dia quando 'backup' => ['ativo' => true] no config.
 * Copie a pasta para fora do servidor (docs/operacao/backup.md).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
if (in_array('--listar', $argv, true)) {
    foreach (backups_lista() as $b) {
        $p = backup_conferir($b['pasta']);
        printf("%s  %s  %d linhas  fotos: %s  %s  %s\n", $b['nome'], $b['ambiente'] ?? '?', array_sum($b['tabelas'] ?? []), $b['fotos'] ?? '-', !empty($b['cifrado']) ? 'cifrado' : 'aberto', $p ? 'PROBLEMA: ' . implode('; ', $p) : 'confere');
    }
    exit(0);
}
$m = backup_criar(in_array('--sem-fotos', $argv, true) ? false : null);
echo "Backup criado em {$m['pasta']}\n";
echo 'Tabelas: ' . count($m['tabelas']) . ', linhas: ' . array_sum($m['tabelas']) . ', fotos: ' . ($m['fotos'] ?? 'não incluídas') . ', laudos: ' . $m['laudos'] . ($m['cifrado'] ? ', cifrado' : ', SEM cifra (configure backup.chave)') . "\n";
