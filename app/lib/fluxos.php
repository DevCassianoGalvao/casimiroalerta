<?php
declare(strict_types=1);

/*
 * Etapa 6: laudo selado, FIDE, moderação, página de crise estática.
 */

// ---------------------------------------------------------------------------
// Laudo de vistoria selado
// ---------------------------------------------------------------------------
// Ao salvar a vistoria, o laudo é "selado": tudo o que aparece na impressão é
// copiado para vistorias.conteudo (JSON) e o SHA-256 desse texto vai para
// vistorias.hash. O laudo é sempre mostrado a partir dessa cópia, então mudar o
// caso depois não muda o laudo. Cada selo leva o hash do selo anterior
// ("anterior"), formando uma corrente: alterar um laudo no banco quebra a
// conferência dele e a do seguinte (tools/verificar_laudos.php).
// Correção não edita: gera nova versão (substitui_id) com motivo.

const LAUDO_ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function laudo_codigo_novo(): string
{
    $c = '';
    for ($i = 0; $i < 12; $i++) $c .= LAUDO_ALFABETO[random_int(0, strlen(LAUDO_ALFABETO) - 1)];
    return substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4);
}

function laudo_codigo_normalizar(string $c): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c));
    return strlen($c) === 12 ? substr($c, 0, 4) . '-' . substr($c, 4, 4) . '-' . substr($c, 8, 4) : '';
}

function laudo_json(array $d): string
{
    return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
}

/** SHA-256 de uma foto do caso: o gravado no envio ou, se faltar, o do arquivo. */
function foto_sha256(array $f): ?string
{
    if (!empty($f['sha256'])) return $f['sha256'];
    if (str_starts_with((string) $f['arquivo'], 'ilus:')) return hash('sha256', (string) $f['arquivo']);
    $p = pasta_fotos() . '/' . basename((string) $f['arquivo']);
    return is_file($p) ? hash_file('sha256', $p) : null;
}

/** Sela a vistoria (uma vez só). Devolve a linha atualizada. */
function laudo_selar(int $vistoriaId): array
{
    $v = q_row('SELECT * FROM vistorias WHERE id=?', [$vistoriaId]);
    if (!$v) throw new RuntimeException('Vistoria não encontrada.');
    if ($v['hash']) return $v;
    if ((int) q_val("SELECT GET_LOCK('casimiro_laudo_selo', 10)") !== 1) throw new RuntimeException('Não foi possível selar o laudo agora. Tente de novo.');
    try {
        $v = q_row('SELECT * FROM vistorias WHERE id=?', [$vistoriaId]);
        if ($v['hash']) return $v;
        $a = q_row('SELECT * FROM avisos WHERE id=?', [$v['aviso_id']]);
        $c = categoria((int) $a['categoria_id']);
        $area = $a['area_risco_id'] ? q_val('SELECT nome FROM areas_risco WHERE id=?', [$a['area_risco_id']]) : null;
        $ant = $v['substitui_id'] ? q_row('SELECT numero,versao FROM vistorias WHERE id=?', [$v['substitui_id']]) : null;
        $quando = $v['criado_em'] ?: agora();
        if ($ant) {
            $base = preg_replace('/-v\d+$/', '', (string) $ant['numero']);
            $numero = $base . '-v' . (int) $v['versao'];
        } else {
            $ano = substr($quando, 0, 4);
            $n = (int) q_val("SELECT COUNT(*) FROM vistorias WHERE numero LIKE ? AND substitui_id IS NULL", ["LV-$ano-%"]) + 1;
            do { $numero = sprintf('LV-%s-%05d', $ano, $n++); } while (q_val('SELECT 1 FROM vistorias WHERE numero=?', [$numero]));
        }
        do { $codigo = laudo_codigo_novo(); } while (q_val('SELECT 1 FROM vistorias WHERE codigo=?', [$codigo]));
        $fotos = [];
        foreach (q_all('SELECT id,arquivo,origem,sha256 FROM aviso_fotos WHERE aviso_id=? ORDER BY origem DESC,id', [$a['id']]) as $f) {
            $fotos[] = ['id' => (int) $f['id'], 'origem' => $f['origem'], 'sha256' => foto_sha256($f)];
        }
        $anterior = q_val('SELECT hash FROM vistorias WHERE hash IS NOT NULL ORDER BY selado_em DESC, id DESC LIMIT 1');
        $agora = agora();
        $doc = [
            'tipo' => 'laudo_vistoria', 'formato' => 1,
            'numero' => $numero, 'versao' => (int) $v['versao'], 'codigo' => $codigo,
            'substitui' => $ant['numero'] ?? null, 'motivo_retificacao' => $v['motivo_retificacao'],
            'orgao' => (string) cfg('orgao'), 'cidade' => (string) cfg('cidade'), 'sistema' => (string) cfg('nome'),
            'caso' => [
                'protocolo' => $a['protocolo'], 'categoria' => $c['nome'], 'bairro' => bairro_nome((int) $a['bairro_id']),
                'endereco' => (string) $a['endereco'], 'lat' => round((float) $a['lat'], 5), 'lng' => round((float) $a['lng'], 5),
                'area_risco' => $area, 'recebido_em' => $a['criado_em'], 'origem' => $a['origem'],
                'prioridade' => PRIORIDADES[$a['prioridade']] ?? $a['prioridade'], 'relato' => (string) $a['descricao'],
            ],
            'vistoria' => [
                'realizada_em' => $quando, 'checklist' => json_decode_arr($v['checklist']), 'laudo' => (string) $v['laudo'],
                'decisao' => $v['decisao'], 'decisao_rotulo' => STATUS[$v['decisao']] ?? $v['decisao'],
            ],
            'assinatura' => [
                'nome' => $v['assinatura_nome'], 'matricula' => (string) $v['assinatura_matricula'], 'usuario_id' => (int) $v['agente_id'],
                'tipo' => 'eletronica_simples', 'em' => $quando,
            ],
            'fotos' => $fotos,
            'selado_em' => $agora,
            'anterior' => $anterior ?: null,
        ];
        $conteudo = laudo_json($doc);
        $hash = hash('sha256', $conteudo);
        q('UPDATE vistorias SET numero=?, codigo=?, conteudo=?, hash=?, selado_em=? WHERE id=? AND hash IS NULL', [$numero, $codigo, $conteudo, $hash, $agora, $vistoriaId]);
        auditar('laudo_selar', 'vistorias', $vistoriaId, $numero . ' ' . substr($hash, 0, 16));
    } finally {
        q("SELECT RELEASE_LOCK('casimiro_laudo_selo')");
    }
    return q_row('SELECT * FROM vistorias WHERE id=?', [$vistoriaId]);
}

/**
 * Confere um laudo selado. Devolve ['ok' => bool, 'problemas' => [...], 'fotos' => [id => 'ok'|'alterada'|'indisponivel']].
 */
function laudo_conferir(array $v): array
{
    $prob = []; $fotos = [];
    if (!$v['hash'] || !$v['conteudo']) return ['ok' => false, 'problemas' => ['Laudo ainda não selado.'], 'fotos' => []];
    if (!hash_equals((string) $v['hash'], hash('sha256', (string) $v['conteudo']))) $prob[] = 'O conteúdo do laudo não confere com o hash gravado.';
    $doc = json_decode((string) $v['conteudo'], true) ?: [];
    if (($doc['numero'] ?? null) !== $v['numero'] || ($doc['codigo'] ?? null) !== $v['codigo']) $prob[] = 'Número ou código do laudo não confere.';
    foreach ($doc['fotos'] ?? [] as $f) {
        $linha = q_row('SELECT arquivo,sha256 FROM aviso_fotos WHERE id=?', [$f['id']]);
        if (!$linha) { $fotos[$f['id']] = 'indisponivel'; continue; }
        $atual = str_starts_with((string) $linha['arquivo'], 'ilus:') ? hash('sha256', (string) $linha['arquivo'])
            : (is_file(pasta_fotos() . '/' . basename((string) $linha['arquivo'])) ? hash_file('sha256', pasta_fotos() . '/' . basename((string) $linha['arquivo'])) : null);
        if ($atual === null) $fotos[$f['id']] = 'indisponivel';
        elseif ($f['sha256'] && !hash_equals((string) $f['sha256'], $atual)) { $fotos[$f['id']] = 'alterada'; $prob[] = 'Uma foto do laudo foi alterada depois do selo.'; }
        else $fotos[$f['id']] = 'ok';
    }
    return ['ok' => !$prob, 'problemas' => array_values(array_unique($prob)), 'fotos' => $fotos];
}

/** Confere a corrente de todos os laudos. Devolve a lista de problemas (vazia = tudo certo). */
function laudos_conferir_corrente(): array
{
    $prob = []; $ant = null; $n = 0;
    $st = db()->query('SELECT id,numero,codigo,conteudo,hash FROM vistorias WHERE hash IS NOT NULL ORDER BY selado_em, id');
    while ($v = $st->fetch()) {
        $n++;
        if (!hash_equals((string) $v['hash'], hash('sha256', (string) $v['conteudo']))) $prob[] = "{$v['numero']}: conteúdo não confere com o hash.";
        $doc = json_decode((string) $v['conteudo'], true) ?: [];
        if (($doc['anterior'] ?? null) !== $ant) $prob[] = "{$v['numero']}: a corrente está quebrada (o selo anterior não confere).";
        $ant = $v['hash'];
    }
    return ['total' => $n, 'problemas' => $prob];
}

// ---------------------------------------------------------------------------
// Moderação
// ---------------------------------------------------------------------------

/** Relato do morador como pode ser mostrado (respeita a moderação). */
function aviso_relato(array $a): string
{
    return !empty($a['descricao_oculta']) ? 'Relato oculto pela moderação.' : (string) $a['descricao'];
}

/** Fotos do caso que podem ser mostradas fora da tela de moderação. */
function fotos_visiveis(int $avisoId, ?string $origem = null): array
{
    return $origem
        ? q_all('SELECT id,arquivo,origem FROM aviso_fotos WHERE aviso_id=? AND oculta=0 AND origem=? ORDER BY id', [$avisoId, $origem])
        : q_all('SELECT id,arquivo,origem FROM aviso_fotos WHERE aviso_id=? AND oculta=0 ORDER BY origem DESC, id', [$avisoId]);
}

// ---------------------------------------------------------------------------
// FIDE (apoio ao preenchimento no S2iD)
// ---------------------------------------------------------------------------

/** Códigos COBRADE mais prováveis no município. Confira no S2iD antes de lançar. */
const COBRADE = [
    '1.3.2.1.4' => 'Chuvas intensas',
    '1.2.1.0.0' => 'Inundações',
    '1.2.2.0.0' => 'Enxurradas',
    '1.2.3.0.0' => 'Alagamentos',
    '1.1.3.2.1' => 'Deslizamentos de solo e/ou rocha',
    '1.1.3.3.1' => 'Corridas de massa (solo/lama)',
    '1.1.3.1.1' => 'Quedas, tombamentos e rolamentos (blocos)',
    '1.1.4.1.0' => 'Erosão costeira/marinha',
    '1.1.4.2.0' => 'Erosão de margem fluvial',
    '1.3.2.1.5' => 'Vendaval',
    '1.3.2.1.3' => 'Granizo',
];

const FIDE_CAMPOS = [
    'cobrade' => ['Classificação (COBRADE)', 'texto'],
    'data_ocorrencia' => ['Data da ocorrência', 'data'],
    'area' => ['Área afetada', 'texto'],
    'descricao' => ['Descrição do evento (causas e efeitos)', 'longo'],
    'mortos' => ['Mortos', 'num'], 'feridos' => ['Feridos', 'num'], 'enfermos' => ['Enfermos', 'num'],
    'desaparecidos' => ['Desaparecidos', 'num'], 'outros_afetados' => ['Outros afetados', 'num'],
    'saude_danificadas' => ['Instalações de saúde danificadas', 'num'], 'saude_destruidas' => ['Instalações de saúde destruídas', 'num'],
    'ensino_danificadas' => ['Instalações de ensino danificadas', 'num'], 'ensino_destruidas' => ['Instalações de ensino destruídas', 'num'],
    'ambientais' => ['Danos ambientais', 'longo'],
    'prejuizo_publico' => ['Prejuízos econômicos públicos (R$ e serviços afetados)', 'longo'],
    'prejuizo_privado' => ['Prejuízos econômicos privados (R$ e setores)', 'longo'],
    'informante_nome' => ['Informante: nome', 'texto'], 'informante_cargo' => ['Informante: cargo', 'texto'], 'informante_telefone' => ['Informante: telefone', 'texto'],
];

function fide_dados(string $ev): array
{
    $d = json_decode_arr(q_val('SELECT dados FROM eventos_fide WHERE evento=?', [$ev]));
    $out = [];
    foreach (FIDE_CAMPOS as $k => [, $tipo]) $out[$k] = $tipo === 'num' ? (int) ($d[$k] ?? 0) : (string) ($d[$k] ?? '');
    return $out;
}

function fide_salvar(string $ev, array $entrada, array $u): void
{
    $out = [];
    foreach (FIDE_CAMPOS as $k => [, $tipo]) {
        $v = $entrada[$k] ?? '';
        if ($tipo === 'num') $out[$k] = max(0, min(1000000, (int) $v));
        elseif ($tipo === 'data') $out[$k] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : '';
        else $out[$k] = mb_substr(trim((string) $v), 0, $tipo === 'longo' ? 3000 : 200);
    }
    q('INSERT INTO eventos_fide (evento,dados,atualizado_em,atualizado_por) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE dados=VALUES(dados), atualizado_em=VALUES(atualizado_em), atualizado_por=VALUES(atualizado_por)',
        [mb_substr($ev, 0, 120), json_encode($out, JSON_UNESCAPED_UNICODE), agora(), $u['id']]);
}

/** Bairros afetados pelo evento (famílias e danos cadastrados). */
function fide_bairros(string $ev): array
{
    return array_column(q_all('SELECT DISTINCT b.nome FROM bairros b WHERE b.id IN (SELECT bairro_id FROM familias WHERE evento=? UNION SELECT bairro_id FROM danos WHERE evento=?) ORDER BY b.nome', [$ev, $ev]), 'nome');
}

// ---------------------------------------------------------------------------
// Página de crise estática
// ---------------------------------------------------------------------------
// Em pico de acesso, o PHP e o banco são o gargalo. A página public/crise.html é
// um HTML puro gerado sempre que algo do modo crise muda (e conferido pelo cron a
// cada minuto). O servidor entrega o arquivo sem rodar PHP nem consultar o banco.

function crise_estatica_caminho(): string
{
    return (string) cfg('crise_estatica.arquivo', APP_ROOT . '/public/crise.html');
}

function crise_estatica_assinatura(): string
{
    $c = crise_estado();
    $pts = q_all('SELECT id,nome,tipo,endereco,capacidade,ocupacao,telefone,atualizado_em FROM pontos_apoio ORDER BY id');
    $ints = q_all('SELECT id,tipo,nome,motivo FROM interdicoes WHERE ativa=1 ORDER BY id');
    $al = array_map(fn($a) => [$a['id'], $a['nivel'], $a['assunto']], alertas_ativos());
    return md5(json_encode([$c, $pts, $ints, $al, cfg('nome'), cfg('telefones')]));
}

/** Gera a página se algo mudou (ou se $forcar). Devolve true se gravou. */
function crise_estatica_gerar(bool $forcar = false): bool
{
    if (!cfg('crise_estatica.ativo', true)) return false;
    require_once APP_ROOT . '/app/api/publico.php';
    $assin = crise_estatica_assinatura();
    $arq = crise_estatica_caminho();
    if (!$forcar && meta_get('crise_estatica_assinatura') === $assin && is_file($arq)) return false;
    $html = crise_estatica_html();
    $tmp = $arq . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $html) === false) { error_log('[casimiro-alerta] não foi possível gravar ' . $arq); return false; }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $arq)) { @unlink($tmp); return false; }
    meta_set('crise_estatica_assinatura', $assin);
    meta_set('crise_estatica_em', agora());
    return true;
}

/** Chamado depois de qualquer mudança do modo crise; nunca derruba a requisição. */
function crise_estatica_atualizar(): void
{
    try { crise_estatica_gerar(); } catch (Throwable $e) { error_log('[casimiro-alerta] crise estática: ' . $e->getMessage()); }
}

function crise_estatica_html(): string
{
    $c = crise_estado();
    $ativo = (bool) $c['ativo'];
    $pts = q_all('SELECT nome,tipo,endereco,capacidade,ocupacao,telefone,atualizado_em FROM pontos_apoio ORDER BY tipo, nome');
    $ints = q_all('SELECT tipo,nome,motivo FROM interdicoes WHERE ativa=1 ORDER BY tipo, nome');
    $alertas = alertas_ativos();
    $site = rtrim(url_abs(''), '/') . '/';
    $tel = cfg('telefones');
    $sit = ['vagas' => 'Com vagas', 'quase' => 'Quase lotado', 'lotado' => 'Lotado'];
    $tipos = ['abrigo' => 'Abrigos', 'apoio' => 'Pontos de apoio', 'doacao' => 'Pontos de doação'];
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    ob_start();
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="120">
<title><?= $h($ativo ? $c['titulo'] : 'Situação na cidade') ?> · <?= $h(cfg('nome')) ?></title>
<meta name="robots" content="noindex">
<style>
body{margin:0;font:17px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#111;background:#fff}
.faixa{background:#b3261e;color:#fff;padding:10px 16px;font-weight:700;text-align:center}.faixa a{color:#fff}
.topo{padding:20px 16px;color:#fff}.n-vermelho{background:#8c1d18}.n-laranja{background:#c2410c}.n-amarelo{background:#a16207}.n-informativo{background:#1e3a8a}.n-normal{background:#1e3a8a}
main{max-width:760px;margin:0 auto;padding:0 16px 40px}h1{margin:0 0 6px;font-size:1.6rem}h2{font-size:1.2rem;margin:28px 0 8px;border-bottom:2px solid #ddd;padding-bottom:4px}
ul{padding-left:20px}li{margin:6px 0}.peq{font-size:.9rem;color:#444}.tag{display:inline-block;padding:1px 8px;border-radius:9px;font-size:.85rem;font-weight:700;border:1px solid currentColor}
.vagas{color:#166534}.quase{color:#a16207}.lotado{color:#b3261e}.btn{display:inline-block;background:#1e3a8a;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;font-weight:700}
</style></head><body>
<div class="faixa">Emergência: ligue <a href="tel:199">199</a> (Defesa Civil) ou <a href="tel:193">193</a> (Bombeiros). Alerta oficial por SMS: envie seu CEP para <?= $h($tel['sms_idap'] ?? '40199') ?>.</div>
<div class="topo n-<?= $h($ativo ? $c['nivel'] : 'normal') ?>"><main style="padding-bottom:0">
<?php if ($ativo): ?>
  <h1><?= $h($c['titulo']) ?></h1>
  <p style="font-size:1.1rem"><?= nl2br($h($c['texto'])) ?></p>
<?php else: ?>
  <h1>Sem situação de emergência ativa</h1>
  <p>Não há modo crise ligado agora. Em risco imediato, ligue 199 ou 193.</p>
<?php endif; ?>
  <p class="peq" style="color:#fff">Atualizado em <?= $h(data_br(agora())) ?>. Esta página se atualiza sozinha a cada 2 minutos.</p>
</main></div>
<main>
<?php if ($alertas): ?>
  <h2>Alertas em vigor</h2>
  <ul><?php foreach ($alertas as $a): ?><li><strong><?= $h(NIVEIS[$a['nivel']] ?? $a['nivel']) ?>:</strong> <?= $h($a['assunto']) ?><?= $a['bairros'] ? ' <span class="peq">(' . $h(implode(', ', $a['bairros'])) . ')</span>' : ' <span class="peq">(cidade toda)</span>' ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($ativo): foreach ($tipos as $t => $rot): $lista = array_filter($pts, fn($p) => $p['tipo'] === $t); if (!$lista) continue; ?>
  <h2><?= $h($rot) ?></h2>
  <ul><?php foreach ($lista as $p): $s = lotacao_situacao((int) $p['capacidade'], (int) $p['ocupacao']); ?>
    <li><strong><?= $h($p['nome']) ?></strong><?php if ($t !== 'doacao'): ?> <span class="tag <?= $s ?>"><?= $h($sit[$s]) ?></span><?php endif; ?><br>
      <span class="peq"><?= $h($p['endereco']) ?><?= $p['telefone'] ? ' · tel. ' . $h($p['telefone']) : '' ?><?= $t !== 'doacao' && (int) $p['capacidade'] ? ' · ' . (int) $p['ocupacao'] . ' de ' . (int) $p['capacidade'] . ' pessoas' : '' ?></span></li>
  <?php endforeach; ?></ul>
<?php endforeach; endif; ?>
<?php if ($ativo && $ints): ?>
  <h2>Ruas interditadas e rotas</h2>
  <ul><?php foreach ($ints as $i): ?><li><strong><?= $i['tipo'] === 'rota' ? 'Rota de fuga' : 'Interditado' ?>:</strong> <?= $h($i['nome']) ?><?= $i['motivo'] ? ' <span class="peq">(' . $h($i['motivo']) . ')</span>' : '' ?></li><?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($ativo && trim((string) ($c['doar'] ?? '')) !== ''): ?><h2>Como doar</h2><p><?= nl2br($h($c['doar'])) ?></p><?php endif; ?>
<?php if ($ativo && trim((string) ($c['voluntario'] ?? '')) !== ''): ?><h2>Quero ser voluntário</h2><p><?= nl2br($h($c['voluntario'])) ?></p><?php endif; ?>
  <h2>Mais informações</h2>
  <p><a class="btn" href="<?= $h($site) ?>">Abrir o site completo (mapa e avisos)</a></p>
  <p class="peq"><?= $h(cfg('orgao')) ?> · <?= $h(cfg('cidade')) ?>. Versão leve para momentos de muito acesso.</p>
</main></body></html>
<?php
    return (string) ob_get_clean();
}

// ---------------------------------------------------------------------------
// Provedor de mapas
// ---------------------------------------------------------------------------
// Em desenvolvimento, os blocos do OpenStreetMap (tile.openstreetmap.org). A política
// de uso do OSM não permite tráfego de produção de um serviço público com pico de
// acesso: em produção use um provedor contratado (MapTiler, Stadia, Carto etc.) ou
// um servidor de blocos próprio. A chave vai para o navegador (é assim em todos os
// provedores): restrinja-a ao domínio no painel do provedor.

function mapa_provedor(): array
{
    $p = cfg('mapa_provedor');
    if (!is_array($p) || empty($p['url'])) {
        $p = ['url' => (string) cfg('mapa_tiles', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
              'atribuicao' => '&copy; colaboradores do <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'];
    }
    $url = str_replace('{chave}', rawurlencode((string) ($p['chave'] ?? '')), (string) $p['url']);
    return ['url' => $url, 'atribuicao' => (string) ($p['atribuicao'] ?? ''), 'max_zoom' => (int) ($p['max_zoom'] ?? 19), 'subdominios' => (string) ($p['subdominios'] ?? 'abc')];
}

/** true quando a produção ainda usa os blocos públicos do OSM (não permitido para esse uso). */
function mapa_usa_osm_publico(): bool
{
    return str_contains(mapa_provedor()['url'], 'tile.openstreetmap.org');
}
