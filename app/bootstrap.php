<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['CFG'] = require (is_file(APP_ROOT . '/app/config.php') ? APP_ROOT . '/app/config.php' : APP_ROOT . '/app/config.example.php');
date_default_timezone_set(cfg('timezone', 'America/Sao_Paulo'));
mb_internal_encoding('UTF-8');

/** Lê uma configuração: cfg('cores.azul'). */
function cfg(string $chave, $padrao = null)
{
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
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('casimiro_alerta');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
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
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $b = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base();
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
        $u = !empty($_SESSION['uid']) ? q_row('SELECT id,nome,email,matricula,perfil FROM usuarios WHERE id=? AND ativo=1', [$_SESSION['uid']]) : null;
    }
    return $u;
}
const PERFIL_ROTULO = ['coordenador' => 'Coordenador', 'operador' => 'Operador de plantão', 'agente' => 'Agente de campo'];
function exigir_login(array $perfis = [], bool $json = false): array
{
    $u = usuario();
    if (!$u) {
        if ($json) erro_json('Faça login.', 401);
        redirecionar(url('painel/login.php?volta=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
    }
    if ($perfis && !in_array($u['perfil'], $perfis, true)) {
        if ($json) erro_json('Sem permissão para esta ação.', 403);
        http_response_code(403); exit('Sem permissão para esta tela.');
    }
    return $u;
}
function ip_cliente(): string { return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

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

foreach (['geo', 'dominio', 'upload', 'view', 'email', 'demo', 'cenarios'] as $lib) require_once APP_ROOT . "/app/lib/$lib.php";

demo_garantir_datas();
