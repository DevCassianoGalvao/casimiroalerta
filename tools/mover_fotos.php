<?php
/**
 * Move as fotos da pasta pública antiga (public/uploads/avisos) para a pasta protegida (cfg upload_dir)
 * e calcula o SHA-256 das que ainda não têm. Rode uma vez depois de atualizar:
 *   php tools/mover_fotos.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';
$antiga = APP_ROOT . '/public/uploads/avisos';
$nova = pasta_fotos();
$n = 0;
if (realpath($antiga) && realpath($antiga) !== realpath($nova)) {
    foreach (glob($antiga . '/*.jpg') ?: [] as $a) { if (rename($a, $nova . '/' . basename($a))) $n++; }
}
echo "Fotos movidas: $n\n";
$h = 0;
foreach (q_all("SELECT id, arquivo FROM aviso_fotos WHERE sha256 IS NULL AND arquivo NOT LIKE 'ilus:%'") as $r) {
    $p = $nova . '/' . $r['arquivo'];
    if (is_file($p)) { q('UPDATE aviso_fotos SET sha256=? WHERE id=?', [hash_file('sha256', $p), $r['id']]); $h++; }
}
echo "Hashes calculados: $h\n";
