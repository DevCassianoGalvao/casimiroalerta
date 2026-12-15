<?php
/**
 * Teste de carga: simula o pico de acesso de um evento (muita gente abrindo o site ao mesmo tempo).
 * Só leitura: não cria aviso nem inscrição. Roda de outro computador, nunca no próprio servidor.
 *
 *   php tests/carga.php https://homologacao.exemplo.gov.br              50 simultâneos por 30 s
 *   php tests/carga.php https://... --simultaneos=200 --segundos=60
 *   php tests/carga.php https://... --so=crise                          só a página leve
 *
 * Mistura padrão (pesos): página inicial 30, mapa público (API) 30, estado do modo crise 10, guia 10, página leve 20.
 * Meta sugerida para aprovar: 200 simultâneos com p95 abaixo de 2 s e menos de 1% de erros.
 * Atenção: o Nginx de produção limita a API a 10 pedidos/s por IP (docs/operacao/nginx.conf); vindo de um só
 * computador, os 503 da API medem esse limite, não o servidor. Para medir o servidor, desligue o limit_req na
 * homologação durante o teste ou rode de várias máquinas. Não rode em produção sem combinar com a Defesa Civil.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;

$base = rtrim((string) ($argv[1] ?? ''), '/');
if (!preg_match('#^https?://#', $base)) { fwrite(STDERR, "Uso: php tests/carga.php https://endereco [--simultaneos=50] [--segundos=30] [--so=inicial|mapa|crise_estado|guia|crise]\n"); exit(1); }
$opt = []; foreach (array_slice($argv, 2) as $a) if (preg_match('/^--([a-z_]+)=(.*)$/', $a, $m)) $opt[$m[1]] = $m[2];
$conc = max(1, (int) ($opt['simultaneos'] ?? 50));
$dur = max(1, (int) ($opt['segundos'] ?? 30));

$cenarios = [
    'inicial' => ['/', 30], 'mapa' => ['/api/?a=pub_mapa', 30], 'crise_estado' => ['/api/?a=pub_crise_estado', 10],
    'guia' => ['/guia/', 10], 'crise' => ['/crise.html', 20],
];
if (isset($opt['so'])) { if (!isset($cenarios[$opt['so']])) { fwrite(STDERR, "Cenário desconhecido.\n"); exit(1); } $cenarios = [$opt['so'] => [$cenarios[$opt['so']][0], 1]]; }
$sacola = []; foreach ($cenarios as $n => [, $p]) for ($i = 0; $i < $p; $i++) $sacola[] = $n;

$novo = function () use ($cenarios, $sacola, $base) {
    $n = $sacola[array_rand($sacola)];
    $ch = curl_init($base . $cenarios[$n][0]);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'casimiro-teste-de-carga', CURLOPT_HTTPHEADER => ['Accept: text/html,application/json']]);
    return [$ch, $n];
};

echo "Carga em $base: $conc simultâneos por $dur s (" . implode(', ', array_keys($cenarios)) . ")\n";
$mh = curl_multi_init(); $ativos = [];
$tempos = []; $porCen = []; $status = []; $bytes = 0; $fim = microtime(true) + $dur; $inicio = microtime(true);
for ($i = 0; $i < $conc; $i++) { [$ch, $n] = $novo(); curl_multi_add_handle($mh, $ch); $ativos[(int) $ch] = $n; }
do {
    curl_multi_exec($mh, $rodando);
    curl_multi_select($mh, 0.05);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle']; $n = $ativos[(int) $ch]; unset($ativos[(int) $ch]);
        $cod = $info['result'] === CURLE_OK ? (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE) : 0;
        $t = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        $tempos[] = $t; $porCen[$n][] = $t; $status[$n][$cod] = ($status[$n][$cod] ?? 0) + 1;
        $bytes += (int) curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        curl_multi_remove_handle($mh, $ch); curl_close($ch);
        if (microtime(true) < $fim) { [$ch, $n] = $novo(); curl_multi_add_handle($mh, $ch); $ativos[(int) $ch] = $n; }
    }
} while ($ativos);
curl_multi_close($mh);
$total = microtime(true) - $inicio;

$pct = function (array $l, float $p): float { if (!$l) return 0.0; sort($l); return $l[min(count($l) - 1, (int) floor($p * (count($l) - 1)))]; };
$n = count($tempos); $erros = 0;
foreach ($status as $s) foreach ($s as $c => $q) if ($c === 0 || $c >= 400) $erros += $q;
printf("\nPedidos: %d em %.1f s (%.1f por segundo), %.1f MB\n", $n, $total, $n / $total, $bytes / 1048576);
printf("Tempo: p50 %.2f s · p95 %.2f s · p99 %.2f s · máx %.2f s\n", $pct($tempos, .5), $pct($tempos, .95), $pct($tempos, .99), $tempos ? max($tempos) : 0);
printf("Erros: %d (%.1f%%)\n\n", $erros, $n ? 100 * $erros / $n : 0);
printf("%-14s %7s %8s %8s  %s\n", 'cenário', 'pedidos', 'p50', 'p95', 'respostas (código: quantidade; 0 = sem resposta)');
foreach ($porCen as $c => $l) {
    ksort($status[$c]);
    printf("%-14s %7d %7.2fs %7.2fs  %s\n", $c, count($l), $pct($l, .5), $pct($l, .95), implode(' ', array_map(fn($k, $v) => "$k: $v", array_keys($status[$c]), $status[$c])));
}
$ok = $n > 0 && $pct($tempos, .95) < 2.0 && $erros / max(1, $n) < 0.01;
echo "\n" . ($ok ? 'DENTRO da meta (p95 < 2 s e erros < 1%).' : 'FORA da meta (p95 < 2 s e erros < 1%).') . "\n";
exit($ok ? 0 : 1);
