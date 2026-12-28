<?php
/**
 * Saúde do sistema para monitoramento (UptimeRobot, Uptime Kuma, Zabbix…).
 *   GET /saude.php           {"status":"ok"} com HTTP 200, ou HTTP 503 se algo essencial falhou
 *   GET /saude.php?t=TOKEN   o mesmo, com o detalhe de cada checagem ('saude_token' no config)
 * Sem o token não mostra detalhes (eles ajudariam um atacante).
 */
declare(strict_types=1);
const SEM_CHECAGEM_BANCO = true;
require __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $c = saude_checagens();
} catch (Throwable $e) {
    $c = ['geral' => ['falha', 'erro inesperado']];
}
$st = saude_status($c);
http_response_code($st === 'falha' ? 503 : 200);
$tok = (string) cfg('saude_token', '');
$out = ['status' => $st, 'em' => date('c')];
if (strlen($tok) >= 16 && hash_equals($tok, (string) ($_GET['t'] ?? ''))) {
    $out['versao'] = versao_sistema();
    foreach ($c as $k => [$s, $msg]) $out['checagens'][$k] = ['status' => $s, 'detalhe' => $msg];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
