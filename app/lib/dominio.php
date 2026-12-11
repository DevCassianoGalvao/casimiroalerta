<?php
declare(strict_types=1);

const STATUS = [
    'novo' => 'Novo', 'em_analise' => 'Em análise', 'equipe_a_caminho' => 'Equipe a caminho', 'vistoriado' => 'Vistoriado',
    'interditado' => 'Interditado', 'monitorar' => 'Em monitoramento', 'sem_risco' => 'Sem risco',
    'encaminhado' => 'Encaminhado a outro órgão', 'encerrado' => 'Encerrado', 'agrupado' => 'Somado a outro caso',
];
const STATUS_ABERTOS = ['novo', 'em_analise', 'equipe_a_caminho', 'vistoriado', 'interditado', 'monitorar', 'encaminhado'];
const PRIORIDADES = ['alta' => 'Alta', 'media' => 'Média', 'monitorar' => 'Monitorar'];
const NIVEIS = ['informativo' => 'Informativo', 'amarelo' => 'Atenção', 'laranja' => 'Alerta', 'vermelho' => 'Máximo'];
const STATUS_PUBLICO = [
    'novo' => 'Aviso recebido pela Defesa Civil.',
    'em_analise' => 'Estamos analisando o seu aviso.',
    'equipe_a_caminho' => 'Uma equipe da Defesa Civil está a caminho do local.',
    'vistoriado' => 'A equipe fez a vistoria no local.',
    'interditado' => 'O local foi interditado por segurança.',
    'monitorar' => 'O local ficará em monitoramento pela Defesa Civil.',
    'sem_risco' => 'A vistoria não encontrou risco no local.',
    'encaminhado' => 'O caso foi encaminhado a outro órgão da Prefeitura.',
    'encerrado' => 'Caso encerrado.',
];
const SECRETARIAS = ['Obras', 'Meio Ambiente', 'Serviços Públicos', 'Saúde', 'Assistência Social', 'Trânsito'];

function categorias(): array
{
    static $c = null;
    return $c ??= q_all('SELECT * FROM categorias ORDER BY ordem');
}
function categoria(int $id): ?array { foreach (categorias() as $c) if ((int) $c['id'] === $id) return $c; return null; }
function categoria_slug(string $slug): ?array { foreach (categorias() as $c) if ($c['slug'] === $slug) return $c; return null; }

function bairros(): array
{
    static $b = null;
    return $b ??= q_all('SELECT id,nome,slug,geojson,lat,lng FROM bairros ORDER BY nome');
}
function bairro_nome(?int $id): string
{
    foreach (bairros() as $b) if ((int) $b['id'] === $id) return $b['nome'];
    return '—';
}
function areas_risco(): array
{
    static $a = null;
    return $a ??= q_all('SELECT * FROM areas_risco ORDER BY nome');
}

function detectar_bairro(float $lat, float $lng): ?int
{
    foreach (bairros() as $b) if (geojson_contem($b['geojson'], $lat, $lng)) return (int) $b['id'];
    $melhor = null; $dmin = 8000.0; // até 8 km do centro de um bairro
    foreach (bairros() as $b) {
        $d = distancia_m($lat, $lng, (float) $b['lat'], (float) $b['lng']);
        if ($d < $dmin) { $dmin = $d; $melhor = (int) $b['id']; }
    }
    return $melhor;
}
function detectar_area(float $lat, float $lng): ?array
{
    foreach (areas_risco() as $a) if (geojson_contem($a['geojson'], $lat, $lng)) return $a;
    return null;
}

function subir_prioridade(string $p): string { return $p === 'monitorar' ? 'media' : 'alta'; }

/** E1: aviso dentro de área de risco mapeada sobe um nível de prioridade. */
function calcular_prioridade(array $cat, ?array $area, int $agrupados = 1): string
{
    $p = $cat['prioridade_padrao'];
    if ($area) $p = subir_prioridade($p);
    if ($agrupados >= (int) cfg('agrupar_prioridade_alta', 3)) $p = 'alta';
    return $p;
}

function protocolo_novo(): string
{
    $n = (int) q_val('SELECT COALESCE(MAX(id),0)+1 FROM avisos');
    return 'CA-' . date('Y') . '-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
}

function registrar(int $avisoId, string $acao, string $detalhe = '', bool $publico = false, ?array $u = null, ?string $autor = null, ?string $quando = null): void
{
    q('INSERT INTO aviso_historico (aviso_id,usuario_id,autor,acao,detalhe,publico,criado_em) VALUES (?,?,?,?,?,?,?)',
        [$avisoId, $u['id'] ?? null, $autor ?? ($u['nome'] ?? 'Sistema'), $acao, mb_substr($detalhe, 0, 500), $publico ? 1 : 0, $quando ?? agora()]);
}

function buscar_duplicado(int $categoriaId, float $lat, float $lng): ?array
{
    $raio = (float) cfg('duplicado_metros', 150);
    $in = implode(',', array_map(fn($s) => "'$s'", STATUS_ABERTOS));
    $melhor = null; $dmin = $raio + 1;
    foreach (q_all("SELECT id,protocolo,lat,lng,descricao,criado_em FROM avisos WHERE categoria_id=? AND caso_pai_id IS NULL AND status IN ($in) AND ABS(lat-?)<0.01 AND ABS(lng-?)<0.01", [$categoriaId, $lat, $lng]) as $a) {
        $d = distancia_m($lat, $lng, (float) $a['lat'], (float) $a['lng']);
        if ($d <= $raio && $d < $dmin) { $dmin = $d; $melhor = $a + ['distancia' => (int) round($d)]; }
    }
    return $melhor;
}

function recalcular_grupo(int $paiId): void
{
    $pai = q_row('SELECT * FROM avisos WHERE id=?', [$paiId]);
    if (!$pai) return;
    $n = 1 + (int) q_val('SELECT COUNT(*) FROM avisos WHERE caso_pai_id=?', [$paiId]);
    if ($n >= (int) cfg('agrupar_prioridade_alta', 3) && $pai['prioridade'] !== 'alta') {
        q('UPDATE avisos SET prioridade="alta", atualizado_em=? WHERE id=?', [agora(), $paiId]);
        registrar($paiId, 'prioridade', "Prioridade subiu para alta: $n avisos de moradores no mesmo local.", false);
    }
}

/**
 * Cria um aviso. $d: categoria_id, lat, lng, descricao, endereco, nome, telefone, email, origem,
 * operador (array), simulacao_id, somar_ao (id do caso), auto_somar (bool), fotos (arquivos), criado_em, prioridade (força).
 */
function criar_aviso(array $d): array
{
    $cat = categoria((int) $d['categoria_id']);
    if (!$cat) throw new InvalidArgumentException('Categoria inválida.');
    $lat = (float) $d['lat']; $lng = (float) $d['lng'];
    $bairro = detectar_bairro($lat, $lng);
    $area = detectar_area($lat, $lng);
    $quando = $d['criado_em'] ?? agora();
    $pai = null;
    if (!empty($d['somar_ao'])) $pai = q_row('SELECT * FROM avisos WHERE id=? AND caso_pai_id IS NULL', [(int) $d['somar_ao']]);
    elseif (!empty($d['auto_somar'])) { $dup = buscar_duplicado((int) $cat['id'], $lat, $lng); if ($dup) $pai = q_row('SELECT * FROM avisos WHERE id=?', [$dup['id']]); }

    $prio = $d['prioridade'] ?? calcular_prioridade($cat, $area);
    $status = $pai ? 'agrupado' : 'novo';
    $id = q_ins('INSERT INTO avisos (protocolo,token,categoria_id,bairro_id,area_risco_id,lat,lng,endereco,descricao,nome,telefone,email,prioridade,status,origem,operador_id,caso_pai_id,simulacao_id,criado_em,atualizado_em)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [protocolo_novo(), token(16), $cat['id'], $bairro, $area['id'] ?? null, $lat, $lng, mb_substr((string) ($d['endereco'] ?? ''), 0, 200),
         mb_substr((string) ($d['descricao'] ?? ''), 0, 2000), mb_substr((string) ($d['nome'] ?? ''), 0, 120) ?: null,
         mb_substr((string) ($d['telefone'] ?? ''), 0, 30) ?: null, mb_substr((string) ($d['email'] ?? ''), 0, 160) ?: null,
         $prio, $status, $d['origem'] ?? 'web', $d['operador']['id'] ?? null, $pai['id'] ?? null, $d['simulacao_id'] ?? null, $quando, $quando]);
    foreach ($d['fotos'] ?? [] as $f) q('INSERT INTO aviso_fotos (aviso_id,arquivo,origem,criado_em) VALUES (?,?,?,?)', [$id, $f, 'morador', $quando]);
    $origem = ['web' => 'pelo site', 'telefone' => 'por telefone (registrado pela Defesa Civil)', 'crise' => 'pelo modo crise', 'simulacao' => 'pela simulação'][$d['origem'] ?? 'web'] ?? '';
    registrar($id, 'criado', "Aviso recebido $origem.", true, $d['operador'] ?? null, ($d['operador'] ?? null) ? null : 'Morador', $quando);
    if ($area) registrar($id, 'area_risco', 'Local dentro de área de risco mapeada: ' . $area['nome'] . '. Prioridade elevada.', false, null, 'Sistema', $quando);
    if ($pai) {
        registrar($id, 'somado', 'Somado ao caso ' . $pai['protocolo'] . '.', true, null, 'Sistema', $quando);
        registrar((int) $pai['id'], 'somado', 'Novo aviso de morador somado ao caso (' . $id . ').', false, null, 'Sistema', $quando);
        recalcular_grupo((int) $pai['id']);
    }
    return q_row('SELECT * FROM avisos WHERE id=?', [$id]);
}

/** Muda o status, registra no histórico e marca a primeira resposta. */
function mudar_status(array $aviso, string $novo, ?array $u, string $detalhe = '', ?string $autor = null): void
{
    if (!isset(STATUS[$novo]) || $aviso['status'] === $novo) return;
    $now = agora();
    $set = 'status=?, atualizado_em=?'; $p = [$novo, $now];
    if (!$aviso['primeira_resposta_em'] && $aviso['status'] === 'novo') { $set .= ', primeira_resposta_em=?'; $p[] = $now; }
    if (in_array($novo, ['encerrado', 'sem_risco'], true)) { $set .= ', encerrado_em=?'; $p[] = $now; }
    $p[] = $aviso['id'];
    q("UPDATE avisos SET $set WHERE id=?", $p);
    registrar((int) $aviso['id'], 'status', 'Status: ' . STATUS[$aviso['status']] . ' → ' . STATUS[$novo] . ($detalhe ? ". $detalhe" : ''), false, $u, $autor);
    registrar((int) $aviso['id'], 'status_publico', STATUS_PUBLICO[$novo] ?? STATUS[$novo], true, $u, $autor);
}

function espera_min(array $a): int
{
    $fim = $a['primeira_resposta_em'] ?: agora();
    return max(0, (int) floor((strtotime($fim) - strtotime($a['criado_em'])) / 60));
}
function tempo_rel(?string $dt): string
{
    if (!$dt) return '—';
    $s = max(0, time() - strtotime($dt));
    if ($s < 60) return 'agora há pouco';
    if ($s < 3600) return 'há ' . floor($s / 60) . ' min';
    if ($s < 86400) return 'há ' . floor($s / 3600) . ' h';
    return 'há ' . floor($s / 86400) . ' d';
}
function dur(int $min): string
{
    if ($min < 60) return $min . ' min';
    if ($min < 1440) return floor($min / 60) . ' h ' . ($min % 60 ? ($min % 60) . ' min' : '');
    return floor($min / 1440) . ' d ' . floor(($min % 1440) / 60) . ' h';
}
function data_br(?string $dt, bool $hora = true): string
{
    return $dt ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime($dt)) : '—';
}

function crise_estado(): array
{
    return q_row('SELECT * FROM crise WHERE id=1') ?: ['ativo' => 0, 'nivel' => 'laranja', 'titulo' => '', 'texto' => ''];
}

function foto_url(string $arquivo): string
{
    if (str_starts_with($arquivo, 'ilus:')) return url('assets/img/cat/' . preg_replace('/[^a-z0-9_-]/', '', substr($arquivo, 5)) . '.svg');
    return url('uploads/avisos/' . rawurlencode($arquivo));
}

function json_decode_arr(?string $s): array { $a = json_decode((string) $s, true); return is_array($a) ? $a : []; }

function log_acesso(array $u, string $recurso, ?int $id = null, string $detalhe = ''): void
{
    q('INSERT INTO log_acesso (usuario_id,usuario_nome,recurso,registro_id,detalhe,ip,criado_em) VALUES (?,?,?,?,?,?,?)',
        [$u['id'], $u['nome'], $recurso, $id, mb_substr($detalhe, 0, 200), ip_cliente(), agora()]);
}
