<?php
declare(strict_types=1);

/**
 * Envio real (Etapa 5): motor de e-mail (simulado ou Brevo), filas processadas pelo cron,
 * webhooks do Brevo, Telegram e avisos ao plantão.
 *
 * Nada aqui é chamado no meio de uma tela do morador sem limite de tempo: o envio pesado
 * fica no cron (tools/cron.php, a cada minuto) e, para alertas, também a cada consulta de
 * progresso do painel.
 */

/** 'simulado' (nada sai; aparece na caixa de demonstração) ou 'brevo'. */
function email_motor(): string
{
    $m = (string) cfg('email.motor', '');
    if ($m === '') $m = cfg('brevo.ativo') ? 'brevo' : 'simulado';
    return $m === 'brevo' ? 'brevo' : 'simulado';
}

/** Os e-mails só aparecem na caixa de demonstração? As telas usam isto para não chamar de "simulado" um envio real (e vice-versa). */
function email_simulado(): bool { return email_motor() === 'simulado'; }

function email_remetente(): array
{
    return ['name' => (string) cfg('email.remetente_nome', cfg('orgao')), 'email' => (string) cfg('email.remetente', cfg('brevo.remetente', ''))];
}

// ---------- HTTP ----------

/**
 * Faz várias requisições JSON em paralelo (curl_multi). Cada item: [método, url, cabeçalhos[], corpo|null].
 * Devolve, na mesma ordem das chaves: ['status' => int (0 = falha de rede), 'json' => ?array, 'erro' => ?string].
 */
function http_json_varios(array $reqs, int $concorrencia = 8, int $timeout = 15): array
{
    $out = [];
    if (!function_exists('curl_multi_init')) {
        foreach ($reqs as $k => $r) $out[$k] = http_json($r[0], $r[1], $r[2], $r[3], $timeout);
        return $out;
    }
    $mh = curl_multi_init();
    $fila = $reqs; $ativos = [];
    $abrir = function ($k, $r) use ($mh, &$ativos, $timeout) {
        $ch = curl_init($r[1]);
        $h = array_merge(['Accept: application/json'], $r[2]);
        if ($r[3] !== null) $h[] = 'Content-Type: application/json';
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $r[0], CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP]);
        if ($r[3] !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($r[3], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        curl_multi_add_handle($mh, $ch);
        $ativos[(int) $ch] = [$k, $ch];
    };
    while ($fila && count($ativos) < $concorrencia) { $k = array_key_first($fila); $abrir($k, $fila[$k]); unset($fila[$k]); }
    do {
        curl_multi_exec($mh, $rodando);
        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle']; [$k] = $ativos[(int) $ch];
            $st = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $corpo = (string) curl_multi_getcontent($ch);
            $out[$k] = ['status' => $info['result'] === CURLE_OK ? $st : 0, 'json' => json_decode($corpo, true), 'erro' => $info['result'] === CURLE_OK ? null : curl_error($ch)];
            curl_multi_remove_handle($mh, $ch); curl_close($ch); unset($ativos[(int) $ch]);
            if ($fila) { $k2 = array_key_first($fila); $abrir($k2, $fila[$k2]); unset($fila[$k2]); $rodando = 1; }
        }
        if ($rodando) curl_multi_select($mh, 1.0);
    } while ($rodando || $ativos);
    curl_multi_close($mh);
    $ord = [];
    foreach ($reqs as $k => $_) $ord[$k] = $out[$k] ?? ['status' => 0, 'json' => null, 'erro' => 'sem resposta'];
    return $ord;
}

function http_json(string $metodo, string $url, array $cab, ?array $corpo, int $timeout = 15): array
{
    if (function_exists('curl_init')) return http_json_varios([[$metodo, $url, $cab, $corpo]], 1, $timeout)[0];
    $h = array_merge(['Accept: application/json'], $cab);
    if ($corpo !== null) $h[] = 'Content-Type: application/json';
    $ctx = stream_context_create(['http' => ['method' => $metodo, 'header' => implode("\r\n", $h), 'content' => $corpo !== null ? json_encode($corpo, JSON_UNESCAPED_UNICODE) : '', 'timeout' => $timeout, 'ignore_errors' => true]]);
    $r = @file_get_contents($url, false, $ctx);
    $st = 0;
    foreach ($http_response_header as $l) if (preg_match('#^HTTP/\S+\s+(\d{3})#', $l, $m)) $st = (int) $m[1];
    return ['status' => $r === false ? 0 : $st, 'json' => $r === false ? null : json_decode($r, true), 'erro' => $r === false ? 'falha de rede' : null];
}

// ---------- Brevo ----------

function brevo_url(string $caminho): string { return rtrim((string) cfg('brevo.url', 'https://api.brevo.com/v3'), '/') . $caminho; }

/** Monta a requisição de um e-mail. $extra: cabeçalhos do e-mail (ex.: List-Unsubscribe) e tags. */
function brevo_req(string $para, string $assunto, string $html, array $cabecalhos = [], array $tags = []): array
{
    $corpo = ['sender' => email_remetente(), 'to' => [['email' => $para]], 'subject' => $assunto, 'htmlContent' => $html];
    if ($rt = (string) cfg('email.responder_para', '')) $corpo['replyTo'] = ['email' => $rt];
    if ($cabecalhos) $corpo['headers'] = $cabecalhos;
    if ($tags) $corpo['tags'] = array_values($tags);
    return ['POST', brevo_url('/smtp/email'), ['api-key: ' . (string) cfg('brevo.api_key', '')], $corpo];
}

/**
 * Interpreta a resposta do Brevo: ok, id da mensagem, erro e se vale tentar de novo.
 * 400 = recusa definitiva (endereço inválido, por exemplo); 401/403 = configuração (tenta de novo depois);
 * 429 e 5xx = temporário.
 */
function brevo_resultado(array $r): array
{
    $st = $r['status'];
    if ($st >= 200 && $st < 300) return ['ok' => true, 'id' => (string) ($r['json']['messageId'] ?? ''), 'erro' => null, 'temporario' => false];
    $msg = trim(($r['json']['code'] ?? '') . ' ' . ($r['json']['message'] ?? '')) ?: ($r['erro'] ?? 'HTTP ' . $st);
    return ['ok' => false, 'id' => null, 'erro' => mb_substr("HTTP $st: $msg", 0, 250), 'temporario' => $st === 0 || $st === 401 || $st === 403 || $st === 429 || $st >= 500];
}

function email_pronto_para_enviar(): ?string
{
    if (email_motor() !== 'brevo') return null;
    if ((string) cfg('brevo.api_key', '') === '') return 'Falta a chave da API do Brevo (brevo.api_key).';
    if (!filter_var(email_remetente()['email'], FILTER_VALIDATE_EMAIL)) return 'Falta o remetente (email.remetente).';
    if ((string) cfg('base_url', '') === '') return 'Falta o endereço do site (base_url): sem ele os links dos e-mails enviados pelo cron ficam errados.';
    return null;
}

/** Espera até a próxima tentativa: 1, 2, 4, 8… minutos (máx. 2 h). */
function espera_tentativa(int $tentativas): string { return date('Y-m-d H:i:s', time() + 60 * min(120, 2 ** max(0, $tentativas - 1))); }

// ---------- Fila de e-mails transacionais ----------

/** Envia os e-mails pendentes (confirmações, senhas, avisos ao morador e ao plantão). */
function fila_emails_processar(int $max = 100): string
{
    if (email_motor() !== 'brevo') return 'motor simulado';
    if ($falta = email_pronto_para_enviar()) return $falta;
    $agora = agora();
    // Lote que ficou "enviando" (processo interrompido) volta para a fila depois de 15 min.
    q("UPDATE emails_saida SET status='pendente' WHERE status='enviando' AND proxima_em < ?", [date('Y-m-d H:i:s', time() - 900)]);
    $lote = token(8);
    q("UPDATE emails_saida SET status='enviando', lote=?, proxima_em=? WHERE status='pendente' AND (proxima_em IS NULL OR proxima_em <= ?) ORDER BY id LIMIT " . max(1, $max), [$lote, $agora, $agora]);
    $rows = q_all('SELECT * FROM emails_saida WHERE lote=? AND status="enviando"', [$lote]);
    if (!$rows) return '0 enviados';
    $reqs = [];
    foreach ($rows as $r) $reqs[$r['id']] = brevo_req($r['para'], $r['assunto'], $r['html'], [], [$r['tipo']]);
    $ok = 0; $err = 0;
    $maxT = (int) cfg('email.tentativas', 6);
    foreach (http_json_varios($reqs, (int) cfg('email.concorrencia', 6)) as $id => $resp) {
        $res = brevo_resultado($resp);
        $r = $rows[array_search($id, array_column($rows, 'id'))];
        if ($res['ok']) { q("UPDATE emails_saida SET status='enviado', provedor_id=?, enviado_em=?, erro=NULL WHERE id=?", [$res['id'] ?: null, agora(), $id]); $ok++; continue; }
        $t = (int) $r['tentativas'] + 1; $err++;
        $fim = !$res['temporario'] || $t >= $maxT;
        q('UPDATE emails_saida SET status=?, tentativas=?, erro=?, proxima_em=? WHERE id=?', [$fim ? 'erro' : 'pendente', $t, $res['erro'], $fim ? null : espera_tentativa($t), $id]);
    }
    return "$ok enviados, $err com erro";
}

// ---------- Fila dos alertas ----------

/** Contadores do alerta, a partir dos envios. "Entregues" conta o que o provedor aceitou ou confirmou. */
function alerta_contadores(int $alertaId): array
{
    $c = ['entregues' => 0, 'abertos' => 0, 'erros' => 0, 'fila' => 0];
    foreach (q_all('SELECT status, SUM(aberto) ab, COUNT(*) n FROM alerta_envios WHERE alerta_id=? GROUP BY status', [$alertaId]) as $r) {
        if (in_array($r['status'], ['enviado', 'entregue'], true)) $c['entregues'] += (int) $r['n'];
        elseif ($r['status'] === 'erro') $c['erros'] += (int) $r['n'];
        else $c['fila'] += (int) $r['n'];
        $c['abertos'] += (int) $r['ab'];
    }
    q('UPDATE alertas SET entregues=?, abertos=?, erros=? WHERE id=?', [$c['entregues'], $c['abertos'], $c['erros'], $alertaId]);
    return $c;
}

/** Envia um lote do alerta pelo Brevo: um e-mail por pessoa (links próprios e descadastro em um clique). */
function alerta_enviar_lote(int $alertaId, int $n): int
{
    if (email_pronto_para_enviar()) return 0;
    $al = q_row('SELECT * FROM alertas WHERE id=?', [$alertaId]);
    if (!$al || $al['status'] === 'cancelado') { q("UPDATE alerta_envios SET status='erro', erro='alerta cancelado' WHERE alerta_id=? AND status='fila'", [$alertaId]); return 0; }
    $agora = agora();
    q("UPDATE alerta_envios SET status='fila' WHERE alerta_id=? AND status='enviando' AND proxima_em < ?", [$alertaId, date('Y-m-d H:i:s', time() - 900)]);
    $lote = token(8);
    q("UPDATE alerta_envios SET status='enviando', lote=?, proxima_em=? WHERE alerta_id=? AND status='fila' AND (enviado_em IS NULL) AND (tentativas=0 OR proxima_em <= ?) ORDER BY id LIMIT " . max(1, $n), [$lote, $agora, $alertaId, $agora]);
    $rows = q_all('SELECT * FROM alerta_envios WHERE lote=? AND status="enviando"', [$lote]);
    if (!$rows) return 0;
    $nomes = alerta_bairros_nomes($alertaId);
    $ponto = $al['ponto_apoio_id'] ? q_row('SELECT * FROM pontos_apoio WHERE id=?', [$al['ponto_apoio_id']]) : null;
    $reqs = [];
    foreach ($rows as $r) {
        $sair = url_abs('alertas/sair.php?e=' . $r['token']);
        $cab = ['List-Unsubscribe' => '<' . $sair . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'];
        $reqs[$r['id']] = brevo_req($r['email'], $al['assunto'], render_email_alerta($al, $nomes, $ponto, $r['token']), $cab, ['alerta', 'nivel-' . $al['nivel']]);
    }
    $maxT = (int) cfg('email.tentativas', 6); $ok = 0;
    $porId = array_column($rows, null, 'id');
    foreach (http_json_varios($reqs, (int) cfg('email.concorrencia', 6)) as $id => $resp) {
        $res = brevo_resultado($resp);
        if ($res['ok']) { q("UPDATE alerta_envios SET status='enviado', provedor_id=?, enviado_em=?, erro=NULL WHERE id=?", [$res['id'] ?: null, agora(), $id]); $ok++; continue; }
        $t = (int) $porId[$id]['tentativas'] + 1;
        $fim = !$res['temporario'] || $t >= $maxT;
        q('UPDATE alerta_envios SET status=?, tentativas=?, erro=?, proxima_em=? WHERE id=?', [$fim ? 'erro' : 'fila', $t, $res['erro'], $fim ? null : espera_tentativa($t), $id]);
    }
    return $ok;
}

/** Processa a fila de um alerta. No motor simulado, "entrega" na hora (e simula aberturas só na demonstração). */
function alerta_processar_fila(int $alertaId, int $lote = 60): array
{
    if (email_motor() === 'brevo') { alerta_enviar_lote($alertaId, $lote); return alerta_contadores($alertaId); }
    $fila = q_all('SELECT id FROM alerta_envios WHERE alerta_id=? AND status="fila" ORDER BY id LIMIT ' . (int) $lote, [$alertaId]);
    $simErro = demo_ativo();
    foreach ($fila as $f) q('UPDATE alerta_envios SET status=?, enviado_em=? WHERE id=?', [($simErro && $f['id'] % 41 === 0) ? 'erro' : 'entregue', agora(), $f['id']]);
    if (demo_ativo()) {
        $ent = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status="entregue"', [$alertaId]);
        $ab = (int) q_val('SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND aberto=1', [$alertaId]);
        $meta = (int) round($ent * 0.46);
        if ($ab < $meta) q('UPDATE alerta_envios SET aberto=1 WHERE alerta_id=? AND status="entregue" AND aberto=0 ORDER BY RAND() LIMIT ' . min($meta - $ab, max(4, (int) ceil($ent * 0.12))), [$alertaId]);
    }
    return alerta_contadores($alertaId);
}

/** Rotina: todos os alertas com envio pendente. */
function fila_alertas_processar(): string
{
    $max = (int) cfg('email.lote_alertas', 600); $tot = 0; $n = 0;
    foreach (q_all("SELECT DISTINCT alerta_id FROM alerta_envios WHERE status IN ('fila','enviando') ORDER BY alerta_id") as $r) {
        if ($tot >= $max) break;
        $antes = (int) q_val("SELECT COUNT(*) FROM alerta_envios WHERE alerta_id=? AND status IN ('fila','enviando')", [$r['alerta_id']]);
        $c = alerta_processar_fila((int) $r['alerta_id'], $max - $tot);
        $tot += max(0, $antes - $c['fila']); $n++;
    }
    return "$n alerta(s), $tot e-mail(s) processado(s)";
}

// ---------- Webhook do Brevo ----------

/**
 * Trata um evento do webhook transacional do Brevo. Atualiza o envio pelo message-id e,
 * em descadastro, reclamação de spam ou endereço inválido, tira a pessoa da lista.
 */
function brevo_evento(array $ev): string
{
    $tipo = strtolower((string) ($ev['event'] ?? ''));
    $mid = (string) ($ev['message-id'] ?? $ev['message_id'] ?? '');
    $email = strtolower(trim((string) ($ev['email'] ?? '')));
    $res = 'ignorado';
    $env = $mid !== '' ? q_row('SELECT * FROM alerta_envios WHERE provedor_id=?', [$mid]) : null;
    $tx = (!$env && $mid !== '') ? q_row('SELECT id FROM emails_saida WHERE provedor_id=?', [$mid]) : null;
    $tira = false;
    switch ($tipo) {
        case 'delivered':
            if ($env && $env['status'] !== 'erro') { q("UPDATE alerta_envios SET status='entregue' WHERE id=?", [$env['id']]); $res = 'entregue'; }
            if ($tx) { q("UPDATE emails_saida SET status='entregue', evento='delivered', evento_em=? WHERE id=?", [agora(), $tx['id']]); $res = 'entregue'; }
            break;
        case 'opened': case 'unique_opened': case 'click':
            if ($env) { q('UPDATE alerta_envios SET aberto=1 WHERE id=?', [$env['id']]); $res = 'aberto'; }
            break;
        case 'hard_bounce': case 'invalid_email': case 'blocked': case 'error':
            if ($env) q("UPDATE alerta_envios SET status='erro', erro=? WHERE id=?", [mb_substr($tipo . ' ' . (string) ($ev['reason'] ?? ''), 0, 250), $env['id']]);
            if ($tx) q("UPDATE emails_saida SET status='erro', evento=?, evento_em=?, erro=? WHERE id=?", [$tipo, agora(), mb_substr((string) ($ev['reason'] ?? $tipo), 0, 250), $tx['id']]);
            $tira = $tipo !== 'error'; $res = 'erro';
            break;
        case 'spam': case 'unsubscribed':
            $tira = true; $res = 'descadastro';
            break;
        case 'soft_bounce': case 'deferred':
            $res = 'adiado';
            break;
    }
    if ($tira) {
        $alvo = $env ? q_row('SELECT * FROM inscritos WHERE id=?', [$env['inscrito_id']]) : ($email !== '' ? q_row('SELECT * FROM inscritos WHERE email=?', [$email]) : null);
        if ($alvo) { inscrito_descadastrar($alvo); $res .= ' (inscrito removido)'; }
    }
    if ($env) alerta_contadores((int) $env['alerta_id']);
    q('INSERT INTO webhook_eventos (provedor,evento,provedor_id,email_hash,resultado,criado_em) VALUES (?,?,?,?,?,?)',
        ['brevo', mb_substr($tipo, 0, 30), $mid !== '' ? mb_substr($mid, 0, 120) : null, $email !== '' ? email_hash($email) : null, $res, agora()]);
    return $res;
}

// ---------- Telegram ----------

function telegram_ativo(): bool { return (bool) cfg('telegram.ativo', false) && cfg('telegram.bot_token') && cfg('telegram.chat_id'); }

function telegram_enviar(string $texto): array
{
    $url = rtrim((string) cfg('telegram.url', 'https://api.telegram.org'), '/') . '/bot' . cfg('telegram.bot_token') . '/sendMessage';
    $r = http_json('POST', $url, [], ['chat_id' => (string) cfg('telegram.chat_id'), 'text' => $texto, 'disable_web_page_preview' => true], 8);
    if ($r['status'] === 200 && !empty($r['json']['ok'])) return ['ok' => true, 'erro' => null, 'temporario' => false];
    return ['ok' => false, 'erro' => mb_substr('HTTP ' . $r['status'] . ' ' . ($r['json']['description'] ?? $r['erro'] ?? ''), 0, 250), 'temporario' => $r['status'] === 0 || $r['status'] === 429 || $r['status'] >= 500];
}

// ---------- Aviso ao plantão ----------

/** Texto curto, sem dados pessoais do morador: protocolo, tipo, bairro, área e link do painel. */
function plantao_texto(array $a, string $motivo): string
{
    $cat = categoria((int) $a['categoria_id']);
    $area = $a['area_risco_id'] ? q_val('SELECT nome FROM areas_risco WHERE id=?', [$a['area_risco_id']]) : null;
    $cab = $motivo === 'escalonado' ? 'CASO ALTO SEM RESPOSTA há mais de ' . (int) cfg('escalonamento_min', 10) . ' min' : 'NOVO CASO DE PRIORIDADE ALTA';
    return $cab . "\n" . $a['protocolo'] . ' · ' . ($cat['nome'] ?? '') . "\nBairro: " . bairro_nome((int) $a['bairro_id']) . ($area ? "\nÁrea de risco: $area" : '')
        . "\n" . url_abs('painel/caso.php?id=' . $a['id']);
}

/** Coloca o aviso ao plantão na fila (uma vez por caso e motivo) e tenta mandar logo depois da resposta. */
function plantao_notificar(array $a, string $motivo): int
{
    if (!empty($a['simulacao_id']) || !empty($a['trote'])) return 0;
    $texto = plantao_texto($a, $motivo);
    $canais = [];
    if (telegram_ativo()) $canais[] = 'telegram';
    if (array_filter((array) cfg('plantao.emails', []))) $canais[] = 'email';
    $n = 0;
    foreach ($canais as $c) $n += q('INSERT IGNORE INTO plantao_avisos (aviso_id,motivo,canal,texto,status,criado_em) VALUES (?,?,?,?,?,?)', [$a['id'], $motivo, $c, $texto, 'fila', agora()])->rowCount();
    if ($canais && empty($GLOBALS['_plantao_agendado'])) {
        $GLOBALS['_plantao_agendado'] = true;
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) @litespeed_finish_request();
            try { plantao_processar(5); } catch (Throwable $e) { error_log('[casimiro-alerta] plantao: ' . $e->getMessage()); }
        });
    }
    return $n;
}

function plantao_processar(int $max = 20): string
{
    $ok = 0; $err = 0;
    foreach (q_all("SELECT * FROM plantao_avisos WHERE status='fila' AND tentativas < 6 ORDER BY id LIMIT " . max(1, $max)) as $p) {
        if (q("UPDATE plantao_avisos SET status='enviando' WHERE id=? AND status='fila'", [$p['id']])->rowCount() !== 1) continue;
        if ($p['canal'] === 'telegram') $r = telegram_ativo() ? telegram_enviar($p['texto']) : ['ok' => false, 'erro' => 'Telegram desligado', 'temporario' => false];
        else {
            foreach (array_filter((array) cfg('plantao.emails', []), fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)) as $dest)
                email_enviar($dest, strtok($p['texto'], "\n") . ' · ' . explode("\n", $p['texto'])[1], email_simples('Aviso ao plantão', nl2br(e($p['texto']))), 'plantao');
            $r = ['ok' => true];
        }
        if ($r['ok']) { q("UPDATE plantao_avisos SET status='enviado', enviado_em=?, erro=NULL WHERE id=?", [agora(), $p['id']]); $ok++; }
        else { $t = (int) $p['tentativas'] + 1; $err++; q('UPDATE plantao_avisos SET status=?, tentativas=?, erro=? WHERE id=?', [$r['temporario'] && $t < 6 ? 'fila' : 'erro', $t, $r['erro'], $p['id']]); }
    }
    return "$ok enviados, $err com erro";
}

/** Rotina: caso de prioridade alta ainda "novo" depois do prazo vira aviso de escalonamento ao plantão. */
function rotina_escalonamento(): string
{
    $lim = date('Y-m-d H:i:s', time() - 60 * max(1, (int) cfg('escalonamento_min', 10)));
    $n = 0;
    foreach (q_all("SELECT * FROM avisos WHERE prioridade='alta' AND status='novo' AND criado_em < ? AND criado_em > ? AND simulacao_id IS NULL AND trote=0", [$lim, date('Y-m-d H:i:s', time() - 86400)]) as $a) {
        if (q_val("SELECT id FROM plantao_avisos WHERE aviso_id=? AND motivo='escalonado'", [$a['id']])) continue;
        if (plantao_notificar($a, 'escalonado')) $n++;
    }
    return "$n caso(s) escalonado(s)";
}

// ---------- Aviso ao morador ----------

/** E-mail ao morador quando o caso dele muda (só se deixou e-mail e não pediu para parar). */
function aviso_notificar_morador(array $a, string $titulo, string $texto): void
{
    if (!empty($a['simulacao_id']) || !empty($a['trote']) || empty($a['notificar_email']) || !empty($a['contato_apagado_em'])) return;
    $email = decifrar((string) ($a['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
    $link = url_abs('protocolo/?t=' . $a['token']);
    $corpo = '<p>' . e($titulo) . '</p><p style="font-size:16px"><strong>' . nl2br(e($texto)) . '</strong></p>' . email_botao($link, 'Acompanhar o meu aviso')
        . '<p style="font-size:12px;color:#555">Protocolo ' . e($a['protocolo']) . '. Para não receber mais e-mails sobre este aviso, abra o link acima e toque em "Parar de receber e-mails".</p>';
    email_enviar($email, 'Seu aviso ' . $a['protocolo'] . ': ' . mb_substr($titulo, 0, 80), email_simples('Atualização do seu aviso', $corpo), 'morador');
}
