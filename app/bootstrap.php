<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// CASIMIRO_CONFIG aponta outro arquivo (testes automáticos). No servidor, fica sem definir.
$GLOBALS['CFG_ARQUIVO'] = (string) (getenv('CASIMIRO_CONFIG') ?: (is_file(APP_ROOT . '/app/config.php') ? APP_ROOT . '/app/config.php' : APP_ROOT . '/app/config.example.php'));
$GLOBALS['CFG'] = require $GLOBALS['CFG_ARQUIVO'];
date_default_timezone_set(cfg('timezone', 'America/Sao_Paulo'));
mb_internal_encoding('UTF-8');

/** Lê uma configuração: cfg('cores.azul'). */
function cfg(string $chave, $padrao = null)
{
    // Valores editados na tela Cadastros (tabela configuracoes) valem sobre o arquivo, só para a lista fechada.
    if (empty($GLOBALS['CFG_BANCO']) && function_exists('config_carregar_banco') && in_array(explode('.', $chave, 2)[0], config_raizes_editaveis(), true)) config_carregar_banco();
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $chave) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $padrao;
        $v = $v[$p];
    }
    return $v;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $pdo = new PDO(
        "mysql:host={$c['host']};port={$c['porta']};dbname={$c['nome']};charset=utf8mb4",
        $c['usuario'], $c['senha'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function q_all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function q_row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function q_val(string $sql, array $p = []) { $r = q($sql, $p)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }
function q_ins(string $sql, array $p = []): int { q($sql, $p); return (int) db()->lastInsertId(); }

function agora(): string { return date('Y-m-d H:i:s'); }

// ---------- Sessão e CSRF ----------
function sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('casimiro_alerta');
    session_set_cookie_params(['lifetime' => 0, 'path' => base() ?: '/', 'secure' => https_ativo() || em_producao(), 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(20));
    if (empty($_SESSION['t0'])) $_SESSION['t0'] = time();
}
function csrf_token(): string { sessao(); return $_SESSION['csrf']; }
function csrf_campo(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool
{
    sessao();
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && hash_equals($_SESSION['csrf'], $t);
}
function csrf_exigir(): void
{
    if (!csrf_ok()) { http_response_code(419); exit(isset($_SERVER['HTTP_X_CSRF']) ? json_encode(['erro' => 'Sessão expirada. Recarregue a página.']) : 'Sessão expirada. Volte e tente de novo.'); }
}

// ---------- Saída ----------
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function base(): string { return rtrim((string) cfg('base_path', ''), '/'); }
function url(string $caminho = ''): string { return base() . '/' . ltrim($caminho, '/'); }
function url_abs(string $caminho = ''): string
{
    $b = cfg('base_url');
    if (!$b) {
        $b = (https_ativo() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base();
    }
    return rtrim($b, '/') . '/' . ltrim($caminho, '/');
}
function json_out($dados, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function erro_json(string $msg, int $codigo = 400): never { json_out(['erro' => $msg], $codigo); }
function entrada(): array
{
    static $d = null;
    if ($d !== null) return $d;
    $raw = file_get_contents('php://input');
    if ($raw && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'json')) $d = json_decode($raw, true) ?: [];
    else $d = $_POST;
    return $d;
}
function redirecionar(string $para): never { header('Location: ' . $para); exit; }
function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    sessao();
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

// ---------- Usuário / permissões ----------
function usuario(): ?array
{
    sessao();
    static $u = false;
    if ($u === false || ($u && ($_SESSION['uid'] ?? 0) !== (int) $u['id'])) {
        $u = !empty($_SESSION['uid']) ? q_row('SELECT id,nome,email,matricula,perfil,troca_senha,totp_ativo FROM usuarios WHERE id=? AND ativo=1', [$_SESSION['uid']]) : null;
        if ($u && !sessao_valida($u['perfil'])) { $exp = !empty($_SESSION['expirou']); $_SESSION = $exp ? ['expirou' => 1] : []; $u = null; }
        $GLOBALS['_usuario_atual'] = $u;
    }
    return $u;
}
const PERFIL_ROTULO = ['coordenador' => 'Coordenador', 'operador' => 'Operador de plantão', 'agente' => 'Agente de campo'];
/** Exige login (e perfil). Com $pendenteOk a página abre mesmo com troca de senha ou 2FA pendente (tela "Minha conta"). */
function exigir_login(array $perfis = [], bool $json = false, bool $pendenteOk = false): array
{
    $u = usuario();
    if (!$u) {
        if ($json) erro_json('Sessão expirada. Faça login de novo.', 401);
        redirecionar(url('painel/login.php?volta=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
    }
    if (!$pendenteOk) {
        $pend = $u['troca_senha'] ? 'senha' : (exige_2fa($u) && !$u['totp_ativo'] ? '2fa' : null);
        if ($pend) {
            if ($json) erro_json('Conclua a configuração da sua conta (Minha conta).', 403);
            redirecionar(url('painel/conta.php?obrigatorio=' . $pend));
        }
    }
    if ($perfis && !in_array($u['perfil'], $perfis, true)) {
        if ($json) erro_json('Sem permissão para esta ação.', 403);
        http_response_code(403); exit('Sem permissão para esta tela.');
    }
    return $u;
}
/** IP do visitante. Atrás de CDN/proxy (cfg confiar_proxy), usa o cabeçalho do proxy. */
function ip_cliente(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (cfg('confiar_proxy')) {
        $fwd = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0];
        if (filter_var(trim((string) $fwd), FILTER_VALIDATE_IP)) $ip = trim((string) $fwd);
    }
    return substr($ip, 0, 45);
}

/** Antispam: devolve false se passou do limite. */
function limite_uso(string $chave, int $max, int $janela_seg): bool
{
    q('DELETE FROM limite_uso WHERE criado_em < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int) q_val('SELECT COUNT(*) FROM limite_uso WHERE chave=? AND criado_em >= ?', [$chave, date('Y-m-d H:i:s', time() - $janela_seg)]);
    if ($n >= $max) return false;
    q('INSERT INTO limite_uso (chave, criado_em) VALUES (?,?)', [$chave, agora()]);
    return true;
}

function token(int $bytes = 12): string { return bin2hex(random_bytes($bytes)); }

// ---------- Ambiente ----------
/** desenvolvimento | homologacao | producao */
function ambiente(): string
{
    $a = (string) cfg('ambiente', 'desenvolvimento');
    return in_array($a, ['desenvolvimento', 'homologacao', 'producao'], true) ? $a : 'producao';
}
function em_producao(): bool { return ambiente() === 'producao'; }
/** Recursos de demonstração (logins rápidos, caixa de e-mail simulada, simulador, reset) nunca ligam em produção. */
function demo_ativo(): bool { return !em_producao() && (bool) cfg('demo', false); }
function exigir_demo(): void { if (!demo_ativo()) { http_response_code(404); exit('Página não encontrada.'); } }
function https_ativo(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    return cfg('confiar_proxy') && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

// ---------- Cabeçalhos de segurança ----------
function csp_nonce(): string
{
    static $n = null;
    return $n ??= base64_encode(random_bytes(16));
}
function cabecalhos_seguranca(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    $tiles = parse_url((string) (mapa_provedor()['url'] ?? ''), PHP_URL_HOST);
    $img = "'self' data: blob:" . ($tiles ? ' https://' . str_replace('{s}', '*', $tiles) : '');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . csp_nonce() . "'; style-src 'self' 'unsafe-inline'; img-src $img; font-src 'self'; connect-src 'self'; worker-src 'self'; frame-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(self), microphone=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    if (https_ativo() && cfg('hsts', em_producao())) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header_remove('X-Powered-By');
}

foreach (['geo', 'dominio', 'upload', 'view', 'email', 'demo', 'cenarios', 'migrar', 'cripto', 'contas', 'rotinas', 'cadastros', 'envio', 'fluxos', 'backup', 'integridade', 'saude'] as $lib) require_once APP_ROOT . "/app/lib/$lib.php";

if (PHP_SAPI !== 'cli') {
    if (cfg('forcar_https', em_producao()) && !https_ativo()) {
        header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
    cabecalhos_seguranca();
    ini_set('display_errors', cfg('debug') && !em_producao() ? '1' : '0');
}
// /saude.php define SEM_CHECAGEM_BANCO: precisa responder mesmo com o banco fora ou desatualizado.
if (PHP_SAPI !== 'cli' && !defined('SEM_CHECAGEM_BANCO')) banco_garantir_atualizado();
if (demo_ativo()) demo_garantir_datas();
