<?php
declare(strict_types=1);

/** Colunas de data que acompanham o "agora" quando o seed é instalado ou resetado. */
const DEMO_COLUNAS_DATA = [
    'avisos' => ['criado_em', 'atualizado_em', 'primeira_resposta_em', 'encerrado_em'], 'aviso_fotos' => ['criado_em'], 'aviso_historico' => ['criado_em'],
    'vistorias' => ['criado_em'], 'inscritos' => ['criado_em'], 'alertas' => ['criado_em'], 'alerta_envios' => ['criado_em'],
    'crise' => ['atualizado_em', 'ativado_em'], 'pontos_apoio' => ['atualizado_em'], 'interdicoes' => ['criado_em'], 'familias' => ['criado_em'],
    'danos' => ['criado_em'], 'vulneraveis' => ['criado_em'], 'chuva_estacoes' => ['atualizado_em'], 'pedidos_ajuda' => ['criado_em'], 'sugestoes' => ['criado_em'],
];

function meta_get(string $chave): ?string { $v = q_val('SELECT valor FROM meta WHERE chave=?', [$chave]); return $v === null ? null : (string) $v; }
function meta_set(string $chave, string $valor): void { q('INSERT INTO meta (chave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)', [$chave, $valor]); }

/** Há dado de chuva? Hoje só o do simulador; em uso real o bloco e as sugestões ficam desligados até a integração com o Cemaden. */
function chuva_disponivel(): bool { return demo_ativo(); }

/** Desloca as datas do seed para que "5 min atrás" continue valendo hoje. Roda uma vez por instalação/reset. */
function demo_garantir_datas(): void
{
    try {
        if (meta_get('datas_ajustadas') !== '0') return;
        $st = q("UPDATE meta SET valor='1' WHERE chave='datas_ajustadas' AND valor='0'");
        if ($st->rowCount() !== 1) return;
        $ref = strtotime((string) meta_get('seed_ref'));
        $delta = max(0, time() - $ref);
        foreach (DEMO_COLUNAS_DATA as $t => $cols) foreach ($cols as $c) q("UPDATE `$t` SET `$c` = DATE_ADD(`$c`, INTERVAL ? SECOND) WHERE `$c` IS NOT NULL", [$delta]);
        q('UPDATE pontos_apoio SET token_expira_em=? WHERE token_expira_em IS NULL', [link_expira('abrigo')]);
        q('UPDATE avisos SET secretaria_token_expira_em=? WHERE secretaria_token IS NOT NULL AND secretaria_token_expira_em IS NULL', [link_expira('secretaria')]);
        cifrar_pendentes(); // o seed é texto aberto; no banco fica como em produção
        meta_set('ultimo_reset', agora());
    } catch (Throwable $e) { /* banco ainda não instalado */ }
}

function demo_resetar(): void
{
    if (!demo_ativo()) throw new RuntimeException('Reset de demonstração bloqueado fora do ambiente de demonstração.');
    foreach (glob(pasta_fotos() . '/*.jpg') ?: [] as $f) @unlink($f);
    $sql = file_get_contents(APP_ROOT . '/sql/seed-demo.sql');
    $pdo = db();
    foreach (explode(";\n", $sql) as $cmd) {
        $cmd = trim(preg_replace('/^--.*$/m', '', $cmd));
        if ($cmd !== '') $pdo->exec($cmd);
    }
    demo_garantir_datas();
}

function demo_limpar_simulacao(): array
{
    $ids = array_column(q_all('SELECT id FROM avisos WHERE simulacao_id IS NOT NULL'), 'id');
    $n = count($ids);
    foreach (array_chunk($ids, 200) as $ch) {
        $in = implode(',', array_map('intval', $ch));
        foreach (['aviso_fotos', 'aviso_historico', 'vistorias', 'pedidos_ajuda'] as $t) q("DELETE FROM $t WHERE aviso_id IN ($in)");
        q("DELETE FROM avisos WHERE id IN ($in)");
    }
    $al = array_column(q_all('SELECT id FROM alertas WHERE simulacao_id IS NOT NULL'), 'id');
    foreach ($al as $a) { q('DELETE FROM alerta_envios WHERE alerta_id=?', [$a]); q('DELETE FROM alerta_bairros WHERE alerta_id=?', [$a]); q('DELETE FROM alertas WHERE id=?', [$a]); }
    q('DELETE FROM sugestoes WHERE simulacao_id IS NOT NULL OR status="aberta"');
    q('DELETE FROM interdicoes WHERE simulacao_id IS NOT NULL');
    q('UPDATE chuva_estacoes SET mm_1h=base_1h, mm_24h=base_24h, mm_72h=base_72h, atualizado_em=?', [agora()]);
    q('UPDATE pontos_apoio SET ocupacao=ocupacao_base, atualizado_em=?', [agora()]);
    q('UPDATE crise SET ativo=0, por_simulacao=0 WHERE por_simulacao=1');
    q('UPDATE simulacoes SET ativo=0');
    return ['avisos' => $n, 'alertas' => count($al)];
}
