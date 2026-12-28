<?php
declare(strict_types=1);

/**
 * Migrações do banco: arquivos sql/migrations/NNN_nome.sql, aplicados uma única vez, em ordem.
 * Nunca edite uma migração já aplicada: crie outra. Migrações não devem apagar dados.
 */

function migracoes_arquivos(): array
{
    $arqs = glob(APP_ROOT . '/sql/migrations/*.sql') ?: [];
    sort($arqs, SORT_STRING);
    return $arqs;
}

function migracoes_garantir_tabela(): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS migracoes (versao VARCHAR(120) NOT NULL PRIMARY KEY, aplicado_em DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

/** Versões ainda não aplicadas (nome do arquivo sem .sql). */
function migracoes_pendentes(): array
{
    migracoes_garantir_tabela();
    $feitas = array_flip(array_column(q_all('SELECT versao FROM migracoes'), 'versao'));
    $pend = [];
    foreach (migracoes_arquivos() as $a) {
        $v = basename($a, '.sql');
        if (!isset($feitas[$v])) $pend[$v] = $a;
    }
    return $pend;
}

/** Divide um arquivo SQL em comandos (separados por ";" no fim da linha). Ignora comentários "--". */
function sql_comandos(string $sql): array
{
    $out = [];
    foreach (preg_split('/;\s*\n/', $sql . "\n") as $cmd) {
        $cmd = trim(preg_replace('/^\s*--.*$/m', '', $cmd));
        if ($cmd !== '') $out[] = $cmd;
    }
    return $out;
}

/**
 * Aplica as migrações pendentes. Devolve a lista aplicada. $log recebe mensagens.
 * Uma execução por vez (trava no banco). ALTER TABLE não tem rollback no MySQL: o andamento de cada
 * migração fica na linha "versao~parcial=N" e, se um comando falhar, a próxima execução continua dele.
 */
function migrar(?callable $log = null, int $esperaSeg = 60): array
{
    $log ??= fn(string $m) => null;
    $trava = 'casimiro_migrar_' . md5((string) cfg('db.nome'));
    if ((int) q_val('SELECT GET_LOCK(?, ?)', [$trava, $esperaSeg]) !== 1) throw new RuntimeException('Outra atualização do banco está em andamento.');
    try {
        $aplicadas = [];
        foreach (migracoes_pendentes() as $v => $arq) {
            $log("Aplicando $v...");
            $marca = $v . '~parcial=';
            $parcial = q_val('SELECT versao FROM migracoes WHERE LEFT(versao, ?) = ?', [mb_strlen($marca), $marca]);
            $feitos = $parcial ? (int) substr((string) $parcial, strlen($marca)) : 0;
            $gravar = function (string $versao) use (&$parcial): void {
                if ($parcial) q('UPDATE migracoes SET versao=?, aplicado_em=? WHERE versao=?', [$versao, agora(), $parcial]);
                else q('INSERT INTO migracoes (versao, aplicado_em) VALUES (?, ?)', [$versao, agora()]);
                $parcial = $versao;
            };
            foreach (sql_comandos((string) file_get_contents($arq)) as $i => $cmd) {
                if ($i < $feitos) continue;
                db()->exec($cmd);
                $gravar($marca . ($i + 1));
            }
            $gravar($v);
            $aplicadas[] = $v;
        }
        return $aplicadas;
    } finally {
        q_val('SELECT RELEASE_LOCK(?)', [$trava]);
    }
}

/** O site aplica as migrações sozinho? Padrão: só fora de produção; em produção é manual, com backup antes. */
function migracao_automatica(): bool { return (bool) cfg('migrar_automatico', !em_producao()); }

/**
 * Roda no começo de cada página: garante que o banco acompanha o código que subiu.
 * Pendência: aplica (se automático) ou mostra a página de manutenção, nunca um erro 500.
 */
function banco_garantir_atualizado(): void
{
    try {
        $pend = migracoes_pendentes();
        if (!$pend) return;
        // Banco vazio: a instalação é pelo tools/instalar.php, não por uma visita ao site.
        $instalado = q_all("SHOW TABLES LIKE 'usuarios'") !== [];
        if ($instalado && migracao_automatica()) {
            ignore_user_abort(true);
            @set_time_limit(300);
            $feitas = migrar(null, 10);
            if ($feitas) error_log('[casimiro-alerta] migrações aplicadas pelo site: ' . implode(', ', $feitas));
            return;
        }
        error_log('[casimiro-alerta] ' . ($instalado ? 'migrações pendentes (' . implode(', ', array_keys($pend)) . '): rode php tools/migrar.php' : 'banco vazio: rode php tools/instalar.php'));
    } catch (Throwable $e) {
        error_log('[casimiro-alerta] banco indisponível ou migração com erro: ' . $e->getMessage());
    }
    pagina_manutencao();
}

/** Página 503 que não depende do banco nem da sessão. Na API, responde JSON. */
function pagina_manutencao(): never
{
    http_response_code(503);
    header('Retry-After: 30');
    header('Cache-Control: no-store');
    $dc = (string) cfg('telefones.defesa_civil', '199');
    $bo = (string) cfg('telefones.bombeiros', '193');
    if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        erro_json("Sistema em atualização. Tente de novo em instantes. Em emergência, ligue $dc ou $bo.", 503);
    }
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta http-equiv="refresh" content="30"><title>Em atualização · ' . e(cfg('nome')) . '</title>'
        . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#040C18;color:#fff;font:18px/1.5 system-ui,sans-serif}'
        . 'main{max-width:32rem;padding:24px;text-align:center}h1{font-size:1.8rem;line-height:1.2}p{color:#C9D6E6}'
        . 'a{display:inline-block;margin:6px;padding:14px 22px;border-radius:99px;background:#F28C28;color:#0B1420;font-weight:700;text-decoration:none}</style></head><body><main>'
        . '<h1>Sistema em atualização</h1><p>Voltamos em instantes. Esta página recarrega sozinha.</p><p>Em emergência, não espere:</p>'
        . '<p><a href="tel:' . e($dc) . '">Defesa Civil ' . e($dc) . '</a><a href="tel:' . e($bo) . '">Bombeiros ' . e($bo) . '</a></p></main></body></html>');
}

/** Importa um arquivo SQL de dados (seed). */
function importar_sql(string $arquivo): int
{
    $n = 0;
    foreach (sql_comandos((string) file_get_contents($arquivo)) as $cmd) { db()->exec($cmd); $n++; }
    return $n;
}
