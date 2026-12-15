<?php
declare(strict_types=1);

/**
 * Contas e acesso: política de senha, bloqueio, 2FA (TOTP), sessões registradas e auditoria.
 */

// ---------- Auditoria ----------

/** Registra uma ação na trilha de auditoria. $u = usuário (ou null para ações sem login). */
function auditar(string $acao, ?string $recurso = null, ?int $registro = null, string $detalhe = '', ?array $u = null): void
{
    $u ??= usuario_atual_sem_validar();
    try {
        q('INSERT INTO auditoria (usuario_id,usuario_nome,acao,recurso,registro_id,detalhe,ip,criado_em) VALUES (?,?,?,?,?,?,?,?)',
            [$u['id'] ?? null, $u['nome'] ?? null, mb_substr($acao, 0, 60), $recurso, $registro, mb_substr($detalhe, 0, 255), ip_cliente(), agora()]);
    } catch (Throwable $e) {
        error_log('[casimiro-alerta] auditoria: ' . $e->getMessage());
    }
}

/** Visualização de dado pessoal (LGPD art. 37: registro das operações de tratamento). */
function log_acesso(array $u, string $recurso, ?int $id = null, string $detalhe = ''): void
{
    auditar('ver', $recurso, $id, $detalhe, $u);
}

function usuario_atual_sem_validar(): ?array
{
    return $GLOBALS['_usuario_atual'] ?? null;
}

// ---------- Senha ----------

const SENHAS_COMUNS = ['123456789012', '1234567890123', 'senha1234567', 'senhasenha12', 'qwertyuiop12', 'password1234', 'defesacivil1',
    'defesacivil123', 'defesacivil2026', 'defesacivil2027', 'casimiro1234', 'casimirodeabreu', 'casimiro2026', 'prefeitura123', 'prefeitura2026',
    'administrador', 'admin1234567', 'abcdefghijkl', 'aaaaaaaaaaaa', '111111111111', '000000000000', 'mudar123456', 'mudarsenha123',
    'trocar123456', 'brasil123456', 'iloveyou1234', 'q1w2e3r4t5y6', '1q2w3e4r5t6y', 'abc123456789', 'senhaforte123'];

/** Devolve o problema da senha ou null se está boa. */
function senha_problema(string $senha, array $u = []): ?string
{
    if (mb_strlen($senha) < 12) return 'A senha precisa ter pelo menos 12 caracteres.';
    if (mb_strlen($senha) > 200) return 'A senha é longa demais.';
    $min = mb_strtolower($senha);
    if (in_array($min, SENHAS_COMUNS, true) || preg_match('/^(.)\1+$/u', $senha) || preg_match('/^(0123456789|1234567890|9876543210)/', $senha))
        return 'Essa senha é comum demais. Escolha outra (dica: uma frase com quatro palavras).';
    foreach ([$u['email'] ?? '', explode('@', (string) ($u['email'] ?? ''))[0], $u['nome'] ?? '', $u['matricula'] ?? ''] as $p) {
        $p = mb_strtolower(trim((string) $p));
        if (mb_strlen($p) >= 4 && str_contains($min, $p)) return 'A senha não pode conter seu nome, e-mail ou matrícula.';
    }
    if (count(array_unique(mb_str_split($senha))) < 5) return 'A senha tem caracteres repetidos demais.';
    return null;
}

function senha_definir(int $uid, string $senha, bool $trocarNoProximo = false): void
{
    q('UPDATE usuarios SET senha_hash=?, troca_senha=?, senha_alterada_em=?, falhas=0, bloqueado_ate=NULL WHERE id=?',
        [password_hash($senha, PASSWORD_DEFAULT), $trocarNoProximo ? 1 : 0, agora(), $uid]);
}

/** Senha temporária legível (o usuário troca no primeiro acesso). */
function senha_temporaria(): string
{
    $a = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 16; $i++) { $s .= $a[random_int(0, strlen($a) - 1)]; if ($i % 4 === 3 && $i < 15) $s .= '-'; }
    return $s;
}

// ---------- Bloqueio por conta ----------

function conta_bloqueada(array $u): bool
{
    return !empty($u['bloqueado_ate']) && strtotime($u['bloqueado_ate']) > time();
}

function conta_registrar_falha(array $u): void
{
    $max = (int) cfg('login_max_falhas', 5);
    $f = (int) $u['falhas'] + 1;
    $ate = $f >= $max ? date('Y-m-d H:i:s', time() + 60 * (int) cfg('login_bloqueio_min', 15)) : null;
    q('UPDATE usuarios SET falhas=?, bloqueado_ate=? WHERE id=?', [$ate ? 0 : $f, $ate, $u['id']]);
    auditar($ate ? 'conta_bloqueada' : 'login_falhou', 'usuarios', (int) $u['id'], $ate ? "bloqueada até $ate" : "tentativa $f", $u);
}

// ---------- TOTP (RFC 6238) ----------

function base32_cod(string $bin): string
{
    $alf = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $g) $out .= $alf[bindec(str_pad($g, 5, '0'))];
    return $out;
}

function base32_dec(string $b32): string
{
    $alf = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    $bits = '';
    foreach (str_split($b32) as $c) $bits .= str_pad(decbin(strpos($alf, $c)), 5, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 8) as $g) if (strlen($g) === 8) $out .= chr(bindec($g));
    return $out;
}

function totp_codigo(string $segredoB32, int $passo): string
{
    $h = hash_hmac('sha1', pack('J', $passo), base32_dec($segredoB32), true);
    $o = ord($h[19]) & 0xf;
    $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Confere o código (janela de ±30 s). Devolve o passo usado ou null. Impede reuso do mesmo código. */
function totp_verificar(string $segredoB32, string $codigo, ?int $ultimoPasso = null): ?int
{
    $codigo = preg_replace('/\D/', '', $codigo);
    if (strlen($codigo) !== 6) return null;
    $agora = intdiv(time(), 30);
    for ($d = -1; $d <= 1; $d++) {
        $p = $agora + $d;
        if ($ultimoPasso !== null && $p <= $ultimoPasso) continue;
        if (hash_equals(totp_codigo($segredoB32, $p), $codigo)) return $p;
    }
    return null;
}

function totp_novo_segredo(): string { return base32_cod(random_bytes(20)); }

function totp_uri(string $segredoB32, string $email): string
{
    $emissor = (string) cfg('nome', 'Casimiro Alerta');
    return 'otpauth://totp/' . rawurlencode($emissor . ':' . $email) . '?secret=' . $segredoB32 . '&issuer=' . rawurlencode($emissor) . '&digits=6&period=30';
}

/** Gera 10 códigos de recuperação de uso único. Devolve os códigos em texto (mostrados uma única vez). */
function codigos_recuperacao_gerar(int $uid): array
{
    q('DELETE FROM codigos_recuperacao WHERE usuario_id=?', [$uid]);
    $out = [];
    for ($i = 0; $i < 10; $i++) {
        $c = substr(bin2hex(random_bytes(5)), 0, 10);
        $c = substr($c, 0, 5) . '-' . substr($c, 5);
        q('INSERT INTO codigos_recuperacao (usuario_id,hash,criado_em) VALUES (?,?,?)', [$uid, hash('sha256', $c), agora()]);
        $out[] = $c;
    }
    return $out;
}

function codigo_recuperacao_usar(int $uid, string $codigo): bool
{
    $c = strtolower(preg_replace('/[^a-fA-F0-9]/', '', $codigo));
    if (strlen($c) !== 10) return false;
    $c = substr($c, 0, 5) . '-' . substr($c, 5);
    $st = q('UPDATE codigos_recuperacao SET usado_em=? WHERE usuario_id=? AND hash=? AND usado_em IS NULL', [agora(), $uid, hash('sha256', $c)]);
    return $st->rowCount() === 1;
}

/** O perfil exige 2FA? (Em demonstração não exige, para os logins rápidos funcionarem.) */
function exige_2fa(array $u): bool
{
    if (demo_ativo()) return false;
    return in_array($u['perfil'], (array) cfg('exigir_2fa', ['coordenador', 'operador']), true);
}

// ---------- Sessões registradas ----------

function sessao_abrir(array $u): void
{
    session_regenerate_id(true);
    $sid = bin2hex(random_bytes(32));
    $_SESSION = ['csrf' => bin2hex(random_bytes(20)), 't0' => time(), 'uid' => (int) $u['id'], 'sid' => $sid];
    q('INSERT INTO sessoes (id,usuario_id,ip,agente,criado_em,visto_em) VALUES (?,?,?,?,?,?)',
        [hash('sha256', $sid), $u['id'], ip_cliente(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200), agora(), agora()]);
    q('UPDATE usuarios SET ultimo_acesso=?, falhas=0, bloqueado_ate=NULL WHERE id=?', [agora(), $u['id']]);
    q('DELETE FROM sessoes WHERE visto_em < ?', [date('Y-m-d H:i:s', time() - 90 * 86400)]);
    $GLOBALS['_usuario_atual'] = $u;
    auditar('login', 'usuarios', (int) $u['id'], '', $u);
}

function sessao_fechar(): void
{
    if (!empty($_SESSION['sid'])) q('UPDATE sessoes SET revogada_em=? WHERE id=? AND revogada_em IS NULL', [agora(), hash('sha256', $_SESSION['sid'])]);
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

/** Minutos de inatividade até a sessão expirar (agente de campo tem prazo maior). */
function sessao_limite_min(string $perfil): int
{
    return $perfil === 'agente' ? (int) cfg('sessao_inatividade_campo_min', 240) : (int) cfg('sessao_inatividade_min', 30);
}

/** Valida a sessão registrada. Devolve false se revogada ou expirada. */
function sessao_valida(string $perfil): bool
{
    if (empty($_SESSION['sid'])) return false;
    $id = hash('sha256', $_SESSION['sid']);
    $s = q_row('SELECT visto_em, revogada_em FROM sessoes WHERE id=?', [$id]);
    if (!$s || $s['revogada_em']) return false;
    if (time() - strtotime($s['visto_em']) > 60 * sessao_limite_min($perfil)) {
        q('UPDATE sessoes SET revogada_em=? WHERE id=?', [agora(), $id]);
        $_SESSION['expirou'] = 1;
        return false;
    }
    if (time() - strtotime($s['visto_em']) > 60) q('UPDATE sessoes SET visto_em=?, ip=? WHERE id=?', [agora(), ip_cliente(), $id]);
    return true;
}

function sessoes_revogar(int $uid, ?string $exceto = null): int
{
    $p = [agora(), $uid];
    $sql = 'UPDATE sessoes SET revogada_em=? WHERE usuario_id=? AND revogada_em IS NULL';
    if ($exceto) { $sql .= ' AND id<>?'; $p[] = $exceto; }
    return q($sql, $p)->rowCount();
}

function sessao_id_atual(): ?string { return !empty($_SESSION['sid']) ? hash('sha256', $_SESSION['sid']) : null; }

// ---------- Redefinição de senha por e-mail ----------

/** Cria link de uso único (30 min) e manda por e-mail. Não revela se o e-mail existe. */
function senha_pedir_link(string $email): void
{
    $u = q_row('SELECT * FROM usuarios WHERE email=? AND ativo=1', [$email]);
    if (!$u) { auditar('senha_pedido_desconhecido', 'usuarios', null, 'e-mail não cadastrado'); return; }
    q('UPDATE senha_tokens SET usado_em=? WHERE usuario_id=? AND usado_em IS NULL', [agora(), $u['id']]);
    $t = bin2hex(random_bytes(32));
    q('INSERT INTO senha_tokens (usuario_id,hash,expira_em,criado_em) VALUES (?,?,?,?)', [$u['id'], hash('sha256', $t), date('Y-m-d H:i:s', time() + 1800), agora()]);
    $link = url_abs('painel/redefinir.php?t=' . $t);
    $html = email_simples('Redefinir sua senha', '<p>Olá, ' . e($u['nome']) . '.</p><p>Recebemos um pedido para redefinir a senha do painel. O link vale por <strong>30 minutos</strong> e só pode ser usado uma vez.</p>'
        . email_botao($link, 'Criar nova senha') . '<p style="font-size:13px;color:#444">Se não foi você, ignore este e-mail: sua senha continua a mesma. Avise a coordenação se receber pedidos que não fez.</p>');
    email_enviar($u['email'], 'Redefinir sua senha · ' . cfg('nome'), $html, 'senha');
    auditar('senha_pedido', 'usuarios', (int) $u['id'], '', $u);
}

function senha_token_valido(string $t): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $t)) return null;
    return q_row('SELECT st.id AS token_id, u.* FROM senha_tokens st JOIN usuarios u ON u.id=st.usuario_id WHERE st.hash=? AND st.usado_em IS NULL AND st.expira_em>? AND u.ativo=1',
        [hash('sha256', $t), agora()]);
}
