<?php
// Nome antigo: a conferência agora cobre laudos e auditoria. Use tools/verificar_integridade.php.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/verificar_integridade.php';
