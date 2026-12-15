<?php
declare(strict_types=1);

/** Versão instalada (arquivo VERSION na raiz; ver CHANGELOG.md). */
function versao_sistema(): string
{
    $v = @file_get_contents(APP_ROOT . '/VERSION');
    return $v === false ? 'desconhecida' : trim($v);
}

/*
 * Checagens de saúde para monitoramento (public/saude.php e tela Envios).
 * Cada checagem devolve ['ok' | 'alerta' | 'falha', mensagem].
 * "falha" = o serviço está quebrado (HTTP 503); "alerta" = funciona, mas precisa de atenção.
 */

function saude_checagens(): array
{
    $c = [];
    $exec = function (string $nome, callable $f) use (&$c) {
        try { $c[$nome] = $f(); } catch (Throwable $e) { $c[$nome] = ['falha', 'erro: ' . mb_substr($e->getMessage(), 0, 140)]; }
    };
    $exec('banco', function () { $t = microtime(true); q_val('SELECT 1'); return ['ok', 'responde em ' . round((microtime(true) - $t) * 1000) . ' ms']; });
    $exec('migracoes', function () { $p = migracoes_pendentes(); return $p ? ['falha', count($p) . ' migração(ões) pendente(s): rode php tools/migrar.php'] : ['ok', 'em dia']; });
    $exec('cron', function () {
        $u = q_val('SELECT MAX(ultima_em) FROM rotinas');
        if (!$u) return ['falha', 'nunca rodou'];
        $min = (int) floor((time() - strtotime((string) $u)) / 60);
        return $min > 10 ? ['falha', "parado há $min min"] : ['ok', "rodou há $min min"];
    });
    $exec('fila_emails', function () {
        $atras = (int) q_val("SELECT COUNT(*) FROM emails_saida WHERE status='pendente' AND criado_em < ?", [date('Y-m-d H:i:s', time() - 900)]);
        $alerta = (int) q_val("SELECT COUNT(*) FROM alerta_envios WHERE status='fila' AND criado_em < ?", [date('Y-m-d H:i:s', time() - 900)]);
        $n = $atras + $alerta;
        return $n > 0 ? ['alerta', "$n e-mail(s) esperando há mais de 15 min"] : ['ok', 'sem atraso'];
    });
    $exec('fotos', function () { $d = pasta_fotos(); return is_dir($d) && is_writable($d) ? ['ok', 'pasta gravável'] : ['falha', 'pasta de fotos sem permissão de escrita']; });
    $exec('disco', function () {
        $livre = @disk_free_space(APP_ROOT);
        if ($livre === false) return ['ok', 'não medido'];
        $gb = $livre / 1073741824;
        return $gb < 1 ? ['falha', sprintf('%.1f GB livres', $gb)] : ($gb < 5 ? ['alerta', sprintf('%.1f GB livres', $gb)] : ['ok', sprintf('%.0f GB livres', $gb)]);
    });
    $exec('integridade', function () {
        $r = json_decode((string) meta_get('integridade'), true);
        if (!$r) return ['ok', 'ainda não conferida (rotina diária)'];
        if ($r['problemas']) return ['falha', count($r['problemas']) . ' problema(s) nos laudos ou na auditoria: rode tools/verificar_integridade.php'];
        return ['ok', "conferida em {$r['em']}: {$r['laudos']} laudos, {$r['auditoria']} registros de auditoria"];
    });
    $exec('backup', function () {
        if (!cfg('backup.ativo', false)) return [em_producao() ? 'alerta' : 'ok', 'backup automático desligado'];
        $u = meta_get('ultimo_backup');
        if (!$u) return ['alerta', 'nenhum backup ainda'];
        $h = (int) floor((time() - strtotime($u)) / 3600);
        if ($h > 26) return ['alerta', "último backup há $h h"];
        $cp = json_decode((string) meta_get('backup_copia'), true);
        if (trim((string) cfg('backup.copia_externa', '')) === '') { if (em_producao()) return ['alerta', "último backup há $h h, sem cópia externa automática (backup.copia_externa)"]; }
        elseif (!$cp || empty($cp['ok'])) return ['alerta', 'a cópia externa do último backup falhou' . ($cp ? ': ' . mb_substr((string) $cp['saida'], 0, 120) : '')];
        if (!empty(crise_estado()['ativo'])) {
            $c = meta_get('ultimo_backup_crise');
            $min = $c ? (int) floor((time() - strtotime($c)) / 60) : null;
            $lim = (int) ceil(max(600, (int) cfg('backup.intervalo_crise', 3600)) / 60) * 2;
            if ($min === null || $min > $lim) return ['alerta', 'modo crise ligado e sem backup de crise recente' . ($min !== null ? " (há $min min)" : '')];
            return ['ok', "último backup há $h h; de crise há $min min"];
        }
        return ['ok', "último backup há $h h"];
    });
    $exec('crise_estatica', function () {
        if (!cfg('crise_estatica.ativo', true)) return ['ok', 'desligada'];
        $a = crise_estatica_caminho();
        return (is_file($a) ? is_writable($a) : is_writable(dirname($a))) ? ['ok', 'gravável'] : ['alerta', 'sem permissão para gravar ' . basename($a)];
    });
    $exec('email', function () {
        if (email_motor() !== 'brevo') return [em_producao() ? 'falha' : 'ok', 'motor simulado'];
        $falta = email_pronto_para_enviar();
        return $falta ? ['falha', $falta] : ['ok', 'Brevo configurado'];
    });
    $exec('mapa', fn() => em_producao() && mapa_usa_osm_publico() ? ['ok', 'OpenStreetMap público (decisão do projeto; trocar por mapa_provedor se houver bloqueio)'] : ['ok', 'provedor configurado']);
    $exec('seguranca', function () {
        $p = [];
        if (em_producao() && !https_ativo()) $p[] = 'sem HTTPS';
        if (em_producao() && cfg('debug')) $p[] = 'debug ligado';
        if (em_producao() && (string) cfg('chave_app', '') === '') $p[] = 'chave_app vazia';
        return $p ? ['falha', implode('; ', $p)] : ['ok', 'ok'];
    });
    return $c;
}

/** Resumo: 'ok' se tudo ok, 'falha' se alguma falhou, senão 'alerta'. */
function saude_status(array $c): string
{
    $s = array_column($c, 0);
    return in_array('falha', $s, true) ? 'falha' : (in_array('alerta', $s, true) ? 'alerta' : 'ok');
}
