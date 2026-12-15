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

/** Aplica as migrações pendentes. Devolve a lista aplicada. $log recebe mensagens. */
function migrar(?callable $log = null): array
{
    $log ??= fn(string $m) => null;
    $aplicadas = [];
    foreach (migracoes_pendentes() as $v => $arq) {
        $log("Aplicando $v...");
        foreach (sql_comandos((string) file_get_contents($arq)) as $cmd) db()->exec($cmd);
        q('INSERT INTO migracoes (versao, aplicado_em) VALUES (?, ?)', [$v, agora()]);
        $aplicadas[] = $v;
    }
    return $aplicadas;
}

/** Importa um arquivo SQL de dados (seed). */
function importar_sql(string $arquivo): int
{
    $n = 0;
    foreach (sql_comandos((string) file_get_contents($arquivo)) as $cmd) { db()->exec($cmd); $n++; }
    return $n;
}
