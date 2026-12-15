<?php
declare(strict_types=1);

function eventos_rec(): array
{
    return array_column(q_all('SELECT evento, MAX(criado_em) m FROM (SELECT evento,criado_em FROM familias UNION ALL SELECT evento,criado_em FROM danos) x GROUP BY evento ORDER BY m DESC'), 'evento');
}

function api_pn_rec_dados(): void
{
    $ev = (string) ($_GET['evento'] ?? (eventos_rec()[0] ?? ''));
    $fam = q_all('SELECT f.*, b.nome bairro FROM familias f LEFT JOIN bairros b ON b.id=f.bairro_id WHERE f.evento=? ORDER BY f.id DESC', [$ev]);
    if ($fam) log_acesso(usuario(), 'familias', null, 'lista de famílias do evento "' . mb_substr((string) $ev, 0, 80) . '" (' . count($fam) . ')');
    $dan = q_all('SELECT d.*, b.nome bairro FROM danos d LEFT JOIN bairros b ON b.id=d.bairro_id WHERE d.evento=? ORDER BY d.id DESC', [$ev]);
    json_out(['evento' => $ev, 'eventos' => eventos_rec(), 'familias' => $fam, 'danos' => $dan, 'resumo' => resumo_evento($ev)]);
}

/** Blocos de apoio ao FIDE (não há integração com o S2iD). */
function resumo_evento(string $ev): array
{
    $f = q_row('SELECT COUNT(*) familias, COALESCE(SUM(pessoas),0) pessoas, COALESCE(SUM(CASE WHEN situacao="desalojada" THEN pessoas END),0) desalojadas, COALESCE(SUM(CASE WHEN situacao="desabrigada" THEN pessoas END),0) desabrigadas, COALESCE(SUM(CASE WHEN situacao="desalojada" THEN 1 END),0) fam_desalojadas, COALESCE(SUM(CASE WHEN situacao="desabrigada" THEN 1 END),0) fam_desabrigadas FROM familias WHERE evento=?', [$ev]);
    $d = q_all('SELECT tipo, gravidade, COUNT(*) n FROM danos WHERE evento=? GROUP BY tipo,gravidade', [$ev]);
    $m = []; foreach ($d as $x) $m[$x['tipo']][$x['gravidade']] = (int) $x['n'];
    $por = q_all('SELECT b.nome, COUNT(*) n, SUM(f.pessoas) p FROM familias f JOIN bairros b ON b.id=f.bairro_id WHERE f.evento=? GROUP BY b.id,b.nome ORDER BY p DESC', [$ev]);
    return ['humanos' => array_map('intval', $f), 'danos' => $m, 'por_bairro' => $por];
}

function api_pn_familia_salvar(): void
{
    $d = entrada();
    $resp = trim((string) ($d['responsavel'] ?? ''));
    if ($resp === '') throw new InvalidArgumentException('Informe o responsável pela família.');
    $ev = trim((string) ($d['evento'] ?? '')) ?: 'Evento atual';
    q_ins('INSERT INTO familias (responsavel,endereco,bairro_id,pessoas,situacao,necessidades,telefone,evento,criado_em) VALUES (?,?,?,?,?,?,?,?,?)',
        [mb_substr($resp, 0, 120), mb_substr((string) ($d['endereco'] ?? ''), 0, 200), (int) ($d['bairro_id'] ?? 0) ?: null, max(1, (int) ($d['pessoas'] ?? 1)), ($d['situacao'] ?? '') === 'desabrigada' ? 'desabrigada' : 'desalojada',
         mb_substr((string) ($d['necessidades'] ?? ''), 0, 300), mb_substr((string) ($d['telefone'] ?? ''), 0, 30), mb_substr($ev, 0, 120), agora()]);
    json_out(['ok' => true]);
}

function api_pn_dano_salvar(): void
{
    $d = entrada();
    if (!in_array($d['tipo'] ?? '', ['residencia', 'via', 'ponte', 'equipamento'], true)) throw new InvalidArgumentException('Escolha o tipo de dano.');
    $lat = (float) ($d['lat'] ?? 0); $lng = (float) ($d['lng'] ?? 0);
    $ev = trim((string) ($d['evento'] ?? '')) ?: 'Evento atual';
    q_ins('INSERT INTO danos (tipo,descricao,bairro_id,lat,lng,gravidade,evento,criado_em) VALUES (?,?,?,?,?,?,?,?)',
        [$d['tipo'], mb_substr((string) ($d['descricao'] ?? ''), 0, 300), abs($lat) > 1 ? detectar_bairro($lat, $lng) : ((int) ($d['bairro_id'] ?? 0) ?: null), abs($lat) > 1 ? $lat : null, abs($lat) > 1 ? $lng : null, in_array($d['gravidade'] ?? '', ['leve', 'grave', 'destruido'], true) ? $d['gravidade'] : 'leve', mb_substr($ev, 0, 120), agora()]);
    json_out(['ok' => true]);
}

function api_pn_rec_excluir(): void
{
    $d = entrada();
    if (($d['tipo'] ?? '') === 'familia') q('DELETE FROM familias WHERE id=?', [(int) $d['id']]);
    elseif (($d['tipo'] ?? '') === 'dano') q('DELETE FROM danos WHERE id=?', [(int) $d['id']]);
    json_out(['ok' => true]);
}

// ---------- M6: pessoas que precisam de ajuda para sair de casa ----------
function api_pub_vulneravel(): void
{
    $d = entrada();
    if (!empty($d['website'])) json_out(['ok' => true]);
    if (!limite_uso('vuln:' . ip_cliente(), 6, 3600)) erro_json('Muitos cadastros deste aparelho.', 429);
    if (empty($d['aceite'])) throw new InvalidArgumentException('É preciso aceitar o uso dos dados (LGPD).');
    $nome = trim((string) ($d['nome'] ?? '')); $end = trim((string) ($d['endereco'] ?? ''));
    if ($nome === '' || $end === '') throw new InvalidArgumentException('Informe o nome da pessoa e o endereço.');
    q_ins('INSERT INTO vulneraveis (nome,endereco,bairro_id,necessidade,contato,telefone,observacao,cadastrado_por,criado_em) VALUES (?,?,?,?,?,?,?,?,?)',
        [mb_substr($nome, 0, 120), mb_substr($end, 0, 200), (int) ($d['bairro_id'] ?? 0) ?: null, in_array($d['necessidade'] ?? '', ['acamado', 'idoso_sozinho', 'deficiencia', 'outro'], true) ? $d['necessidade'] : 'outro',
         mb_substr((string) ($d['contato'] ?? ''), 0, 120), mb_substr((string) ($d['telefone'] ?? ''), 0, 30), mb_substr((string) ($d['observacao'] ?? ''), 0, 300), 'morador', agora()]);
    json_out(['ok' => true]);
}

function api_pn_vulneravel_salvar(): void
{
    $d = entrada(); $u = usuario();
    $nome = trim((string) ($d['nome'] ?? ''));
    if ($nome === '') throw new InvalidArgumentException('Informe o nome.');
    $id = q_ins('INSERT INTO vulneraveis (nome,endereco,bairro_id,necessidade,contato,telefone,observacao,cadastrado_por,criado_em) VALUES (?,?,?,?,?,?,?,?,?)',
        [mb_substr($nome, 0, 120), mb_substr((string) ($d['endereco'] ?? ''), 0, 200), (int) ($d['bairro_id'] ?? 0) ?: null, in_array($d['necessidade'] ?? '', ['acamado', 'idoso_sozinho', 'deficiencia', 'outro'], true) ? $d['necessidade'] : 'outro',
         mb_substr((string) ($d['contato'] ?? ''), 0, 120), mb_substr((string) ($d['telefone'] ?? ''), 0, 30), mb_substr((string) ($d['observacao'] ?? ''), 0, 300), 'defesa_civil', agora()]);
    log_acesso($u, 'vulneraveis', $id, 'cadastro de pessoa');
    json_out(['ok' => true]);
}
