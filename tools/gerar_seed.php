<?php
/**
 * Gera sql/seed-demo.sql com dados FICTÍCIOS e determinísticos.
 * Uso: php tools/gerar_seed.php
 * Bairros e áreas de risco são APROXIMADOS e ILUSTRATIVOS (não são limites oficiais).
 */
declare(strict_types=1);
mt_srand(20261214);

const REF = '2026-12-11 12:00:00';                 // "agora" do seed; o sistema desloca as datas ao instalar/resetar
$ref = strtotime(REF);

$sql = [];
function sq($v): string {
    if ($v === null) return 'NULL';
    if (is_bool($v)) return $v ? '1' : '0';
    if (is_int($v) || is_float($v)) return (string) $v;
    return "'" . str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", '', '\\n'], (string) $v) . "'";
}
function ins(string $t, array $cols, array $rows): void {
    global $sql;
    foreach (array_chunk($rows, 100) as $ch) {
        $v = array_map(fn($r) => '(' . implode(',', array_map('sq', $r)) . ')', $ch);
        $sql[] = "INSERT INTO $t (" . implode(',', $cols) . ') VALUES ' . implode(',', $v) . ';';
    }
}
function dt(int $ts): string { return date('Y-m-d H:i:s', $ts); }
function pick(array $a) { return $a[mt_rand(0, count($a) - 1)]; }
function rnd(float $a, float $b): float { return $a + mt_rand() / mt_getrandmax() * ($b - $a); }
function wpick(array $w) { $t = array_sum($w); $r = mt_rand() / mt_getrandmax() * $t; foreach ($w as $k => $p) { if (($r -= $p) <= 0) return $k; } return array_key_last($w); }
function poly(array $pts): string { $pts[] = $pts[0]; return json_encode(['type' => 'Polygon', 'coordinates' => [array_map(fn($p) => [round($p[1], 6), round($p[0], 6)], $pts)]]); }
/** polígono irregular em torno de um centro: raio em km, n vértices */
function blob(float $lat, float $lng, float $kmLat, float $kmLng, int $n = 9, float $ruido = .18): array {
    $p = [];
    for ($i = 0; $i < $n; $i++) {
        $ang = 2 * M_PI * $i / $n; $f = 1 - $ruido + mt_rand() / mt_getrandmax() * 2 * $ruido;
        $p[] = [$lat + cos($ang) * $kmLat / 111 * $f, $lng + sin($ang) * $kmLng / 102 * $f];
    }
    return $p;
}
function pip(array $ring, float $lat, float $lng): bool {
    $in = false;
    for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
        [$xi, $yi] = $ring[$i]; [$xj, $yj] = $ring[$j];
        if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) $in = !$in;
    }
    return $in;
}

$sql[] = 'SET NAMES utf8mb4;';
foreach (['meta','usuarios','bairros','areas_risco','categorias','avisos','aviso_fotos','aviso_historico','vistorias','inscritos','inscrito_bairros','modelos_alerta','alertas','alerta_bairros','alerta_envios','crise','pontos_apoio','interdicoes','pedidos_ajuda','familias','danos','vulneraveis','log_acesso','simulacoes','chuva_estacoes','sugestoes','limite_uso','codigos_recuperacao','senha_tokens','sessoes','auditoria','emails_saida','descadastros','pedidos_titular','rotinas','secretarias','configuracoes','webhook_eventos','plantao_avisos','eventos_fide'] as $t) $sql[] = "TRUNCATE TABLE $t;";
ins('meta', ['chave', 'valor'], [['seed_ref', REF], ['datas_ajustadas', '0']]);

// ---------- Usuários (senha de demonstração: demo123) ----------
$hash = password_hash('demo123', PASSWORD_DEFAULT);
$usuarios = [
    [1, 'Ana Ribeiro (coordenadora fictícia)', 'coordenador@exemplo.com', 'DC-001', $hash, 'coordenador', 1, null],
    [2, 'Carlos Mendes (operador fictício)', 'operador1@exemplo.com', 'DC-014', $hash, 'operador', 1, null],
    [3, 'Juliana Souza (operadora fictícia)', 'operador2@exemplo.com', 'DC-015', $hash, 'operador', 1, null],
    [4, 'Roberto Lima (agente fictício)', 'agente1@exemplo.com', 'DC-032', $hash, 'agente', 1, null],
    [5, 'Patrícia Gomes (agente fictícia)', 'agente2@exemplo.com', 'DC-033', $hash, 'agente', 1, null],
];
ins('usuarios', ['id', 'nome', 'email', 'matricula', 'senha_hash', 'perfil', 'ativo', 'ultimo_acesso'], $usuarios);

// ---------- Bairros (limites APROXIMADOS e ILUSTRATIVOS) ----------
$B = [
    // id, nome, slug, lat, lng, raio lat km, raio lng km
    [1, 'Centro', 'centro', -22.4817, -42.2043, 1.6, 2.0],
    [2, 'Barra de São João – Centro', 'barra-centro', -22.5790, -41.9960, 1.5, 1.8],
    [3, 'Barra de São João – Orla', 'barra-orla', -22.5985, -41.9880, 1.0, 2.4],
    [4, 'Barra de São João – Margem do Rio', 'barra-margem', -22.5640, -42.0060, 1.3, 1.1],
    [5, 'Rio Dourado', 'rio-dourado', -22.4700, -42.2780, 2.2, 2.6],
    [6, 'Professor Souza', 'professor-souza', -22.4930, -42.1350, 1.8, 2.0],
    [7, 'Juturnaíba', 'juturnaiba', -22.5850, -42.2350, 2.6, 3.2],
    [8, 'Santo Antônio', 'santo-antonio', -22.4350, -42.1650, 1.8, 2.2],
];
$bairroPoly = []; $rows = [];
foreach ($B as [$id, $nome, $slug, $lat, $lng, $rl, $rg]) {
    $p = blob($lat, $lng, $rl, $rg, 10, .12);
    $bairroPoly[$id] = array_map(fn($x) => [$x[1], $x[0]], $p); // [lng,lat]
    $rows[] = [$id, $nome, $slug, poly($p), $lat, $lng, 1];
}
ins('bairros', ['id', 'nome', 'slug', 'geojson', 'lat', 'lng', 'ilustrativo'], $rows);
$bairroNome = array_column($B, 1, 0);
$bairroPos = array_column($B, null, 0);

// ---------- Áreas de risco (ILUSTRATIVAS) ----------
$A = [
    [1, 'Margem do Rio São João (trecho da Barra)', 'margem-rio-sao-joao', 'inundacao', 'alto', 4, -22.5660, -42.0060, .9, .45, 'Faixa de terreno baixo às margens do rio, sujeita a cheias.'],
    [2, 'Encosta do Morro – Professor Souza', 'encosta-professor-souza', 'deslizamento', 'alto', 6, -22.4980, -42.1280, .7, .6, 'Encosta com ocupação e histórico de deslizamentos.'],
    [3, 'Encosta de Rio Dourado', 'encosta-rio-dourado', 'deslizamento', 'medio', 5, -22.4620, -42.2860, .8, .7, 'Encosta com cortes de terreno e vegetação rala.'],
    [4, 'Orla da Barra de São João', 'orla-barra', 'erosao', 'alto', 3, -22.6030, -41.9900, .35, 1.8, 'Faixa de orla sujeita a ressaca e erosão.'],
    [5, 'Baixada de Juturnaíba', 'baixada-juturnaiba', 'alagamento', 'medio', 7, -22.5900, -42.2300, .9, 1.1, 'Área de baixada com alagamentos recorrentes.'],
    [6, 'Córrego do Centro', 'corrego-centro', 'alagamento', 'medio', 1, -22.4850, -42.2000, .45, .6, 'Trecho do córrego com transbordamento em chuva forte.'],
    [7, 'Encosta de Santo Antônio', 'encosta-santo-antonio', 'deslizamento', 'alto', 8, -22.4310, -42.1700, .6, .6, 'Encosta íngreme com moradias no topo e na base.'],
];
$areaPoly = []; $rows = [];
foreach ($A as [$id, $nome, $slug, $tipo, $nivel, $bid, $lat, $lng, $rl, $rg, $desc]) {
    $p = blob($lat, $lng, $rl, $rg, 8, .2);
    $areaPoly[$id] = array_map(fn($x) => [$x[1], $x[0]], $p);
    $rows[] = [$id, $nome, $slug, $tipo, $nivel, $bid, poly($p), $desc, 1];
}
ins('areas_risco', ['id', 'nome', 'slug', 'tipo', 'nivel', 'bairro_id', 'geojson', 'descricao', 'ilustrativo'], $rows);

// ---------- Categorias ----------
$C = [
    [1, 'rachadura', 'Rachadura em casa ou muro', 'media', 'cat-rachadura', 'Se a rachadura aumentar rápido ou houver estalos, saia do imóvel e ligue 199.',
        ['Rachaduras novas ou em crescimento', 'Portas e janelas emperrando', 'Inclinação de parede ou muro', 'Terreno com sinais de cedimento', 'Moradores ainda no imóvel', 'Necessidade de interdição imediata']],
    [2, 'barranco', 'Barranco cedendo ou deslizamento', 'alta', 'cat-barranco', 'Afaste-se do barranco e das casas abaixo dele. Ligue 199 se houver pessoas em risco.',
        ['Trincas no solo no topo do barranco', 'Árvores ou postes inclinados', 'Água brotando na encosta', 'Casas abaixo do ponto', 'Queda de blocos ou terra recente', 'Necessidade de remoção de moradores']],
    [3, 'arvore', 'Árvore com risco de queda', 'media', 'cat-arvore', 'Não se abrigue sob a árvore e mantenha distância de fios elétricos.',
        ['Árvore inclinada ou raízes expostas', 'Galhos secos sobre imóveis ou vias', 'Fios elétricos próximos', 'Via ou calçada obstruída', 'Necessidade de poda ou corte', 'Acionar a concessionária de energia']],
    [4, 'rio', 'Rio ou canal subindo', 'alta', 'cat-rio', 'Afaste-se das margens e siga para um ponto de apoio. Em risco imediato, ligue 199.',
        ['Nível da água em relação à margem', 'Correnteza forte ou material boiando', 'Casas na margem', 'Pontes ou passagens afetadas', 'Moradores a retirar', 'Necessidade de alerta ao bairro']],
    [5, 'alagamento', 'Rua alagada', 'media', 'cat-alagamento', 'Não atravesse a água. Evite a rua e procure um local alto.',
        ['Altura da água na via', 'Imóveis atingidos', 'Veículos ilhados', 'Bueiros obstruídos', 'Acesso de ambulância comprometido', 'Necessidade de interdição da via']],
    [6, 'bueiro', 'Bueiro entupido', 'monitorar', 'cat-bueiro', 'Não mexa na grade do bueiro. Registre a foto e aguarde a equipe.',
        ['Bueiro obstruído por lixo ou entulho', 'Água acumulando na via', 'Risco de alagamento próximo', 'Necessidade de limpeza (Serviços Públicos)', 'Grade danificada ou ausente']],
    [7, 'erosao', 'Erosão na orla', 'media', 'cat-erosao', 'Mantenha distância da borda da areia e de estruturas danificadas.',
        ['Avanço do mar sobre a faixa de areia', 'Estruturas ou calçadão danificados', 'Imóveis próximos da borda', 'Ressaca ou ondas fortes', 'Necessidade de isolamento do trecho']],
    [8, 'outro', 'Outro risco', 'monitorar', 'cat-outro', 'Descreva com detalhes. Se houver perigo imediato, ligue 199.',
        ['Descrição do risco confirmada', 'Pessoas em risco imediato', 'Necessidade de outro órgão', 'Necessidade de monitoramento']],
    [9, 'pedido-ajuda', 'Pedido de ajuda (modo crise)', 'alta', 'cat-ajuda', 'Mantenha-se em local seguro. A Defesa Civil recebeu seu pedido.',
        ['Pessoa localizada', 'Situação de risco confirmada', 'Necessidade de remoção', 'Encaminhar a ponto de apoio']],
];
$rows = [];
foreach ($C as [$id, $slug, $nome, $prio, $ic, $ori, $chk]) $rows[] = [$id, $slug, $nome, $prio, $ic, $ori, json_encode($chk, JSON_UNESCAPED_UNICODE), $id];
ins('categorias', ['id', 'slug', 'nome', 'prioridade_padrao', 'icone', 'orientacao', 'checklist', 'ordem'], $rows);

// ---------- Pontos de apoio ----------
$token = fn() => bin2hex(random_bytes(10));
$P = [
    [1, 'Escola Municipal (exemplo) – Centro', 'abrigo', 'Rua Fictícia, 100 – Centro', 1, -22.4800, -42.2010, 120, 18, 'Marta Oliveira (fictícia)', '(22) 90000-0001'],
    [2, 'Ginásio Poliesportivo (exemplo) – Barra de São João', 'abrigo', 'Av. Fictícia, 250 – Barra de São João', 2, -22.5800, -41.9940, 200, 42, 'Paulo Teixeira (fictício)', '(22) 90000-0002'],
    [3, 'Centro Comunitário (exemplo) – Professor Souza', 'abrigo', 'Rua Exemplo, 30 – Professor Souza', 6, -22.4900, -42.1380, 80, 55, 'Sandra Reis (fictícia)', '(22) 90000-0003'],
    [4, 'Igreja Comunitária (exemplo) – Rio Dourado', 'apoio', 'Estrada Fictícia, km 3 – Rio Dourado', 5, -22.4720, -42.2750, 60, 12, 'Jorge Lopes (fictício)', '(22) 90000-0004'],
    [5, 'Escola Estadual (exemplo) – Juturnaíba', 'abrigo', 'Rua Exemplo, 77 – Juturnaíba', 7, -22.5830, -42.2380, 90, 70, 'Elaine Costa (fictícia)', '(22) 90000-0005'],
    [6, 'Ponto de doações (exemplo) – Prefeitura', 'doacao', 'Praça Fictícia, s/n – Centro', 1, -22.4825, -42.2065, 0, 0, 'Equipe de Assistência Social (fictícia)', '(22) 90000-0006'],
];
$rows = [];
foreach ($P as [$id, $nome, $tipo, $end, $bid, $lat, $lng, $cap, $oc, $resp, $tel]) $rows[] = [$id, $nome, $tipo, $end, $bid, $lat, $lng, $cap, $oc, $oc, $resp, $tel, $token(), dt($ref)];
ins('pontos_apoio', ['id', 'nome', 'tipo', 'endereco', 'bairro_id', 'lat', 'lng', 'capacidade', 'ocupacao', 'ocupacao_base', 'responsavel', 'telefone', 'token', 'atualizado_em'], $rows);

// ---------- Crise (desligada) e interdições de exemplo (inativas) ----------
ins('crise', ['id', 'ativo', 'nivel', 'titulo', 'texto', 'doar', 'voluntario', 'por_simulacao', 'atualizado_em'], [[1, 0, 'laranja', 'Chuva forte e rio subindo na região da Barra de São João',
    'A Defesa Civil monitora o nível do Rio São João. Evite áreas de margem e siga para o ponto de apoio mais próximo se precisar sair de casa. Acompanhe esta página.',
    "Doações de água, alimentos não perecíveis, roupas e kits de higiene no ponto de doações da Prefeitura, das 8h às 20h.\nEvento fictício de demonstração: nada disso é real.",
    "Quer ajudar? Cadastre-se como voluntário no ponto de doações da Prefeitura ou ligue para o (22) 90000-0006 (número fictício).", 0, dt($ref)]]);
ins('interdicoes', ['tipo', 'nome', 'geojson', 'motivo', 'ativa', 'criado_em'], [
    ['interdicao', 'Rua da Ponte (exemplo) – Margem do Rio', json_encode(['type' => 'LineString', 'coordinates' => [[-42.0100, -22.5600], [-42.0070, -22.5650], [-42.0045, -22.5700]]]), 'Água sobre a pista', 0, dt($ref)],
    ['rota', 'Rota recomendada (exemplo) – saída da margem para o ginásio', json_encode(['type' => 'LineString', 'coordinates' => [[-42.0045, -22.5700], [-41.9990, -22.5750], [-41.9940, -22.5800]]]), 'Caminho seguro até o Ginásio Poliesportivo', 0, dt($ref)],
]);

// ---------- Chuva ----------
ins('chuva_estacoes', ['id', 'nome', 'bairro_id', 'mm_1h', 'mm_24h', 'mm_72h', 'base_1h', 'base_24h', 'base_72h', 'atualizado_em'], [
    [1, 'Estação Barra de São João (fictícia)', 4, 0.4, 6, 18, 0.4, 6, 18, dt($ref)],
    [2, 'Estação Centro (fictícia)', 1, 0.2, 5, 14, 0.2, 5, 14, dt($ref)],
    [3, 'Estação Professor Souza (fictícia)', 6, 0.0, 4, 12, 0.0, 4, 12, dt($ref)],
    [4, 'Estação Juturnaíba (fictícia)', 7, 0.3, 7, 21, 0.3, 7, 21, dt($ref)],
]);

// ---------- Modelos de alerta ----------
$M = [
    [1, 'Chuva forte – atenção', 'chuva', 'amarelo', 'Atenção: previsão de chuva forte em {bairros}', "A Defesa Civil de Casimiro de Abreu informa que há previsão de chuva forte para {bairros}.\n\nO que fazer:\n• Evite áreas de encosta e margens de rio.\n• Não atravesse ruas alagadas.\n• Mantenha o celular carregado e acompanhe os avisos oficiais.\n\nPonto de apoio mais próximo: {ponto_apoio}."],
    [2, 'Rio subindo – alerta', 'rio', 'laranja', 'ALERTA: rio subindo em {bairros}', "O nível do Rio São João está subindo e há risco de transbordamento em {bairros}.\n\nO que fazer:\n• Se você mora perto da margem, prepare-se para sair de casa.\n• Leve documentos, remédios e água.\n• Siga para o ponto de apoio: {ponto_apoio}.\n\nEmergência: 199 ou 193."],
    [3, 'Deslizamento – alerta', 'deslizamento', 'laranja', 'ALERTA: risco de deslizamento em {bairros}', "Com a chuva contínua, há risco de deslizamento de terra em {bairros}.\n\nO que fazer:\n• Saia de casas próximas a encostas se notar trincas, barulhos ou água barrenta.\n• Procure o ponto de apoio: {ponto_apoio}.\n• Em risco imediato, ligue 199."],
    [4, 'Evacuação – máximo', 'evacuacao', 'vermelho', 'MÁXIMO: saia da área de risco em {bairros}', "A Defesa Civil determina a saída imediata das áreas de risco de {bairros}.\n\n• Vá agora para o ponto de apoio: {ponto_apoio}.\n• Ajude idosos, crianças e pessoas com dificuldade de locomoção.\n• Não volte para casa até a liberação oficial.\n\nEmergência: 199 ou 193."],
    [5, 'Ressaca e erosão – atenção', 'ressaca', 'amarelo', 'Atenção: ressaca na orla de {bairros}', "Há previsão de ondas fortes e ressaca na orla de {bairros}.\n\n• Mantenha distância da faixa de areia e de estruturas danificadas.\n• Não entre no mar.\n• Em caso de emergência, ligue 199 ou 193."],
    [6, 'Ventania – atenção', 'vento', 'amarelo', 'Atenção: ventos fortes em {bairros}', "Ventos fortes podem derrubar árvores e galhos em {bairros}.\n\n• Fique longe de árvores e fios elétricos.\n• Se possível, permaneça em casa.\n• Árvore caída ou em risco? Avise pelo site ou ligue 199."],
    [7, 'Informativo – situação normalizada', 'informativo', 'informativo', 'Situação normalizada em {bairros}', "A Defesa Civil informa que a situação em {bairros} foi normalizada.\n\nContinue atento aos avisos oficiais. Agradecemos a colaboração de todos."],
    [8, 'Informativo – monitoramento', 'informativo', 'informativo', 'Defesa Civil monitora as condições em {bairros}', "A Defesa Civil está monitorando as condições do tempo em {bairros}. Não há risco imediato neste momento.\n\nSe perceber qualquer sinal de risco, avise pelo site ou ligue 199."],
];
ins('modelos_alerta', ['id', 'titulo', 'tipo', 'nivel', 'assunto', 'corpo'], $M);

// ---------- Secretarias (e-mail vazio: o encaminhamento fica só pelo link) ----------
$S = [];
foreach (['Obras', 'Meio Ambiente', 'Serviços Públicos', 'Saúde', 'Assistência Social', 'Trânsito'] as $i => $n) $S[] = [$i + 1, $n, null, 1, $i + 1, REF];
ins('secretarias', ['id', 'nome', 'email', 'ativo', 'ordem', 'criado_em'], $S);

// ---------- Avisos (~120 nos últimos 12 meses) ----------
$mes_peso = [1 => 9, 2 => 7, 3 => 8, 4 => 4, 5 => 2, 6 => 2, 7 => 1, 8 => 1, 9 => 2, 10 => 4, 11 => 6, 12 => 9];
$cat_peso = [1 => 10, 2 => 14, 3 => 16, 4 => 10, 5 => 18, 6 => 14, 7 => 6, 8 => 6];
$bairro_peso = [1 => 14, 2 => 12, 3 => 8, 4 => 22, 5 => 10, 6 => 16, 7 => 10, 8 => 8];
$desc = [
    1 => ['Apareceu uma rachadura grande na parede da sala depois da chuva.', 'Muro do vizinho com rachadura e inclinado para a calçada.', 'Rachadura na laje e porta que não fecha mais.', 'Trinca na parede do quarto aumentando a cada dia.'],
    2 => ['Barranco atrás de casa soltou terra durante a chuva.', 'Deslizamento pequeno na encosta, terra cobrindo parte da rua.', 'Barranco com rachaduras no topo e água barrenta saindo.', 'Terra descendo do morro em direção às casas.'],
    3 => ['Árvore grande inclinada sobre a rua, raízes aparecendo.', 'Galho enorme prestes a cair sobre fios elétricos.', 'Árvore seca ao lado da escola, com risco de queda.', 'Árvore caiu parcialmente e está apoiada no poste.'],
    4 => ['Rio subindo rápido, já perto da altura da ponte.', 'Água do canal chegando ao nível da rua.', 'Rio transbordando em um ponto da margem.', 'Nível do rio muito alto, correnteza forte.'],
    5 => ['Rua alagada, água na altura do joelho.', 'Alagamento na esquina, carros parados.', 'Água entrando nas casas da parte baixa da rua.', 'Rua completamente tomada pela água depois da chuva.'],
    6 => ['Bueiro entupido com lixo, água não escoa.', 'Bueiro sem grade e entupido de folhas.', 'Boca de lobo cheia de entulho em frente ao mercado.', 'Bueiro transbordando quando chove.'],
    7 => ['Mar avançando sobre a areia e levando parte do calçadão.', 'Erosão na orla com buraco perto do quiosque.', 'Ressaca forte derrubou parte da escada da praia.', 'Faixa de areia diminuindo, estrutura ficou exposta.'],
    8 => ['Poste inclinado perto de casa.', 'Muro de arrimo com sinais de fragilidade.', 'Cabo solto na rua depois do vento.', 'Buraco grande abrindo na calçada.'],
];
$nomes = ['Moradora (fictícia)', 'Morador (fictício)', 'Maria Silva (fictícia)', 'João Pereira (fictício)', 'Ana Costa (fictícia)', 'Carlos Souza (fictício)', 'Fernanda Dias (fictícia)'];
$gerarPonto = function (int $bid) use ($bairroPoly, $areaPoly, $A): array {
    // 45% dos avisos de áreas com área de risco caem dentro dela (tendência realista)
    for ($t = 0; $t < 80; $t++) {
        $anel = $bairroPoly[$bid];
        $lo = min(array_column($anel, 1)); $la = max(array_column($anel, 1)); $lng0 = min(array_column($anel, 0)); $lng1 = max(array_column($anel, 0));
        $lat = rnd($lo, $la); $lng = rnd($lng0, $lng1);
        if (pip($anel, $lat, $lng)) return [$lat, $lng];
    }
    return [array_sum(array_column($anel, 1)) / count($anel), array_sum(array_column($anel, 0)) / count($anel)];
};
$pontoEmArea = function (int $bid) use ($A, $areaPoly, $bairroPoly): ?array {
    foreach ($A as $a) if ($a[5] === $bid) {
        $anel = $areaPoly[$a[0]]; $lo = min(array_column($anel, 1)); $la = max(array_column($anel, 1)); $l0 = min(array_column($anel, 0)); $l1 = max(array_column($anel, 0));
        for ($t = 0; $t < 60; $t++) { $lat = rnd($lo, $la); $lng = rnd($l0, $l1); if (pip($anel, $lat, $lng)) return [$lat, $lng, $a[0]]; }
    }
    return null;
};
$ruas = ['Rua das Palmeiras', 'Rua Fictícia', 'Av. Exemplo', 'Travessa do Rio', 'Rua da Escola', 'Rua Nova', 'Estrada Velha', 'Rua do Morro', 'Rua da Praia', 'Rua das Flores'];

$avisos = []; $fotos = []; $hist = []; $vist = [];
$id = 0;
$agentes = [4, 5]; $operadores = [2, 3];
$N = 118;
$estadoAberto = [ // 12 casos abertos recentes (últimas horas/dias)
    ['novo', 'alta', 2, 6], ['novo', 'alta', 4, 14], ['novo', 'media', 6, 22], ['em_analise', 'alta', 2, 55], ['em_analise', 'media', 1, 95],
    ['equipe_a_caminho', 'alta', 4, 40], ['equipe_a_caminho', 'media', 3, 120], ['vistoriado', 'media', 6, 300], ['interditado', 'alta', 6, 1500],
    ['monitorar', 'monitorar', 5, 2600], ['encaminhado', 'monitorar', 2, 3000], ['novo', 'monitorar', 2, 8],
];
for ($i = 0; $i < $N; $i++) {
    $id++;
    $aberto = $i < count($estadoAberto);
    if ($aberto) {
        [$stFinal, $prio, $catForcada, $minAtras] = $estadoAberto[$i];
        $cat = [2 => 2, 4 => 4, 6 => 6, 1 => 1, 3 => 3, 5 => 5][$catForcada] ?? 5;
        $ts = $ref - $minAtras * 60;
    } else {
        // data aleatória em 12 meses ponderada por mês
        for ($t = 0; $t < 50; $t++) {
            $ts = $ref - mt_rand(3 * 86400, 365 * 86400);
            $m = (int) date('n', $ts);
            if (mt_rand(1, 10) <= $mes_peso[$m]) break;
        }
        $cat = wpick($cat_peso);
    }
    $bid = wpick($bairro_peso);
    if ($cat === 7) $bid = 3;
    if ($cat === 4) $bid = wpick([4 => 8, 2 => 2, 5 => 2, 7 => 1]);
    if ($cat === 2) $bid = wpick([6 => 8, 5 => 4, 8 => 5, 1 => 1]);
    $dentro = mt_rand(1, 100) <= 45 ? $pontoEmArea($bid) : null;
    if ($dentro) { [$lat, $lng, $areaId] = $dentro; } else { [$lat, $lng] = $gerarPonto($bid); $areaId = null; foreach ($A as $a) if (pip($areaPoly[$a[0]], $lat, $lng)) $areaId = $a[0]; }
    $catRow = $C[$cat - 1];
    $prio0 = $catRow[3]; if ($areaId) $prio0 = $prio0 === 'monitorar' ? 'media' : 'alta';
    if ($aberto) $prio0 = $prio;
    $proto = 'CA-' . date('Y', $ts) . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    $tel = mt_rand(0, 100) < 45 ? '(22) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999) : null;
    $anon = mt_rand(0, 100) < 40;
    $origem = mt_rand(0, 100) < 14 ? 'telefone' : 'web';
    $endereco = pick($ruas) . ', ' . mt_rand(10, 480);

    // evolução do status
    $hist_ev = [[$ts, 'criado', 'Aviso recebido ' . ($origem === 'web' ? 'pelo site.' : 'por telefone (registrado pela Defesa Civil).'), 1, 'Morador', null]];
    if ($areaId) $hist_ev[] = [$ts, 'area_risco', 'Local dentro de área de risco mapeada. Prioridade elevada.', 0, 'Sistema', null];
    $agente = null; $op = pick($operadores); $primeira = null; $encerrado = null; $resposta = null; $status = 'novo'; $decisao = null;
    $t2 = $ts;
    $sequencia = $aberto
        ? ['novo' => [], 'em_analise' => ['em_analise'], 'equipe_a_caminho' => ['em_analise', 'equipe_a_caminho'], 'vistoriado' => ['em_analise', 'equipe_a_caminho', 'vistoriado'], 'interditado' => ['em_analise', 'equipe_a_caminho', 'vistoriado', 'interditado'], 'monitorar' => ['em_analise', 'equipe_a_caminho', 'vistoriado', 'monitorar'], 'encaminhado' => ['em_analise', 'encaminhado']][$stFinal]
        : (mt_rand(1, 100) <= 30 ? ['em_analise', 'equipe_a_caminho', 'vistoriado', 'sem_risco']
            : ['em_analise', 'equipe_a_caminho', 'vistoriado', pick(['monitorar', 'interditado', 'encaminhado']), 'encerrado']);
    if (!$aberto && $cat === 6) $sequencia = ['em_analise', 'encaminhado', 'encerrado'];
    $rotulos = ['em_analise' => 'Estamos analisando o seu aviso.', 'equipe_a_caminho' => 'Uma equipe da Defesa Civil está a caminho do local.', 'vistoriado' => 'A equipe fez a vistoria no local.',
        'interditado' => 'O local foi interditado por segurança.', 'monitorar' => 'O local ficará em monitoramento pela Defesa Civil.', 'sem_risco' => 'A vistoria não encontrou risco no local.',
        'encaminhado' => 'O caso foi encaminhado a outro órgão da Prefeitura.', 'encerrado' => 'Caso encerrado.'];
    $nomesSt = ['novo' => 'Novo', 'em_analise' => 'Em análise', 'equipe_a_caminho' => 'Equipe a caminho', 'vistoriado' => 'Vistoriado', 'interditado' => 'Interditado', 'monitorar' => 'Em monitoramento', 'sem_risco' => 'Sem risco', 'encaminhado' => 'Encaminhado a outro órgão', 'encerrado' => 'Encerrado'];
    $secretaria = null; $secTok = null; $secSt = null;
    foreach ($sequencia as $k => $st) {
        $gap = $k === 0 ? (mt_rand(1, 100) <= 12 ? mt_rand(120, 600) : mt_rand(3, 45)) * 60 : mt_rand(40, 600) * 60;
        if ($aberto) $gap = min($gap, max(60, intdiv($ref - $t2, max(1, count($sequencia) - $k + 1))));
        $t2 += $gap;
        if ($t2 > $ref) $t2 = $ref - 30;
        if ($k === 0) $primeira = $t2;
        if ($st === 'equipe_a_caminho' || $st === 'vistoriado') $agente = $agente ?? pick($agentes);
        if ($st === 'encaminhado') { $secretaria = $cat === 6 ? 'Serviços Públicos' : pick(['Obras', 'Meio Ambiente']); $secTok = $token(); $secSt = in_array('encerrado', $sequencia, true) ? 'Resolvido' : 'Em andamento'; }
        $hist_ev[] = [$t2, 'status', 'Status: ' . $nomesSt[$status] . ' → ' . $nomesSt[$st], 0, $st === 'em_analise' ? $op : ($agente ?? $op), $st];
        $hist_ev[] = [$t2, 'status_publico', $rotulos[$st], 1, $st === 'em_analise' ? $op : ($agente ?? $op), $st];
        if (in_array($st, ['sem_risco', 'encerrado'], true)) $encerrado = $t2;
        if (in_array($st, ['interditado', 'monitorar', 'sem_risco', 'encaminhado'], true)) $decisao = $st;
        $status = $st;
    }
    if ($status === 'encerrado') $resposta = 'Vistoria concluída pela equipe da Defesa Civil. Obrigado por avisar. Qualquer mudança no local, registre um novo aviso.';
    elseif ($status === 'sem_risco') $resposta = 'A equipe esteve no local e não encontrou risco. Obrigado por avisar.';
    elseif ($status === 'interditado') $resposta = 'Local interditado por segurança. Aguarde orientação da equipe e evite o trecho.';
    elseif ($status === 'monitorar') $resposta = 'A equipe vistoriou o local e ele ficará em monitoramento. Avise de novo se algo mudar.';
    elseif ($status === 'encaminhado') $resposta = 'Encaminhamos o seu caso à secretaria responsável. Você pode acompanhar por aqui.';
    elseif ($status === 'equipe_a_caminho') $resposta = 'Uma equipe já está a caminho do local.';
    $upd = $t2;
    $avisos[] = [$id, $proto, $token(16), $cat, $bid, $areaId, round($lat, 6), round($lng, 6), $endereco, pick($desc[$cat]), $anon ? null : pick($nomes), $anon ? null : $tel,
        (!$anon && mt_rand(0, 100) < 30) ? 'morador' . $id . '@exemplo.com' : null, $prio0, $status, $origem, $agente, $op, $resposta, null, $secretaria, $secTok, $secSt, null,
        dt($ts), dt($upd), $primeira ? dt($primeira) : null, $encerrado ? dt($encerrado) : null];
    $fotos[] = [$id, 'ilus:' . $catRow[1], 'morador', dt($ts)];
    foreach ($hist_ev as $h) $hist[] = [$id, $h[4] === 'Morador' || $h[4] === 'Sistema' ? null : (is_int($h[4]) ? $h[4] : null), is_int($h[4]) ? ($usuarios[$h[4] - 1][1]) : $h[4], $h[1], $h[2], $h[3], dt($h[0])];
    if (in_array('vistoriado', $sequencia, true) && $agente) {
        $chk = array_map(fn($it) => [$it, mt_rand(0, 100) < 60], json_decode(json_encode($C[$cat - 1][6]), true));
        $vist[] = [$id, $agente, json_encode(array_column($chk, 1, 0), JSON_UNESCAPED_UNICODE), 'Vistoria realizada no local. ' . ($decisao === 'interditado' ? 'Risco confirmado; área isolada e moradores orientados.' : ($decisao === 'sem_risco' ? 'Sem evidência de risco no momento.' : 'Situação estável, mantido monitoramento.')),
            $decisao ?? 'monitorar', $usuarios[$agente - 1][1], $usuarios[$agente - 1][3], dt($t2)];
    }
}
// a coluna histórico precisa do nome do usuário: já tratado acima; ajusta usuario_id para histórico de agentes/operadores
foreach ($hist as &$h) { foreach ($usuarios as $u) if ($u[1] === $h[2]) $h[1] = $u[0]; } unset($h);

// Casos agrupados no caso 1 (cluster: 3 avisos próximos de um barranco, no mesmo local)
$cols = ['id', 'protocolo', 'token', 'categoria_id', 'bairro_id', 'area_risco_id', 'lat', 'lng', 'endereco', 'descricao', 'nome', 'telefone', 'email', 'prioridade', 'status', 'origem', 'agente_id', 'operador_id', 'resposta_publica', 'caso_pai_id', 'secretaria', 'secretaria_token', 'secretaria_status', 'simulacao_id', 'criado_em', 'atualizado_em', 'primeira_resposta_em', 'encerrado_em'];
ins('avisos', $cols, $avisos);
ins('aviso_fotos', ['aviso_id', 'arquivo', 'origem', 'criado_em'], $fotos);
ins('aviso_historico', ['aviso_id', 'usuario_id', 'autor', 'acao', 'detalhe', 'publico', 'criado_em'], $hist);
ins('vistorias', ['aviso_id', 'agente_id', 'checklist', 'laudo', 'decisao', 'assinatura_nome', 'assinatura_matricula', 'criado_em'], $vist);

// ---------- Inscritos (~400) ----------
$nomesEm = ['ana', 'bia', 'caio', 'davi', 'eva', 'fabio', 'gabi', 'hugo', 'iris', 'jose', 'kaua', 'lara', 'mateus', 'nina', 'otavio', 'paula', 'rui', 'sara', 'tiago', 'vera', 'yuri', 'zeca', 'lucas', 'rita', 'sergio', 'tania'];
$insc = []; $inscB = []; $usados = [];
$insc_peso = [1 => 16, 2 => 14, 3 => 8, 4 => 18, 5 => 9, 6 => 14, 7 => 9, 8 => 6];
for ($i = 1; $i <= 400; $i++) {
    do { $em = pick($nomesEm) . mt_rand(1, 9999) . '@exemplo.com'; } while (isset($usados[$em])); $usados[$em] = 1;
    $insc[] = [$i, $em, $token(10), mt_rand(0, 100) < 96 ? 1 : 0, dt($ref - mt_rand(3600, 300 * 86400))];
    $n = wpick([1 => 70, 2 => 22, 3 => 8]); $bs = [];
    while (count($bs) < $n) $bs[wpick($insc_peso)] = 1;
    foreach (array_keys($bs) as $b) $inscB[] = [$i, $b];
}
ins('inscritos', ['id', 'email', 'token', 'confirmado', 'criado_em'], $insc);
ins('inscrito_bairros', ['inscrito_id', 'bairro_id'], $inscB);
// inscrito de demonstração fixo (para a caixa de entrada)
$sql[] = "INSERT INTO inscritos (id,email,token,confirmado,criado_em) VALUES (401,'morador.demo@exemplo.com','" . $token() . "',1,'" . dt($ref - 5 * 86400) . "');";
$sql[] = 'INSERT INTO inscrito_bairros (inscrito_id,bairro_id) VALUES (401,4),(401,2);';

// ---------- Alertas já enviados (15) ----------
$A15 = [
    // modelo, bairros, horas atrás, status
    [8, [4], 5, 'enviado'], [1, [1, 2, 4], 30, 'enviado'], [2, [4], 24 * 12, 'enviado'], [3, [6, 8], 24 * 20, 'enviado'], [5, [3], 24 * 33, 'enviado'],
    [1, [], 24 * 41, 'enviado'], [6, [1, 6], 24 * 58, 'enviado'], [2, [4, 2], 24 * 77, 'enviado'], [3, [5], 24 * 96, 'retificado'], [4, [4], 24 * 120, 'enviado'],
    [7, [4], 24 * 121, 'enviado'], [1, [], 24 * 150, 'enviado'], [5, [3], 24 * 190, 'enviado'], [8, [7], 24 * 240, 'cancelado'], [3, [8, 6], 24 * 300, 'enviado'],
];
$al = []; $alB = []; $env = []; $envId = 0;
$inscPorBairro = []; foreach ($inscB as [$i, $b]) $inscPorBairro[$b][] = $i;
foreach ($A15 as $k => [$mid, $bs, $h, $st]) {
    $aid = $k + 1; $m = $M[$mid - 1];
    $nomesB = $bs ? implode(', ', array_map(fn($b) => $bairroNome[$b], $bs)) : 'toda a cidade';
    $dest = [];
    if ($bs) foreach ($bs as $b) foreach ($inscPorBairro[$b] ?? [] as $i) $dest[$i] = 1; else foreach ($insc as $r) $dest[$r[0]] = 1;
    $dest = array_filter(array_keys($dest), fn($i) => $insc[$i - 1][3] === 1);
    $tot = count($dest); $ent = (int) round($tot * mt_rand(95, 99) / 100); $ab = (int) round($ent * mt_rand(35, 62) / 100);
    $assunto = str_replace('{bairros}', $nomesB, $m[4]);
    $corpo = str_replace(['{bairros}', '{ponto_apoio}'], [$nomesB, $bs && $bs[0] === 4 ? 'Ginásio Poliesportivo (exemplo) – Barra de São João' : 'consulte o ponto de apoio mais próximo no site'], $m[5]);
    $when = $ref - $h * 3600;
    $al[] = [$aid, $m[1], $m[3], $bs ? 'bairros' : 'cidade', $assunto, $corpo, null, null, $st, 1, $tot, $ent, $ab, $tot - $ent, null, null, dt($when)];
    foreach ($bs as $b) $alB[] = [$aid, $b];
    // envios apenas para os 3 mais recentes (para a caixa de demonstração) e para o inscrito demo
    if ($k < 3 || in_array(401, [])) {
        foreach (array_slice($dest, 0, 60) as $j => $i) $env[] = [$aid, $i, $insc[$i - 1][1], $token(8), $j < $ent ? 'entregue' : 'erro', $j < $ab ? 1 : 0, dt($when + 60)];
    }
}
// o inscrito demo recebeu os 3 mais recentes
foreach ([1, 2, 3] as $aid) if (in_array($aid, [1, 2]) || true) $env[] = [$aid, 401, 'morador.demo@exemplo.com', $token(8), 'entregue', $aid === 3 ? 1 : 0, dt($ref - ($aid === 1 ? 5 : ($aid === 2 ? 30 : 288)) * 3600 + 90)];
ins('alertas', ['id', 'titulo', 'nivel', 'alcance', 'assunto', 'corpo', 'ponto_apoio_id', 'texto_idap', 'status', 'usuario_id', 'total', 'entregues', 'abertos', 'erros', 'retifica_id', 'simulacao_id', 'criado_em'], $al);
ins('alerta_bairros', ['alerta_id', 'bairro_id'], $alB);
ins('alerta_envios', ['alerta_id', 'inscrito_id', 'email', 'token', 'status', 'aberto', 'criado_em'], $env);

// ---------- Recuperação: evento passado fictício ----------
$ev = 'Chuvas de março de 2026 (evento fictício)';
$fam = []; $sobrenomes = ['Almeida', 'Barbosa', 'Cardoso', 'Duarte', 'Esteves', 'Farias', 'Gomes', 'Henriques', 'Ibrahim', 'Jardim', 'Klein', 'Lacerda', 'Moraes', 'Nogueira', 'Oliveira', 'Pacheco', 'Queiroz', 'Rangel', 'Santana', 'Teixeira'];
$necs = ['Colchões e cobertores', 'Alimentos e água', 'Roupas e calçados', 'Material de limpeza', 'Medicamentos', 'Aluguel social', 'Kit de higiene', 'Telhas e lonas'];
for ($i = 0; $i < 20; $i++) $fam[] = [pick(['Carla', 'Marcos', 'Luiza', 'Pedro', 'Rosa', 'Antônio', 'Lúcia', 'Jorge']) . ' ' . $sobrenomes[$i] . ' (fictício)', pick($ruas) . ', ' . mt_rand(10, 300), wpick([4 => 8, 6 => 4, 7 => 3, 2 => 3, 5 => 2]), mt_rand(1, 6), mt_rand(0, 100) < 55 ? 'desalojada' : 'desabrigada', pick($necs) . '; ' . pick($necs), '(22) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999), $ev, dt($ref - mt_rand(250, 270) * 86400)];
ins('familias', ['responsavel', 'endereco', 'bairro_id', 'pessoas', 'situacao', 'necessidades', 'telefone', 'evento', 'criado_em'], $fam);
$dn = []; $tipos = ['residencia' => 14, 'via' => 8, 'ponte' => 3, 'equipamento' => 5];
$descD = ['residencia' => 'Residência atingida por alagamento', 'via' => 'Via com cratera ou deslizamento de terra', 'ponte' => 'Ponte com cabeceira danificada', 'equipamento' => 'Equipamento público danificado (escola, posto, praça)'];
for ($i = 0; $i < 30; $i++) { $t = wpick($tipos); $bid = wpick([4 => 8, 6 => 4, 7 => 3, 2 => 3, 5 => 2, 1 => 3]); [$la, $lo] = $gerarPonto($bid); $dn[] = [$t, $descD[$t] . ' (fictício)', $bid, round($la, 6), round($lo, 6), wpick(['leve' => 12, 'grave' => 12, 'destruido' => 6]), $ev, dt($ref - mt_rand(250, 268) * 86400)]; }
ins('danos', ['tipo', 'descricao', 'bairro_id', 'lat', 'lng', 'gravidade', 'evento', 'criado_em'], $dn);

// ---------- Vulneráveis (25) ----------
$vul = []; $nv = ['acamado', 'idoso_sozinho', 'deficiencia', 'idoso_sozinho', 'acamado', 'outro'];
for ($i = 0; $i < 25; $i++) { $bid = wpick($bairro_peso); [$la, $lo] = $gerarPonto($bid);
    $vul[] = [pick(['Dona Zélia', 'Seu Orlando', 'Dona Marlene', 'Seu Valdemar', 'Dona Cida', 'Seu Nelson', 'Dona Iracema', 'Seu Osvaldo']) . ' ' . $sobrenomes[$i % 20] . ' (fictício)', pick($ruas) . ', ' . mt_rand(10, 300), $bid, round($la, 6), round($lo, 6), pick($nv),
        pick(['Filha (fictícia)', 'Vizinha (fictícia)', 'Sobrinho (fictício)', 'Agente de saúde (fictício)']), '(22) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999),
        pick(['Precisa de cadeira de rodas para sair', 'Não anda sem ajuda', 'Usa oxigênio em casa', 'Mora sozinho(a), com dificuldade de locomoção', 'Cadeirante']), mt_rand(0, 100) < 60 ? 'defesa_civil' : 'morador', dt($ref - mt_rand(10, 200) * 86400)]; }
ins('vulneraveis', ['nome', 'endereco', 'bairro_id', 'lat', 'lng', 'necessidade', 'contato', 'telefone', 'observacao', 'cadastrado_por', 'criado_em'], $vul);

file_put_contents(__DIR__ . '/../sql/seed-demo.sql', "-- Casimiro Alerta · dados FICTÍCIOS (gerado por tools/gerar_seed.php). Não edite à mão.\n-- Limites de bairros e áreas de risco são APROXIMADOS e ILUSTRATIVOS.\n" . implode("\n", $sql) . "\n");
echo "seed-demo.sql gerado: " . count($sql) . " comandos, $N avisos, " . count($insc) . " inscritos\n";
