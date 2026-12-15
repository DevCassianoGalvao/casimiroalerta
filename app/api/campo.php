<?php
declare(strict_types=1);

function api_ag_caminho(): void
{
    $u = usuario(); $a = q_row('SELECT * FROM avisos WHERE id=?', [(int) (entrada()['id'] ?? 0)]);
    if (!$a) erro_json('Caso não encontrado.', 404);
    if ((int) $a['agente_id'] !== (int) $u['id']) q('UPDATE avisos SET agente_id=? WHERE id=?', [$u['id'], $a['id']]);
    mudar_status($a, 'equipe_a_caminho', $u, 'Agente a caminho do local.');
    json_out(['ok' => true]);
}

function api_ag_vistoria_salvar(): void
{
    $u = usuario(); $d = $_POST;
    $a = q_row('SELECT * FROM avisos WHERE id=?', [(int) ($d['id'] ?? 0)]);
    if (!$a) erro_json('Caso não encontrado.', 404);
    $decisao = $d['decisao'] ?? '';
    if (!in_array($decisao, ['interditado', 'monitorar', 'sem_risco', 'encaminhado'], true)) throw new InvalidArgumentException('Escolha a decisão da vistoria.');
    $laudo = trim((string) ($d['laudo'] ?? ''));
    if (mb_strlen($laudo) < 10) throw new InvalidArgumentException('Escreva o laudo (mínimo de 10 letras).');
    // Assinatura eletrônica simples: quem assina é o usuário logado (nome do cadastro).
    $nome = trim((string) $u['nome']);
    $mat = trim((string) ($d['assinatura_matricula'] ?? '')) ?: (string) ($u['matricula'] ?? '');
    $ant = q_row('SELECT id,versao,numero FROM vistorias WHERE aviso_id=? ORDER BY versao DESC, id DESC LIMIT 1', [$a['id']]);
    if ($ant && !$ant['numero']) $ant = laudo_selar((int) $ant['id']); // laudo antigo, ainda sem selo
    $motivo = trim((string) ($d['motivo_retificacao'] ?? ''));
    if ($ant && mb_strlen($motivo) < 10) throw new InvalidArgumentException('Este caso já tem laudo. Explique o motivo da nova versão (mínimo de 10 letras).');
    $cat = categoria((int) $a['categoria_id']);
    $chk = []; $marcados = (array) ($d['checklist'] ?? []);
    foreach (json_decode_arr($cat['checklist']) as $item) $chk[$item] = in_array($item, $marcados, true);
    $fotos = salvar_fotos('fotos', 6);
    $vid = q_ins('INSERT INTO vistorias (aviso_id,agente_id,checklist,laudo,decisao,assinatura_nome,assinatura_matricula,criado_em,versao,substitui_id,motivo_retificacao) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [$a['id'], $u['id'], json_encode($chk, JSON_UNESCAPED_UNICODE), mb_substr($laudo, 0, 4000), $decisao, mb_substr($nome, 0, 120), mb_substr($mat, 0, 30), agora(),
         $ant ? (int) $ant['versao'] + 1 : 1, $ant['id'] ?? null, $ant ? mb_substr($motivo, 0, 300) : null]);
    registrar_fotos((int) $a['id'], $fotos, 'vistoria');
    $v = laudo_selar($vid);
    if (!$a['agente_id']) q('UPDATE avisos SET agente_id=? WHERE id=?', [$u['id'], $a['id']]);
    $a = q_row('SELECT * FROM avisos WHERE id=?', [$a['id']]);
    registrar((int) $a['id'], 'vistoria', ($ant ? 'Nova versão do laudo ' . $v['numero'] . ' (motivo: ' . mb_substr($motivo, 0, 200) . '). ' : 'Vistoria registrada, laudo ' . $v['numero'] . '. ') . 'Decisão: ' . STATUS[$decisao] . '.', false, $u);
    if ($a['status'] !== 'vistoriado' && $a['status'] !== $decisao) mudar_status($a, 'vistoriado', $u);
    mudar_status(q_row('SELECT * FROM avisos WHERE id=?', [$a['id']]), $decisao, $u, 'Decisão da vistoria.');
    $resp = ['interditado' => 'Local interditado por segurança. Aguarde orientação da equipe e evite o trecho.', 'monitorar' => 'A equipe vistoriou o local e ele ficará em monitoramento.', 'sem_risco' => 'A equipe esteve no local e não encontrou risco.', 'encaminhado' => 'A equipe vistoriou e encaminhou o caso ao órgão responsável.'][$decisao];
    q('UPDATE avisos SET resposta_publica=COALESCE(NULLIF(resposta_publica,""),?) WHERE id=?', [$resp, $a['id']]);
    json_out(['ok' => true, 'url' => url('campo/laudo.php?id=' . $a['id'])]);
}

/** E7: a secretaria atualiza o caso por link, sem login. */
function api_pub_secretaria_atualizar(): void
{
    $d = entrada();
    $a = q_row('SELECT * FROM avisos WHERE secretaria_token=? AND (secretaria_token_expira_em IS NULL OR secretaria_token_expira_em > NOW())', [(string) ($d['t'] ?? '')]);
    if (!$a) erro_json('Link inválido.', 404);
    $sit = $d['situacao'] ?? '';
    if (!in_array($sit, ['Recebido', 'Em andamento', 'Resolvido'], true)) throw new InvalidArgumentException('Escolha a situação.');
    $msg = trim((string) ($d['mensagem'] ?? ''));
    q('UPDATE avisos SET secretaria_status=?, atualizado_em=? WHERE id=?', [$sit, agora(), $a['id']]);
    $autor = 'Secretaria de ' . $a['secretaria'];
    registrar((int) $a['id'], 'secretaria', "$autor: situação \"$sit\"" . ($msg ? '. ' . $msg : '.'), true, null, $autor);
    if ($msg) q('UPDATE avisos SET resposta_publica=? WHERE id=?', ["$autor: $msg", $a['id']]);
    if ($sit === 'Resolvido') mudar_status(q_row('SELECT * FROM avisos WHERE id=?', [$a['id']]), 'encerrado', null, 'Resolvido pela secretaria.', $autor);
    json_out(['ok' => true]);
}

// ---------- Relatórios ----------
function api_pn_relatorio(): void
{
    $dias = max(7, min(730, (int) ($_GET['dias'] ?? 365)));
    $de = date('Y-m-d H:i:s', time() - $dias * 86400);
    $base = 'FROM avisos a WHERE a.caso_pai_id IS NULL AND a.criado_em >= ? AND a.origem<>"simulacao"';
    $porCat = q_all("SELECT c.nome n, COUNT(*) v FROM avisos a JOIN categorias c ON c.id=a.categoria_id WHERE a.criado_em >= ? AND a.origem<>'simulacao' GROUP BY c.id,c.nome ORDER BY v DESC", [$de]);
    $porBairro = q_all("SELECT b.nome n, COUNT(*) v FROM avisos a JOIN bairros b ON b.id=a.bairro_id WHERE a.criado_em >= ? AND a.origem<>'simulacao' GROUP BY b.id,b.nome ORDER BY v DESC", [$de]);
    $porStatus = q_all("SELECT status n, COUNT(*) v $base GROUP BY status ORDER BY v DESC", [$de]);
    foreach ($porStatus as &$s) $s['n'] = STATUS[$s['n']] ?? $s['n'];
    $porMes = q_all("SELECT DATE_FORMAT(criado_em,'%Y-%m') n, COUNT(*) v FROM avisos WHERE criado_em >= ? AND origem<>'simulacao' GROUP BY n ORDER BY n", [$de]);
    $alMes = q_all("SELECT DATE_FORMAT(criado_em,'%Y-%m') n, nivel, COUNT(*) v FROM alertas WHERE criado_em >= ? AND status IN ('enviado','retificado','cancelado') GROUP BY n,nivel ORDER BY n", [$de]);
    $insc = q_all("SELECT b.id, b.nome n, COUNT(i.id) v, (SELECT COUNT(*) FROM areas_risco r WHERE r.bairro_id=b.id) areas FROM bairros b LEFT JOIN inscrito_bairros ib ON ib.bairro_id=b.id LEFT JOIN inscritos i ON i.id=ib.inscrito_id AND i.confirmado=1 GROUP BY b.id,b.nome ORDER BY v DESC");
    $tmedio = q_val("SELECT AVG(TIMESTAMPDIFF(MINUTE,criado_em,primeira_resposta_em)) FROM avisos WHERE primeira_resposta_em IS NOT NULL AND caso_pai_id IS NULL AND criado_em >= ? AND origem<>'simulacao'", [$de]);
    $tot = (int) q_val("SELECT COUNT(*) $base", [$de]);
    $comFoto = (int) q_val("SELECT COUNT(DISTINCT a.id) FROM avisos a JOIN aviso_fotos f ON f.aviso_id=a.id AND f.origem='morador' WHERE a.criado_em >= ? AND a.origem<>'simulacao' AND a.caso_pai_id IS NULL", [$de]);
    $calor = q_all('SELECT lat,lng FROM avisos WHERE criado_em >= ? AND origem<>"simulacao"', [$de]);
    json_out(['dias' => $dias, 'total' => $tot, 'tempo_medio' => $tmedio === null ? null : (int) round((float) $tmedio), 'pct_foto' => $tot ? round($comFoto / $tot * 100) : 0,
        'alertas' => (int) q_val('SELECT COUNT(*) FROM alertas WHERE criado_em >= ? AND status IN ("enviado","retificado","cancelado")', [$de]), 'inscritos' => (int) q_val('SELECT COUNT(*) FROM inscritos WHERE confirmado=1'),
        'por_categoria' => $porCat, 'por_bairro' => $porBairro, 'por_status' => $porStatus, 'por_mes' => $porMes, 'alertas_mes' => $alMes, 'inscritos_bairro' => $insc,
        'calor' => array_map(fn($p) => [(float) $p['lat'], (float) $p['lng'], 0.6], $calor)]);
}
