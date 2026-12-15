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
    echo '<link rel="preload" href="' . e(url('assets/vendor/fonts/atkinson-hyperlegible-next-latin-wght-normal.woff2')) . '" as="font" type="font/woff2" crossorigin>';
    echo '<link rel="preload" href="' . e(url('assets/vendor/fonts/barlow-semi-condensed-latin-700-normal.woff2')) . '" as="font" type="font/woff2" crossorigin>';
    echo '<link rel="stylesheet" href="' . e(asset('css/app.css')) . '">';
    if (!empty($o['mapa'])) echo '<link rel="stylesheet" href="' . e(asset('vendor/leaflet/leaflet.css')) . '">';
    echo '<style>:root{--azul:' . e($c['azul']) . ';--azul2:' . e($c['azul_claro']) . ';--laranja:' . e($c['laranja']) . ';--laranja-texto:' . e($c['laranja_texto']) . ';--fundo:' . e($c['fundo']) . '}</style>';
    echo '</head><body class="area-' . e($area) . ' ' . e($o['classe'] ?? '') . '">';
    echo '<a class="pular" href="#conteudo">Pular para o conteúdo</a>';
    if (demo_ativo()) echo '<div class="faixa-demo" role="note">' . e(cfg('faixa_demo')) . '</div>';
    elseif (ambiente() === 'homologacao') echo '<div class="faixa-demo" role="note">Ambiente de homologação · não use para casos reais</div>';

    if ($area === 'publico') {
        // [link, rótulo, rótulo curto (celular), ícone]
        $nav = [['', 'Início', 'Início', 'home'], ['aviso/', 'Avisar um risco', 'Avisar', 'alert'], ['alertas/', 'Alertas', 'Alertas', 'bell'], ['guia/', 'O que fazer', 'O que fazer', 'shield'], ['protocolo/', 'Meu protocolo', 'Protocolo', 'list']];
        echo '<header class="topo topo-pub"><div class="wrap topo-in"><a class="marca" href="' . e(url()) . '">' . icone('escudo', 40, 'marca-ic') . '<span><strong>' . e(cfg('nome')) . '</strong><small>' . e(cfg('orgao')) . '</small></span></a>';
        echo '<nav class="nav" aria-label="Principal">';
        foreach ($nav as [$h, $t, $c, $i]) {
            $cls = trim((($o['nav'] ?? '') === $h ? 'ativo' : '') . ($h === 'aviso/' ? ' nav-destaque' : ''));
            echo '<a href="' . e(url($h)) . '" class="' . $cls . '"' . (($o['nav'] ?? '') === $h ? ' aria-current="page"' : '') . '>' . icone($i, 18) . '<span class="rot-longa">' . e($t) . '</span><span class="rot-curta">' . e($c) . '</span></a>';
        }
        echo '</nav><a class="acesso-dc" href="' . e(url('painel/')) . '" aria-label="Acesso da Defesa Civil (painel)">' . icone('cadeado', 18) . '<span>Painel</span></a></div></header>';
    } elseif ($area === 'painel' && empty($o['sem_nav'])) {
        $itens = [['painel/', 'Fila e mapa', 'map', ['coordenador', 'operador']], ['painel/novo.php', 'Aviso por telefone', 'phone', ['coordenador', 'operador']],
            ['painel/alertas.php', 'Alertas', 'mail', ['coordenador', 'operador']], ['painel/crise.php', 'Modo crise', 'alert', ['coordenador', 'operador']],
            ['painel/sala.php', 'Sala de situação', 'tv', ['coordenador', 'operador']], ['painel/relatorios.php', 'Relatórios', 'chart', ['coordenador', 'operador']],
            ['painel/recuperacao.php', 'Recuperação', 'casa', ['coordenador', 'operador']], ['painel/prevencao.php', 'Prevenção', 'shield', ['coordenador', 'operador']],
            ['painel/simulador.php', 'Simulador', 'play', ['coordenador']], ['campo/', 'Campo', 'camera', ['coordenador', 'agente', 'operador']],
            ['painel/cadastros.php', 'Cadastros', 'edit', ['coordenador']], ['painel/envios.php', 'Envios', 'send', ['coordenador']], ['painel/usuarios.php', 'Usuários', 'pessoas', ['coordenador']], ['painel/auditoria.php', 'Auditoria', 'lupa', ['coordenador']], ['painel/titular.php', 'LGPD', 'shield', ['coordenador']]];
        echo '<header class="topo topo-painel"><div class="wrap topo-in"><a class="marca" href="' . e(url('painel/')) . '">' . icone('escudo', 34, 'marca-ic') . '<span><strong>' . e(cfg('nome')) . '</strong><small>Painel · ' . e(cfg('orgao')) . '</small></span></a>';
        if ($u) echo '<div class="usuario"><a href="' . e(url('painel/conta.php')) . '" title="Minha conta">' . icone('user', 16) . '<span>' . e($u['nome']) . ' · ' . e(PERFIL_ROTULO[$u['perfil']] ?? $u['perfil']) . '</span></a><a href="' . e(url('painel/sair.php')) . '">' . icone('sair', 16) . 'Sair</a></div>';
        echo '</div>';
        if ($u) {
            echo '<nav class="nav nav-painel-bar" aria-label="Painel">';
            foreach ($itens as [$h, $t, $i, $perf]) if (in_array($u['perfil'], $perf, true) && ($h !== 'painel/simulador.php' || demo_ativo())) echo '<a href="' . e(url($h)) . '" class="' . (($o['nav'] ?? '') === $h ? 'ativo' : '') . '"' . (($o['nav'] ?? '') === $h ? ' aria-current="page"' : '') . '>' . icone($i, 18) . '<span>' . e($t) . '</span></a>';
            echo '</nav>';
        }
        echo '</header>';
    } elseif ($area === 'campo') {
        echo '<header class="topo topo-painel topo-campo"><div class="wrap topo-in"><a class="marca" href="' . e(url('campo/')) . '">' . icone('escudo', 34, 'marca-ic') . '<span><strong>Vistoria em campo</strong><small>' . e(cfg('nome')) . '</small></span></a>';
        if ($u) echo '<div class="usuario"><a href="' . e(url('painel/conta.php')) . '" title="Minha conta">' . icone('user', 16) . '<span>' . e($u['nome']) . '</span></a>' . (in_array($u['perfil'], ['coordenador', 'operador'], true) ? '<a href="' . e(url('painel/')) . '">Painel</a>' : '') . '<a href="' . e(url('painel/sair.php')) . '">' . icone('sair', 16) . 'Sair</a></div>';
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
        $t = cfg('telefones');
        echo '<footer class="rodape"><div class="wrap"><div class="rodape-grade">';
        echo '<div><a class="marca" href="' . e(url()) . '">' . icone('escudo', 34, 'marca-ic') . '<span><strong>' . e(cfg('nome')) . '</strong><small>' . e(cfg('orgao')) . '</small></span></a>';
        echo '<p class="peq">' . e(cfg('cidade')) . '. Avise riscos, acompanhe alertas e saiba o que fazer. ' . e(cfg('aviso_email')) . '</p></div>';
        echo '<div><h2>Emergência</h2><ul class="tels"><li><b><a href="tel:' . e($t['defesa_civil']) . '">' . e($t['defesa_civil']) . '</a></b> Defesa Civil</li><li><b><a href="tel:' . e($t['bombeiros']) . '">' . e($t['bombeiros']) . '</a></b> Bombeiros</li><li><b><a href="tel:' . e($t['samu']) . '">' . e($t['samu']) . '</a></b> SAMU</li></ul></div>';
        echo '<div><h2>Alerta oficial</h2><p>Cadastre o seu CEP no <strong>SMS ' . e($t['sms_idap']) . '</strong> (IDAP) e receba os alertas oficiais por SMS, WhatsApp e TV.</p><ul><li><a href="' . e(url('alertas/sms.php')) . '">Como se cadastrar</a></li><li><a href="' . e(url('privacidade.php')) . '">Privacidade e LGPD</a></li><li><a href="' . e(url('painel/')) . '">Acesso da Defesa Civil</a></li></ul></div>';
        echo '</div><p class="peq rodape-base">' . e(cfg('orgao')) . ' · ' . e(cfg('cidade')) . '</p></div></footer>';
    }
    if (empty($o['sem_emergencia'])) {
        $t = cfg('telefones');
        echo '<aside class="emergencia" aria-label="Emergência"><div class="wrap emerg-in"><span class="emerg-t">' . icone('siren', 24) . '<span>Emergência agora?</span></span>';
        echo '<a class="emerg-b" href="tel:' . e($t['defesa_civil']) . '" aria-label="Ligar ' . e($t['defesa_civil']) . ', Defesa Civil">' . icone('telefone', 20) . '<b>' . e($t['defesa_civil']) . '</b><small>Defesa<br>Civil</small></a>';
        echo '<a class="emerg-b" href="tel:' . e($t['bombeiros']) . '" aria-label="Ligar ' . e($t['bombeiros']) . ', Bombeiros">' . icone('telefone', 20) . '<b>' . e($t['bombeiros']) . '</b><small>Bombeiros</small></a></div></aside>';
    }
    $u = usuario();
    $ca = ['base' => base(), 'csrf' => csrf_token(), 'tiles' => cfg('mapa_tiles'), 'mapa' => cfg('mapa'),
        'tel' => cfg('telefones'), 'user' => $u ? ['id' => (int) $u['id'], 'nome' => $u['nome'], 'perfil' => $u['perfil']] : null,
        'escalonamento' => (int) cfg('escalonamento_min'), 'idapLimite' => (int) cfg('idap_limite_caracteres'),
        'nome' => cfg('nome'), 'orgao' => cfg('orgao'), 'cores' => cfg('cores'), 'duplicado' => (int) cfg('duplicado_metros')];
    echo '<script nonce="' . e(csp_nonce()) . '">window.CA=' . json_encode($ca, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
    if (!empty($o['mapa'])) echo '<script src="' . e(asset('vendor/leaflet/leaflet.js')) . '"></script>';
    if (!empty($o['heat'])) echo '<script src="' . e(asset('vendor/heat/leaflet-heat.js')) . '"></script>';
    if (!empty($o['chart'])) echo '<script src="' . e(asset('vendor/chart/chart.umd.js')) . '"></script>';
    if (!empty($o['qr'])) echo '<script src="' . e(asset('vendor/qrcode/qrcode.js')) . '"></script>';
    echo '<script src="' . e(asset('js/app.js')) . '"></script>';
    foreach ($o['js'] ?? [] as $j) echo '<script src="' . e(asset('js/' . $j)) . '"></script>';
    echo '</body></html>';
}
