<?php
/** Serve uma foto de aviso guardada fora da pasta pública. Exige link assinado e dentro da validade. */
require __DIR__ . '/../app/bootstrap.php';
$f = (string) ($_GET['f'] ?? '');
$exp = (int) ($_GET['e'] ?? 0);
$s = (string) ($_GET['s'] ?? '');
$nega = function (int $c): never { http_response_code($c); header('Cache-Control: no-store'); exit($c === 410 ? 'Link expirado. Recarregue a página.' : 'Não encontrado.'); };
if (!preg_match('/^[a-f0-9]{24}\.jpg$/', $f)) $nega(404);
if ($exp < time()) $nega(410);
if (!hash_equals(foto_assinatura($f, $exp), $s)) $nega(404);
$arq = pasta_fotos() . '/' . $f;
if (!is_file($arq)) $nega(404);
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($arq));
header('Cache-Control: private, max-age=' . max(0, min(3600, $exp - time())));
header('Content-Disposition: inline; filename="foto.jpg"');
header("Content-Security-Policy: default-src 'none'");
readfile($arq);
