<?php
/**
 * Webhook transacional do Brevo (entregue, aberto, devolvido, spam, descadastro).
 * Configure no Brevo: Transactional → Settings → Webhook, URL
 *   https://SEU-DOMINIO/webhooks/brevo.php?t=<brevo.webhook_token>
 * O token fica no config; sem ele o endpoint responde 404.
 */
require __DIR__ . '/../../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$tk = (string) cfg('brevo.webhook_token', '');
if ($tk === '' || strlen($tk) < 24 || !hash_equals($tk, (string) ($_GET['t'] ?? ''))) { http_response_code(404); exit('{"ok":false}'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('{"ok":false}'); }
$corpo = file_get_contents('php://input', false, null, 0, 2 * 1024 * 1024);
$d = json_decode((string) $corpo, true);
if (!is_array($d)) { http_response_code(400); exit('{"ok":false}'); }
// O Brevo manda um evento por chamada; aceita também uma lista.
$eventos = array_is_list($d) ? $d : [$d];
$res = [];
foreach (array_slice($eventos, 0, 500) as $ev) if (is_array($ev)) $res[] = brevo_evento($ev);
echo json_encode(['ok' => true, 'processados' => count($res)]);
