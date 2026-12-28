<?php
declare(strict_types=1);

/**
 * Cadastros administrativos (Etapa 4): configurações editáveis pela tela, secretarias,
 * importação de bairros e áreas de risco (GeoJSON, KML e KMZ) e recálculo da localização dos avisos.
 */

/**
 * Valores do config que o coordenador pode mudar pela tela. Tudo o que não está aqui
 * (banco, chaves, ambiente, segurança) só muda no app/config.php.
 * chave => [grupo, rótulo, tipo, ajuda]
 */
const CONFIG_EDITAVEL = [
    'nome' => ['Identidade', 'Nome do sistema', 'texto', 'Aparece no topo de todas as telas e nos e-mails.'],
    'nome_curto' => ['Identidade', 'Nome curto', 'texto', 'Usado no ícone do celular.'],
    'orgao' => ['Identidade', 'Órgão responsável', 'texto', ''],
    'cidade' => ['Identidade', 'Cidade', 'texto', ''],
    'telefones.defesa_civil' => ['Telefones', 'Defesa Civil', 'tel', 'Botão de emergência de todas as telas.'],
    'telefones.bombeiros' => ['Telefones', 'Bombeiros', 'tel', ''],
    'telefones.samu' => ['Telefones', 'SAMU', 'tel', ''],
    'telefones.policia' => ['Telefones', 'Polícia Militar', 'tel', ''],
    'telefones.sms_idap' => ['Telefones', 'SMS do IDAP (Defesa Civil Alerta)', 'tel', 'Número para o morador se cadastrar no alerta oficial por SMS.'],
    'aviso_email' => ['Textos', 'Aviso nos e-mails de alerta', 'textarea', 'Lembra que o e-mail não é canal de emergência.'],
    'controlador' => ['LGPD', 'Controlador dos dados', 'texto', 'Órgão público responsável pelo tratamento.'],
    'encarregado.nome' => ['LGPD', 'Encarregado (nome ou setor)', 'texto', 'Hoje: Ouvidoria Municipal.'],
    'encarregado.email' => ['LGPD', 'E-mail do encarregado', 'email', 'Aparece na política de privacidade.'],
    'encarregado.telefone' => ['LGPD', 'Telefone do encarregado', 'tel', ''],
    'encarregado.endereco' => ['LGPD', 'Endereço para atendimento', 'texto', ''],
    'encarregado.ato' => ['LGPD', 'Ato de designação', 'texto', 'Ex.: Ato 0763/2026.'],
    'mostrar_areas_publico' => ['Regras', 'Mostrar as áreas de risco no mapa público', 'bool', ''],
    'duplicado_metros' => ['Regras', 'Distância para sugerir aviso repetido (metros)', 'int', ''],
    'agrupar_prioridade_alta' => ['Regras', 'Avisos somados que sobem o caso para prioridade alta', 'int', ''],
    'escalonamento_min' => ['Regras', 'Caso alto parado fica em destaque depois de (minutos)', 'int', ''],
    'chuva.limite_1h' => ['Regras', 'Chuva: limite em 1 hora (mm)', 'int', 'Só na demonstração, até integrar os pluviômetros do Cemaden.'],
    'chuva.limite_24h' => ['Regras', 'Chuva: limite em 24 horas (mm)', 'int', 'Só na demonstração, até integrar os pluviômetros do Cemaden.'],
    'chuva.limite_72h' => ['Regras', 'Chuva: limite em 72 horas (mm)', 'int', 'Só na demonstração, até integrar os pluviômetros do Cemaden.'],
    'validade_links_dias.abrigo' => ['Regras', 'Validade do link do ponto de apoio (dias)', 'int', ''],
    'validade_links_dias.secretaria' => ['Regras', 'Validade do link da secretaria (dias)', 'int', ''],
];

/** Raízes do config que podem ter valor salvo no banco (cfg() só consulta o banco para elas). */
function config_raizes_editaveis(): array
{
    static $r = null;
    return $r ??= array_unique(array_map(fn($k) => explode('.', $k)[0], array_keys(CONFIG_EDITAVEL)));
}

/** Aplica os valores salvos pela tela sobre o config do arquivo. Roda uma vez por requisição, sob demanda. */
function config_carregar_banco(): void
{
    if (!empty($GLOBALS['CFG_BANCO'])) return;
    $GLOBALS['CFG_BANCO'] = true;
    try { $linhas = q_all('SELECT chave, valor FROM configuracoes'); } catch (Throwable $e) { return; } // tabela ainda não criada
    foreach ($linhas as $l) {
        if (!isset(CONFIG_EDITAVEL[$l['chave']])) continue;
        $v = json_decode($l['valor'], true);
        $ref = &$GLOBALS['CFG'];
        foreach (explode('.', $l['chave']) as $p) { if (!isset($ref[$p]) || !is_array($ref)) $ref[$p] = null; $ref = &$ref[$p]; }
        $ref = $v;
        unset($ref);
    }
}

/** Salva um valor editável já validado. null apaga (volta ao valor do arquivo). */
function config_salvar(string $chave, $valor, int $usuarioId): void
{
    if (!isset(CONFIG_EDITAVEL[$chave])) throw new InvalidArgumentException('Configuração não editável.');
    if ($valor === null) { q('DELETE FROM configuracoes WHERE chave=?', [$chave]); return; }
    q('INSERT INTO configuracoes (chave,valor,atualizado_em,atualizado_por) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor), atualizado_em=VALUES(atualizado_em), atualizado_por=VALUES(atualizado_por)',
        [$chave, json_encode($valor, JSON_UNESCAPED_UNICODE), agora(), $usuarioId]);
}

/** Converte o texto do formulário para o tipo da configuração. Lança erro se inválido. */
function config_valor_do_form(string $chave, $bruto)
{
    $tipo = CONFIG_EDITAVEL[$chave][2];
    $s = trim((string) $bruto);
    switch ($tipo) {
        case 'bool': return (bool) $bruto;
        case 'int':
            if ($s === '' || !ctype_digit($s) || (int) $s < 1 || (int) $s > 100000) throw new InvalidArgumentException(CONFIG_EDITAVEL[$chave][1] . ': use um número inteiro maior que zero.');
            return (int) $s;
        case 'email':
            if ($s !== '' && !filter_var($s, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException(CONFIG_EDITAVEL[$chave][1] . ': e-mail inválido.');
            return $s;
        case 'tel':
            if ($s !== '' && !preg_match('/^[0-9 ()+\-]{3,20}$/', $s)) throw new InvalidArgumentException(CONFIG_EDITAVEL[$chave][1] . ': use só números.');
            return $s;
        default:
            if (in_array($chave, ['nome', 'nome_curto', 'orgao'], true) && $s === '') throw new InvalidArgumentException(CONFIG_EDITAVEL[$chave][1] . ' não pode ficar vazio.');
            return mb_substr($s, 0, $tipo === 'textarea' ? 600 : 160);
    }
}

/** Valor que vem do arquivo de config (sem o que foi salvo pela tela). */
function config_valor_arquivo(string $chave)
{
    static $arq = null;
    $arq ??= require $GLOBALS['CFG_ARQUIVO']; // o mesmo arquivo que o bootstrap carregou
    $v = $arq;
    foreach (explode('.', $chave) as $p) { if (!is_array($v) || !array_key_exists($p, $v)) return null; $v = $v[$p]; }
    return $v;
}

// ---------- Secretarias ----------

function secretarias(bool $soAtivas = true): array
{
    try { return q_all('SELECT * FROM secretarias' . ($soAtivas ? ' WHERE ativo=1' : '') . ' ORDER BY ordem, nome'); }
    catch (Throwable $e) { return array_map(fn($n) => ['id' => 0, 'nome' => $n, 'email' => null, 'ativo' => 1], SECRETARIAS); }
}

function secretaria_por_nome(string $nome): ?array
{
    foreach (secretarias() as $s) if ($s['nome'] === $nome) return $s;
    return null;
}

// ---------- Texto e identificadores ----------

function slug(string $s): string
{
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'ë' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string) $s, '-') ?: 'item';
}

/** Nome comparável (sem acento, caixa, espaço extra): "Barra de São João" == "BARRA DE SAO JOAO". */
function nome_comparavel(string $s): string { return slug($s); }

// ---------- Importação geográfica ----------

/** Campos em que costuma vir o nome do bairro/área nos arquivos oficiais. */
const GEO_CAMPOS_NOME = ['nome', 'name', 'nm_bairro', 'nome_bairro', 'bairro', 'nm_bai', 'nm_localidade', 'localidade', 'nome_area', 'area', 'title', 'titulo', 'label', 'descricao'];

/**
 * Lê um arquivo GeoJSON, KML ou KMZ e devolve os polígonos encontrados:
 * [['nome' => string, 'geometria' => ['type' => 'Polygon'|'MultiPolygon', 'coordinates' => ...], 'props' => array], ...]
 * Pontos e linhas são ignorados. Coordenadas precisam estar em graus (WGS84 / EPSG:4326).
 */
function geo_ler_arquivo(string $conteudo, string $nomeArquivo, string $campoNome = ''): array
{
    $ext = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));
    if ($ext === 'kmz' || str_starts_with($conteudo, "PK\x03\x04")) {
        if (!class_exists('ZipArchive')) throw new InvalidArgumentException('Este servidor não abre arquivos KMZ. Salve como KML no Google Earth e envie de novo.');
        $tmp = tempnam(sys_get_temp_dir(), 'kmz');
        file_put_contents($tmp, $conteudo);
        $z = new ZipArchive();
        if ($z->open($tmp) !== true) { @unlink($tmp); throw new InvalidArgumentException('Não foi possível abrir o KMZ.'); }
        $kml = null;
        for ($i = 0; $i < $z->numFiles; $i++) {
            $st = $z->statIndex($i);
            if ($st && str_ends_with(strtolower($st['name']), '.kml')) {
                if ($st['size'] > 20 * 1024 * 1024) break; // não descompacta arquivo gigante
                $kml = $z->getFromIndex($i); break;
            }
        }
        $z->close(); @unlink($tmp);
        if ($kml === null || $kml === false) throw new InvalidArgumentException('O KMZ não tem um arquivo KML dentro.');
        $conteudo = $kml; $ext = 'kml';
    }
    $t = ltrim($conteudo, "\xEF\xBB\xBF \t\r\n");
    $itens = ($ext === 'kml' || str_starts_with($t, '<')) ? geo_ler_kml($t) : geo_ler_geojson($t);
    foreach ($itens as $i => &$it) {
        $it['nome'] = geo_nome_do_item($it['props'], $campoNome) ?? ($it['nome'] ?: 'Sem nome ' . ($i + 1));
        $it['geometria'] = geo_normalizar($it['geometria']);
    }
    unset($it);
    $itens = array_values(array_filter($itens, fn($it) => $it['geometria'] !== null));
    if (!$itens) throw new InvalidArgumentException('Nenhum polígono encontrado no arquivo. Bairros e áreas precisam ser polígonos (pontos e linhas não servem).');
    return $itens;
}

function geo_nome_do_item(array $props, string $campo): ?string
{
    if ($campo !== '') { foreach ($props as $k => $v) if (strcasecmp((string) $k, $campo) === 0 && is_scalar($v) && trim((string) $v) !== '') return mb_substr(trim((string) $v), 0, 140); return null; }
    foreach (GEO_CAMPOS_NOME as $c) foreach ($props as $k => $v) if (strcasecmp((string) $k, $c) === 0 && is_scalar($v) && trim((string) $v) !== '') return mb_substr(trim(strip_tags((string) $v)), 0, 140);
    return null;
}

function geo_ler_geojson(string $txt): array
{
    $g = json_decode($txt, true);
    if (!is_array($g)) throw new InvalidArgumentException('O arquivo não é um GeoJSON válido.');
    if (isset($g['crs']['properties']['name']) && !preg_match('/4326|CRS84/i', (string) $g['crs']['properties']['name']))
        throw new InvalidArgumentException('O arquivo está em outra projeção (' . $g['crs']['properties']['name'] . '). Exporte em WGS84 (EPSG:4326) no QGIS e envie de novo.');
    $feats = match ($g['type'] ?? '') {
        'FeatureCollection' => $g['features'] ?? [],
        'Feature' => [$g],
        'Polygon', 'MultiPolygon', 'GeometryCollection' => [['type' => 'Feature', 'properties' => [], 'geometry' => $g]],
        default => throw new InvalidArgumentException('GeoJSON sem polígonos (tipo "' . ($g['type'] ?? '?') . '").'),
    };
    $out = [];
    foreach ($feats as $f) {
        $geo = $f['geometry'] ?? null;
        if (!$geo) continue;
        $out[] = ['nome' => '', 'props' => is_array($f['properties'] ?? null) ? $f['properties'] : [], 'geometria' => $geo];
    }
    return $out;
}

function geo_ler_kml(string $xml): array
{
    if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) throw new InvalidArgumentException('KML com DOCTYPE não é aceito.');
    $ant = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
    libxml_clear_errors(); libxml_use_internal_errors($ant);
    if (!$ok) throw new InvalidArgumentException('O arquivo não é um KML válido.');
    $xp = new DOMXPath($doc);
    $out = [];
    foreach ($xp->query('//*[local-name()="Placemark"]') as $pm) {
        $props = [];
        $nome = $xp->query('./*[local-name()="name"]', $pm)->item(0);
        if ($nome) $props['name'] = trim($nome->textContent);
        foreach ($xp->query('.//*[local-name()="Data"]', $pm) as $d) { $v = $xp->query('./*[local-name()="value"]', $d)->item(0); if ($v && $d instanceof DOMElement) $props[$d->getAttribute('name')] = trim($v->textContent); }
        foreach ($xp->query('.//*[local-name()="SimpleData"]', $pm) as $d) if ($d instanceof DOMElement) $props[$d->getAttribute('name')] = trim($d->textContent);
        $desc = $xp->query('./*[local-name()="description"]', $pm)->item(0);
        if ($desc) $props['descricao_kml'] = mb_substr(trim(strip_tags($desc->textContent)), 0, 255);
        $polis = [];
        foreach ($xp->query('.//*[local-name()="Polygon"]', $pm) as $pol) {
            $aneis = [];
            foreach ($xp->query('./*[local-name()="outerBoundaryIs"]//*[local-name()="coordinates"]', $pol) as $c) $aneis[] = geo_kml_coords($c->textContent);
            foreach ($xp->query('./*[local-name()="innerBoundaryIs"]//*[local-name()="coordinates"]', $pol) as $c) $aneis[] = geo_kml_coords($c->textContent);
            if ($aneis && count($aneis[0]) >= 4) $polis[] = $aneis;
        }
        if (!$polis) continue;
        $out[] = ['nome' => $props['name'] ?? '', 'props' => $props, 'geometria' => count($polis) === 1 ? ['type' => 'Polygon', 'coordinates' => $polis[0]] : ['type' => 'MultiPolygon', 'coordinates' => $polis]];
    }
    return $out;
}

function geo_kml_coords(string $txt): array
{
    $pts = [];
    foreach (preg_split('/\s+/', trim($txt)) as $tupla) {
        if ($tupla === '') continue;
        $p = explode(',', $tupla);
        if (count($p) >= 2) $pts[] = [(float) $p[0], (float) $p[1]];
    }
    return $pts;
}

/**
 * Deixa a geometria só com Polygon/MultiPolygon em 2D, anéis fechados e 6 casas decimais.
 * Recusa coordenadas fora de graus (arquivo em UTM, por exemplo).
 */
function geo_normalizar(array $g): ?array
{
    $polis = [];
    $tipo = $g['type'] ?? '';
    if ($tipo === 'Polygon') $polis = [$g['coordinates'] ?? []];
    elseif ($tipo === 'MultiPolygon') $polis = $g['coordinates'] ?? [];
    elseif ($tipo === 'GeometryCollection') { foreach ($g['geometries'] ?? [] as $sub) { $n = geo_normalizar($sub); if ($n) $polis = array_merge($polis, $n['type'] === 'Polygon' ? [$n['coordinates']] : $n['coordinates']); } }
    else return null;
    $limpos = [];
    foreach ($polis as $aneis) {
        $novo = [];
        foreach ((array) $aneis as $anel) {
            $pts = [];
            foreach ((array) $anel as $p) {
                if (!is_array($p) || count($p) < 2 || !is_numeric($p[0]) || !is_numeric($p[1])) continue;
                $lng = (float) $p[0]; $lat = (float) $p[1];
                if (abs($lng) > 180 || abs($lat) > 90) throw new InvalidArgumentException('As coordenadas não estão em graus (o arquivo parece estar em UTM ou SIRGAS em metros). Exporte em WGS84 (EPSG:4326) e envie de novo.');
                $pts[] = [round($lng, 6), round($lat, 6)];
            }
            if (count($pts) < 3) continue;
            if ($pts[0] !== end($pts)) $pts[] = $pts[0];
            if (count($pts) >= 4) $novo[] = $pts;
        }
        if ($novo) $limpos[] = $novo;
    }
    if (!$limpos) return null;
    return count($limpos) === 1 ? ['type' => 'Polygon', 'coordinates' => $limpos[0]] : ['type' => 'MultiPolygon', 'coordinates' => $limpos];
}

/** Centro do maior polígono (centroide pela área; média dos vértices se a área for zero). */
function geo_centroide(array $g): array
{
    $polis = $g['type'] === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates']];
    $melhor = null; $maior = -1.0;
    foreach ($polis as $aneis) {
        $anel = $aneis[0]; $a = 0.0; $cx = 0.0; $cy = 0.0;
        for ($i = 0, $n = count($anel) - 1; $i < $n; $i++) {
            [$x0, $y0] = $anel[$i]; [$x1, $y1] = $anel[$i + 1];
            $f = $x0 * $y1 - $x1 * $y0; $a += $f; $cx += ($x0 + $x1) * $f; $cy += ($y0 + $y1) * $f;
        }
        if (abs($a) > $maior) {
            $maior = abs($a);
            if (abs($a) < 1e-12) { $xs = array_column($anel, 0); $ys = array_column($anel, 1); $melhor = [array_sum($ys) / count($ys), array_sum($xs) / count($xs)]; }
            else $melhor = [$cy / (3 * $a), $cx / (3 * $a)];
        }
    }
    return ['lat' => round($melhor[0], 6), 'lng' => round($melhor[1], 6)];
}

function geo_vertices(array $g): int
{
    $n = 0;
    foreach ($g['type'] === 'MultiPolygon' ? $g['coordinates'] : [$g['coordinates']] as $aneis) foreach ($aneis as $anel) $n += count($anel);
    return $n;
}

/** Distância (km) do centro do polígono ao centro do mapa da cidade: serve para avisar de arquivo errado. */
function geo_distancia_cidade_km(array $g): float
{
    $c = geo_centroide($g);
    return distancia_m($c['lat'], $c['lng'], (float) cfg('mapa.lat'), (float) cfg('mapa.lng')) / 1000;
}

/**
 * Compara o que veio no arquivo com o que já está cadastrado (pelo nome) e devolve o plano:
 * cada item ganha 'acao' (criar|atualizar), 'id_existente', 'vertices', 'longe' (km, se > 60).
 */
function geo_planejar(array $itens, string $tabela): array
{
    $existentes = [];
    foreach (q_all("SELECT id, nome FROM `$tabela`") as $r) $existentes[nome_comparavel($r['nome'])] = (int) $r['id'];
    $vistos = [];
    foreach ($itens as &$it) {
        $k = nome_comparavel($it['nome']);
        $it['duplicado_no_arquivo'] = isset($vistos[$k]); $vistos[$k] = true;
        $it['id_existente'] = $existentes[$k] ?? null;
        $it['acao'] = $it['id_existente'] ? 'atualizar' : 'criar';
        $it['vertices'] = geo_vertices($it['geometria']);
        $d = geo_distancia_cidade_km($it['geometria']);
        $it['longe'] = $d > 60 ? round($d) : null;
    }
    unset($it);
    return $itens;
}

/** Grava o plano de importação. Itens repetidos no arquivo são juntados num MultiPolygon. */
function geo_gravar_bairros(array $plano, string $fonte): array
{
    $n = ['criados' => 0, 'atualizados' => 0];
    foreach (geo_juntar_repetidos($plano) as $it) {
        $c = geo_centroide($it['geometria']); $gj = json_encode($it['geometria']);
        if ($it['id_existente']) {
            q('UPDATE bairros SET geojson=?, lat=?, lng=?, ilustrativo=0, fonte=?, atualizado_em=? WHERE id=?', [$gj, $c['lat'], $c['lng'], $fonte, agora(), $it['id_existente']]);
            $n['atualizados']++;
        } else {
            q_ins('INSERT INTO bairros (nome,slug,geojson,lat,lng,ilustrativo,fonte,atualizado_em) VALUES (?,?,?,?,?,0,?,?)', [mb_substr($it['nome'], 0, 100), slug_unico('bairros', $it['nome']), $gj, $c['lat'], $c['lng'], $fonte, agora()]);
            $n['criados']++;
        }
    }
    return $n;
}

function geo_gravar_areas(array $plano, string $fonte, string $tipo, string $nivel): array
{
    $n = ['criados' => 0, 'atualizados' => 0];
    foreach (geo_juntar_repetidos($plano) as $it) {
        $gj = json_encode($it['geometria']); $c = geo_centroide($it['geometria']);
        $bairro = detectar_bairro($c['lat'], $c['lng']);
        $desc = mb_substr((string) ($it['props']['descricao_kml'] ?? $it['props']['descricao'] ?? ''), 0, 255);
        if ($it['id_existente']) {
            q('UPDATE areas_risco SET geojson=?, bairro_id=?, ilustrativo=0, fonte=?, atualizado_em=? WHERE id=?', [$gj, $bairro, $fonte, agora(), $it['id_existente']]);
            $n['atualizados']++;
        } else {
            q_ins('INSERT INTO areas_risco (nome,slug,tipo,nivel,bairro_id,geojson,descricao,ilustrativo,ativo,fonte,atualizado_em) VALUES (?,?,?,?,?,?,?,0,1,?,?)',
                [mb_substr($it['nome'], 0, 140), slug_unico('areas_risco', $it['nome']), $tipo, $nivel, $bairro, $gj, $desc, $fonte, agora()]);
            $n['criados']++;
        }
    }
    return $n;
}

function geo_juntar_repetidos(array $plano): array
{
    $por = [];
    foreach ($plano as $it) {
        $k = nome_comparavel($it['nome']);
        if (!isset($por[$k])) { $por[$k] = $it; continue; }
        $a = $por[$k]['geometria']; $b = $it['geometria'];
        $lista = array_merge($a['type'] === 'Polygon' ? [$a['coordinates']] : $a['coordinates'], $b['type'] === 'Polygon' ? [$b['coordinates']] : $b['coordinates']);
        $por[$k]['geometria'] = ['type' => 'MultiPolygon', 'coordinates' => $lista];
    }
    return array_values($por);
}

function slug_unico(string $tabela, string $nome): string
{
    $base = mb_substr(slug($nome), 0, 90); $s = $base; $i = 2;
    while (q_val("SELECT id FROM `$tabela` WHERE slug=?", [$s])) $s = $base . '-' . $i++;
    return $s;
}

/**
 * Recalcula bairro, área de risco e prioridade dos avisos depois de trocar os polígonos.
 * Por padrão só os abertos; os encerrados guardam o que valia na época.
 */
function recalcular_localizacao_avisos(bool $todos = false): array
{
    $sql = 'SELECT id, lat, lng, bairro_id, area_risco_id FROM avisos' . ($todos ? '' : " WHERE status IN ('" . implode("','", STATUS_ABERTOS) . "')");
    $mud = ['bairro' => 0, 'area' => 0, 'total' => 0];
    foreach (q_all($sql) as $a) {
        $mud['total']++;
        $b = detectar_bairro((float) $a['lat'], (float) $a['lng']);
        $ar = detectar_area((float) $a['lat'], (float) $a['lng']);
        $arId = $ar ? (int) $ar['id'] : null;
        if ($b !== ($a['bairro_id'] === null ? null : (int) $a['bairro_id'])) $mud['bairro']++;
        if ($arId !== ($a['area_risco_id'] === null ? null : (int) $a['area_risco_id'])) $mud['area']++;
        q('UPDATE avisos SET bairro_id=?, area_risco_id=? WHERE id=?', [$b, $arId, $a['id']]);
    }
    return $mud;
}

// ---------- Listas fixas usadas nos formulários ----------

const TIPOS_AREA = ['deslizamento' => 'Deslizamento', 'inundacao' => 'Inundação', 'alagamento' => 'Alagamento', 'erosao' => 'Erosão / ressaca'];
const NIVEIS_AREA = ['muito_alto' => 'Muito alto', 'alto' => 'Alto', 'medio' => 'Médio'];
const TIPOS_MODELO = ['chuva' => 'Chuva', 'rio' => 'Rio subindo', 'deslizamento' => 'Deslizamento', 'evacuacao' => 'Evacuação', 'ressaca' => 'Ressaca', 'vento' => 'Ventania', 'informativo' => 'Informativo'];
const ICONES_CATEGORIA = ['cat-rachadura' => 'Rachadura', 'cat-barranco' => 'Barranco', 'cat-arvore' => 'Árvore', 'cat-rio' => 'Rio', 'cat-alagamento' => 'Alagamento',
    'cat-bueiro' => 'Bueiro', 'cat-erosao' => 'Erosão', 'cat-outro' => 'Outro', 'cat-ajuda' => 'Pedido de ajuda'];

/** Pasta (fora do public) onde fica o arquivo já lido, entre a prévia e a confirmação da importação. */
function pasta_importacoes(): string
{
    $p = APP_ROOT . '/storage/importacoes';
    if (!is_dir($p)) @mkdir($p, 0750, true);
    foreach (glob($p . '/*.json') ?: [] as $f) if (filemtime($f) < time() - 86400) @unlink($f);
    return $p;
}

/** Tabelas que apontam para um bairro (para não apagar bairro em uso). */
function bairro_em_uso(int $id): array
{
    $uso = [];
    foreach (q_all("SELECT TABLE_NAME t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='bairro_id'") as $r) {
        $n = (int) q_val('SELECT COUNT(*) FROM `' . $r['t'] . '` WHERE bairro_id=?', [$id]);
        if ($n) $uso[$r['t']] = $n;
    }
    return $uso;
}
