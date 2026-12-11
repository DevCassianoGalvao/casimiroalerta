<?php
declare(strict_types=1);

/** Distância em metros (haversine). */
function distancia_m(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $R = 6371000.0;
    $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
    return 2 * $R * asin(min(1, sqrt($a)));
}

/** Ponto dentro de polígono (ray casting). $anel = [[lng,lat],...] */
function ponto_no_anel(float $lat, float $lng, array $anel): bool
{
    $dentro = false;
    for ($i = 0, $j = count($anel) - 1, $n = count($anel); $i < $n; $j = $i++) {
        [$xi, $yi] = $anel[$i];
        [$xj, $yj] = $anel[$j];
        if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) $dentro = !$dentro;
    }
    return $dentro;
}

/** Geometria GeoJSON (Polygon ou MultiPolygon) contém o ponto? Considera furos. */
function geojson_contem(string $geojson, float $lat, float $lng): bool
{
    $g = json_decode($geojson, true);
    if (!$g) return false;
    $polis = ($g['type'] ?? '') === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates'] ?? []];
    foreach ($polis as $aneis) {
        if (!$aneis || !ponto_no_anel($lat, $lng, $aneis[0])) continue;
        $furo = false;
        foreach (array_slice($aneis, 1) as $a) if (ponto_no_anel($lat, $lng, $a)) { $furo = true; break; }
        if (!$furo) return true;
    }
    return false;
}
