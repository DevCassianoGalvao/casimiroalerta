<?php
declare(strict_types=1);

function api_pn_crise_dados(): void
{
    $pts = q_all('SELECT * FROM pontos_apoio ORDER BY tipo, nome');
    foreach ($pts as &$p) { $p['situacao'] = lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao']); $p['link'] = url_abs('abrigo/?t=' . $p['token']); $p['link_vale_ate'] = $p['token_expira_em'] ? data_br($p['token_expira_em']) : null; }
    json_out(['crise' => crise_estado(), 'pontos' => $pts, 'interdicoes' => geo_decode(q_all('SELECT * FROM interdicoes ORDER BY id DESC')),
        'respostas' => ['seguro' => (int) q_val('SELECT COUNT(*) FROM pedidos_ajuda WHERE tipo="seguro"'), 'ajuda' => (int) q_val('SELECT COUNT(*) FROM pedidos_ajuda WHERE tipo="ajuda"')]]);
}

function api_co_crise_toggle(): void
{
    $d = entrada(); $u = usuario();
    $ativo = !empty($d['ativo']) ? 1 : 0;
    if ($ativo) q('UPDATE crise SET ativo=1, nivel=?, ativado_em=?, atualizado_em=? WHERE id=1', [in_array($d['nivel'] ?? '', array_keys(NIVEIS), true) ? $d['nivel'] : 'laranja', agora(), agora()]);
    else q('UPDATE crise SET ativo=0, por_simulacao=0, atualizado_em=? WHERE id=1', [agora()]);
    q('UPDATE sugestoes SET status="aceita" WHERE tipo="crise" AND status="aberta"');
    crise_estatica_atualizar();
    json_out(['ok' => true, 'ativo' => (bool) $ativo]);
}

function api_pn_crise_salvar(): void
{
    $d = entrada();
    if (!isset(NIVEIS[$d['nivel'] ?? ''])) throw new InvalidArgumentException('Nível inválido.');
    if (trim((string) ($d['titulo'] ?? '')) === '') throw new InvalidArgumentException('Informe o título.');
    q('UPDATE crise SET nivel=?, titulo=?, texto=?, doar=?, voluntario=?, atualizado_em=? WHERE id=1', [$d['nivel'], mb_substr($d['titulo'], 0, 160), $d['texto'] ?? '', $d['doar'] ?? '', $d['voluntario'] ?? '', agora()]);
    crise_estatica_atualizar();
    json_out(['ok' => true]);
}

function api_pn_ponto_salvar(): void
{
    $d = entrada();
    $nome = trim((string) ($d['nome'] ?? ''));
    if ($nome === '') throw new InvalidArgumentException('Informe o nome.');
    $lat = (float) ($d['lat'] ?? 0); $lng = (float) ($d['lng'] ?? 0);
    $campos = [$nome, in_array($d['tipo'] ?? '', ['abrigo', 'apoio', 'doacao'], true) ? $d['tipo'] : 'abrigo', mb_substr((string) ($d['endereco'] ?? ''), 0, 200), max(0, (int) ($d['capacidade'] ?? 0)),
        max(0, (int) ($d['ocupacao'] ?? 0)), mb_substr((string) ($d['responsavel'] ?? ''), 0, 120), mb_substr((string) ($d['telefone'] ?? ''), 0, 30)];
    if (!empty($d['id'])) {
        q('UPDATE pontos_apoio SET nome=?,tipo=?,endereco=?,capacidade=?,ocupacao=?,responsavel=?,telefone=?,atualizado_em=? WHERE id=?', array_merge($campos, [agora(), (int) $d['id']]));
    } else {
        if (abs($lat) < 1) { $lat = (float) cfg('mapa.lat'); $lng = (float) cfg('mapa.lng'); }
        q_ins('INSERT INTO pontos_apoio (nome,tipo,endereco,capacidade,ocupacao,responsavel,telefone,lat,lng,ocupacao_base,token,atualizado_em,bairro_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            array_merge($campos, [$lat, $lng, 0, token(16), agora(), detectar_bairro($lat, $lng)]));
        q('UPDATE pontos_apoio SET token_expira_em=? WHERE id=LAST_INSERT_ID()', [link_expira('abrigo')]);
    }
    crise_estatica_atualizar();
    json_out(['ok' => true]);
}
function api_pn_ponto_excluir(): void { q('DELETE FROM pontos_apoio WHERE id=?', [(int) (entrada()['id'] ?? 0)]); crise_estatica_atualizar(); json_out(['ok' => true]); }

/** Gera um novo link para o responsável do ponto (o anterior deixa de valer). */
function api_pn_ponto_novo_link(): void
{
    $id = (int) (entrada()['id'] ?? 0);
    q('UPDATE pontos_apoio SET token=?, token_expira_em=? WHERE id=?', [token(16), link_expira('abrigo'), $id]);
    json_out(['ok' => true]);
}

function api_pn_interd_salvar(): void
{
    $d = entrada();
    $pts = $d['pontos'] ?? [];
    if (!is_array($pts) || count($pts) < 1) throw new InvalidArgumentException('Marque ao menos um ponto no mapa.');
    $coords = array_map(fn($p) => [round((float) $p[1], 6), round((float) $p[0], 6)], $pts); // [lng,lat]
    $geo = count($coords) === 1 ? ['type' => 'Point', 'coordinates' => $coords[0]] : ['type' => 'LineString', 'coordinates' => $coords];
    q_ins('INSERT INTO interdicoes (tipo,nome,geojson,motivo,ativa,criado_em) VALUES (?,?,?,?,1,?)', [($d['tipo'] ?? '') === 'rota' ? 'rota' : 'interdicao', mb_substr(trim((string) ($d['nome'] ?? 'Sem nome')) ?: 'Sem nome', 0, 140), json_encode($geo), mb_substr((string) ($d['motivo'] ?? ''), 0, 200), agora()]);
    crise_estatica_atualizar();
    json_out(['ok' => true]);
}
function api_pn_interd_toggle(): void { q('UPDATE interdicoes SET ativa=1-ativa WHERE id=?', [(int) (entrada()['id'] ?? 0)]); crise_estatica_atualizar(); json_out(['ok' => true]); }
function api_pn_interd_excluir(): void { q('DELETE FROM interdicoes WHERE id=?', [(int) (entrada()['id'] ?? 0)]); crise_estatica_atualizar(); json_out(['ok' => true]); }

/** E6: o responsável do abrigo atualiza a lotação com um link secreto, sem login. */
function api_pub_abrigo(): void
{
    $p = q_row('SELECT id,nome,endereco,capacidade,ocupacao,atualizado_em FROM pontos_apoio WHERE token=? AND (token_expira_em IS NULL OR token_expira_em > NOW())', [(string) ($_GET['t'] ?? '')]);
    if (!$p) erro_json('Link inválido.', 404);
    json_out(['ponto' => $p + ['situacao' => lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao'])]]);
}
function api_pub_abrigo_atualizar(): void
{
    $d = entrada();
    $p = q_row('SELECT id,capacidade FROM pontos_apoio WHERE token=? AND (token_expira_em IS NULL OR token_expira_em > NOW())', [(string) ($d['t'] ?? '')]);
    if (!$p) erro_json('Link inválido.', 404);
    $oc = max(0, min(5000, (int) ($d['ocupacao'] ?? 0)));
    q('UPDATE pontos_apoio SET ocupacao=?, atualizado_em=? WHERE id=?', [$oc, agora(), $p['id']]);
    crise_estatica_atualizar();
    json_out(['ok' => true, 'ocupacao' => $oc, 'situacao' => lotacao_situacao((int) $p['capacidade'], $oc)]);
}

/** Sala de situação: dados para a TV (login ou token da sala). */
function api_pub_sala(): void
{
    $tok = (string) cfg('sala_token', '');
    if (!usuario() && !($tok !== '' && hash_equals($tok, (string) ($_GET['t'] ?? '')))) erro_json('Acesso negado.', 403);
    $abertos = q_all('SELECT a.*, u.nome AS agente_nome, (SELECT COUNT(*) FROM avisos f WHERE f.caso_pai_id=a.id) AS agrupados FROM avisos a LEFT JOIN usuarios u ON u.id=a.agente_id WHERE a.caso_pai_id IS NULL AND a.status IN (' . implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS)) . ") ORDER BY FIELD(a.prioridade,'alta','media','monitorar'), a.criado_em ASC LIMIT 200");
    $itens = array_map('linha_aviso', $abertos);
    $est = chuva_disponivel() ? q_all('SELECT * FROM chuva_estacoes') : []; foreach ($est as &$e) { $e['acima'] = chuva_acima($e); $e['bairro'] = bairro_nome((int) $e['bairro_id']); }
    $pts = q_all('SELECT id,nome,tipo,lat,lng,capacidade,ocupacao FROM pontos_apoio WHERE tipo<>"doacao"');
    foreach ($pts as &$p) $p['situacao'] = lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao']);
    $cr = crise_estado();
    json_out(['itens' => $itens, 'abertos' => count($itens), 'alta' => count(array_filter($itens, fn($i) => $i['prioridade'] === 'alta')), 'escalados' => count(array_filter($itens, fn($i) => $i['escalado'])),
        'ajuda' => count(array_filter($itens, fn($i) => $i['origem'] === 'crise')), 'estacoes' => $est, 'limites' => cfg('chuva'), 'pontos' => $pts, 'alertas' => array_map(fn($a) => ['id' => (int) $a['id'], 'nivel' => $a['nivel'], 'assunto' => $a['assunto'], 'criado_em' => $a['criado_em']], alertas_ativos()),
        'crise' => ['ativo' => (bool) $cr['ativo'], 'nivel' => $cr['nivel'], 'titulo' => $cr['titulo']], 'interdicoes' => geo_decode(q_all('SELECT id,tipo,nome,geojson FROM interdicoes WHERE ativa=1')),
        'sugestoes' => array_map(fn($s) => $s['titulo'], q_all('SELECT titulo FROM sugestoes WHERE status="aberta"')), 'agora' => agora()]);
}
