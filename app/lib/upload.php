<?php
declare(strict_types=1);

/**
 * Valida e salva uma foto enviada. Reencoda com GD (remove EXIF e qualquer carga embutida),
 * limita a 1600 px e devolve ['arquivo', 'sha256', 'sha256_original']. Lança InvalidArgumentException se inválida.
 * As fotos ficam FORA da pasta pública (cfg upload_dir) e são servidas por public/foto.php com link assinado.
 */
function salvar_foto(array $f): array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Falha no envio da foto.');
    if ($f['size'] > cfg('upload_max_mb', 8) * 1048576) throw new InvalidArgumentException('Foto muito grande.');
    $info = @getimagesize($f['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) throw new InvalidArgumentException('Envie apenas fotos JPG, PNG ou WebP.');
    $img = match ($mime) { 'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']), 'image/png' => @imagecreatefrompng($f['tmp_name']), default => @imagecreatefromwebp($f['tmp_name']) };
    if (!$img) throw new InvalidArgumentException('Não foi possível ler a foto.');
    [$w, $h] = [imagesx($img), imagesy($img)];
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($f['tmp_name']);
        $o = (int) ($ex['Orientation'] ?? 1);
        $ang = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($ang) { $img = imagerotate($img, $ang, 0); [$w, $h] = [imagesx($img), imagesy($img)]; }
    }
    $max = 1600;
    if (max($w, $h) > $max) {
        $r = $max / max($w, $h);
        $novo = imagecreatetruecolor((int) round($w * $r), (int) round($h * $r));
        imagecopyresampled($novo, $img, 0, 0, 0, 0, imagesx($novo), imagesy($novo), $w, $h);
        $img = $novo;
    }
    $orig = hash_file('sha256', $f['tmp_name']);
    $dir = pasta_fotos();
    $nome = bin2hex(random_bytes(12)) . '.jpg';
    if (!imagejpeg($img, $dir . '/' . $nome, 82)) throw new InvalidArgumentException('Não foi possível salvar a foto.');
    @chmod($dir . '/' . $nome, 0640);
    return ['arquivo' => $nome, 'sha256' => hash_file('sha256', $dir . '/' . $nome), 'sha256_original' => $orig];
}

function pasta_fotos(): string
{
    $dir = rtrim((string) cfg('upload_dir', APP_ROOT . '/storage/avisos'), '/');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir;
}

/** Grava as fotos salvas na tabela aviso_fotos. */
function registrar_fotos(int $avisoId, array $fotos, string $origem, ?string $quando = null): void
{
    foreach ($fotos as $f) {
        if (is_string($f)) $f = ['arquivo' => $f, 'sha256' => null, 'sha256_original' => null];
        q('INSERT INTO aviso_fotos (aviso_id,arquivo,origem,sha256,sha256_original,criado_em) VALUES (?,?,?,?,?,?)',
            [$avisoId, $f['arquivo'], $origem, $f['sha256'], $f['sha256_original'], $quando ?? agora()]);
    }
}

/** Salva todas as fotos do campo $campo ($_FILES). Máx. $max. */
function salvar_fotos(string $campo, int $max = 4): array
{
    $saida = [];
    if (empty($_FILES[$campo])) return $saida;
    $f = $_FILES[$campo];
    if (!is_array($f['name'])) $f = array_map(fn($v) => [$v], $f);
    foreach ($f['name'] as $i => $_) {
        if (count($saida) >= $max) break;
        if (($f['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
        $saida[] = salvar_foto(['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]]);
    }
    return $saida;
}
