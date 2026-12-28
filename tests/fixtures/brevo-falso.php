<?php
/** Brevo falso para os testes: aceita tudo; no caminho /recusa/ responde erro 400. */
header('Content-Type: application/json');
if (str_starts_with((string) $_SERVER['REQUEST_URI'], '/recusa/')) { http_response_code(400); echo '{"code":"invalid_parameter","message":"remetente recusado"}'; exit; }
http_response_code(201);
echo json_encode(['messageId' => '<' . bin2hex(random_bytes(8)) . '@teste>']);
