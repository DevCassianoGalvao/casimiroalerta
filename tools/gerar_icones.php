<?php
/**
 * Gera public/assets/icons.svg (sprite) e o bloco de ícones dos emblemas em public/assets/css/app.css.
 *
 * Ícones de interface: Phosphor Icons (MIT), peso "bold". Categorias de risco e marca: desenho próprio
 * no mesmo grid (256) e no estilo "duotone" do Phosphor (traço 16 + área a 20%).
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
    'home' => ['house-line', 'bold'], 'casa' => ['house-line', 'bold'], 'alert' => ['warning', 'bold'],
    'bell' => ['bell-ringing', 'bold'], 'shield' => ['shield-check', 'bold'], 'list' => ['receipt', 'bold'],
    'user' => ['user-circle', 'bold'], 'map' => ['map-trifold', 'bold'], 'pin' => ['map-pin', 'bold'],
    'phone' => ['phone-call', 'bold'], 'telefone' => ['phone-call', 'fill'], 'mail' => ['envelope-simple', 'bold'],
    'check' => ['check-circle', 'bold'], 'x' => ['x', 'bold'], 'help' => ['lifebuoy', 'bold'], 'clock' => ['clock', 'bold'],
    'camera' => ['camera', 'bold'], 'route' => ['navigation-arrow', 'bold'], 'send' => ['paper-plane-tilt', 'bold'],
    'print' => ['printer', 'bold'], 'download' => ['download-simple', 'bold'], 'chart' => ['chart-bar', 'bold'],
    'tv' => ['monitor', 'bold'], 'play' => ['play', 'fill'], 'pause' => ['pause', 'fill'], 'qr' => ['qr-code', 'bold'],
    'volume' => ['speaker-high', 'bold'], 'chuva' => ['cloud-rain', 'bold'], 'abrigo' => ['hand-heart', 'bold'],
    'plus' => ['plus', 'bold'], 'menu' => ['list', 'bold'], 'edit' => ['pencil-simple', 'bold'], 'link' => ['link', 'bold'],
    'copy' => ['copy', 'bold'], 'image' => ['image', 'bold'], 'siren' => ['siren', 'bold'], 'info' => ['info', 'bold'],
    'seta' => ['arrow-right', 'bold'], 'voltar' => ['arrow-left', 'bold'], 'gps' => ['crosshair-simple', 'bold'],
    'sair' => ['sign-out', 'bold'], 'cadeado' => ['lock-key', 'bold'], 'onda' => ['broadcast', 'bold'],
    'pessoas' => ['users-three', 'bold'], 'lupa' => ['magnifying-glass', 'bold'],
    'cat-arvore-base' => ['tree', 'duotone'], 'cat-outro' => ['dots-three-circle', 'duotone'], 'cat-ajuda' => ['lifebuoy', 'duotone'],
];

// Ícones próprios (grid 256, traço 16, área a 20%).
$T = 'fill="none" stroke="currentColor" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"';
$A = 'fill="currentColor" opacity="0.2" stroke="none"';
$proprios = [
    // Marca: escudo com a serra e o mar de Casimiro de Abreu.
    'escudo' => '<path d="M128 14 226 46v74c0 66-40 108-98 128C70 228 30 186 30 120V46Z" fill="currentColor"/>'
        . '<path d="M62 160 101 110l22 24 33-44 42 70Z" fill="#fff"/>'
        . '<path d="M66 192c20-14 41-14 62 0s42 14 62 0" fill="none" stroke="#fff" stroke-width="15" stroke-linecap="round"/>',
    'cat-rachadura' => "<path d=\"M40 112 128 40l88 72v104H40Z\" $A/><path d=\"M40 112 128 40l88 72v104H40Z\" $T/><path d=\"M132 84l-22 40 30 24-24 44 14 24\" $T/>",
    'cat-barranco' => "<path d=\"M24 208V64c56-8 88 8 96 40l-24 32 64 16 40 56Z\" $A/><path d=\"M24 208V64c56-8 88 8 96 40l-24 32 64 16 40 56\" $T/><path d=\"M24 208h208\" $T/><circle cx=\"200\" cy=\"112\" r=\"14\" $T/><circle cx=\"222\" cy=\"164\" r=\"8\" fill=\"currentColor\"/>",
    'cat-rio' => "<path d=\"M24 160c32-24 64-24 96 0s80 24 112 0v72H24Z\" $A/><path d=\"M24 160c32-24 64-24 96 0s80 24 112 0M24 208c32-24 64-24 96 0s80 24 112 0\" $T/><path d=\"M128 112V24M92 60l36-36 36 36\" $T/>",
    'cat-alagamento' => "<path d=\"M24 168c32-24 64-24 96 0s80 24 112 0v64H24Z\" $A/><path d=\"M48 120 128 48l80 72M72 100v52M184 100v52\" $T/><path d=\"M24 168c32-24 64-24 96 0s80 24 112 0M24 216c32-24 64-24 96 0s80 24 112 0\" $T/>",
    'cat-bueiro' => "<circle cx=\"128\" cy=\"128\" r=\"96\" $A/><circle cx=\"128\" cy=\"128\" r=\"96\" $T/><path d=\"M60 92h136M44 128h168M60 164h136\" $T/>",
    'cat-erosao' => "<path d=\"M232 88h-72l-20 28 22 24-22 30 26 26h66Z\" $A/><path d=\"M232 88h-72l-20 28 22 24-22 30 26 26h66\" $T/><path d=\"M176 88V60l24-20 24 20v28\" $T/><path d=\"M24 136c16-12 32-12 48 0s32 12 48 0M24 216c32-24 64-24 96 0s80 24 112 0\" $T/>",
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
    if ($id === 'cat-arvore-base') continue;
    $out .= "<symbol id=\"$id\" viewBox=\"0 0 256 256\" fill=\"currentColor\">" . phosphor($base, $n, $p) . "</symbol>\n";
}
// Árvore inclinada: o Phosphor "tree" duotone, girado (risco de queda).
$out .= '<symbol id="cat-arvore" viewBox="0 0 256 256" fill="currentColor"><g transform="translate(6 0) rotate(-12 128 232) translate(128 232) scale(.8) translate(-128 -232)">' . phosphor($base, 'tree', 'duotone') . "</g><path d=\"M40 240h176\" $T/></symbol>\n";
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
    $svg = preg_replace('/\s+/', ' ', file_get_contents("$base/bold/$n-bold.svg"));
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
