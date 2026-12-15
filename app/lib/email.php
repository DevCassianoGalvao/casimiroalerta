<?php
declare(strict_types=1);

/**
 * E-mail SIMULADO. No protótipo nada sai de verdade: o conteúdo é montado aqui e aparece
 * na "caixa de entrada de demonstração" (public/demo/caixa.php). Na versão final, esta camada
 * chama a API transacional do Brevo.
 */

const NIVEL_COR = ['informativo' => ['#1D4E89', '#FFFFFF'], 'amarelo' => ['#FFC83D', '#3B2C00'], 'laranja' => ['#F28C28', '#0B2A4A'], 'vermelho' => ['#B3261E', '#FFFFFF']];

const IDAP_ACAO = [
    'chuva' => 'Evite encostas, margens de rio e ruas alagadas.',
    'rio' => 'Rio subindo: afaste-se da margem e siga ao ponto de apoio.',
    'deslizamento' => 'Risco de deslizamento: saia de encostas e siga ao ponto de apoio.',
    'evacuacao' => 'Saia da area de risco AGORA e siga ao ponto de apoio.',
    'ressaca' => 'Ressaca: afaste-se da orla e da faixa de areia.',
    'vento' => 'Ventos fortes: afaste-se de arvores e fios.',
    'informativo' => 'Acompanhe os avisos oficiais.',
];

function lista_bairros_txt(array $nomes): string
{
    if (!$nomes) return 'toda a cidade';
    if (count($nomes) === 1) return $nomes[0];
    return implode(', ', array_slice($nomes, 0, -1)) . ' e ' . end($nomes);
}

/** Substitui {bairros} e {ponto_apoio} em modelos. */
function preencher_modelo(string $txt, array $nomesBairros, ?string $ponto): string
{
    return str_replace(['{bairros}', '{ponto_apoio}'], [lista_bairros_txt($nomesBairros), $ponto ?: 'consulte o ponto de apoio mais próximo no site'], $txt);
}

/** E2: versão curta para colar no IDAP (limite de caracteres do SMS, configurável). */
function texto_idap(string $nivel, array $nomesBairros, string $tipo, string $corpo): string
{
    $lim = (int) cfg('idap_limite_caracteres', 160);
    $onde = !$nomesBairros ? 'toda a cidade' : (count($nomesBairros) > 2 ? count($nomesBairros) . ' bairros' : implode(' e ', array_map(fn($n) => preg_replace('/^Barra de São João – /u', 'Barra - ', $n), $nomesBairros)));
    $acao = IDAP_ACAO[$tipo] ?? null;
    if (!$acao) { $p = preg_split('/(?<=[.!?])\s/u', trim(preg_replace('/\s+/', ' ', strip_tags($corpo)))); $acao = $p[0] ?? ''; }
    $t = 'DEFESA CIVIL CASIMIRO DE ABREU - ' . mb_strtoupper(NIVEIS[$nivel] ?? $nivel) . ' p/ ' . $onde . '. ' . $acao . ' Emerg: 199/193';
    if (mb_strlen($t) > $lim) $t = mb_substr($t, 0, $lim - 1) . '…';
    return $t;
}

function render_email_alerta(array $alerta, array $nomesBairros, ?array $ponto, ?string $tokenEnvio, bool $previa = false): string
{
    [$bg, $fg] = NIVEL_COR[$alerta['nivel']] ?? NIVEL_COR['informativo'];
    $corpo = nl2br(e($alerta['corpo']));
    $mapa = url_abs('');
    $btn = fn(string $href, string $txt, string $cor, string $tcor) => '<a href="' . e($href) . '" style="display:block;background:' . $cor . ';color:' . $tcor . ';text-decoration:none;font-weight:bold;padding:12px;border-radius:8px;text-align:center;margin:0 0 8px">' . e($txt) . '</a>';
    $seguro = $tokenEnvio ? url_abs('alertas/resposta.php?t=' . $tokenEnvio . '&r=seguro') : '#';
    $ajuda = $tokenEnvio ? url_abs('alertas/resposta.php?t=' . $tokenEnvio . '&r=ajuda') : '#';
    $sair = $tokenEnvio ? url_abs('alertas/sair.php?e=' . $tokenEnvio) : '#';
    $h = '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#EEF2F7;font-family:Arial,Helvetica,sans-serif;color:#222">';
    $h .= '<div style="max-width:560px;margin:0 auto;background:#fff"><div style="background:#0B2A4A;color:#fff;padding:14px 18px;font-size:14px"><strong>' . e(cfg('nome')) . '</strong> · ' . e(cfg('orgao')) . '</div>';
    $h .= '<div style="background:' . $bg . ';color:' . $fg . ';padding:10px 18px;font-weight:bold;letter-spacing:.04em">' . e(mb_strtoupper(NIVEIS[$alerta['nivel']] ?? '')) . ' · ' . e(lista_bairros_txt($nomesBairros)) . '</div>';
    $h .= '<div style="padding:18px"><h1 style="font-size:20px;margin:0 0 12px;color:#0B2A4A">' . e($alerta['assunto']) . '</h1><div style="font-size:15px;line-height:1.55">' . $corpo . '</div>';
    if ($ponto) $h .= '<div style="margin:14px 0;padding:10px 12px;background:#EAF3EC;border-left:4px solid #1B6E3C;font-size:14px"><strong>Ponto de apoio de referência:</strong><br>' . e($ponto['nome']) . '<br>' . e($ponto['endereco'] ?? '') . '</div>';
    $h .= '<div style="margin-top:18px">' . $btn($mapa, 'Ver no mapa', '#1D4E89', '#fff') . $btn($seguro, 'Estou seguro', '#1B6E3C', '#fff') . $btn($ajuda, 'Preciso de ajuda', '#B3261E', '#fff') . '</div>';
    $h .= '<p style="font-size:12px;color:#444;border-top:1px solid #ddd;padding-top:10px;margin-top:16px"><strong>' . e(cfg('aviso_email')) . '</strong><br>Alerta oficial por SMS: cadastre seu CEP no ' . e(cfg('telefones.sms_idap')) . ' (IDAP).</p>';
    $h .= '<p style="font-size:11px;color:#666">Você recebe este e-mail porque se cadastrou nos alertas da Defesa Civil de Casimiro de Abreu. <a href="' . e($sair) . '">Cancelar o cadastro</a>.' . ($previa ? ' (Pré-visualização.)' : '') . '<br>Mensagem de DEMONSTRAÇÃO: nenhum e-mail real foi enviado.</p></div></div></body></html>';
    return $h;
}

function render_email_confirmacao(array $insc, array $nomesBairros): string
{
    $link = url_abs('alertas/confirmar.php?t=' . $insc['token']);
    return '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#EEF2F7;font-family:Arial,Helvetica,sans-serif;color:#222"><div style="max-width:560px;margin:0 auto;background:#fff"><div style="background:#0B2A4A;color:#fff;padding:14px 18px"><strong>' . e(cfg('nome')) . '</strong> · ' . e(cfg('orgao')) . '</div>'
        . '<div style="padding:18px"><h1 style="font-size:20px;color:#0B2A4A;margin:0 0 12px">Confirme o seu cadastro</h1><p>Recebemos o pedido para enviar alertas da Defesa Civil para <strong>' . e($insc['email']) . '</strong>, para: <strong>' . e(lista_bairros_txt($nomesBairros)) . '</strong>.</p>'
        . '<p><a href="' . e($link) . '" style="display:block;background:#F28C28;color:#0B2A4A;text-decoration:none;font-weight:bold;padding:14px;border-radius:8px;text-align:center">Confirmar cadastro</a></p>'
        . '<p style="font-size:12px;color:#444">Se não foi você, ignore esta mensagem. ' . e(cfg('aviso_email')) . '<br>Mensagem de DEMONSTRAÇÃO: nenhum e-mail real foi enviado.</p></div></div></body></html>';
}

function alerta_bairros_nomes(int $alertaId): array
{
    return array_column(q_all('SELECT b.nome FROM alerta_bairros ab JOIN bairros b ON b.id=ab.bairro_id WHERE ab.alerta_id=? ORDER BY b.nome', [$alertaId]), 'nome');
}

/** Destinatários confirmados para o alcance. */
function destinatarios(string $alcance, array $bairroIds): array
{
    if ($alcance === 'cidade') return q_all('SELECT id,email FROM inscritos WHERE confirmado=1');
    if (!$bairroIds) return [];
    $in = implode(',', array_map('intval', $bairroIds));
    return q_all("SELECT DISTINCT i.id,i.email FROM inscritos i JOIN inscrito_bairros ib ON ib.inscrito_id=i.id WHERE i.confirmado=1 AND ib.bairro_id IN ($in)");
}

/**
 * Cria o alerta e coloca os envios na FILA (simulada). O progresso (entregues/abertos/erros)
 * é feito aos poucos por alerta_processar_fila().
 */
function alerta_criar(array $d, array $u, ?int $simId = null): array
{
    $alcance = $d['alcance'] === 'cidade' ? 'cidade' : 'bairros';
    $ids = $alcance === 'cidade' ? [] : array_values(array_unique(array_map('intval', $d['bairros'] ?? [])));
    if ($alcance === 'bairros' && !$ids) throw new InvalidArgumentException('Escolha ao menos um bairro.');
    if (!isset(NIVEIS[$d['nivel'] ?? ''])) throw new InvalidArgumentException('Escolha o nível do alerta.');
    $assunto = trim((string) ($d['assunto'] ?? '')); $corpo = trim((string) ($d['corpo'] ?? ''));
    if ($assunto === '' || $corpo === '') throw new InvalidArgumentException('Escreva o assunto e a mensagem.');
    $dest = destinatarios($alcance, $ids);
    $nomes = array_map('bairro_nome', $ids);
    $ponto = !empty($d['ponto_apoio_id']) ? q_row('SELECT id FROM pontos_apoio WHERE id=?', [(int) $d['ponto_apoio_id']]) : null;
    $idap = texto_idap($d['nivel'], $nomes, (string) ($d['tipo'] ?? ''), $corpo);
    $id = q_ins('INSERT INTO alertas (titulo,nivel,alcance,assunto,corpo,ponto_apoio_id,texto_idap,status,usuario_id,total,retifica_id,simulacao_id,criado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [mb_substr($assunto, 0, 160), $d['nivel'], $alcance, mb_substr($assunto, 0, 160), $corpo, $ponto['id'] ?? null, $idap, 'enviado', $u['id'], count($dest), $d['retifica_id'] ?? null, $simId, agora()]);
    foreach ($ids as $b) q('INSERT INTO alerta_bairros (alerta_id,bairro_id) VALUES (?,?)', [$id, $b]);
    foreach (array_chunk($dest, 200) as $ch) {
        $vals = []; $p = [];
        foreach ($ch as $r) { $vals[] = '(?,?,?,?,?,?)'; array_push($p, $id, $r['id'], $r['email'], token(8), 'fila', agora()); }
        q('INSERT INTO alerta_envios (alerta_id,inscrito_id,email,token,status,criado_em) VALUES ' . implode(',', $vals), $p);
    }
    q('UPDATE sugestoes SET status="aceita" WHERE tipo="alerta" AND status="aberta" AND id=?', [(int) ($d['sugestao_id'] ?? 0)]);
    return q_row('SELECT * FROM alertas WHERE id=?', [$id]);
}

/** Processa um lote da fila: entrega (com alguns erros) e abre (simulado). */
function alerta_processar_fila(int $alertaId, int $lote = 60): array
{
    $fila = q_all('SELECT id FROM alerta_envios WHERE alerta_id=? AND status="fila" ORDER BY id LIMIT ' . (int) $lote, [$alertaId]);
    foreach ($fila as $f) q('UPDATE alerta_envios SET status=? WHERE id=?', [($f['id'] % 41 === 0) ? 'erro' : 'entregue', $f['id']]);
    $ent = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status="entregue"', [$alertaId]);
    $ab = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND aberto=1', [$alertaId]);
    $meta = (int) round($ent * 0.46);
    if ($ab < $meta) {
        $n = min($meta - $ab, max(4, (int) ceil($ent * 0.12)));
        q('UPDATE alerta_envios SET aberto=1 WHERE alerta_id=? AND status="entregue" AND aberto=0 ORDER BY RAND() LIMIT ' . $n, [$alertaId]);
        $ab += $n;
    }
    $er = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status="erro"', [$alertaId]);
    $fl = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status="fila"', [$alertaId]);
    q('UPDATE alertas SET entregues=?, abertos=?, erros=? WHERE id=?', [$ent, $ab, $er, $alertaId]);
    return ['entregues' => $ent, 'abertos' => $ab, 'erros' => $er, 'fila' => $fl];
}

// ---------- E-mails transacionais (senha, confirmações, avisos) ----------

/**
 * Coloca um e-mail na fila de saída (tabela emails_saida). Enquanto o envio real não está ligado
 * (Etapa 5: Brevo), a mensagem fica marcada como "simulado" e aparece na caixa de demonstração.
 */
function email_enviar(string $para, string $assunto, string $html, string $tipo): int
{
    $real = (bool) cfg('brevo.ativo', false);
    return q_ins('INSERT INTO emails_saida (para,assunto,html,tipo,status,criado_em) VALUES (?,?,?,?,?,?)',
        [strtolower($para), mb_substr($assunto, 0, 200), $html, $tipo, $real ? 'pendente' : 'simulado', agora()]);
}

function email_botao(string $href, string $rotulo): string
{
    return '<p><a href="' . e($href) . '" style="display:block;background:#F28C28;color:#0B2A4A;text-decoration:none;font-weight:bold;padding:14px;border-radius:8px;text-align:center">' . e($rotulo) . '</a></p>';
}

/** Modelo simples com cabeçalho institucional. $corpo já é HTML escapado. */
function email_simples(string $titulo, string $corpo): string
{
    return '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="margin:0;background:#EEF2F7;font-family:Arial,Helvetica,sans-serif;color:#222"><div style="max-width:560px;margin:0 auto;background:#fff"><div style="background:#0B2A4A;color:#fff;padding:14px 18px"><strong>' . e(cfg('nome')) . '</strong> · ' . e(cfg('orgao')) . '</div>'
        . '<div style="padding:18px"><h1 style="font-size:20px;color:#0B2A4A;margin:0 0 12px">' . e($titulo) . '</h1>' . $corpo
        . '<p style="font-size:12px;color:#666;border-top:1px solid #ddd;padding-top:10px;margin-top:16px">' . e(cfg('aviso_email')) . '</p></div></div></body></html>';
}
