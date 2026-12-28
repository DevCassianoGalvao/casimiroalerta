<?php
/**
 * Testes automáticos: regras, permissões e segurança.
 *
 *   php tests/run.php             roda tudo (sobe um servidor PHP na porta 8790)
 *   php tests/run.php laudo       só os testes cujo nome contém "laudo"
 *
 * Usa um banco só de teste (tests/config.teste.php; padrão ca_teste) e recria
 * os dados de demonstração no começo. NUNCA aponte para o banco de produção.
 * Sai com código 1 se algum teste falhar.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('CASIMIRO_CONFIG=' . __DIR__ . '/config.teste.php');
require __DIR__ . '/../app/bootstrap.php';
if (em_producao() || !str_contains((string) cfg('db.nome'), 'teste')) { fwrite(STDERR, "Recusado: os testes só rodam num banco com 'teste' no nome.\n"); exit(1); }

// ---------------------------------------------------------------------------
// Mini framework
// ---------------------------------------------------------------------------
$TESTES = []; $FALHAS = []; $OK = 0;
function teste(string $nome, callable $f): void { $GLOBALS['TESTES'][$nome] = $f; }
function afirmar(bool $cond, string $msg = ''): void { if (!$cond) throw new RuntimeException($msg ?: 'afirmação falhou'); }
function igual($esperado, $obtido, string $msg = ''): void
{
    if ($esperado !== $obtido) throw new RuntimeException(($msg ? "$msg: " : '') . 'esperado ' . var_export($esperado, true) . ', veio ' . var_export($obtido, true));
}
function lanca(callable $f, string $trecho = ''): void
{
    try { $f(); } catch (Throwable $e) { if ($trecho === '' || str_contains($e->getMessage(), $trecho)) return; throw new RuntimeException('exceção diferente: ' . $e->getMessage()); }
    throw new RuntimeException('deveria ter lançado exceção' . ($trecho ? " ($trecho)" : ''));
}

// ---------------------------------------------------------------------------
// Cliente HTTP com sessão (cookie) por usuário
// ---------------------------------------------------------------------------
const PORTA = 8790;
function http(string $metodo, string $caminho, array $o = []): array
{
    $ch = curl_init('http://127.0.0.1:' . ($o['porta'] ?? PORTA) . '/' . ltrim($caminho, '/'));
    $cab = $o['cabecalhos'] ?? [];
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20]);
    if (isset($o['jar'])) { curl_setopt($ch, CURLOPT_COOKIEJAR, $o['jar']); curl_setopt($ch, CURLOPT_COOKIEFILE, $o['jar']); }
    if (isset($o['json'])) { $cab[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($o['json'])); }
    elseif (isset($o['form'])) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($o['form']) ? http_build_query($o['form']) : $o['form']);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $cab);
    $r = curl_exec($ch);
    if ($r === false) throw new RuntimeException('HTTP: ' . curl_error($ch));
    $tamCab = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $hdr = []; foreach (explode("\r\n", substr($r, 0, $tamCab)) as $l) if (str_contains($l, ':')) { [$k, $v] = explode(':', $l, 2); $hdr[strtolower(trim($k))] = trim($v); }
    $corpo = substr($r, $tamCab);
    return ['status' => $status, 'cab' => $hdr, 'corpo' => $corpo, 'json' => json_decode($corpo, true)];
}

/** Sessão de um usuário: entra pelo formulário e guarda o token CSRF. */
function sessao_de(?string $email): array
{
    static $cache = [];
    $k = $email ?? 'anonimo';
    if (isset($cache[$k])) return $cache[$k];
    $jar = tempnam(sys_get_temp_dir(), 'ca-jar-');
    $r = http('GET', 'painel/login.php', ['jar' => $jar]);
    preg_match('/name="_csrf" value="([^"]+)"/', $r['corpo'], $m);
    if ($email) {
        $r = http('POST', 'painel/login.php', ['jar' => $jar, 'form' => ['_csrf' => $m[1] ?? '', 'email' => $email, 'senha' => cfg('demo_senha', 'demo123')]]);
        afirmar($r['status'] === 302, "login de $email falhou (HTTP {$r['status']})");
    }
    $p = http('GET', $email ? 'painel/conta.php' : 'aviso/', ['jar' => $jar]);
    preg_match('/"csrf":"([^"]+)"/', $p['corpo'], $m2);
    return $cache[$k] = ['jar' => $jar, 'csrf' => $m2[1] ?? ''];
}
function api(?string $email, string $acao, ?array $corpo = null, string $extra = ''): array
{
    $s = sessao_de($email);
    return $corpo === null
        ? http('GET', "api/?a=$acao$extra", ['jar' => $s['jar']])
        : http('POST', "api/?a=$acao$extra", ['jar' => $s['jar'], 'json' => $corpo, 'cabecalhos' => ['X-CSRF: ' . $s['csrf']]]);
}

// ---------------------------------------------------------------------------
// Regras
// ---------------------------------------------------------------------------
teste('geo: ponto dentro e fora do polígono', function () {
    $q = json_encode(['type' => 'Polygon', 'coordinates' => [[[-42.0, -22.0], [-41.9, -22.0], [-41.9, -22.1], [-42.0, -22.1], [-42.0, -22.0]]]]);
    afirmar(geojson_contem($q, -22.05, -41.95), 'centro deveria estar dentro');
    afirmar(!geojson_contem($q, -22.2, -41.95), 'ponto fora');
});
teste('geo: GeoJSON em UTM é recusado', function () {
    lanca(fn() => geo_ler_geojson(json_encode(['type' => 'FeatureCollection', 'crs' => ['type' => 'name', 'properties' => ['name' => 'EPSG:31983']], 'features' => []])), 'projeção');
    lanca(fn() => geo_normalizar(['type' => 'Polygon', 'coordinates' => [[[780000, 7510000], [780100, 7510000], [780100, 7510100], [780000, 7510000]]]]), 'UTM');
});
teste('geo: área sobreposta escolhe o maior risco', function () {
    $areas = areas_risco(true);
    afirmar(count($areas) > 0, 'seed sem áreas');
    $a = $areas[0];
    $c = json_decode($a['geojson'], true)['coordinates'][0];
    $lat = array_sum(array_column($c, 1)) / count($c); $lng = array_sum(array_column($c, 0)) / count($c);
    foreach ($areas as $x) if ($x['nivel'] === 'medio') { $a = $x; break; }
    $c = json_decode($a['geojson'], true)['coordinates'][0];
    $lat = array_sum(array_column($c, 1)) / count($c); $lng = array_sum(array_column($c, 0)) / count($c);
    $id = q_ins('INSERT INTO areas_risco (nome,slug,tipo,nivel,geojson,descricao,ativo,ilustrativo,bairro_id) VALUES (?,?,?,?,?,?,1,1,?)', ['Teste sobreposta', 'teste-sobreposta-' . token(3), $a['tipo'], 'muito_alto', $a['geojson'], '', $a['bairro_id']]);
    areas_risco(true);
    try { igual('muito_alto', detectar_area($lat, $lng)['nivel'], 'área de maior risco'); }
    finally { q('DELETE FROM areas_risco WHERE id=?', [$id]); areas_risco(true); }
});
teste('cripto: cifra, decifra e não repete o texto cifrado', function () {
    $a = cifrar('Maria da Silva'); $b = cifrar('Maria da Silva');
    afirmar(str_starts_with($a, 'v1:') && $a !== $b, 'cifra com nonce');
    igual('Maria da Silva', decifrar($a));
    igual('texto antigo', decifrar('texto antigo'), 'valor sem prefixo passa direto');
    igual(null, cifrar(null));
});
teste('cripto: hash de e-mail é estável e ignora maiúsculas', function () {
    igual(email_hash('Ana@Exemplo.com '), email_hash('ana@exemplo.com'));
    afirmar(strlen(email_hash('x@y.z')) === 64);
});
teste('cripto: troca da chave_app recifra tudo e a chave velha deixa de abrir', function () {
    $k1 = cfg('chave_app'); $k2 = base64_encode(random_bytes(32));
    $id = (int) q_val('SELECT id FROM avisos ORDER BY id LIMIT 1');
    q('UPDATE avisos SET telefone=? WHERE id=?', [cifrar('22 99999-0000'), $id]);
    $cfg = function (string $nova, string $ant) {
        $f = tempnam(sys_get_temp_dir(), 'cfgtroca') . '.php';
        file_put_contents($f, "<?php \$c = require " . var_export(__DIR__ . '/config.teste.php', true) . "; \$c['chave_app'] = " . var_export($nova, true) . "; \$c['chave_app_anterior'] = " . var_export($ant, true) . "; return \$c;");
        return $f;
    };
    $rodar = function (string $cfgArq, string $args) {
        exec('CASIMIRO_CONFIG=' . escapeshellarg($cfgArq) . ' php ' . escapeshellarg(APP_ROOT . '/tools/trocar_chave.php') . " $args 2>&1", $o, $st);
        return [$st, implode("\n", $o)];
    };
    $troca = $cfg($k2, $k1); $so2 = $cfg($k2, ''); $volta = $cfg($k1, $k2);
    try {
        [$st, $o] = $rodar($troca, ''); igual(0, $st, $o); afirmar(str_contains($o, 'pendentes. Rode com --aplicar'), 'conferência acusa pendências');
        [$st, $o] = $rodar($troca, '--aplicar'); igual(0, $st, $o); afirmar(str_contains($o, '0 pendentes'), $o);
        $v = (string) q_val('SELECT telefone FROM avisos WHERE id=?', [$id]);
        igual(null, decifrar_com($v, base64_decode($k1)), 'chave velha não abre mais');
        exec('CASIMIRO_CONFIG=' . escapeshellarg($so2) . ' php -r ' . escapeshellarg('require "' . APP_ROOT . '/app/bootstrap.php"; echo decifrar_linha(q_row("SELECT telefone FROM avisos WHERE id=' . $id . '"), "avisos")["telefone"];'), $o2);
        igual('22 99999-0000', implode('', $o2), 'só a chave nova abre');
        $bad = $cfg(base64_encode(random_bytes(32)), base64_encode(random_bytes(32)));
        [$st, $o] = $rodar($bad, ''); igual(1, $st, 'chaves erradas acusam falha');
        @unlink($bad);
    } finally {
        $rodar($volta, '--aplicar');
        foreach ([$troca, $so2, $volta] as $f) @unlink($f);
    }
    igual('22 99999-0000', decifrar((string) q_val('SELECT telefone FROM avisos WHERE id=?', [$id])), 'voltou para a chave do teste');
});
teste('protocolo: código de consulta é curto e fixo para o mesmo token', function () {
    $c = protocolo_codigo('abc123'); igual($c, protocolo_codigo('abc123')); afirmar(strlen($c) >= 6 && $c !== protocolo_codigo('abc124'));
});
teste('links sem login têm validade no futuro', function () {
    afirmar(strtotime(link_expira('abrigo')) > time() + 86400 && strtotime(link_expira('secretaria')) > time() + 86400);
});
teste('limite de uso bloqueia depois do máximo', function () {
    $k = 'teste:' . token(4);
    for ($i = 0; $i < 3; $i++) afirmar(limite_uso($k, 3, 60), "tentativa $i");
    afirmar(!limite_uso($k, 3, 60), 'a quarta deveria ser bloqueada');
});
teste('configuração editável só aceita a lista fechada', function () {
    lanca(fn() => config_salvar('db', ['host' => 'x'], 1), 'não editável');
    lanca(fn() => config_salvar('chave_app', 'x', 1), 'não editável');
});
teste('moderação: relato oculto não aparece', function () {
    igual('Relato oculto pela moderação.', aviso_relato(['descricao' => 'segredo', 'descricao_oculta' => 1]));
    igual('visível', aviso_relato(['descricao' => 'visível', 'descricao_oculta' => 0]));
});
teste('FIDE: números negativos e data inválida são limpos', function () {
    fide_salvar('Evento de teste', ['mortos' => '-3', 'feridos' => '2', 'data_ocorrencia' => '31/12/2026', 'cobrade' => '1.2.1.0.0', 'descricao' => str_repeat('a', 5000)], ['id' => 1]);
    $d = fide_dados('Evento de teste');
    igual(0, $d['mortos']); igual(2, $d['feridos']); igual('', $d['data_ocorrencia']); igual(3000, mb_strlen($d['descricao']));
    q('DELETE FROM eventos_fide WHERE evento=?', ['Evento de teste']);
});

// ---------------------------------------------------------------------------
// Laudo selado
// ---------------------------------------------------------------------------
teste('laudo: selo, conferência, adulteração e corrente', function () {
    $av = (int) q_val('SELECT id FROM avisos WHERE caso_pai_id IS NULL ORDER BY id LIMIT 1');
    $vid = q_ins('INSERT INTO vistorias (aviso_id,agente_id,checklist,laudo,decisao,assinatura_nome,assinatura_matricula,criado_em) VALUES (?,?,?,?,?,?,?,?)', [$av, 1, '{"Trinca":true}', 'Laudo de teste com texto suficiente.', 'monitorar', 'Agente Teste', '123', agora()]);
    $v = laudo_selar($vid);
    afirmar((bool) preg_match('/^LV-\d{4}-\d{5}$/', (string) $v['numero']), 'número: ' . $v['numero']);
    afirmar((bool) preg_match('/^[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}$/', (string) $v['codigo']), 'código');
    igual(hash('sha256', $v['conteudo']), $v['hash']);
    afirmar(laudo_conferir($v)['ok'], 'deveria conferir');
    igual($v['hash'], laudo_selar($vid)['hash'], 'selar de novo não muda');
    // segunda vistoria encadeia na primeira
    $vid2 = q_ins('INSERT INTO vistorias (aviso_id,agente_id,checklist,laudo,decisao,assinatura_nome,criado_em,versao,substitui_id,motivo_retificacao) VALUES (?,?,?,?,?,?,?,?,?,?)', [$av, 1, '{}', 'Segunda versão do laudo.', 'interditado', 'Agente Teste', agora(), 2, $vid, 'Nova visita']);
    $v2 = laudo_selar($vid2);
    igual($v['numero'] . '-v2', $v2['numero']);
    igual($v['hash'], json_decode($v2['conteudo'], true)['anterior'], 'corrente');
    afirmar(laudos_conferir_corrente()['problemas'] === [], 'corrente íntegra');
    // adulteração
    q('UPDATE vistorias SET conteudo=REPLACE(conteudo,"monitorar","sem_risco") WHERE id=?', [$vid]);
    afirmar(!laudo_conferir(q_row('SELECT * FROM vistorias WHERE id=?', [$vid]))['ok'], 'adulteração deveria ser detectada');
    afirmar(count(laudos_conferir_corrente()['problemas']) > 0, 'corrente deveria acusar');
    q('DELETE FROM vistorias WHERE id IN (?,?)', [$vid, $vid2]);
});
teste('laudo: código de verificação aceita minúsculas e sem traço', function () {
    igual('ABCD-EFGH-JKLM', laudo_codigo_normalizar('abcdefghjklm'));
    igual('', laudo_codigo_normalizar('curto'));
});

// ---------------------------------------------------------------------------
// Crise estática e backup
// ---------------------------------------------------------------------------
teste('crise estática: gera, não regrava sem mudança, reflete o texto', function () {
    $arq = crise_estatica_caminho(); @unlink($arq);
    afirmar(crise_estatica_gerar(), 'primeira geração');
    afirmar(!crise_estatica_gerar(), 'sem mudança não regrava');
    q('UPDATE crise SET ativo=1, titulo=?, texto=? WHERE id=1', ['Teste <b>crise</b>', 'Saia já']);
    afirmar(crise_estatica_gerar(), 'mudou');
    $h = (string) file_get_contents($arq);
    afirmar(str_contains($h, 'Teste &lt;b&gt;crise&lt;/b&gt;') && !str_contains($h, '<b>crise'), 'texto escapado');
    afirmar(!preg_match('/<script/i', $h), 'sem script');
    q('UPDATE crise SET ativo=0 WHERE id=1');
});
teste('backup: cifra, confere, restaura banco e fotos', function () {
    $GLOBALS['CFG']['backup']['chave'] = base64_encode(random_bytes(32));
    $foto = pasta_fotos() . '/teste-backup.jpg'; file_put_contents($foto, random_bytes(2048)); $hf = hash_file('sha256', $foto);
    $n = (int) q_val('SELECT COUNT(*) FROM avisos');
    $m = backup_criar(true);
    afirmar($m['cifrado'] && isset($m['arquivos']['banco.sql.gz.enc'], $m['arquivos']['fotos.tar.gz.enc']), 'arquivos cifrados');
    afirmar(backup_conferir($m['pasta']) === [], 'manifesto confere');
    q('DELETE FROM avisos WHERE id > 3'); unlink($foto);
    $r = backup_restaurar($m['pasta'], true, fn() => null);
    igual($n, (int) q_val('SELECT COUNT(*) FROM avisos'), 'avisos de volta');
    igual($hf, hash_file('sha256', $foto), 'foto de volta');
    afirmar($r['laudos']['problemas'] === []);
    // chave errada não abre
    $GLOBALS['CFG']['backup']['chave'] = base64_encode(random_bytes(32));
    lanca(fn() => backup_restaurar($m['pasta'], false, fn() => null), 'decifrar');
    // arquivo alterado é recusado
    file_put_contents($m['pasta'] . '/banco.sql.gz.enc', 'x', FILE_APPEND);
    lanca(fn() => backup_restaurar($m['pasta'], false, fn() => null), 'não confere');
    $GLOBALS['CFG']['backup']['chave'] = '';
    unlink($foto);
});

// ---------------------------------------------------------------------------
// Permissões (pelo servidor)
// ---------------------------------------------------------------------------
teste('backup de crise: só com o modo crise, sem fotos e com retenção à parte', function () {
    $orig = $GLOBALS['CFG']['backup']; $crise = crise_estado();
    $GLOBALS['CFG']['backup'] = ['ativo' => true, 'pasta' => sys_get_temp_dir() . '/casimiro-teste-bk-crise-' . getmypid(), 'manter' => 2, 'manter_crise' => 2, 'chave' => '', 'fotos' => true];
    try {
        q('UPDATE crise SET ativo=0 WHERE id=1');
        igual('modo crise desligado', rotina_backup_crise());
        q('UPDATE crise SET ativo=1 WHERE id=1');
        backup_criar(); sleep(1);
        for ($i = 0; $i < 3; $i++) { afirmar(str_starts_with(rotina_backup_crise(), 'backup de crise'), 'gera'); sleep(1); }
        $l = backups_lista();
        $cr = array_values(array_filter($l, fn($b) => ($b['tipo'] ?? '') === 'crise'));
        $di = array_values(array_filter($l, fn($b) => ($b['tipo'] ?? '') === 'diario'));
        igual(2, count($cr), 'mantém 2 de crise'); igual(1, count($di), 'o diário não foi empurrado para fora');
        afirmar(str_ends_with($cr[0]['nome'], '-crise') && $cr[0]['fotos'] === null, 'só o banco');
        igual([], backup_conferir($cr[0]['pasta']), 'confere');
    } finally {
        foreach (glob($GLOBALS['CFG']['backup']['pasta'] . '/*/*') ?: [] as $f) @unlink($f);
        foreach (glob($GLOBALS['CFG']['backup']['pasta'] . '/*') ?: [] as $d) @rmdir($d);
        @rmdir($GLOBALS['CFG']['backup']['pasta']);
        $GLOBALS['CFG']['backup'] = $orig; q('UPDATE crise SET ativo=? WHERE id=1', [(int) $crise['ativo']]);
    }
});
teste('auditoria: corrente de hashes acusa alteração e registro apagado', function () {
    for ($i = 0; $i < 3; $i++) auditar('teste_corrente', 'avisos', $i, "registro $i", ['id' => null, 'nome' => 'teste']);
    auditoria_encadear();
    $r = auditoria_conferir(); igual([], $r['problemas'], 'corrente íntegra'); afirmar($r['total'] >= 3);
    igual(0, (int) q_val('SELECT COUNT(*) FROM auditoria WHERE hash IS NULL'), 'tudo selado');
    $alvo = q_row("SELECT * FROM auditoria WHERE acao='teste_corrente' ORDER BY seq LIMIT 1 OFFSET 1");
    q('UPDATE auditoria SET detalhe=? WHERE id=?', ['adulterado', $alvo['id']]);
    try { afirmar(str_contains(implode(' ', auditoria_conferir()['problemas']), "selo {$alvo['seq']}"), 'alteração aparece'); }
    finally { q('UPDATE auditoria SET detalhe=? WHERE id=?', [$alvo['detalhe'], $alvo['id']]); }
    q('DELETE FROM auditoria WHERE id=?', [$alvo['id']]);
    try { afirmar(str_contains(implode(' ', auditoria_conferir()['problemas']), 'registro apagado'), 'apagado aparece'); }
    finally {
        $cols = array_keys($alvo);
        q('INSERT INTO auditoria (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($alvo));
    }
    igual([], auditoria_conferir()['problemas'], 'voltou a conferir');
    $i = integridade_conferir(); igual([], $i['problemas']);
});
teste('backup: cópia externa roda o comando e registra falha', function () {
    $orig = $GLOBALS['CFG']['backup'];
    $dest = sys_get_temp_dir() . '/casimiro-teste-copia-' . getmypid();
    try {
        $GLOBALS['CFG']['backup']['copia_externa'] = 'mkdir -p ' . escapeshellarg($dest) . ' && cp -r {pasta} ' . escapeshellarg($dest) . '/{nome}';
        $orig_dir = sys_get_temp_dir() . '/casimiro-teste-origem-' . getmypid() . '/20261215-030000'; @mkdir($orig_dir, 0700, true); file_put_contents("$orig_dir/manifesto.json", '{}');
        $r = backup_copia_externa($orig_dir); afirmar($r['ok'], 'comando ok: ' . $r['saida']);
        afirmar(is_file("$dest/20261215-030000/manifesto.json"), 'copiou');
        exec('rm -rf ' . escapeshellarg(dirname($orig_dir)));
        $GLOBALS['CFG']['backup']['copia_externa'] = 'false';
        $r = backup_copia_externa(sys_get_temp_dir()); afirmar(!$r['ok'], 'falha registrada');
        igual(false, json_decode((string) meta_get('backup_copia'), true)['ok']);
    } finally { $GLOBALS['CFG']['backup'] = $orig; exec('rm -rf ' . escapeshellarg($dest)); meta_set('backup_copia', ''); }
});
teste('permissões: anônimo não usa API do painel', function () {
    foreach (['pn_fila', 'co_crise_toggle', 'ag_caminho'] as $a) afirmar(in_array(api(null, $a)['status'], [401, 403], true), "$a aberto para anônimo");
});
teste('permissões: agente não entra no painel nem em ações de coordenador', function () {
    igual(403, api('agente1@exemplo.com', 'pn_fila')['status'], 'agente na fila');
    igual(403, api('agente1@exemplo.com', 'co_crise_toggle', ['ativo' => 0])['status'], 'agente liga crise');
});
teste('permissões: operador não faz ação de coordenador', function () {
    igual(200, api('operador1@exemplo.com', 'pn_fila')['status'], 'operador na fila');
    igual(403, api('operador1@exemplo.com', 'co_crise_toggle', ['ativo' => 0])['status'], 'operador liga crise');
    afirmar(in_array(http('GET', 'painel/usuarios.php', ['jar' => sessao_de('operador1@exemplo.com')['jar']])['status'], [302, 403], true), 'operador em usuários');
    afirmar(in_array(http('GET', 'painel/cadastros.php', ['jar' => sessao_de('operador1@exemplo.com')['jar']])['status'], [302, 403], true), 'operador em cadastros');
});
teste('permissões: coordenador faz ação de coordenador', function () {
    igual(200, api('coordenador@exemplo.com', 'co_crise_toggle', ['ativo' => 0])['status']);
});

// ---------------------------------------------------------------------------
// Segurança
// ---------------------------------------------------------------------------
teste('segurança: POST sem token CSRF é recusado', function () {
    $s = sessao_de('coordenador@exemplo.com');
    afirmar(in_array(http('POST', 'api/?a=co_crise_toggle', ['jar' => $s['jar'], 'json' => ['ativo' => 1]])['status'], [403, 419], true), 'sem token');
    afirmar(in_array(http('POST', 'api/?a=co_crise_toggle', ['jar' => $s['jar'], 'json' => ['ativo' => 1], 'cabecalhos' => ['X-CSRF: errado']])['status'], [403, 419], true), 'token errado');
    igual('0', (string) q_val('SELECT ativo FROM crise WHERE id=1'), 'crise não pode ter ligado');
});
teste('segurança: cabeçalhos (CSP com nonce, frame, nosniff)', function () {
    $r = http('GET', '');
    afirmar(str_contains($r['cab']['content-security-policy'] ?? '', "script-src 'self' 'nonce-"), 'CSP');
    afirmar(!str_contains($r['cab']['content-security-policy'] ?? '', "'unsafe-eval'"), 'sem unsafe-eval');
    igual('nosniff', $r['cab']['x-content-type-options'] ?? null);
    igual('SAMEORIGIN', $r['cab']['x-frame-options'] ?? null);
    afirmar(!isset($r['cab']['x-powered-by']), 'X-Powered-By escondido');
    afirmar(!preg_match('/<script(?![^>]*nonce=)(?![^>]*src=)[^>]*>/i', $r['corpo']), 'script inline sem nonce');
    afirmar(!preg_match('/\son(click|change|load|submit)=/i', $r['corpo']), 'handler inline');
});
teste('segurança: XSS no relato sai escapado no painel', function () {
    $a = criar_aviso(['categoria_id' => (int) q_val('SELECT id FROM categorias WHERE ativo=1 ORDER BY id LIMIT 1'), 'lat' => (float) cfg('mapa.lat'), 'lng' => (float) cfg('mapa.lng'), 'descricao' => '<script>alert(1)</script><img src=x onerror=alert(2)>', 'origem' => 'telefone']);
    $r = http('GET', 'painel/caso.php?id=' . $a['id'], ['jar' => sessao_de('coordenador@exemplo.com')['jar']]);
    igual(200, $r['status']);
    afirmar(str_contains($r['corpo'], '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($r['corpo'], '<img src=x'), 'deveria escapar');
});
teste('segurança: busca com aspas não quebra a consulta', function () {
    $r = api('operador1@exemplo.com', 'pn_fila', null, '&todos=1&q=' . rawurlencode("' OR 1=1 -- "));
    igual(200, $r['status']); afirmar(is_array($r['json']['itens'] ?? null), 'JSON da fila');
    igual(0, count($r['json']['itens']), 'injeção não deveria trazer tudo');
});
teste('segurança: foto com assinatura errada ou vencida não abre', function () {
    $n = bin2hex(random_bytes(12)) . '.jpg';
    file_put_contents(pasta_fotos() . '/' . $n, 'jpg');
    $exp = time() + 3600;
    igual(200, http('GET', 'foto.php?f=' . $n . '&e=' . $exp . '&s=' . foto_assinatura($n, $exp))['status'], 'assinatura certa abre');
    afirmar(in_array(http('GET', 'foto.php?f=' . $n . '&e=' . $exp . '&s=' . str_repeat('0', 32))['status'], [403, 404], true), 'assinatura errada');
    $exp = time() - 10;
    afirmar(in_array(http('GET', 'foto.php?f=' . $n . '&e=' . $exp . '&s=' . foto_assinatura($n, $exp))['status'], [403, 404, 410], true), 'vencida');
    unlink(pasta_fotos() . '/' . $n);
    afirmar(in_array(http('GET', 'foto.php?f=' . rawurlencode('../../app/config.php') . '&e=' . (time() + 99) . '&s=' . foto_assinatura('../../app/config.php', time() + 99))['status'], [400, 403, 404], true), 'travessia de pasta');
});
teste('segurança: webhook do Brevo exige token', function () {
    igual(404, http('POST', 'webhooks/brevo.php?t=errado', ['json' => ['event' => 'delivered']])['status']);
    igual(404, http('POST', 'webhooks/brevo.php', ['json' => ['event' => 'delivered']])['status']);
});
teste('segurança: links sem login vencidos não abrem', function () {
    $p = q_row('SELECT id, token FROM pontos_apoio LIMIT 1');
    q('UPDATE pontos_apoio SET token_expira_em=? WHERE id=?', [date('Y-m-d H:i:s', time() - 60), $p['id']]);
    try { igual(404, http('GET', 'api/?a=pub_abrigo&t=' . $p['token'])['status']); }
    finally { q('UPDATE pontos_apoio SET token_expira_em=? WHERE id=?', [link_expira('abrigo'), $p['id']]); }
});
teste('segurança: login errado não entra e limita tentativas', function () {
    $jar = tempnam(sys_get_temp_dir(), 'ca-jar-');
    $st = [];
    for ($i = 0; $i < 7; $i++) {
        $g = http('GET', 'painel/login.php', ['jar' => $jar]); preg_match('/name="_csrf" value="([^"]+)"/', $g['corpo'], $m);
        $r = http('POST', 'painel/login.php', ['jar' => $jar, 'form' => ['_csrf' => $m[1], 'email' => 'operador2@exemplo.com', 'senha' => 'errada' . $i]]);
        $st[] = $r['status'];
        afirmar(!str_contains($r['cab']['location'] ?? '', 'painel/') || str_contains($r['cab']['location'] ?? '', 'login'), 'entrou com senha errada');
    }
    $g = http('GET', 'painel/login.php', ['jar' => $jar]); preg_match('/name="_csrf" value="([^"]+)"/', $g['corpo'], $m);
    $r = http('POST', 'painel/login.php', ['jar' => $jar, 'form' => ['_csrf' => $m[1], 'email' => 'operador2@exemplo.com', 'senha' => 'demo123']]);
    afirmar($r['status'] !== 302 || str_contains($r['cab']['location'] ?? '', 'login'), 'depois de muitas tentativas, nem a senha certa deveria entrar na hora');
});
teste('segurança: arquivos internos não são servidos', function () {
    foreach (['../app/config.php', 'app/config.php', '../storage/avisos/', '.git/HEAD', 'crise.html.tmp'] as $c) afirmar(http('GET', $c)['status'] !== 200 || !str_contains(http('GET', $c)['corpo'], '<?php'), $c);
});
teste('saúde: sem token não mostra detalhes; com token mostra', function () {
    $r = http('GET', 'saude.php');
    afirmar(in_array($r['status'], [200, 503], true) && isset($r['json']['status']) && !isset($r['json']['checagens']), 'resumo');
    $r = http('GET', 'saude.php?t=' . cfg('saude_token'));
    afirmar(isset($r['json']['checagens']['banco']), 'detalhe com token');
    igual('ok', $r['json']['checagens']['banco']['status']);
});
teste('verificação pública não expõe dados do morador', function () {
    $v = q_row('SELECT * FROM vistorias WHERE hash IS NOT NULL LIMIT 1') ?: laudo_selar((int) q_val('SELECT id FROM vistorias ORDER BY id LIMIT 1'));
    $a = q_row('SELECT * FROM avisos WHERE id=?', [$v['aviso_id']]);
    $r = http('GET', 'verificar/?c=' . $v['codigo']);
    afirmar(str_contains($r['corpo'], (string) $v['numero']), 'mostra o número');
    if ($a['descricao']) afirmar(!str_contains($r['corpo'], e(mb_substr($a['descricao'], 0, 30))), 'não mostra o relato');
});

teste('produção: demonstração some e a saúde acusa e-mail simulado', function () {
    $porta = PORTA + 1;
    $p = proc_open(sprintf('TESTE_PRODUCAO=1 CASIMIRO_CONFIG=%s exec php -S 127.0.0.1:%d -t %s >/dev/null 2>&1', escapeshellarg(__DIR__ . '/config.teste.php'), $porta, escapeshellarg(APP_ROOT . '/public')), [], $pp);
    for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', $porta)) break; usleep(100000); }
    try {
        igual(404, http('GET', 'demo/caixa.php', ['porta' => $porta])['status'], 'caixa de demonstração');
        afirmar(http('GET', 'painel/simulador.php', ['porta' => $porta])['status'] !== 200, 'simulador');
        $l = http('GET', 'painel/login.php', ['porta' => $porta]);
        afirmar(!str_contains($l['corpo'], 'demo123') && !str_contains($l['corpo'], 'Entrar como'), 'logins de demonstração');
        $s = http('GET', 'saude.php', ['porta' => $porta]);
        igual(503, $s['status'], 'saúde em produção com e-mail simulado');
    } finally { proc_terminate($p); proc_close($p); }
});

/** Sobe outro servidor de teste com variáveis próprias e o derruba no fim. */
function com_servidor(string $env, int $porta, callable $f): void
{
    $p = proc_open(sprintf('%s CASIMIRO_CONFIG=%s exec php -S 127.0.0.1:%d -t %s >/dev/null 2>&1', $env, escapeshellarg(__DIR__ . '/config.teste.php'), $porta, escapeshellarg(APP_ROOT . '/public')), [], $pp);
    for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', $porta)) break; usleep(100000); }
    try { $f($porta); } finally { proc_terminate($p); proc_close($p); }
}
/** Entra como coordenador num servidor à parte e devolve [jar, csrf]. */
function entrar_em(int $porta): array
{
    $jar = tempnam(sys_get_temp_dir(), 'ca-jar-');
    preg_match('/name="_csrf" value="([^"]+)"/', http('GET', 'painel/login.php', ['porta' => $porta, 'jar' => $jar])['corpo'], $m);
    igual(302, http('POST', 'painel/login.php', ['porta' => $porta, 'jar' => $jar, 'form' => ['_csrf' => $m[1] ?? '', 'email' => 'coordenador@exemplo.com', 'senha' => 'demo123']])['status'], 'login');
    preg_match('/"csrf":"([^"]+)"/', http('GET', 'painel/conta.php', ['porta' => $porta, 'jar' => $jar])['corpo'], $m);
    return [$jar, $m[1] ?? ''];
}
teste('uso real: telas sem textos de simulação e sem chuva', function () {
    com_servidor('TESTE_REAL=http://127.0.0.1:1', PORTA + 5, function (int $porta) {
        [$jar] = entrar_em($porta);
        $al = (int) q_val("SELECT id FROM alertas WHERE status='enviado' LIMIT 1");
        foreach (['painel/', 'painel/sala.php', 'painel/alertas.php', "painel/alerta.php?id=$al&novo=1", 'painel/boletim.php', 'painel/placas.php', 'painel/envios.php'] as $p) {
            $r = http('GET', $p, ['porta' => $porta, 'jar' => $jar]);
            igual(200, $r['status'], $p);
            $corpo = preg_replace('/\([^()<]*fictíci[oa]\)/u', '', $r['corpo']); // nomes dos usuários do seed
            if (preg_match('/.{0,40}(\(simulad|está simulado|simulador|protótipo|demonstração|fictíci|versão final|id="s?-?chuva").{0,40}/ui', $corpo, $m)) throw new RuntimeException("$p mostra: {$m[0]}");
        }
        igual([], http('GET', 'api/?a=pn_chuva', ['porta' => $porta, 'jar' => $jar])['json']['estacoes'], 'chuva');
    });
});
teste('uso real: teste de alerta sai pelo Brevo e mostra a falha', function () {
    $pb = PORTA + 6;
    $b = proc_open(sprintf('exec php -S 127.0.0.1:%d %s >/dev/null 2>&1', $pb, escapeshellarg(__DIR__ . '/fixtures/brevo-falso.php')), [], $pp);
    for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', $pb)) break; usleep(100000); }
    $enviar = fn(int $porta, array $s) => http('POST', 'api/?a=pn_alerta_enviar', ['porta' => $porta, 'jar' => $s[0], 'cabecalhos' => ['X-CSRF: ' . $s[1]], 'json' => ['teste' => true, 'nivel' => 'amarelo', 'alcance' => 'cidade', 'assunto' => 'Teste', 'corpo' => 'Corpo']]);
    try {
        com_servidor("TESTE_REAL=http://127.0.0.1:$pb", PORTA + 7, function (int $porta) use ($enviar) {
            $r = $enviar($porta, entrar_em($porta));
            igual(200, $r['status'], 'envio: ' . $r['corpo']);
            $e = q_row('SELECT * FROM alerta_envios ORDER BY id DESC LIMIT 1');
            igual('enviado', $e['status']); afirmar((string) $e['provedor_id'] !== '', 'id do provedor');
        });
        com_servidor("TESTE_REAL=http://127.0.0.1:$pb/recusa", PORTA + 8, function (int $porta) use ($enviar) {
            $r = $enviar($porta, entrar_em($porta));
            igual(422, $r['status']); afirmar(str_contains((string) $r['json']['erro'], 'remetente recusado'), 'motivo na tela');
        });
    } finally { proc_terminate($b); proc_close($b); }
});
/** Banco à parte com o esquema do protótipo (só a 001, sem a tabela migracoes): código novo com banco antigo. */
function com_banco_antigo(string $env, int $porta, callable $f): void
{
    $nome = cfg('db.nome') . '_antigo';
    $c = cfg('db');
    $pdo = new PDO("mysql:host={$c['host']};port={$c['porta']};charset=utf8mb4", $c['usuario'], $c['senha'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("DROP DATABASE IF EXISTS `$nome`");
    $pdo->exec("CREATE DATABASE `$nome` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$nome`");
    try {
        foreach (sql_comandos((string) file_get_contents(APP_ROOT . '/sql/migrations/001_base.sql')) as $cmd) $pdo->exec($cmd);
        $pdo->prepare('INSERT INTO usuarios (nome,email,senha_hash,perfil,ativo) VALUES (?,?,?,?,1)')->execute(['Ana Teste', 'ana@exemplo.com', password_hash('demo123', PASSWORD_DEFAULT), 'coordenador']);
        com_servidor($env . ' DB_NOME=' . escapeshellarg($nome), $porta, fn(int $p) => $f($pdo, $p));
    } finally { $pdo->exec("DROP DATABASE IF EXISTS `$nome`"); }
}
teste('deploy: banco antigo é atualizado no primeiro acesso e o login funciona', function () {
    com_banco_antigo('', PORTA + 2, function (PDO $pdo, int $porta) {
        // Simula também uma migração interrompida no meio: o primeiro ALTER da 002 já passou.
        $pdo->exec('CREATE TABLE migracoes (versao VARCHAR(120) NOT NULL PRIMARY KEY, aplicado_em DATETIME NOT NULL)');
        $pdo->exec(sql_comandos((string) file_get_contents(APP_ROOT . '/sql/migrations/002_contas.sql'))[0]);
        $pdo->exec("INSERT INTO migracoes VALUES ('002_contas~parcial=1', NOW())");
        $jar = tempnam(sys_get_temp_dir(), 'ca-jar-');
        $r = http('GET', 'painel/login.php', ['porta' => $porta, 'jar' => $jar]);
        igual(200, $r['status'], 'tela de login');
        $v = $pdo->query('SELECT versao FROM migracoes ORDER BY versao')->fetchAll(PDO::FETCH_COLUMN);
        igual(array_map(fn($a) => basename($a, '.sql'), migracoes_arquivos()), $v, 'migrações aplicadas');
        preg_match('/name="_csrf" value="([^"]+)"/', $r['corpo'], $m);
        igual(302, http('POST', 'painel/login.php', ['porta' => $porta, 'jar' => $jar, 'form' => ['_csrf' => $m[1] ?? '', 'email' => 'ana@exemplo.com', 'senha' => 'demo123']])['status'], 'login');
        igual(200, http('GET', 'painel/', ['porta' => $porta, 'jar' => $jar])['status'], 'painel');
    });
});
teste('deploy: em produção, banco antigo mostra a manutenção e não é alterado', function () {
    com_banco_antigo('TESTE_PRODUCAO=1', PORTA + 3, function (PDO $pdo, int $porta) {
        $r = http('GET', '', ['porta' => $porta]);
        igual(503, $r['status'], 'página');
        afirmar(str_contains($r['corpo'], 'tel:199') && str_contains($r['corpo'], 'tel:193'), 'telefones de emergência');
        $j = http('GET', 'api/?a=pub_mapa', ['porta' => $porta]);
        igual(503, $j['status'], 'API');
        afirmar(isset($j['json']['erro']), 'API responde JSON');
        igual('falha', http('GET', 'saude.php', ['porta' => $porta])['json']['status'] ?? null, 'saúde');
        igual(0, (int) $pdo->query('SELECT COUNT(*) FROM migracoes')->fetchColumn(), 'nada aplicado');
    });
});
teste('deploy: banco fora do ar mostra a manutenção, sem erro 500', function () {
    com_servidor('DB_HOST=127.0.0.1 DB_PORTA=1', PORTA + 4, function (int $porta) {
        $r = http('GET', '', ['porta' => $porta]);
        igual(503, $r['status']);
        afirmar(str_contains($r['corpo'], 'Sistema em atualização') && !str_contains($r['corpo'], 'SQLSTATE'), 'conteúdo');
    });
});

// ---------------------------------------------------------------------------
// Execução
// ---------------------------------------------------------------------------
echo "Preparando o banco de teste (" . cfg('db.nome') . ")...\n";
migrar();
importar_sql(APP_ROOT . '/sql/seed-demo.sql');
demo_garantir_datas();
cifrar_pendentes();
rotinas_executar(true);

$log = sys_get_temp_dir() . '/casimiro-teste-servidor.log';
$cmd = sprintf('CASIMIRO_CONFIG=%s exec php -S 127.0.0.1:%d -t %s > %s 2>&1', escapeshellarg(__DIR__ . '/config.teste.php'), PORTA, escapeshellarg(APP_ROOT . '/public'), escapeshellarg($log));
$srv = proc_open($cmd, [], $pipes);
for ($i = 0; $i < 50; $i++) { if (@fsockopen('127.0.0.1', PORTA)) break; usleep(100000); }

$filtro = $argv[1] ?? '';
foreach ($TESTES as $nome => $f) {
    if ($filtro !== '' && !str_contains($nome, $filtro)) continue;
    try { $f(); $OK++; echo "  ok   $nome\n"; }
    catch (Throwable $e) { $FALHAS[] = $nome; echo "  FALHA $nome\n        " . $e->getMessage() . "\n"; }
}
proc_terminate($srv); proc_close($srv);
echo "\n$OK passaram, " . count($FALHAS) . " falharam.\n";
if ($FALHAS) { echo "Log do servidor: $log\n"; exit(1); }
