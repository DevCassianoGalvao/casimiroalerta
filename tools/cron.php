<?php
/**
 * Rotinas automáticas. No cPanel, em "Cron Jobs", a cada minuto (cada rotina tem seu intervalo):
 *   * * * * * php /home/USUARIO/casimiro-alerta/tools/cron.php >/dev/null 2>&1
 * Opções: --forcar (roda tudo agora)  --verbose (mostra o resultado)
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$fp = fopen(sys_get_temp_dir() . '/casimiro-alerta-cron.lock', 'c');
if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) exit(0); // outra execução em andamento
// Código novo com banco antigo: atualiza (fora de produção) ou espera, para as rotinas não rodarem pela metade.
if (migracoes_pendentes()) {
    if (!migracao_automatica()) { fwrite(STDERR, "Migrações pendentes: rode php tools/migrar.php\n"); exit(1); }
    migrar();
}
$verbose = in_array('--verbose', $argv, true);
rotinas_executar(in_array('--forcar', $argv, true), $verbose ? fn(string $m) => print("$m\n") : null);
