<?php
declare(strict_types=1);

/**
 * Integridade: corrente de hashes da auditoria (os laudos têm a deles em fluxos.php),
 * conferência diária e cópia externa do backup.
 */

/** Texto que entra no hash de um registro de auditoria (tudo como texto ou null, na mesma ordem sempre). */
function auditoria_hash_de(array $r, ?string $anterior, int $seq): string
{
    $campos = [$seq, $anterior];
    foreach (['id', 'usuario_id', 'usuario_nome', 'acao', 'recurso', 'registro_id', 'detalhe', 'ip', 'criado_em'] as $c) $campos[] = $r[$c] === null ? null : (string) $r[$c];
    return hash('sha256', json_encode($campos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/** Sela os registros novos da auditoria, em ordem, encadeando ao último selo. Devolve quantos selou. */
function auditoria_encadear(int $max = 20000): int
{
    if ((int) q_val("SELECT GET_LOCK('casimiro_auditoria_selo', 10)") !== 1) return 0;
    try {
        $ult = q_row('SELECT seq, hash FROM auditoria WHERE seq IS NOT NULL ORDER BY seq DESC LIMIT 1');
        $seq = (int) ($ult['seq'] ?? 0); $ant = $ult['hash'] ?? null; $n = 0;
        foreach (q_all('SELECT id,usuario_id,usuario_nome,acao,recurso,registro_id,detalhe,ip,criado_em FROM auditoria WHERE hash IS NULL ORDER BY id LIMIT ' . max(1, $max)) as $r) {
            $seq++;
            $h = auditoria_hash_de($r, $ant, $seq);
            q('UPDATE auditoria SET seq=?, hash=?, hash_anterior=? WHERE id=? AND hash IS NULL', [$seq, $h, $ant, $r['id']]);
            $ant = $h; $n++;
        }
        return $n;
    } finally {
        q("SELECT RELEASE_LOCK('casimiro_auditoria_selo')");
    }
}

/**
 * Confere a corrente da auditoria. O primeiro registro que sobrou (a retenção apaga os antigos) é aceito
 * como início; daí em diante, qualquer alteração, registro apagado ou fora de ordem aparece.
 */
function auditoria_conferir(int $maxProblemas = 20): array
{
    $prob = []; $n = 0; $antHash = null; $antSeq = null;
    $st = db()->query('SELECT * FROM auditoria WHERE seq IS NOT NULL ORDER BY seq');
    while ($r = $st->fetch()) {
        $n++;
        $seq = (int) $r['seq'];
        if ($antSeq !== null && $seq !== $antSeq + 1) $prob[] = "auditoria: faltam os selos " . ($antSeq + 1) . " a " . ($seq - 1) . " (registro apagado).";
        if ($antSeq !== null && $r['hash_anterior'] !== $antHash) $prob[] = "auditoria: selo $seq não aponta para o anterior (corrente quebrada).";
        if (!hash_equals((string) $r['hash'], auditoria_hash_de($r, $r['hash_anterior'], $seq))) $prob[] = "auditoria: selo $seq (registro {$r['id']}, {$r['acao']}) foi alterado.";
        $antHash = $r['hash']; $antSeq = $seq;
        if (count($prob) >= $maxProblemas) { $prob[] = 'auditoria: parei de conferir (problemas demais).'; break; }
    }
    return ['total' => $n, 'ultimo' => $antHash ? ['seq' => $antSeq, 'hash' => $antHash] : null, 'problemas' => $prob];
}

/** Laudos + auditoria. Grava o resultado em meta para a saúde mostrar. */
function integridade_conferir(): array
{
    auditoria_encadear();
    $l = laudos_conferir_corrente();
    $a = auditoria_conferir();
    $r = ['em' => agora(), 'laudos' => $l['total'], 'auditoria' => $a['total'], 'ultimo_selo' => $a['ultimo'], 'problemas' => array_merge($l['problemas'], $a['problemas'])];
    meta_set('integridade', json_encode($r, JSON_UNESCAPED_UNICODE));
    return $r;
}

function rotina_integridade(): string
{
    $r = integridade_conferir();
    return $r['problemas'] ? 'PROBLEMA: ' . count($r['problemas']) . ' (veja tools/verificar_integridade.php)' : "ok: {$r['laudos']} laudos, {$r['auditoria']} registros de auditoria";
}

// ---------------------------------------------------------------------------
// Cópia externa do backup
// ---------------------------------------------------------------------------

/**
 * Roda o comando de 'backup.copia_externa' depois de cada backup, com {pasta} e {nome} trocados
 * (ex.: rclone copy {pasta} remoto:casimiro-backups/{nome}). O resultado fica em meta para a saúde.
 */
function backup_copia_externa(string $pasta): ?array
{
    $cmd = trim((string) cfg('backup.copia_externa', ''));
    if ($cmd === '') return null;
    $cmd = strtr($cmd, ['{pasta}' => escapeshellarg($pasta), '{nome}' => escapeshellarg(basename($pasta))]);
    $saida = []; $st = 1;
    @exec($cmd . ' 2>&1', $saida, $st);
    $r = ['em' => agora(), 'ok' => $st === 0, 'pasta' => basename($pasta), 'saida' => mb_substr(implode("\n", array_slice($saida, -5)), 0, 500)];
    meta_set('backup_copia', json_encode($r, JSON_UNESCAPED_UNICODE));
    if ($st !== 0) error_log('[casimiro-alerta] cópia externa do backup falhou: ' . $r['saida']);
    return $r;
}
