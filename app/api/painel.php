<?php
declare(strict_types=1);

function linha_aviso(array $a): array
{
    $cat = categoria((int) $a['categoria_id']);
    $esp = espera_min($a);
    $escalado = $a['prioridade'] === 'alta' && $a['status'] === 'novo' && $esp >= (int) cfg('escalonamento_min');
    return ['id' => (int) $a['id'], 'protocolo' => $a['protocolo'], 'categoria' => $cat['nome'], 'icone' => $cat['icone'], 'slug' => $cat['slug'],
        'bairro' => bairro_nome((int) $a['bairro_id']), 'bairro_id' => (int) $a['bairro_id'], 'prioridade' => $a['prioridade'], 'status' => $a['status'], 'status_rotulo' => STATUS[$a['status']],
        'criado_em' => $a['criado_em'], 'espera' => $esp, 'espera_txt' => dur($esp), 'area' => (bool) $a['area_risco_id'], 'lat' => (float) $a['lat'], 'lng' => (float) $a['lng'],
        'agrupados' => (int) ($a['agrupados'] ?? 0), 'agente' => $a['agente_nome'] ?? null, 'escalado' => $escalado, 'origem' => $a['origem'], 'secretaria' => $a['secretaria'],
        'descricao' => mb_substr(aviso_relato($a), 0, 140), 'aberto' => in_array($a['status'], STATUS_ABERTOS, true)];
}

function api_pn_fila(): void
{
    $w = ['a.caso_pai_id IS NULL']; $p = [];
    $todos = !empty($_GET['todos']);
    if (!$todos) $w[] = 'a.status IN (' . implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS)) . ')';
    foreach (['status' => 'a.status', 'prioridade' => 'a.prioridade', 'categoria_id' => 'a.categoria_id', 'bairro_id' => 'a.bairro_id'] as $k => $col)
        if (!empty($_GET[$k])) { $w[] = "$col=?"; $p[] = $_GET[$k]; }
    if (!empty($_GET['dias'])) { $w[] = 'a.criado_em >= ?'; $p[] = date('Y-m-d H:i:s', time() - (int) $_GET['dias'] * 86400); }
    if (!empty($_GET['q'])) { $w[] = '(a.protocolo LIKE ? OR a.descricao LIKE ? OR a.endereco LIKE ?)'; $l = '%' . $_GET['q'] . '%'; array_push($p, $l, $l, $l); }
    $rows = q_all('SELECT a.*, u.nome AS agente_nome, (SELECT COUNT(*) FROM avisos f WHERE f.caso_pai_id=a.id) AS agrupados FROM avisos a LEFT JOIN usuarios u ON u.id=a.agente_id WHERE ' . implode(' AND ', $w) .
        " ORDER BY FIELD(a.prioridade,'alta','media','monitorar'), a.criado_em ASC LIMIT 300", $p);
    $itens = array_map('linha_aviso', $rows);
    $abertos = q_all('SELECT * FROM avisos WHERE caso_pai_id IS NULL AND status IN (' . implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS)) . ')');
    $esc = 0; $alta = 0; foreach ($abertos as $a) { $l = linha_aviso($a); if ($l['escalado']) $esc++; if ($a['prioridade'] === 'alta') $alta++; }
    $tmedio = q_val('SELECT AVG(TIMESTAMPDIFF(MINUTE,criado_em,primeira_resposta_em)) FROM avisos WHERE primeira_resposta_em IS NOT NULL AND criado_em >= ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]);
    json_out(['itens' => $itens, 'max_id' => (int) q_val('SELECT COALESCE(MAX(id),0) FROM avisos'),
        'ind' => ['abertos' => count($abertos), 'alta' => $alta, 'escalados' => $esc, 'hoje' => (int) q_val('SELECT COUNT(*) FROM avisos WHERE criado_em >= ?', [date('Y-m-d 00:00:00')]),
            'tempo_medio' => $tmedio === null ? null : (int) round((float) $tmedio), 'pedidos_ajuda' => (int) q_val('SELECT COUNT(*) FROM avisos WHERE origem="crise" AND status IN (' . implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS)) . ')')],
        'agora' => agora()]);
}

function api_pn_novos(): void
{
    $desde = (int) ($_GET['desde'] ?? 0);
    $rows = q_all('SELECT * FROM avisos WHERE id > ? AND caso_pai_id IS NULL ORDER BY id LIMIT 30', [$desde]);
    json_out(['novos' => array_map('linha_aviso', $rows), 'max_id' => (int) q_val('SELECT COALESCE(MAX(id),0) FROM avisos')]);
}

function api_pn_caso(): void
{
    $a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($_GET['id'] ?? 0)]);
    if (!$a) erro_json('Caso não encontrado.', 404);
    json_out(['aviso' => linha_aviso($a), 'status' => $a['status']]);
}

function api_pn_caso_acao(): void
{
    $u = usuario(); $d = entrada();
    $a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($d['id'] ?? 0)]);
    if (!$a) erro_json('Caso não encontrado.', 404);
    $acao = $d['acao'] ?? '';
    switch ($acao) {
        case 'status':
            if (!isset(STATUS[$d['status'] ?? ''])) throw new InvalidArgumentException('Status inválido.');
            mudar_status($a, $d['status'], $u, trim((string) ($d['detalhe'] ?? '')));
            break;
        case 'resposta':
            $t = trim((string) ($d['texto'] ?? ''));
            if ($t === '') throw new InvalidArgumentException('Escreva a resposta.');
            q('UPDATE avisos SET resposta_publica=?, atualizado_em=?, primeira_resposta_em=COALESCE(primeira_resposta_em,?) WHERE id=?', [mb_substr($t, 0, 1000), agora(), agora(), $a['id']]);
            registrar((int) $a['id'], 'resposta', 'Resposta da Defesa Civil: ' . mb_substr($t, 0, 400), true, $u);
            aviso_notificar_morador($a, 'A Defesa Civil respondeu ao seu aviso:', mb_substr($t, 0, 1000));
            break;
        case 'atribuir':
            $ag = (int) ($d['agente_id'] ?? 0);
            $row = $ag ? q_row('SELECT id,nome FROM usuarios WHERE id=? AND ativo=1', [$ag]) : null;
            q('UPDATE avisos SET agente_id=?, operador_id=COALESCE(operador_id,?), atualizado_em=? WHERE id=?', [$row['id'] ?? null, $u['id'], agora(), $a['id']]);
            registrar((int) $a['id'], 'atribuido', $row ? 'Caso atribuído a ' . $row['nome'] . '.' : 'Atribuição removida.', false, $u);
            break;
        case 'prioridade':
            if (!isset(PRIORIDADES[$d['prioridade'] ?? ''])) throw new InvalidArgumentException('Prioridade inválida.');
            q('UPDATE avisos SET prioridade=?, atualizado_em=? WHERE id=?', [$d['prioridade'], agora(), $a['id']]);
            registrar((int) $a['id'], 'prioridade', 'Prioridade alterada de ' . PRIORIDADES[$a['prioridade']] . ' para ' . PRIORIDADES[$d['prioridade']] . '.', false, $u);
            break;
        case 'nota':
            $t = trim((string) ($d['texto'] ?? ''));
            if ($t === '') throw new InvalidArgumentException('Escreva a nota.');
            registrar((int) $a['id'], 'nota', 'Nota interna: ' . $t, false, $u);
            break;
        case 'encaminhar': // E7
            $sec = (string) ($d['secretaria'] ?? '');
            $secRow = secretaria_por_nome($sec);
            if (!$secRow) throw new InvalidArgumentException('Escolha a secretaria.');
            // Sempre um link novo: o anterior (se houver) deixa de valer.
            $tk = token(16); $vale = link_expira('secretaria');
            q('UPDATE avisos SET secretaria=?, secretaria_token=?, secretaria_token_expira_em=?, secretaria_status=?, atualizado_em=? WHERE id=?', [$sec, $tk, $vale, 'Recebido', agora(), $a['id']]);
            $porEmail = '';
            if (!empty($secRow['email'])) {
                // Só o necessário para a secretaria agir: sem nome, telefone ou e-mail do morador.
                $cat = categoria((int) $a['categoria_id']);
                $corpo = '<p>A Defesa Civil encaminhou um caso para a Secretaria de ' . e($sec) . '.</p><p><strong>' . e($a['protocolo']) . '</strong> · ' . e($cat['nome'] ?? '') . ' · ' . e(bairro_nome((int) $a['bairro_id'])) . ($a['endereco'] ? '<br>' . e($a['endereco']) : '') . '</p>'
                    . email_botao(url_abs('secretaria/?t=' . $tk), 'Abrir o caso e atualizar') . '<p style="font-size:13px;color:#555">O link vale até ' . e(data_br($vale)) . ' e não precisa de senha. Não encaminhe este e-mail para fora da Prefeitura.</p>';
                email_enviar((string) $secRow['email'], 'Caso ' . $a['protocolo'] . ' encaminhado pela Defesa Civil', email_simples('Caso encaminhado pela Defesa Civil', $corpo), 'secretaria');
                $porEmail = ' e enviado por e-mail';
            }
            registrar((int) $a['id'], 'encaminhado', "Encaminhado à secretaria de $sec (link sem login gerado$porEmail).", true, $u);
            mudar_status(q_row('SELECT * FROM avisos WHERE id=?', [$a['id']]), 'encaminhado', $u, "Secretaria: $sec");
            break;
        case 'trote':
            q('UPDATE avisos SET trote=1, atualizado_em=? WHERE id=?', [agora(), $a['id']]);
            registrar((int) $a['id'], 'trote', 'Marcado como aviso falso (trote).', false, $u);
            if ($a['status'] !== 'encerrado') mudar_status(q_row('SELECT * FROM avisos WHERE id=?', [$a['id']]), 'encerrado', $u, 'Aviso falso.');
            break;
        default: throw new InvalidArgumentException('Ação inválida.');
    }
    json_out(['ok' => true]);
}

function api_pn_aviso_telefone(): void
{
    $u = usuario(); $d = entrada();
    $cat = categoria((int) ($d['categoria_id'] ?? 0));
    if (!$cat || !(int) $cat['ativo']) throw new InvalidArgumentException('Escolha o tipo de risco.');
    $lat = (float) ($d['lat'] ?? 0); $lng = (float) ($d['lng'] ?? 0);
    if (abs($lat) < 1) throw new InvalidArgumentException('Marque o local no mapa.');
    if (mb_strlen(trim((string) ($d['descricao'] ?? ''))) < 5) throw new InvalidArgumentException('Descreva o aviso.');
    $a = criar_aviso(['categoria_id' => $cat['id'], 'lat' => $lat, 'lng' => $lng, 'descricao' => $d['descricao'], 'endereco' => $d['endereco'] ?? '', 'nome' => $d['nome'] ?? '',
        'telefone' => $d['telefone'] ?? '', 'origem' => 'telefone', 'operador' => $u, 'somar_ao' => (int) ($d['somar_ao'] ?? 0)]);
    json_out(['ok' => true, 'id' => (int) $a['id'], 'protocolo' => $a['protocolo']]);
}

// ---------- Chuva (E9) ----------
function chuva_acima(array $e): bool
{
    $c = cfg('chuva');
    return $e['mm_1h'] >= $c['limite_1h'] || $e['mm_24h'] >= $c['limite_24h'] || $e['mm_72h'] >= $c['limite_72h'];
}

/** Regra: acima do limite em bairro com área de risco → sugere alerta; 2+ estações → sugere modo crise. */
function avaliar_chuva(?int $simId = null): void
{
    if (!chuva_disponivel()) return;
    $est = q_all('SELECT * FROM chuva_estacoes'); $acima = 0; $bairros = [];
    foreach ($est as $e) {
        if (!chuva_acima($e)) continue;
        $acima++;
        if ($e['bairro_id'] && q_val('SELECT COUNT(*) FROM areas_risco WHERE bairro_id=?', [$e['bairro_id']])) $bairros[(int) $e['bairro_id']] = $e['nome'];
    }
    foreach ($bairros as $bid => $nome) {
        $chave = 'chuva:' . $bid;
        if (q_val('SELECT COUNT(*) FROM sugestoes WHERE chave=?', [$chave])) continue;
        $e = q_row('SELECT * FROM chuva_estacoes WHERE bairro_id=?', [$bid]);
        // bairros vizinhos da mesma região (Barra) entram juntos na sugestão
        $grupo = in_array($bid, [2, 3, 4], true) ? [2, 3, 4] : [$bid];
        q('INSERT INTO sugestoes (tipo,chave,titulo,texto,dados,status,simulacao_id,criado_em) VALUES (?,?,?,?,?,?,?,?)',
            ['alerta', $chave, 'Chuva acima do limite em ' . bairro_nome($bid) . ': sugerimos enviar alerta laranja',
             sprintf('Acumulado: %s mm em 1 h, %s mm em 24 h, %s mm em 72 h (limite: %s / %s / %s mm). O bairro tem área de risco mapeada.', $e['mm_1h'], $e['mm_24h'], $e['mm_72h'], cfg('chuva.limite_1h'), cfg('chuva.limite_24h'), cfg('chuva.limite_72h')),
             json_encode(['bairros' => $grupo, 'nivel' => 'laranja', 'modelo' => 2], JSON_UNESCAPED_UNICODE), 'aberta', $simId, agora()]);
    }
    if ($acima >= 2 && !q_val('SELECT COUNT(*) FROM sugestoes WHERE chave="crise:chuva"') && !crise_estado()['ativo'])
        q('INSERT INTO sugestoes (tipo,chave,titulo,texto,dados,status,simulacao_id,criado_em) VALUES (?,?,?,?,?,?,?,?)',
            ['crise', 'crise:chuva', 'Chuva acima do limite em ' . $acima . ' pontos: sugerimos ligar o modo crise', 'Vários pluviômetros passaram do limite. O modo crise coloca o site em emergência e abre os pontos de apoio.', '{}', 'aberta', $simId, agora()]);
}

function api_pn_chuva(): void
{
    avaliar_chuva();
    $est = chuva_disponivel() ? q_all('SELECT * FROM chuva_estacoes ORDER BY id') : [];
    foreach ($est as &$e) { $e['acima'] = chuva_acima($e); $e['bairro'] = bairro_nome((int) $e['bairro_id']); }
    $sug = q_all('SELECT * FROM sugestoes WHERE status="aberta" ORDER BY id ASC');
    foreach ($sug as &$s) $s['dados'] = json_decode_arr($s['dados']);
    json_out(['estacoes' => $est, 'limites' => cfg('chuva'), 'sugestoes' => $sug]);
}

function api_pn_sugestao_ignorar(): void
{
    q('UPDATE sugestoes SET status="ignorada" WHERE id=?', [(int) (entrada()['id'] ?? 0)]);
    json_out(['ok' => true]);
}

/** Dados do mapa do painel: bairros e áreas (camadas). */
function api_pn_camadas(): void
{
    json_out(['bairros' => array_map(fn($b) => ['id' => (int) $b['id'], 'nome' => $b['nome'], 'geojson' => json_decode($b['geojson'], true)], bairros()),
        'areas' => array_map(fn($a) => ['id' => (int) $a['id'], 'nome' => $a['nome'], 'tipo' => $a['tipo'], 'nivel' => $a['nivel'], 'geojson' => json_decode($a['geojson'], true)], areas_risco()),
        'pontos' => q_all('SELECT id,nome,tipo,lat,lng,capacidade,ocupacao FROM pontos_apoio'), 'interdicoes' => geo_decode(q_all('SELECT id,tipo,nome,geojson FROM interdicoes WHERE ativa=1'))]);
}

/** Moderação: oculta ou mostra o relato ou uma foto do caso, sem apagar (fica no histórico interno e na auditoria). */
function api_pn_moderar(): void
{
    $d = entrada(); $u = usuario();
    $a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($d['id'] ?? 0)]);
    if (!$a) erro_json('Caso não encontrado.', 404);
    $ocultar = !empty($d['ocultar']);
    $motivo = mb_substr(trim((string) ($d['motivo'] ?? '')), 0, 200);
    if ($ocultar && mb_strlen($motivo) < 5) throw new InvalidArgumentException('Escreva o motivo da moderação (ex.: rosto de terceiro, placa de carro, ofensa).');
    if (($d['alvo'] ?? '') === 'relato') {
        q('UPDATE avisos SET descricao_oculta=?, descricao_oculta_motivo=? WHERE id=?', [$ocultar ? 1 : 0, $ocultar ? $motivo : null, $a['id']]);
        registrar((int) $a['id'], 'moderacao', ($ocultar ? 'Relato ocultado. Motivo: ' . $motivo : 'Relato voltou a aparecer.'), false, $u);
    } elseif (($d['alvo'] ?? '') === 'foto') {
        $f = q_row('SELECT id FROM aviso_fotos WHERE id=? AND aviso_id=?', [(int) ($d['foto_id'] ?? 0), $a['id']]);
        if (!$f) erro_json('Foto não encontrada.', 404);
        q('UPDATE aviso_fotos SET oculta=?, oculta_motivo=?, oculta_por=?, oculta_em=? WHERE id=?', [$ocultar ? 1 : 0, $ocultar ? $motivo : null, $ocultar ? $u['id'] : null, $ocultar ? agora() : null, $f['id']]);
        registrar((int) $a['id'], 'moderacao', ($ocultar ? 'Foto ' . $f['id'] . ' ocultada. Motivo: ' . $motivo : 'Foto ' . $f['id'] . ' voltou a aparecer.'), false, $u);
    } else {
        throw new InvalidArgumentException('Escolha o que moderar.');
    }
    json_out(['ok' => true]);
}
