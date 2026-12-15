<?php
require __DIR__ . '/../../app/bootstrap.php';
foreach (glob(APP_ROOT . '/app/api/*.php') as $f) require_once $f;

$a = preg_replace('/[^a-z0-9_]/', '', (string) ($_GET['a'] ?? ''));
$fn = 'api_' . $a;
if ($a === '' || !function_exists($fn)) erro_json('Ação inexistente.', 404);
if (str_starts_with($a, 'co_sim_') && !demo_ativo()) erro_json('Ação inexistente.', 404);
if (str_starts_with($a, 'pn_')) exigir_login(['coordenador', 'operador'], true);
elseif (str_starts_with($a, 'co_')) exigir_login(['coordenador'], true);
elseif (str_starts_with($a, 'ag_')) exigir_login([], true);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { sessao(); csrf_exigir(); }
// Trilha de auditoria: toda ação de escrita feita por usuário logado.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && preg_match('/^(pn|co|ag)_/', $a)) {
    $d = entrada();
    $reg = $d['id'] ?? $d['aviso_id'] ?? $d['caso_id'] ?? null;
    auditar($a, null, is_numeric($reg) ? (int) $reg : null, isset($d['status']) && is_string($d['status']) ? 'status: ' . $d['status'] : '');
}
try {
    $fn();
} catch (InvalidArgumentException $e) {
    erro_json($e->getMessage(), 422);
} catch (Throwable $e) {
    error_log('[casimiro-alerta] ' . $e);
    erro_json(cfg('debug') ? $e->getMessage() : 'Erro interno. Tente novamente.', 500);
}
