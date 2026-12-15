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

function categorias(bool $recarregar = false): array
{
    static $c = null;
    if ($recarregar) $c = null;
    return $c ??= q_all('SELECT * FROM categorias ORDER BY ordem, nome');
}
/** Categorias que o morador e o operador podem escolher num aviso novo (sem as desativadas e sem o pedido de ajuda da crise). */
function categorias_para_aviso(): array
{
    return array_values(array_filter(categorias(), fn($c) => (int) ($c['ativo'] ?? 1) === 1 && $c['slug'] !== 'pedido-ajuda'));
}
function categoria(int $id): ?array { foreach (categorias() as $c) if ((int) $c['id'] === $id) return $c; return null; }
function categoria_slug(string $slug): ?array { foreach (categorias() as $c) if ($c['slug'] === $slug) return $c; return null; }

function bairros(bool $recarregar = false): array
{
    static $b = null;
    if ($recarregar) $b = null;
    return $b ??= q_all('SELECT id,nome,slug,geojson,lat,lng FROM bairros ORDER BY nome');
}
function bairro_nome(?int $id): string
{
    foreach (bairros() as $b) if ((int) $b['id'] === $id) return $b['nome'];
    return '—';
}
function areas_risco(bool $recarregar = false): array
{
    static $a = null;
    if ($recarregar) $a = null;
    return $a ??= q_all('SELECT * FROM areas_risco WHERE ativo=1 ORDER BY nome');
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
/** Área de risco que contém o ponto. Se houver sobreposição, vale a de maior grau de risco. */
function detectar_area(float $lat, float $lng): ?array
{
    $grau = ['muito_alto' => 3, 'alto' => 2, 'medio' => 1];
    $melhor = null;
    foreach (areas_risco() as $a) {
        if (!geojson_contem($a['geojson'], $lat, $lng)) continue;
        if (!$melhor || ($grau[$a['nivel']] ?? 0) > ($grau[$melhor['nivel']] ?? 0)) $melhor = $a;
    }
    return $melhor;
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
    $cif = fn($v, int $max) => cifrar(mb_substr(trim((string) $v), 0, $max) ?: null); // contato do morador fica cifrado
    $id = q_ins('INSERT INTO avisos (protocolo,token,categoria_id,bairro_id,area_risco_id,lat,lng,endereco,descricao,nome,telefone,email,prioridade,status,origem,operador_id,caso_pai_id,simulacao_id,criado_em,atualizado_em,dispositivo)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [protocolo_novo(), token(16), $cat['id'], $bairro, $area['id'] ?? null, $lat, $lng, mb_substr((string) ($d['endereco'] ?? ''), 0, 200),
         mb_substr((string) ($d['descricao'] ?? ''), 0, 2000), $cif($d['nome'] ?? '', 120), $cif($d['telefone'] ?? '', 30), $cif($d['email'] ?? '', 160),
         $prio, $status, $d['origem'] ?? 'web', $d['operador']['id'] ?? null, $pai['id'] ?? null, $d['simulacao_id'] ?? null, $quando, $quando, $d['dispositivo'] ?? null]);
    registrar_fotos($id, $d['fotos'] ?? [], 'morador', $quando);
    $origem = ['web' => 'pelo site', 'telefone' => 'por telefone (registrado pela Defesa Civil)', 'crise' => 'pelo modo crise', 'simulacao' => 'pela simulação'][$d['origem'] ?? 'web'] ?? '';
    registrar($id, 'criado', "Aviso recebido $origem.", true, $d['operador'] ?? null, ($d['operador'] ?? null) ? null : 'Morador', $quando);
    if ($area) registrar($id, 'area_risco', 'Local dentro de área de risco mapeada: ' . $area['nome'] . '. Prioridade elevada.', false, null, 'Sistema', $quando);
    if ($pai) {
        registrar($id, 'somado', 'Somado ao caso ' . $pai['protocolo'] . '.', true, null, 'Sistema', $quando);
        registrar((int) $pai['id'], 'somado', 'Novo aviso de morador somado ao caso (' . $id . ').', false, null, 'Sistema', $quando);
        recalcular_grupo((int) $pai['id']);
    }
    $novo = q_row('SELECT * FROM avisos WHERE id=?', [$id]);
    // Plantão: caso novo de prioridade alta, ou caso que subiu para alta ao somar avisos (uma vez por caso).
    $alvo = $pai ? q_row('SELECT * FROM avisos WHERE id=?', [$pai['id']]) : $novo;
    if ($alvo['prioridade'] === 'alta' && empty($d['simulacao_id']) && !in_array($alvo['status'], ['encerrado', 'sem_risco'], true)) plantao_notificar($alvo, 'novo');
    return $novo;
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
    if (!in_array($novo, ['novo', 'agrupado'], true)) aviso_notificar_morador($aviso, 'A situação do seu aviso mudou:', STATUS_PUBLICO[$novo] ?? STATUS[$novo]);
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

/**
 * Link da foto. Fotos reais ficam fora da pasta pública: o link é assinado (HMAC) e vale por algumas horas.
 * Só gera o link quem já tem acesso à página (painel, link do morador, link da secretaria).
 */
/** Data de validade de um link sem login (abrigo, secretaria). Prazos no config. */
function link_expira(string $tipo): string
{
    $dias = (int) cfg('validade_links_dias.' . $tipo, $tipo === 'abrigo' ? 30 : 60);
    return date('Y-m-d H:i:s', time() + max(1, $dias) * 86400);
}

/** Código de consulta do protocolo: quem só tem o número precisa dele para ver o andamento. Derivado do token secreto. */
function protocolo_codigo(string $token): string
{
    $alf = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $h = hash('sha256', 'consulta|' . $token, true);
    $c = '';
    for ($i = 0; $i < 6; $i++) $c .= $alf[ord($h[$i]) % strlen($alf)];
    return $c;
}

/** Identificador do aparelho (cookie aleatório). Devolve o hash, que é o que fica gravado. */
function dispositivo_id(): string
{
    $c = (string) ($_COOKIE['ca_d'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $c)) {
        $c = bin2hex(random_bytes(16));
        if (PHP_SAPI !== 'cli' && !headers_sent()) setcookie('ca_d', $c, ['expires' => time() + 365 * 86400, 'path' => base() ?: '/', 'secure' => https_ativo(), 'httponly' => true, 'samesite' => 'Lax']);
        $_COOKIE['ca_d'] = $c;
    }
    return hash('sha256', 'disp|' . $c);
}

/** Aparelho com avisos falsos recentes fica impedido de enviar pelo site (ainda pode ligar 199). */
function dispositivo_bloqueado(string $disp): bool
{
    $n = (int) q_val('SELECT COUNT(*) FROM avisos WHERE dispositivo=? AND trote=1 AND criado_em > ?', [$disp, date('Y-m-d H:i:s', time() - 90 * 86400)]);
    return $n >= (int) cfg('trotes_para_bloquear', 2);
}

/** Cadastra pessoa que precisa de ajuda para sair de casa. Dados cifrados (dado de saúde = sensível). */
function vulneravel_inserir(array $d, string $origem): int
{
    $c = fn(string $k, int $max) => cifrar(mb_substr(trim((string) ($d[$k] ?? '')), 0, $max) ?: null);
    return q_ins('INSERT INTO vulneraveis (nome,endereco,bairro_id,necessidade,contato,telefone,observacao,cadastrado_por,criado_em,revisado_em) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [cifrar(mb_substr(trim((string) ($d['nome'] ?? '')), 0, 120) ?: 'Sem nome'), $c('endereco', 200), (int) ($d['bairro_id'] ?? 0) ?: null,
         in_array($d['necessidade'] ?? '', ['acamado', 'idoso_sozinho', 'deficiencia', 'outro'], true) ? $d['necessidade'] : 'outro',
         $c('contato', 120), $c('telefone', 30), $c('observacao', 300), $origem, agora(), agora()]);
}

/** Descadastro: apaga o e-mail (inscrição e histórico de envios) e guarda só um hash para não reenviar. */
function inscrito_descadastrar(array $i): void
{
    $h = email_hash((string) $i['email']);
    q('INSERT IGNORE INTO descadastros (email_hash, criado_em) VALUES (?,?)', [$h, agora()]);
    q('UPDATE alerta_envios SET email=? WHERE inscrito_id=?', ['descadastrado', $i['id']]);
    q('DELETE FROM inscrito_bairros WHERE inscrito_id=?', [$i['id']]);
    q('DELETE FROM inscritos WHERE id=?', [$i['id']]);
}

function email_hash(string $email): string { return hash_hmac('sha256', strtolower(trim($email)), chave_app()); }

function foto_url(string $arquivo, int $validadeSeg = 4 * 3600): string
{
    if (str_starts_with($arquivo, 'ilus:')) return url('assets/img/cat/' . preg_replace('/[^a-z0-9_-]/', '', substr($arquivo, 5)) . '.svg');
    $exp = (intdiv(time(), 600) * 600) + $validadeSeg; // arredonda para o navegador aproveitar o cache
    return url('foto.php?f=' . rawurlencode($arquivo) . '&e=' . $exp . '&s=' . foto_assinatura($arquivo, $exp));
}

function foto_assinatura(string $arquivo, int $exp): string
{
    return substr(hash_hmac('sha256', 'foto|' . $arquivo . '|' . $exp, chave_app()), 0, 32);
}

function json_decode_arr(?string $s): array { $a = json_decode((string) $s, true); return is_array($a) ? $a : []; }

