<?php
declare(strict_types=1);

/** Centro aproximado de uma área de risco (por slug) + deslocamento em graus (≈ 20 m por 0.0002). */
function ponto_area(string $slug, int $j = 0): array
{
    static $off = [[0, 0], [.0002, .0001], [-.0002, .0002], [.0001, -.0002], [.00035, .0003], [-.0003, -.0003], [.0005, 0], [0, .0005]];
    $a = q_row('SELECT geojson FROM areas_risco WHERE slug=?', [$slug]);
    $g = json_decode($a['geojson'], true)['coordinates'][0]; $n = count($g) - 1;
    $lat = array_sum(array_map(fn($p) => $p[1], array_slice($g, 0, $n))) / $n; $lng = array_sum(array_map(fn($p) => $p[0], array_slice($g, 0, $n))) / $n;
    $o = $off[$j % count($off)];
    return [$lat + $o[0], $lng + $o[1]];
}

/** Cenários do simulador. Cada passo: [t (s simulados), tipo, parâmetros]. */
function cenarios(): array
{
    $av = fn(int $t, string $area, string $cat, int $j, string $txt) => [$t, 'aviso', ['area' => $area, 'cat' => $cat, 'j' => $j, 'txt' => $txt]];
    $ch = fn(int $t, int $est, float $a, float $b, float $c, string $txt = '') => [$t, 'chuva', ['est' => $est, 'v' => [$a, $b, $c], 'txt' => $txt]];
    $ab = fn(int $t, int $ponto, int $oc, string $txt = '') => [$t, 'abrigo', ['ponto' => $ponto, 'oc' => $oc, 'txt' => $txt]];
    $aj = fn(int $t, string $area, int $j, string $txt) => [$t, 'ajuda', ['area' => $area, 'j' => $j, 'txt' => $txt]];
    $msg = fn(int $t, string $txt) => [$t, 'msg', ['txt' => $txt]];
    return [
        'chuva-rio' => ['nome' => '1. Chuva forte com o Rio São João subindo', 'desc' => 'Barra de São João e margens: chuva acumulada passa do limite, avisos se agrupam, abrigos enchem e o sistema sugere alerta e modo crise.', 'passos' => [
            $msg(0, 'Começa a chover forte na região da Barra de São João.'),
            $ch(5, 1, 9, 22, 42), $ch(8, 4, 6, 18, 38),
            $av(12, 'margem-rio-sao-joao', 'rio', 0, 'Rio subindo, já perto da altura da ponte.'),
            $av(20, 'orla-barra', 'alagamento', 1, 'Rua alagada perto da praça, água na altura do joelho.'),
            $ch(28, 1, 24, 58, 88), $ch(30, 4, 14, 40, 70),
            $av(34, 'margem-rio-sao-joao', 'rio', 1, 'Água do rio chegando ao nível da rua.'),
            $av(42, 'margem-rio-sao-joao', 'rio', 2, 'Rio transbordando perto das casas da margem.'),
            $av(48, 'margem-rio-sao-joao', 'bueiro', 3, 'Bueiro transbordando quando chove.'),
            $ch(55, 1, 36, 96, 132), $ch(58, 2, 14, 44, 78), $ch(60, 4, 31, 84, 130),
            $av(66, 'margem-rio-sao-joao', 'rio', 4, 'Correnteza forte, casas da margem em risco.'),
            $ab(72, 2, 78, 'O Ginásio Poliesportivo começa a receber famílias.'),
            $av(80, 'baixada-juturnaiba', 'alagamento', 0, 'Baixada alagando, água entrando em casas.'),
            $ch(90, 1, 44, 126, 168), $ch(92, 4, 38, 108, 160), $ch(94, 2, 28, 74, 110),
            $aj(100, 'margem-rio-sao-joao', 5, 'Família ilhada pede ajuda.'),
            $ab(108, 2, 150, 'Ginásio quase lotado.'),
            $aj(118, 'margem-rio-sao-joao', 6, 'Pessoa idosa precisa ser retirada de casa.'),
            $av(126, 'corrego-centro', 'alagamento', 0, 'Córrego do Centro transbordando.'),
            $ab(134, 2, 186, 'Ginásio quase no limite de vagas.'), $ab(140, 5, 82, 'Escola de Juturnaíba recebe famílias.'),
            $msg(150, 'Sugestão: enviar alerta laranja e ligar o modo crise. O coordenador decide.'),
        ]],
        'deslizamento' => ['nome' => '2. Deslizamento em encosta após chuva contínua', 'desc' => 'Professor Souza e Santo Antônio: chuva de 72 h alta, barrancos cedendo, rachaduras e pedidos de ajuda.', 'passos' => [
            $msg(0, 'Chuva contínua há três dias nas encostas.'),
            $ch(4, 3, 6, 58, 146), $ch(6, 2, 4, 40, 120),
            $av(12, 'encosta-professor-souza', 'barranco', 0, 'Barranco soltou terra durante a chuva.'),
            $av(20, 'encosta-professor-souza', 'rachadura', 1, 'Rachadura grande na parede depois da chuva.'),
            $av(28, 'encosta-santo-antonio', 'barranco', 0, 'Terra descendo do morro em direção às casas.'),
            $ch(36, 3, 12, 88, 170), $av(40, 'encosta-professor-souza', 'barranco', 2, 'Barranco com trincas no topo e água barrenta.'),
            $av(48, 'encosta-professor-souza', 'arvore', 3, 'Árvore inclinada sobre as casas da encosta.'),
            $av(56, 'encosta-santo-antonio', 'rachadura', 1, 'Casa abaixo do barranco com rachaduras novas.'),
            $ab(62, 3, 68, 'Centro Comunitário de Professor Souza recebe moradores da encosta.'),
            $aj(70, 'encosta-professor-souza', 4, 'Moradores presos após deslizamento pedem ajuda.'),
            $av(78, 'encosta-professor-souza', 'barranco', 5, 'Novo deslizamento, terra cobrindo a rua.'),
            $ab(90, 3, 78, 'Centro Comunitário quase lotado.'), $aj(96, 'encosta-santo-antonio', 3, 'Família precisa sair de casa ameaçada.'),
            [100, 'sugerir_alerta', ['titulo' => 'Chuva contínua e encostas saturadas: sugerimos alerta laranja de deslizamento', 'texto' => 'Vários avisos de barranco e rachadura em Professor Souza e Santo Antônio.', 'bairros' => [6, 8], 'nivel' => 'laranja', 'modelo' => 3]],
        ]],
        'ressaca' => ['nome' => '3. Ressaca e erosão na orla', 'desc' => 'Orla de Barra de São João: ondas fortes, calçadão danificado e avisos de erosão.', 'passos' => [
            $msg(0, 'Ressaca forte atinge o litoral.'),
            $av(10, 'orla-barra', 'erosao', 0, 'Mar avançando sobre a areia e levando parte do calçadão.'),
            $av(20, 'orla-barra', 'erosao', 1, 'Buraco abrindo perto do quiosque, estrutura exposta.'),
            $av(30, 'orla-barra', 'erosao', 2, 'Ressaca derrubou parte da escada da praia.'),
            [36, 'sugerir_alerta', ['titulo' => 'Ressaca na orla: sugerimos alerta de atenção para a Orla da Barra', 'texto' => 'Três avisos de erosão em menos de 30 s simulados.', 'bairros' => [3], 'nivel' => 'amarelo', 'modelo' => 5]],
            $av(46, 'orla-barra', 'outro', 4, 'Poste inclinado perto da areia.'), $av(58, 'orla-barra', 'erosao', 5, 'Mar chegando perto das casas da primeira rua.'),
            $msg(70, 'Equipe da Defesa Civil isola o trecho da orla.'),
        ]],
        'ventania' => ['nome' => '4. Ventania com queda de árvores', 'desc' => 'Centro e Rio Dourado: árvores caídas e inclinadas, fios soltos e via obstruída.', 'passos' => [
            $msg(0, 'Rajadas de vento passam de 70 km/h.'),
            $av(8, 'corrego-centro', 'arvore', 0, 'Árvore grande caiu parcialmente e está apoiada no poste.'),
            $av(16, 'encosta-rio-dourado', 'arvore', 0, 'Galho enorme prestes a cair sobre fios elétricos.'),
            $av(24, 'corrego-centro', 'arvore', 1, 'Árvore caída bloqueando a rua principal.'),
            $av(32, 'encosta-rio-dourado', 'outro', 2, 'Cabo solto na rua depois do vento.'),
            [38, 'sugerir_alerta', ['titulo' => 'Ventos fortes: sugerimos alerta de atenção para Centro e Rio Dourado', 'texto' => 'Árvores caídas em dois bairros.', 'bairros' => [1, 5], 'nivel' => 'amarelo', 'modelo' => 6]],
            $av(46, 'corrego-centro', 'arvore', 2, 'Árvore seca ao lado da escola com risco de queda.'),
            $av(56, 'encosta-rio-dourado', 'arvore', 1, 'Árvore inclinada sobre casa, raízes expostas.'),
        ]],
    ];
}

/** Aplica o passo $idx do cenário. Devolve o texto para o registro do simulador. */
function sim_aplicar_passo(int $simId, string $cenario, int $idx): string
{
    $c = cenarios()[$cenario] ?? null;
    if (!$c || !isset($c['passos'][$idx])) throw new InvalidArgumentException('Passo inexistente.');
    [$t, $tipo, $p] = $c['passos'][$idx];
    switch ($tipo) {
        case 'msg': return $p['txt'];
        case 'chuva':
            q('UPDATE chuva_estacoes SET mm_1h=?, mm_24h=?, mm_72h=?, atualizado_em=? WHERE id=?', [$p['v'][0], $p['v'][1], $p['v'][2], agora(), $p['est']]);
            avaliar_chuva($simId);
            return 'Chuva atualizada na estação ' . $p['est'] . ': ' . implode(' / ', $p['v']) . ' mm (1 h / 24 h / 72 h).';
        case 'aviso':
            [$lat, $lng] = ponto_area($p['area'], $p['j']);
            $cat = categoria_slug($p['cat']);
            $a = criar_aviso(['categoria_id' => $cat['id'], 'lat' => $lat, 'lng' => $lng, 'descricao' => $p['txt'], 'origem' => 'simulacao', 'simulacao_id' => $simId, 'auto_somar' => true,
                'nome' => 'Morador (simulação)', 'endereco' => 'Ponto simulado']);
            return 'Aviso de morador: ' . $cat['nome'] . ' em ' . bairro_nome((int) $a['bairro_id']) . ($a['caso_pai_id'] ? ' (somado a caso existente)' : '') . '.';
        case 'ajuda':
            [$lat, $lng] = ponto_area($p['area'], $p['j']);
            $cat = categoria_slug('pedido-ajuda');
            $a = criar_aviso(['categoria_id' => $cat['id'], 'lat' => $lat, 'lng' => $lng, 'descricao' => 'PEDIDO DE AJUDA pelo modo crise. ' . $p['txt'], 'origem' => 'crise', 'simulacao_id' => $simId, 'prioridade' => 'alta', 'nome' => 'Morador (simulação)']);
            q('INSERT INTO pedidos_ajuda (tipo,aviso_id,lat,lng,criado_em) VALUES ("ajuda",?,?,?,?)', [$a['id'], $lat, $lng, agora()]);
            return 'Pedido de ajuda recebido: ' . $p['txt'];
        case 'abrigo':
            q('UPDATE pontos_apoio SET ocupacao=?, atualizado_em=? WHERE id=?', [$p['oc'], agora(), $p['ponto']]);
            return $p['txt'] ?: 'Ocupação de abrigo atualizada.';
        case 'sugerir_alerta':
            $chave = 'sim:' . $simId . ':' . $idx;
            q('INSERT IGNORE INTO sugestoes (tipo,chave,titulo,texto,dados,status,simulacao_id,criado_em) VALUES (?,?,?,?,?,?,?,?)',
                ['alerta', $chave, $p['titulo'], $p['texto'], json_encode(['bairros' => $p['bairros'], 'nivel' => $p['nivel'], 'modelo' => $p['modelo']]), 'aberta', $simId, agora()]);
            return 'O sistema sugeriu um alerta: ' . $p['titulo'];
    }
    return '';
}
