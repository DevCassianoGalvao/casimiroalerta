<?php
declare(strict_types=1);

/**
 * Ilustração própria do topo da página inicial: a serra, o rio, o mar de Casimiro de Abreu,
 * a chuva e o sinal de alerta da Defesa Civil. SVG em linha, leve (sem arquivo externo).
 */
function arte_paisagem(string $classe = 'heroi-arte'): string
{
    $chuva = '';
    for ($i = 0; $i < 26; $i++) {
        $x = 620 + (($i * 97) % 560); $y = 6 + (($i * 53) % 70);
        $chuva .= 'M' . $x . ' ' . $y . 'l-9 22';
    }
    return '<svg class="' . e($classe) . '" viewBox="0 0 1200 240" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">'
        . '<path d="' . $chuva . '" stroke="#fff" stroke-opacity=".16" stroke-width="2.5" stroke-linecap="round"/>'
        // serra ao fundo
        . '<path d="M0 168 92 118l58 22 90-62 80 52 80-36 70 32 92-70 78 56 82-26 78 40 82-62 78 52 80-22 80 36 80-26V240H0Z" fill="#163D66"/>'
        // sinal de alerta no alto da serra
        . '<g fill="none" stroke="#F28C28" stroke-linecap="round" stroke-width="4"><path d="M536 62a26 26 0 0 1 48 0" opacity=".9"/><path d="M518 60a44 44 0 0 1 84 0" opacity=".55"/><path d="M500 58a62 62 0 0 1 120 0" opacity=".28"/></g>'
        . '<path d="M556 64h8l-4-18Z" fill="#F28C28"/><circle cx="560" cy="62" r="6" fill="#F28C28"/>'
        // morros
        . '<path d="M0 196c120-40 220-26 320-16s200-34 320-8 240 14 360-12 150-4 200-2V240H0Z" fill="#0E3054"/>'
        // rio descendo a serra
        . '<path d="M262 240c22-18 2-30 34-42s62-8 84-22 30-30 66-34" fill="none" stroke="#2D6DB3" stroke-width="7" stroke-linecap="round"/>'
        // casas
        . '<g fill="#0B2A4A"><path d="M120 196v-16l14-11 14 11v16Z"/><path d="M152 198v-12l11-9 11 9v12Z"/><path d="M820 200v-15l13-10 13 10v15Z"/><path d="M850 202v-11l10-8 10 8v11Z"/></g>'
        . '<g fill="#F6C46B" opacity=".9"><rect x="130" y="184" width="6" height="6" rx="1"/><rect x="829" y="188" width="6" height="6" rx="1"/></g>'
        // mar
        . '<path d="M900 214c30-8 60 8 90 0s60-8 90 0 60 8 120 0" fill="none" stroke="#fff" stroke-opacity=".22" stroke-width="3" stroke-linecap="round"/>'
        // encontro com a página
        . '<path d="M0 226c150-16 300 12 450 0s300-16 450 0 200 10 300-4V240H0Z" fill="var(--fundo,#F4F6F9)"/>'
        . '</svg>';
}
