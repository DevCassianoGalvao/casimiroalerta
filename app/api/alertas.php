<?php
declare(strict_types=1);

// ---------- Cadastro público ----------
function api_pub_inscrever(): void
{
    $d = entrada();
    if (!empty($d['website'])) json_out(['ok' => true]);
    if (!limite_uso('inscrever:' . ip_cliente(), 15, 3600)) erro_json('Muitos cadastros deste aparelho. Aguarde um pouco.', 429);
    $email = strtolower(trim((string) ($d['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Informe um e-mail válido.');
    $bs = array_values(array_unique(array_map('intval', $d['bairros'] ?? [])));
    $validos = array_column(bairros(), 'id');
    $bs = array_values(array_filter($bs, fn($b) => in_array($b, array_map('intval', $validos), true)));
    if (!$bs) throw new InvalidArgumentException('Escolha ao menos um bairro.');
    if (empty($d['aceite'])) throw new InvalidArgumentException('É preciso aceitar o uso dos dados (LGPD) para se cadastrar.');
    $i = q_row('SELECT * FROM inscritos WHERE email=?', [$email]);
    if ($i) q('DELETE FROM inscrito_bairros WHERE inscrito_id=?', [$i['id']]);
    else { $id = q_ins('INSERT INTO inscritos (email,token,confirmado,criado_em) VALUES (?,?,0,?)', [$email, token(16), agora()]); $i = q_row('SELECT * FROM inscritos WHERE id=?', [$id]); }
    // Consentimento (LGPD art. 8º): guarda a versão do texto aceito, quando e de onde.
    q('UPDATE inscritos SET aceite_versao=?, aceite_em=?, aceite_ip=? WHERE id=?', [(string) cfg('privacidade_versao', '1'), agora(), ip_cliente(), $i['id']]);
    foreach ($bs as $b) q('INSERT INTO inscrito_bairros (inscrito_id,bairro_id) VALUES (?,?)', [$i['id'], $b]);
    // E-mail de confirmação (opt-in duplo). Até 3 por endereço por dia, para ninguém usar o formulário para encher a caixa de outra pessoa.
    if (!$i['confirmado'] && limite_uso('conf:' . email_hash($email), 3, 86400))
        email_enviar($email, 'Confirme o seu cadastro nos alertas da Defesa Civil', render_email_confirmacao($i, array_map('bairro_nome', $bs)), 'confirmacao');
    json_out(['ok' => true, 'ja_confirmado' => (bool) $i['confirmado'], 'caixa' => demo_ativo() ? url('demo/caixa.php?email=' . urlencode($email)) : null]);
}

function api_pub_resposta_email(): void { api_pub_crise_resposta(); }

// ---------- Painel: envio de alertas ----------
function bairros_do_post(array $d): array
{
    return ($d['alcance'] ?? '') === 'cidade' ? [] : array_values(array_unique(array_map('intval', $d['bairros'] ?? [])));
}

function api_pn_alerta_previa(): void
{
    $d = entrada();
    $ids = bairros_do_post($d); $nomes = array_map('bairro_nome', $ids);
    $ponto = !empty($d['ponto_apoio_id']) ? q_row('SELECT * FROM pontos_apoio WHERE id=?', [(int) $d['ponto_apoio_id']]) : null;
    $al = ['nivel' => in_array($d['nivel'] ?? '', array_keys(NIVEIS), true) ? $d['nivel'] : 'informativo', 'assunto' => (string) ($d['assunto'] ?? ''), 'corpo' => (string) ($d['corpo'] ?? '')];
    $dest = ($d['alcance'] ?? '') === 'cidade' || $ids ? destinatarios($d['alcance'] === 'cidade' ? 'cidade' : 'bairros', $ids) : [];
    json_out(['html' => render_email_alerta($al, $nomes, $ponto, null, true), 'total' => count($dest), 'idap' => texto_idap($al['nivel'], $nomes, (string) ($d['tipo'] ?? ''), $al['corpo']),
        'bairros_txt' => lista_bairros_txt($nomes), 'ponto' => $ponto['nome'] ?? null, 'idap_limite' => (int) cfg('idap_limite_caracteres')]);
}

function api_pn_alerta_modelos(): void
{
    json_out(['modelos' => q_all('SELECT * FROM modelos_alerta WHERE ativo=1 ORDER BY ordem, id'), 'pontos' => q_all('SELECT id,nome,bairro_id FROM pontos_apoio WHERE tipo<>"doacao" ORDER BY nome'),
        'inscritos' => ['total' => (int) q_val('SELECT COUNT(*) FROM inscritos WHERE confirmado=1'),
            'por_bairro' => q_all('SELECT b.id,b.nome,COUNT(i.id) n FROM bairros b LEFT JOIN inscrito_bairros ib ON ib.bairro_id=b.id LEFT JOIN inscritos i ON i.id=ib.inscrito_id AND i.confirmado=1 GROUP BY b.id,b.nome ORDER BY b.nome')]]);
}

function api_pn_alerta_enviar(): void
{
    $u = usuario(); $d = entrada();
    if (!empty($d['teste'])) {
        // teste só para o próprio operador: sai pelo motor de e-mail configurado (simulado: caixa de demonstração)
        $i = q_row('SELECT * FROM inscritos WHERE email=?', [$u['email']]);
        if (!$i) { $id = q_ins('INSERT INTO inscritos (email,token,confirmado,criado_em) VALUES (?,?,1,?)', [$u['email'], token(10), agora()]); $i = ['id' => $id]; }
        $nomes = array_map('bairro_nome', bairros_do_post($d));
        $idap = texto_idap($d['nivel'], $nomes, (string) ($d['tipo'] ?? ''), (string) $d['corpo']);
        $a = q_ins('INSERT INTO alertas (titulo,nivel,alcance,assunto,corpo,ponto_apoio_id,texto_idap,status,usuario_id,total,criado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [mb_substr((string) $d['assunto'], 0, 160), $d['nivel'], ($d['alcance'] ?? '') === 'cidade' ? 'cidade' : 'bairros', mb_substr((string) $d['assunto'], 0, 160), (string) $d['corpo'], (int) ($d['ponto_apoio_id'] ?? 0) ?: null, $idap, 'teste', $u['id'], 1, agora()]);
        foreach (bairros_do_post($d) as $b) q('INSERT INTO alerta_bairros (alerta_id,bairro_id) VALUES (?,?)', [$a, $b]);
        $env = q_ins('INSERT INTO alerta_envios (alerta_id,inscrito_id,email,token,status,criado_em) VALUES (?,?,?,?,?,?)', [$a, $i['id'], $u['email'], token(8), email_simulado() ? 'entregue' : 'fila', agora()]);
        if (!email_simulado()) {
            alerta_processar_fila($a, 1);
            $falha = email_pronto_para_enviar() ?? q_val('SELECT erro FROM alerta_envios WHERE id=?', [$env]);
            if ($falha) throw new InvalidArgumentException('O e-mail de teste não saiu. ' . $falha);
        }
        json_out(['ok' => true, 'teste' => true, 'caixa' => demo_ativo() ? url('demo/caixa.php?email=' . urlencode($u['email'])) : null]);
    }
    if (($d['alcance'] ?? '') === 'cidade' && empty($d['confirma_cidade'])) throw new InvalidArgumentException('Confirme o envio para a cidade inteira.');
    $al = alerta_criar($d, $u);
    if (!empty($d['retifica_id'])) q('UPDATE alertas SET status="retificado" WHERE id=?', [(int) $d['retifica_id']]);
    json_out(['ok' => true, 'id' => (int) $al['id'], 'total' => (int) $al['total']]);
}

function api_pn_alerta_progresso(): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $a = q_row('SELECT * FROM alertas WHERE id=?', [$id]);
    if (!$a) erro_json('Alerta não encontrado.', 404);
    $r = alerta_processar_fila($id, 40);
    json_out($r + ['total' => (int) $a['total'], 'concluido' => $r['fila'] === 0]);
}

function api_pn_alerta_acao(): void
{
    $d = entrada(); $a = q_row('SELECT * FROM alertas WHERE id=?', [(int) ($d['id'] ?? 0)]);
    if (!$a) erro_json('Alerta não encontrado.', 404);
    if (($d['acao'] ?? '') === 'cancelar') { q('UPDATE alertas SET status="cancelado" WHERE id=?', [$a['id']]); json_out(['ok' => true]); }
    throw new InvalidArgumentException('Ação inválida.');
}

/** Pré-carrega o formulário: a partir de sugestão ou de um alerta a retificar. */
function api_pn_alerta_inicial(): void
{
    $out = [];
    if (!empty($_GET['sug'])) { $s = q_row('SELECT * FROM sugestoes WHERE id=?', [(int) $_GET['sug']]); if ($s) $out = ['sugestao' => ['id' => (int) $s['id'], 'titulo' => $s['titulo']] + json_decode_arr($s['dados'])]; }
    if (!empty($_GET['retificar'])) { $a = q_row('SELECT * FROM alertas WHERE id=?', [(int) $_GET['retificar']]); if ($a) $out = ['retificar' => $a + ['bairros' => array_column(q_all('SELECT bairro_id FROM alerta_bairros WHERE alerta_id=?', [$a['id']]), 'bairro_id')]]; }
    json_out($out);
}
