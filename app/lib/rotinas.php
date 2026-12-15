<?php
declare(strict_types=1);

/**
 * Rotinas automáticas, chamadas pelo cron (tools/cron.php, a cada minuto).
 * Cada rotina tem um intervalo mínimo; a execução fica registrada na tabela "rotinas".
 */

/** Roda as rotinas que estão vencidas. Devolve [nome => resultado]. */
function rotinas_executar(bool $forcar = false, ?callable $log = null): array
{
    $log ??= fn(string $m) => null;
    $lista = rotinas_lista();
    $out = [];
    foreach ($lista as $nome => [$intervaloSeg, $fn]) {
        $ult = q_val('SELECT ultima_em FROM rotinas WHERE nome=?', [$nome]);
        if (!$forcar && $ult && time() - strtotime((string) $ult) < $intervaloSeg) continue;
        try { $res = (string) $fn(); } catch (Throwable $e) { $res = 'ERRO: ' . $e->getMessage(); error_log('[casimiro-alerta] rotina ' . $nome . ': ' . $e); }
        q('INSERT INTO rotinas (nome, ultima_em, resultado) VALUES (?,?,?) ON DUPLICATE KEY UPDATE ultima_em=VALUES(ultima_em), resultado=VALUES(resultado)', [$nome, agora(), mb_substr($res, 0, 255)]);
        $log("$nome: $res");
        $out[$nome] = $res;
    }
    return $out;
}

/** nome => [intervalo em segundos, função]. Intervalo 0 = toda vez que o cron roda. */
function rotinas_lista(): array
{
    return [
        'emails' => [0, fn() => fila_emails_processar((int) cfg('email.lote_transacional', 100))],
        'alertas' => [0, 'fila_alertas_processar'],
        'plantao' => [0, fn() => plantao_processar()],
        'escalonamento' => [60, 'rotina_escalonamento'],
        'crise_estatica' => [0, fn() => crise_estatica_gerar() ? 'página de crise atualizada' : 'sem mudança'],
        'auditoria_selo' => [0, fn() => auditoria_encadear() . ' registros selados'],
        'integridade' => [86400, 'rotina_integridade'],
        'limpeza' => [3600, 'rotina_limpeza'],
        'retencao' => [86400, 'rotina_retencao'],
        'backup' => [86400, 'rotina_backup'],
        'backup_crise' => [max(600, (int) cfg('backup.intervalo_crise', 3600)), 'rotina_backup_crise'],
    ];
}

function dias_atras(int $dias): string { return date('Y-m-d H:i:s', time() - $dias * 86400); }
function ret(string $k, int $padrao): int { return max(1, (int) cfg('retencao.' . $k, $padrao)); }

/** Limpeza técnica: contadores de antispam, tokens vencidos, sessões antigas. */
function rotina_limpeza(): string
{
    $n = q('DELETE FROM limite_uso WHERE criado_em < ?', [dias_atras(1)])->rowCount();
    $n += q('DELETE FROM senha_tokens WHERE expira_em < ?', [dias_atras(1)])->rowCount();
    $n += q('DELETE FROM sessoes WHERE visto_em < ?', [dias_atras(90)])->rowCount();
    return "$n registros técnicos apagados";
}

/**
 * Retenção de dados pessoais (LGPD art. 15 e 16). Prazos em cfg('retencao'), a validar com a Procuradoria.
 * Nada aqui apaga o aviso em si: some o dado pessoal, fica o registro para estatística e histórico.
 */
function rotina_retencao(): string
{
    $r = [];
    // 1. Contato do morador nos avisos encerrados há mais de X dias
    $r[] = 'contatos: ' . q("UPDATE avisos SET nome=NULL, telefone=NULL, email=NULL, contato_apagado_em=? WHERE contato_apagado_em IS NULL AND (nome IS NOT NULL OR telefone IS NOT NULL OR email IS NOT NULL)
        AND status IN ('encerrado','sem_risco','agrupado') AND atualizado_em < ?", [agora(), dias_atras(ret('contato_aviso_dias', 730))])->rowCount();
    // 2. Fotos antigas de avisos sem vistoria (as do laudo ficam: são prova técnica)
    $fotos = q_all("SELECT f.id, f.arquivo FROM aviso_fotos f WHERE f.criado_em < ? AND f.arquivo NOT LIKE 'ilus:%'
        AND NOT EXISTS (SELECT 1 FROM vistorias v WHERE v.aviso_id=f.aviso_id) LIMIT 2000", [dias_atras(ret('fotos_dias', 1825))]);
    foreach ($fotos as $f) { @unlink(pasta_fotos() . '/' . $f['arquivo']); q('DELETE FROM aviso_fotos WHERE id=?', [$f['id']]); }
    $r[] = 'fotos: ' . count($fotos);
    // 3. Inscritos que nunca confirmaram
    $ids = array_column(q_all('SELECT id FROM inscritos WHERE confirmado=0 AND criado_em < ?', [dias_atras(ret('inscrito_nao_confirmado_dias', 7))]), 'id');
    foreach ($ids as $id) { q('DELETE FROM inscrito_bairros WHERE inscrito_id=?', [$id]); q('DELETE FROM inscritos WHERE id=?', [$id]); }
    $r[] = 'inscritos não confirmados: ' . count($ids);
    // 4. Pessoas vulneráveis sem revisão
    $r[] = 'vulneráveis sem revisão: ' . q('DELETE FROM vulneraveis WHERE COALESCE(revisado_em, criado_em) < ?', [dias_atras(ret('vulneravel_sem_revisao_dias', 730))])->rowCount();
    // 5. Famílias atingidas: anonimiza (os números do evento continuam)
    $r[] = 'famílias anonimizadas: ' . q("UPDATE familias SET responsavel='(anonimizado)', endereco=NULL, telefone=NULL, necessidades=NULL, anonimizado_em=? WHERE anonimizado_em IS NULL AND criado_em < ?",
        [agora(), dias_atras(ret('familias_dias', 1825))])->rowCount();
    // 6. Auditoria, e-mails enviados, pedidos de ajuda com localização
    $r[] = 'auditoria: ' . q('DELETE FROM auditoria WHERE criado_em < ?', [dias_atras(ret('auditoria_dias', 1825))])->rowCount();
    $r[] = 'e-mails: ' . q('DELETE FROM emails_saida WHERE criado_em < ?', [dias_atras(ret('emails_dias', 90))])->rowCount();
    $r[] = 'eventos de e-mail: ' . q('DELETE FROM webhook_eventos WHERE criado_em < ?', [dias_atras(ret('emails_dias', 90))])->rowCount();
    $r[] = 'avisos ao plantão: ' . q('DELETE FROM plantao_avisos WHERE criado_em < ?', [dias_atras(ret('emails_dias', 90))])->rowCount();
    $r[] = 'localização de "estou seguro": ' . q('UPDATE pedidos_ajuda SET lat=NULL, lng=NULL WHERE lat IS NOT NULL AND criado_em < ?', [dias_atras(ret('localizacao_resposta_dias', 365))])->rowCount();
    auditar('retencao', 'lgpd', null, mb_substr(implode('; ', $r), 0, 255), ['id' => null, 'nome' => 'Sistema']);
    return implode('; ', $r);
}
