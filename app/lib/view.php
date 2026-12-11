<?php
declare(strict_types=1);

function icone(string $nome, int $tam = 20, string $classe = ''): string
{
    return '<svg class="ic ' . e($classe) . '" width="' . $tam . '" height="' . $tam . '" aria-hidden="true" focusable="false"><use href="' . e(url('assets/icons.svg')) . '#' . e($nome) . '"/></svg>';
}
function asset(string $caminho): string
{
    $f = APP_ROOT . '/public/assets/' . $caminho;
    return url('assets/' . $caminho) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function emblema_nivel(string $nivel): string
{
    return '<span class="nivel nivel-' . e($nivel) . '">' . e(NIVEIS[$nivel] ?? $nivel) . '</span>';
}
function emblema_prio(string $p): string
{
    return '<span class="prio prio-' . e($p) . '">' . e(PRIORIDADES[$p] ?? $p) . '</span>';
}
function emblema_status(string $s): string
{
    return '<span class="status status-' . e($s) . '">' . e(STATUS[$s] ?? $s) . '</span>';
}

/**
 * Abre a página. Opções: titulo, area (publico|painel|campo|simples), js[], mapa, chart, qr, heat,
 * classe, sem_nav, descricao.
 */
function cabecalho(array $o = []): void
{
    sessao();
    $area = $o['area'] ?? 'publico';
    $u = usuario();
    $titulo = ($o['titulo'] ?? '') ? $o['titulo'] . ' · ' . cfg('nome') : cfg('nome') . ' · ' . cfg('orgao');
    $c = cfg('cores');
    header('Content-Type: text/html; charset=utf-8');
    if ($area !== 'publico') header('Cache-Control: no-store');
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($titulo) . '</title>';
    echo '<meta name="description" content="' . e($o['descricao'] ?? 'Avise riscos, acompanhe alertas e saiba o que fazer. Defesa Civil de Casimiro de Abreu.') . '">';
    echo '<meta name="theme-color" content="' . e($c['azul']) . '"><link rel="icon" href="' . e(asset('img/favicon.svg')) . '" type="image/svg+xml">';
    echo '<link rel="stylesheet" href="' . e(asset('css/app.css')) . '">';
    if (!empty($o['mapa'])) echo '<link rel="stylesheet" href="' . e(asset('vendor/leaflet/leaflet.css')) . '">';
    echo '<style>:root{--azul:' . e($c['azul']) . ';--azul2:' . e($c['azul_claro']) . ';--laranja:' . e($c['laranja']) . ';--laranja-texto:' . e($c['laranja_texto']) . ';--fundo:' . e($c['fundo']) . '}</style>';
    echo '</head><body class="area-' . e($area) . ' ' . e($o['classe'] ?? '') . '">';
    echo '<a class="pular" href="#conteudo">Pular para o conteúdo</a>';
    if (cfg('demo')) echo '<div class="faixa-demo" role="note">' . e(cfg('faixa_demo')) . '</div>';

    if ($area === 'publico') {
        $nav = [['', 'Início', 'home'], ['aviso/', 'Avisar um risco', 'alert'], ['alertas/', 'Alertas', 'bell'], ['guia/', 'O que fazer', 'shield'], ['protocolo/', 'Meu protocolo', 'list']];
        echo '<header class="topo"><div class="wrap topo-in"><a class="marca" href="' . e(url()) . '">' . icone('escudo', 30, 'marca-ic') . '<span><strong>' . e(cfg('nome')) . '</strong><small>' . e(cfg('orgao')) . '</small></span></a>';
        echo '<nav class="nav" aria-label="Principal">';
        foreach ($nav as [$h, $t, $i]) echo '<a href="' . e(url($h)) . '" class="' . (($o['nav'] ?? '') === $h ? 'ativo' : '') . '">' . icone($i, 18) . '<span>' . e($t) . '</span></a>';
        echo '<a class="nav-painel" href="' . e(url('painel/')) . '">' . icone('user', 18) . '<span>Painel</span></a></nav></div></header>';
    } elseif ($area === 'painel' && empty($o['sem_nav'])) {
        $itens = [['painel/', 'Fila e mapa', 'map', ['coordenador', 'operador']], ['painel/novo.php', 'Aviso por telefone', 'phone', ['coordenador', 'operador']],
            ['painel/alertas.php', 'Alertas', 'mail', ['coordenador', 'operador']], ['painel/crise.php', 'Modo crise', 'alert', ['coordenador', 'operador']],
            ['painel/sala.php', 'Sala de situação', 'tv', ['coordenador', 'operador']], ['painel/relatorios.php', 'Relatórios', 'chart', ['coordenador', 'operador']],
            ['painel/recuperacao.php', 'Recuperação', 'casa', ['coordenador', 'operador']], ['painel/prevencao.php', 'Prevenção', 'shield', ['coordenador', 'operador']],
            ['painel/simulador.php', 'Simulador', 'play', ['coordenador']], ['campo/', 'Campo', 'camera', ['coordenador', 'agente', 'operador']]];
        echo '<header class="topo topo-painel"><div class="wrap topo-in"><a class="marca" href="' . e(url('painel/')) . '">' . icone('escudo', 28, 'marca-ic') . '<span><strong>' . e(cfg('nome')) . '</strong><small>Painel · ' . e(cfg('orgao')) . '</small></span></a>';
        if ($u) echo '<div class="usuario"><span>' . e($u['nome']) . ' · ' . e(PERFIL_ROTULO[$u['perfil']] ?? $u['perfil']) . '</span><a href="' . e(url('painel/sair.php')) . '">Sair</a></div>';
        echo '</div>';
        if ($u) {
            echo '<nav class="nav nav-painel-bar wrap" aria-label="Painel">';
            foreach ($itens as [$h, $t, $i, $perf]) if (in_array($u['perfil'], $perf, true)) echo '<a href="' . e(url($h)) . '" class="' . (($o['nav'] ?? '') === $h ? 'ativo' : '') . '">' . icone($i, 18) . '<span>' . e($t) . '</span></a>';
            echo '</nav>';
        }
        echo '</header>';
    } elseif ($area === 'campo') {
        echo '<header class="topo topo-painel"><div class="wrap topo-in"><a class="marca" href="' . e(url('campo/')) . '">' . icone('escudo', 28, 'marca-ic') . '<span><strong>Vistoria em campo</strong><small>' . e(cfg('nome')) . '</small></span></a>';
        if ($u) echo '<div class="usuario"><span>' . e($u['nome']) . '</span>' . (in_array($u['perfil'], ['coordenador', 'operador'], true) ? '<a href="' . e(url('painel/')) . '">Painel</a>' : '') . '<a href="' . e(url('painel/sair.php')) . '">Sair</a></div>';
        echo '</div></header>';
    }
    echo '<main id="conteudo" class="principal">';
    if ($f = flash()) echo '<div class="wrap"><div class="aviso-flash flash-' . e($f['tipo']) . '" role="status">' . e($f['msg']) . '</div></div>';
    $GLOBALS['_opts'] = $o;
}

function rodape(array $o = []): void
{
    $o = $o + ($GLOBALS['_opts'] ?? []);
    $area = $o['area'] ?? 'publico';
    echo '</main>';
    if ($area === 'publico' || $area === 'campo') {
        echo '<footer class="rodape"><div class="wrap"><p><strong>' . e(cfg('orgao')) . '</strong> · ' . e(cfg('cidade')) . '</p>';
        echo '<p class="peq">Emergência: <a href="tel:199">199</a> (Defesa Civil) · <a href="tel:193">193</a> (Bombeiros) · <a href="tel:192">192</a> (SAMU). Alertas oficiais: cadastre-se no <strong>SMS ' . e(cfg('telefones.sms_idap')) . '</strong> (IDAP). ' . e(cfg('aviso_email')) . '</p>';
        echo '<p class="peq"><a href="' . e(url('privacidade.php')) . '">Privacidade e LGPD</a> · <a href="' . e(url('painel/')) . '">Acesso da Defesa Civil</a></p></div></footer>';
    }
    if (empty($o['sem_emergencia'])) {
        $t = cfg('telefones');
        echo '<aside class="emergencia" aria-label="Emergência"><div class="wrap emerg-in"><span class="emerg-t">' . icone('telefone', 20) . ' Emergência agora?</span>';
        echo '<a class="emerg-b" href="tel:' . e($t['defesa_civil']) . '">Ligue ' . e($t['defesa_civil']) . '</a><a class="emerg-b" href="tel:' . e($t['bombeiros']) . '">Bombeiros ' . e($t['bombeiros']) . '</a></div></aside>';
    }
    $u = usuario();
    $ca = ['base' => base(), 'csrf' => csrf_token(), 'tiles' => cfg('mapa_tiles'), 'mapa' => cfg('mapa'),
        'tel' => cfg('telefones'), 'user' => $u ? ['id' => (int) $u['id'], 'nome' => $u['nome'], 'perfil' => $u['perfil']] : null,
        'escalonamento' => (int) cfg('escalonamento_min'), 'idapLimite' => (int) cfg('idap_limite_caracteres'),
        'nome' => cfg('nome'), 'orgao' => cfg('orgao'), 'cores' => cfg('cores'), 'duplicado' => (int) cfg('duplicado_metros')];
    echo '<script>window.CA=' . json_encode($ca, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
    if (!empty($o['mapa'])) echo '<script src="' . e(asset('vendor/leaflet/leaflet.js')) . '"></script>';
    if (!empty($o['heat'])) echo '<script src="' . e(asset('vendor/heat/leaflet-heat.js')) . '"></script>';
    if (!empty($o['chart'])) echo '<script src="' . e(asset('vendor/chart/chart.umd.js')) . '"></script>';
    if (!empty($o['qr'])) echo '<script src="' . e(asset('vendor/qrcode/qrcode.js')) . '"></script>';
    echo '<script src="' . e(asset('js/app.js')) . '"></script>';
    foreach ($o['js'] ?? [] as $j) echo '<script src="' . e(asset('js/' . $j)) . '"></script>';
    echo '</body></html>';
}
