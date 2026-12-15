<?php
/**
 * Gera public/assets/icons.svg (sprite) e o bloco de ícones dos emblemas em public/assets/css/app.css.
 *
 * Ícones de interface: Phosphor Icons (MIT), peso "regular" (só contorno). Categorias de risco e marca: desenho
 * próprio no mesmo grid (256) e no mesmo traço (16), também só contorno: uma família única em todo o sistema.
 *
 * Uso:  npm pack @phosphor-icons/core && tar xzf phosphor-icons-core-*.tgz
 *       php tools/gerar_icones.php package/assets
 */
declare(strict_types=1);

$base = rtrim($argv[1] ?? '', '/');
if (!is_dir("$base/bold")) { fwrite(STDERR, "Informe a pasta assets do @phosphor-icons/core.\n"); exit(1); }
$raiz = dirname(__DIR__);

// id no sprite => [nome Phosphor, peso]
$ui = [
    'home' => ['house-line', 'regular'], 'casa' => ['house-line', 'regular'], 'alert' => ['warning', 'regular'],
    'bell' => ['bell-ringing', 'regular'], 'shield' => ['shield-check', 'regular'], 'list' => ['receipt', 'regular'],
    'user' => ['user-circle', 'regular'], 'map' => ['map-trifold', 'regular'], 'pin' => ['map-pin', 'regular'],
    'phone' => ['phone-call', 'regular'], 'telefone' => ['phone-call', 'regular'], 'mail' => ['envelope-simple', 'regular'],
    'check' => ['check-circle', 'regular'], 'x' => ['x', 'regular'], 'help' => ['lifebuoy', 'regular'], 'clock' => ['clock', 'regular'],
    'camera' => ['camera', 'regular'], 'route' => ['navigation-arrow', 'regular'], 'send' => ['paper-plane-tilt', 'regular'],
    'print' => ['printer', 'regular'], 'download' => ['download-simple', 'regular'], 'chart' => ['chart-bar', 'regular'],
    'tv' => ['monitor', 'regular'], 'play' => ['play', 'regular'], 'pause' => ['pause', 'regular'], 'qr' => ['qr-code', 'regular'],
    'volume' => ['speaker-high', 'regular'], 'chuva' => ['cloud-rain', 'regular'], 'abrigo' => ['hand-heart', 'regular'],
    'plus' => ['plus', 'regular'], 'menu' => ['list', 'regular'], 'edit' => ['pencil-simple', 'regular'], 'link' => ['link', 'regular'],
    'copy' => ['copy', 'regular'], 'image' => ['image', 'regular'], 'siren' => ['siren', 'regular'], 'info' => ['info', 'regular'],
    'seta' => ['arrow-right', 'regular'], 'voltar' => ['arrow-left', 'regular'], 'gps' => ['crosshair-simple', 'regular'],
    'sair' => ['sign-out', 'regular'], 'cadeado' => ['lock-key', 'regular'], 'onda' => ['broadcast', 'regular'],
    'pessoas' => ['users-three', 'regular'], 'lupa' => ['magnifying-glass', 'regular'],
    'cat-outro' => ['dots-three-circle', 'regular'], 'cat-ajuda' => ['lifebuoy', 'regular'],
    'menu-x' => ['x', 'regular'], 'chat' => ['chat-circle-text', 'regular'], 'mapa-pin' => ['map-pin-area', 'regular'], 'calendario' => ['calendar-blank', 'regular'],
    'grafico' => ['chart-line-up', 'regular'], 'engrenagem' => ['gear-six', 'regular'], 'sinal' => ['cell-signal-full', 'regular'], 'celular' => ['device-mobile', 'regular'],
    'gratis' => ['hand-coins', 'regular'], 'cadeado-ok' => ['lock-simple', 'regular'], 'seta-cima' => ['arrow-up-right', 'regular'], 'faq' => ['question', 'regular'], 'agua' => ['drop', 'regular'],
];

// Ícones próprios (grid 256, traço 16, só contorno, como o Phosphor regular).
$T = 'fill="none" stroke="currentColor" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"';
$proprios = [
    // Marca: escudo com a serra e o mar de Casimiro de Abreu (contorno).
    'escudo' => "<path d=\"M128 24 216 54v66c0 58-36 96-88 114-52-18-88-56-88-114V54Z\" $T/><path d=\"M76 148l28-34 18 20 26-34 32 48\" $T/><path d=\"M78 180c16-10 34-10 50 0s34 10 50 0\" $T/>",
    'cat-rachadura' => "<path d=\"M40 112 128 40l88 72v104H40Z\" $T/><path d=\"M132 84l-22 40 30 24-24 44 14 24\" $T/>",
    'cat-barranco' => "<path d=\"M24 208V64c56-8 88 8 96 40l-24 32 64 16 40 56\" $T/><path d=\"M24 208h208\" $T/><circle cx=\"200\" cy=\"112\" r=\"14\" $T/><circle cx=\"222\" cy=\"164\" r=\"6\" $T/>",
    'cat-arvore' => "<path d=\"M150 228 118 92\" $T/><path d=\"M118 92c-30 6-60-10-64-40 22-28 64-36 92-18 30-6 58 16 56 46-2 26-28 42-54 38\" $T/><path d=\"M126 126l30-14M40 236h176\" $T/>",
    'cat-rio' => "<path d=\"M24 160c32-24 64-24 96 0s80 24 112 0M24 208c32-24 64-24 96 0s80 24 112 0\" $T/><path d=\"M128 112V24M92 60l36-36 36 36\" $T/>",
    'cat-alagamento' => "<path d=\"M48 120 128 48l80 72M72 100v52M184 100v52\" $T/><path d=\"M24 168c32-24 64-24 96 0s80 24 112 0M24 216c32-24 64-24 96 0s80 24 112 0\" $T/>",
    'cat-bueiro' => "<circle cx=\"128\" cy=\"128\" r=\"96\" $T/><path d=\"M60 92h136M44 128h168M60 164h136\" $T/>",
    'cat-erosao' => "<path d=\"M232 88h-72l-20 28 22 24-22 30 26 26h66\" $T/><path d=\"M176 88V60l24-20 24 20v28\" $T/><path d=\"M24 136c16-12 32-12 48 0s32 12 48 0M24 216c32-24 64-24 96 0s80 24 112 0\" $T/>",
];

function phosphor(string $base, string $nome, string $peso): string
{
    $f = "$base/$peso/$nome" . ($peso === 'regular' ? '' : "-$peso") . '.svg';
    if (!is_file($f)) { fwrite(STDERR, "Falta: $f\n"); exit(1); }
    $s = file_get_contents($f);
    if (!preg_match('#<svg[^>]*>(.*)</svg>#s', $s, $m)) { fwrite(STDERR, "SVG inválido: $f\n"); exit(1); }
    return trim($m[1]);
}

$out = "<svg xmlns=\"http://www.w3.org/2000/svg\" style=\"display:none\">\n"
    . "<!-- Gerado por tools/gerar_icones.php. Interface: Phosphor Icons (MIT, phosphoricons.com). Categorias e marca: desenho próprio. -->\n";
foreach ($ui as $id => [$n, $p]) {
    $out .= "<symbol id=\"$id\" viewBox=\"0 0 256 256\" fill=\"currentColor\">" . phosphor($base, $n, $p) . "</symbol>\n";
}
foreach ($proprios as $id => $svg) $out .= "<symbol id=\"$id\" viewBox=\"0 0 256 256\">$svg</symbol>\n";
$out .= "</svg>\n";
file_put_contents("$raiz/public/assets/icons.svg", $out);

// Ícones dos emblemas (nível, prioridade, status) como máscara CSS: valem para o HTML do PHP e do JS.
$emb = [
    '.nivel-informativo' => 'info', '.nivel-amarelo' => 'warning', '.nivel-laranja' => 'warning-diamond', '.nivel-vermelho' => 'siren',
    '.prio-alta' => 'caret-double-up', '.prio-media' => 'caret-up', '.prio-monitorar' => 'eye',
    '.status-novo' => 'sparkle', '.status-em_analise' => 'magnifying-glass', '.status-equipe_a_caminho' => 'truck',
    '.status-vistoriado' => 'clipboard-text', '.status-interditado' => 'prohibit', '.status-monitorar' => 'eye',
    '.status-sem_risco' => 'check-circle', '.status-encaminhado' => 'arrow-bend-up-right', '.status-encerrado' => 'archive',
    '.status-agrupado' => 'stack', '.lot-vagas' => 'check-circle', '.lot-quase' => 'warning', '.lot-lotado' => 'prohibit',
];
$css = "/* @icones-inicio (gerado por tools/gerar_icones.php) */\n";
foreach ($emb as $sel => $n) {
    $svg = preg_replace('/\s+/', ' ', file_get_contents("$base/regular/$n.svg"));
    $svg = str_replace(['"', '<', '>', '#'], ["'", '%3C', '%3E', '%23'], trim(str_replace(' fill="currentColor"', '', $svg)));
    $css .= "$sel{--ic:url(\"data:image/svg+xml,$svg\")}\n";
}
$css .= "/* @icones-fim */";
$f = "$raiz/public/assets/css/app.css";
$c = file_get_contents($f);
$c = preg_match('#/\* @icones-inicio.*?@icones-fim \*/#s', $c)
    ? preg_replace('#/\* @icones-inicio.*?@icones-fim \*/#s', str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $c)
    : $c . "\n" . $css . "\n";
file_put_contents($f, $c);
echo "icons.svg: " . (count($ui) + count($proprios)) . " símbolos; emblemas: " . count($emb) . "\n";
