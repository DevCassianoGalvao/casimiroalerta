<?php
declare(strict_types=1);

function geo_decode(array $linhas, string $col = 'geojson'): array
{
    foreach ($linhas as &$l) $l[$col] = json_decode($l[$col], true);
    return $linhas;
}

/** Alertas publicados nas últimas 48 h (não cancelados), com os bairros. */
function alertas_ativos(): array
{
    $al = q_all('SELECT id,titulo,nivel,alcance,assunto,corpo,status,criado_em FROM alertas WHERE status="enviado" AND criado_em >= ? ORDER BY criado_em DESC', [date('Y-m-d H:i:s', time() - 48 * 3600)]);
    foreach ($al as &$a) {
        $a['bairros'] = $a['alcance'] === 'cidade' ? [] : array_column(q_all('SELECT b.id,b.nome FROM alerta_bairros ab JOIN bairros b ON b.id=ab.bairro_id WHERE ab.alerta_id=?', [$a['id']]), 'nome', 'id');
    }
    return $al;
}

function api_pub_mapa(): void
{
    $nivelOrd = ['informativo' => 1, 'amarelo' => 2, 'laranja' => 3, 'vermelho' => 4];
    $ativos = alertas_ativos();
    $porBairro = [];
    foreach ($ativos as $a) foreach (($a['alcance'] === 'cidade' ? array_column(bairros(), 'id') : array_keys($a['bairros'])) as $bid) {
        if (($nivelOrd[$a['nivel']] ?? 0) > ($nivelOrd[$porBairro[$bid] ?? ''] ?? 0)) $porBairro[$bid] = $a['nivel'];
    }
    $bs = array_map(fn($b) => ['id' => (int) $b['id'], 'nome' => $b['nome'], 'lat' => (float) $b['lat'], 'lng' => (float) $b['lng'], 'geojson' => json_decode($b['geojson'], true), 'nivel' => $porBairro[$b['id']] ?? null], bairros());
    $areas = cfg('mostrar_areas_publico') ? array_map(fn($a) => ['id' => (int) $a['id'], 'nome' => $a['nome'], 'tipo' => $a['tipo'], 'nivel' => $a['nivel'], 'descricao' => $a['descricao'], 'ilustrativo' => (bool) $a['ilustrativo'], 'geojson' => json_decode($a['geojson'], true)], areas_risco()) : [];
    $cr = crise_estado();
    $out = ['bairros' => $bs, 'areas' => $areas, 'alertas' => array_map(fn($a) => ['id' => (int) $a['id'], 'titulo' => $a['titulo'], 'nivel' => $a['nivel'], 'criado_em' => $a['criado_em'], 'bairros' => array_values($a['bairros'])], $ativos), 'crise' => (bool) $cr['ativo']];
    if ($cr['ativo']) $out += api_crise_dados();
    json_out($out);
}

/** Dados do modo crise para o mapa público: abrigos, interdições, rotas. */
function api_crise_dados(): array
{
    $pontos = q_all('SELECT id,nome,tipo,endereco,lat,lng,capacidade,ocupacao,telefone FROM pontos_apoio ORDER BY nome');
    foreach ($pontos as &$p) $p['situacao'] = lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao']);
    return ['pontos' => $pontos, 'interdicoes' => geo_decode(q_all('SELECT id,tipo,nome,geojson,motivo FROM interdicoes WHERE ativa=1'))];
}
function lotacao_situacao(int $cap, int $oc): string
{
    if ($cap <= 0) return 'vagas';
    $r = $oc / $cap;
    return $r >= 1 ? 'lotado' : ($r >= .8 ? 'quase' : 'vagas');
}

function api_pub_crise_estado(): void
{
    $c = crise_estado();
    $pts = q_all('SELECT id,ocupacao,capacidade,atualizado_em FROM pontos_apoio');
    $ints = (int) q_val('SELECT COALESCE(SUM(id),0)+COUNT(*) FROM interdicoes WHERE ativa=1');
    json_out(['ativo' => (bool) $c['ativo'], 'hash' => md5(json_encode([$c['ativo'], $c['nivel'], $c['titulo'], $c['texto'], $c['doar'] ?? '', $c['voluntario'] ?? '', $pts, $ints]))]);
}

function api_pub_localizar(): void
{
    $lat = (float) ($_GET['lat'] ?? 0); $lng = (float) ($_GET['lng'] ?? 0);
    if (!$lat || !$lng) erro_json('Local inválido.');
    $b = detectar_bairro($lat, $lng); $a = detectar_area($lat, $lng);
    $dist = $b ? null : null;
    $fora = true;
    foreach (bairros() as $x) if ((int) $x['id'] === $b) $fora = !geojson_contem($x['geojson'], $lat, $lng) && distancia_m($lat, $lng, (float) $x['lat'], (float) $x['lng']) > 6000;
    json_out(['bairro' => $b ? ['id' => $b, 'nome' => bairro_nome($b)] : null, 'area' => $a ? ['id' => (int) $a['id'], 'nome' => $a['nome'], 'tipo' => $a['tipo']] : null, 'fora' => $fora]);
}

function api_pub_duplicado(): void
{
    $d = buscar_duplicado((int) ($_GET['cat'] ?? 0), (float) ($_GET['lat'] ?? 0), (float) ($_GET['lng'] ?? 0));
    json_out(['duplicado' => $d ? ['id' => (int) $d['id'], 'protocolo' => $d['protocolo'], 'distancia' => $d['distancia'], 'criado_em' => $d['criado_em']] : null]);
}

function api_pub_aviso_criar(): void
{
    $d = $_POST;
    if (!empty($d['website'])) json_out(['ok' => true, 'protocolo' => 'CA-0000-000000', 'token' => '', 'url' => url('')]); // honeypot
    $cid = preg_replace('/[^a-z0-9]/i', '', (string) ($d['cid'] ?? ''));
    if ($cid && isset($_SESSION['cid'][$cid])) { $a = q_row('SELECT protocolo,token FROM avisos WHERE id=?', [$_SESSION['cid'][$cid]]); if ($a) json_out(['ok' => true, 'codigo' => protocolo_codigo($a['token']), 'protocolo' => $a['protocolo'], 'token' => $a['token'], 'url' => url('protocolo/?t=' . $a['token'])]); }
    $t0 = (int) ($d['t'] ?? 0);
    if ($t0 && (time() - intdiv($t0, 1000)) < (int) cfg('tempo_minimo_form_seg')) erro_json('Preencha o formulário com calma e envie de novo.', 429);
    $disp = dispositivo_id();
    if (dispositivo_bloqueado($disp)) erro_json('Não foi possível registrar o aviso por este aparelho. Em emergência ligue 199 (Defesa Civil) ou 193 (Bombeiros).', 403);
    // Limite por aparelho (baixo) e por IP (alto: muitas casas saem pelo mesmo IP da operadora).
    if (!limite_uso('aviso-d:' . $disp, (int) cfg('limite_avisos_dispositivo_hora', 10), 3600) || !limite_uso('aviso:' . ip_cliente(), (int) cfg('limite_avisos_ip_hora', 60), 3600))
        erro_json('Muitos avisos deste aparelho em pouco tempo. Aguarde um pouco. Em emergência ligue 199.', 429);
    $cat = categoria((int) ($d['categoria_id'] ?? 0));
    if (!$cat || $cat['slug'] === 'pedido-ajuda' || !(int) $cat['ativo']) throw new InvalidArgumentException('Escolha o tipo de risco.');
    $lat = (float) ($d['lat'] ?? 0); $lng = (float) ($d['lng'] ?? 0);
    if (abs($lat) < 1 || abs($lng) < 1) throw new InvalidArgumentException('Marque o local no mapa.');
    $desc = trim((string) ($d['descricao'] ?? ''));
    if (mb_strlen($desc) < 5) throw new InvalidArgumentException('Descreva o que está acontecendo (mínimo de 5 letras).');
    $email = trim((string) ($d['email'] ?? ''));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('E-mail inválido.');
    $fotos = salvar_fotos('fotos', 4);
    $a = criar_aviso(['categoria_id' => $cat['id'], 'lat' => $lat, 'lng' => $lng, 'descricao' => $desc, 'endereco' => $d['endereco'] ?? '', 'nome' => $d['nome'] ?? '',
        'telefone' => $d['telefone'] ?? '', 'email' => $email, 'origem' => 'web', 'somar_ao' => (int) ($d['somar_ao'] ?? 0), 'fotos' => $fotos, 'dispositivo' => $disp]);
    if ($cid) $_SESSION['cid'][$cid] = $a['id'];
    json_out(['ok' => true, 'protocolo' => $a['protocolo'], 'codigo' => protocolo_codigo($a['token']), 'token' => $a['token'], 'url' => url('protocolo/?t=' . $a['token']), 'prioridade' => $a['prioridade'], 'area' => (bool) $a['area_risco_id']]);
}

function api_pub_protocolo(): void
{
    $a = null;
    if (!empty($_GET['t'])) $a = q_row('SELECT * FROM avisos WHERE token=?', [(string) $_GET['t']]);
    elseif (!empty($_GET['p'])) {
        if (!limite_uso('protocolo:' . ip_cliente(), 30, 3600)) erro_json('Muitas consultas. Aguarde um pouco.', 429);
        $a = q_row('SELECT * FROM avisos WHERE protocolo=?', [strtoupper(trim((string) $_GET['p']))]);
        if ($a && !hash_equals(protocolo_codigo($a['token']), strtoupper(trim((string) ($_GET['c'] ?? ''))))) $a = null;
    }
    if (!$a) erro_json('Protocolo ou código não conferem.', 404);
    $completo = !empty($_GET['t']);
    $hist = q_all('SELECT acao,detalhe,autor,criado_em FROM aviso_historico WHERE aviso_id=? AND publico=1 ORDER BY id', [$a['id']]);
    $out = ['protocolo' => $a['protocolo'], 'status' => $a['status'], 'status_rotulo' => STATUS[$a['status']], 'categoria' => categoria((int) $a['categoria_id'])['nome'],
        'bairro' => bairro_nome((int) $a['bairro_id']), 'criado_em' => $a['criado_em'], 'resposta' => $a['resposta_publica'], 'historico' => $hist];
    json_out($out);
}

/** "Estou seguro" / "Preciso de ajuda": modo crise e botões do e-mail. */
function api_pub_crise_resposta(): void
{
    $d = entrada();
    $tipo = ($d['tipo'] ?? '') === 'ajuda' ? 'ajuda' : 'seguro';
    $disp = dispositivo_id();
    if (!limite_uso('crise-d:' . $disp, 10, 3600) || !limite_uso('crise:' . ip_cliente(), 60, 3600)) erro_json('Muitos envios deste aparelho. Aguarde um pouco. Em emergência ligue 199.', 429);
    $lat = isset($d['lat']) && $d['lat'] !== '' ? (float) $d['lat'] : null;
    $lng = isset($d['lng']) && $d['lng'] !== '' ? (float) $d['lng'] : null;
    $insc = null; $envio = null;
    if (!empty($d['token'])) {
        $envio = q_row('SELECT * FROM alerta_envios WHERE token=?', [(string) $d['token']]);
        if ($envio) { $insc = (int) $envio['inscrito_id']; q('UPDATE alerta_envios SET aberto=1 WHERE id=?', [$envio['id']]); }
    }
    $avisoId = null; $protocolo = null; $tokenAviso = null;
    if ($tipo === 'ajuda') {
        if ($lat === null || $lng === null) {
            // sem GPS: usa o centro do bairro escolhido ou do primeiro bairro do inscrito
            $bid = (int) ($d['bairro_id'] ?? 0);
            if (!$bid && $insc) $bid = (int) q_val('SELECT bairro_id FROM inscrito_bairros WHERE inscrito_id=? LIMIT 1', [$insc]);
            $b = null; foreach (bairros() as $x) if ((int) $x['id'] === $bid) $b = $x;
            if (!$b) throw new InvalidArgumentException('Permita a localização ou escolha o seu bairro.');
            $lat = (float) $b['lat']; $lng = (float) $b['lng'];
        }
        $cat = categoria_slug('pedido-ajuda');
        $a = criar_aviso(['categoria_id' => $cat['id'], 'lat' => $lat, 'lng' => $lng, 'prioridade' => 'alta', 'origem' => 'crise',
            'descricao' => 'PEDIDO DE AJUDA pelo modo crise. ' . trim((string) ($d['mensagem'] ?? '')), 'nome' => $d['nome'] ?? '', 'telefone' => $d['telefone'] ?? '', 'dispositivo' => $disp]);
        $avisoId = (int) $a['id']; $protocolo = $a['protocolo']; $tokenAviso = $a['token'];
    }
    q('INSERT INTO pedidos_ajuda (tipo,inscrito_id,aviso_id,lat,lng,criado_em) VALUES (?,?,?,?,?,?)', [$tipo, $insc, $avisoId, $lat, $lng, agora()]);
    json_out(['ok' => true, 'tipo' => $tipo, 'protocolo' => $protocolo, 'codigo' => $tokenAviso ? protocolo_codigo($tokenAviso) : null, 'url' => $tokenAviso ? url('protocolo/?t=' . $tokenAviso) : null]);
}
