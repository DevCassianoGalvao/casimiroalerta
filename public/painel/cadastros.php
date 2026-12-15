<?php
/** Cadastros administrativos (coordenador): categorias, bairros, áreas de risco, modelos de alerta, secretarias e configurações. */
require __DIR__ . '/../../app/bootstrap.php';
$eu = exigir_login(['coordenador']);
const ABAS = ['categorias' => ['Categorias', 'alert'], 'bairros' => ['Bairros', 'map'], 'areas' => ['Áreas de risco', 'pin'], 'modelos' => ['Modelos de alerta', 'mail'],
    'secretarias' => ['Secretarias', 'send'], 'config' => ['Configurações', 'edit']];
$aba = isset(ABAS[$_GET['aba'] ?? '']) ? $_GET['aba'] : 'categorias';
$id = (int) ($_GET['id'] ?? 0);
$erro = null;
$volta = fn(string $a, int $i = 0, string $extra = '') => url('painel/cadastros.php?aba=' . $a . ($i ? '&id=' . $i : '') . $extra);
$txt = fn(string $k, int $max) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = (string) ($_POST['acao'] ?? '');
    $pid = (int) ($_POST['id'] ?? 0);
    try {
        switch ($acao) {
            // ---------- Categorias ----------
            case 'cat_salvar':
                $nome = $txt('nome', 100);
                if (mb_strlen($nome) < 3) throw new InvalidArgumentException('Informe o nome da categoria.');
                $prio = (string) ($_POST['prioridade_padrao'] ?? '');
                if (!isset(PRIORIDADES[$prio])) throw new InvalidArgumentException('Escolha a prioridade.');
                $ic = (string) ($_POST['icone'] ?? '');
                if (!isset(ICONES_CATEGORIA[$ic])) throw new InvalidArgumentException('Escolha o ícone.');
                $chk = array_values(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 160), preg_split('/\R/', (string) ($_POST['checklist'] ?? ''))), fn($l) => $l !== ''));
                $dados = [$nome, $prio, $ic, $txt('orientacao', 255), json_encode(array_slice($chk, 0, 20), JSON_UNESCAPED_UNICODE), (int) ($_POST['ordem'] ?? 0)];
                if ($pid) {
                    $c = q_row('SELECT * FROM categorias WHERE id=?', [$pid]);
                    if (!$c) throw new InvalidArgumentException('Categoria não encontrada.');
                    $ativo = $c['slug'] === 'pedido-ajuda' ? 1 : (int) !empty($_POST['ativo']);
                    q('UPDATE categorias SET nome=?, prioridade_padrao=?, icone=?, orientacao=?, checklist=?, ordem=?, ativo=?, atualizado_em=? WHERE id=?', [...$dados, $ativo, agora(), $pid]);
                } else {
                    $pid = q_ins('INSERT INTO categorias (slug,nome,prioridade_padrao,icone,orientacao,checklist,ordem,ativo,atualizado_em) VALUES (?,?,?,?,?,?,?,1,?)', [slug_unico('categorias', $nome), ...$dados, agora()]);
                }
                auditar('cadastro_categoria', 'categorias', $pid, $nome);
                flash('Categoria salva.'); redirecionar($volta('categorias', $pid));
            case 'cat_excluir':
                $c = q_row('SELECT * FROM categorias WHERE id=?', [$pid]);
                if (!$c) throw new InvalidArgumentException('Categoria não encontrada.');
                if (in_array($c['slug'], ['pedido-ajuda', 'outro'], true)) throw new InvalidArgumentException('Esta categoria é usada pelo sistema e não pode ser apagada.');
                if ((int) q_val('SELECT COUNT(*) FROM avisos WHERE categoria_id=?', [$pid])) throw new InvalidArgumentException('Há avisos nesta categoria. Desative-a em vez de apagar: o histórico continua.');
                q('DELETE FROM categorias WHERE id=?', [$pid]);
                auditar('cadastro_categoria_apagar', 'categorias', $pid, $c['nome']);
                flash('Categoria apagada.'); redirecionar($volta('categorias'));

            // ---------- Bairros ----------
            case 'bairro_salvar':
                $nome = $txt('nome', 100);
                if (mb_strlen($nome) < 2) throw new InvalidArgumentException('Informe o nome do bairro.');
                if (q_val('SELECT id FROM bairros WHERE nome=? AND id<>?', [$nome, $pid])) throw new InvalidArgumentException('Já existe um bairro com esse nome.');
                q('UPDATE bairros SET nome=?, atualizado_em=? WHERE id=?', [$nome, agora(), $pid]);
                auditar('cadastro_bairro', 'bairros', $pid, $nome);
                flash('Bairro salvo.'); redirecionar($volta('bairros', $pid));
            case 'bairro_excluir':
                $b = q_row('SELECT * FROM bairros WHERE id=?', [$pid]);
                if (!$b) throw new InvalidArgumentException('Bairro não encontrado.');
                if ($uso = bairro_em_uso($pid)) throw new InvalidArgumentException('O bairro está em uso (' . implode(', ', array_map(fn($t, $n) => "$t: $n", array_keys($uso), $uso)) . '). Para trocar o limite, importe o arquivo novo com o mesmo nome.');
                q('DELETE FROM bairros WHERE id=?', [$pid]);
                auditar('cadastro_bairro_apagar', 'bairros', $pid, $b['nome']);
                flash('Bairro apagado.'); redirecionar($volta('bairros'));

            // ---------- Áreas de risco ----------
            case 'area_salvar':
                $a = q_row('SELECT * FROM areas_risco WHERE id=?', [$pid]);
                if (!$a) throw new InvalidArgumentException('Área não encontrada.');
                $nome = $txt('nome', 140);
                if (mb_strlen($nome) < 3) throw new InvalidArgumentException('Informe o nome da área.');
                $tipo = (string) ($_POST['tipo'] ?? ''); $nivel = (string) ($_POST['nivel'] ?? '');
                if (!isset(TIPOS_AREA[$tipo]) || !isset(NIVEIS_AREA[$nivel])) throw new InvalidArgumentException('Escolha o tipo e o grau de risco.');
                $bid = (int) ($_POST['bairro_id'] ?? 0) ?: null;
                q('UPDATE areas_risco SET nome=?, tipo=?, nivel=?, bairro_id=?, descricao=?, ativo=?, atualizado_em=? WHERE id=?', [$nome, $tipo, $nivel, $bid, $txt('descricao', 255), (int) !empty($_POST['ativo']), agora(), $pid]);
                auditar('cadastro_area', 'areas_risco', $pid, "$nome · $tipo · $nivel");
                flash('Área salva.'); redirecionar($volta('areas', $pid));
            case 'area_excluir':
                $a = q_row('SELECT * FROM areas_risco WHERE id=?', [$pid]);
                if (!$a) throw new InvalidArgumentException('Área não encontrada.');
                if ((int) q_val('SELECT COUNT(*) FROM avisos WHERE area_risco_id=?', [$pid])) throw new InvalidArgumentException('Há avisos ligados a esta área. Desative-a em vez de apagar: o histórico continua.');
                q('DELETE FROM areas_risco WHERE id=?', [$pid]);
                auditar('cadastro_area_apagar', 'areas_risco', $pid, $a['nome']);
                flash('Área apagada.'); redirecionar($volta('areas'));

            // ---------- Importação ----------
            case 'geo_ler':
                $alvo = ($_POST['alvo'] ?? '') === 'areas' ? 'areas' : 'bairros';
                $f = $_FILES['arquivo'] ?? null;
                if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Escolha o arquivo (GeoJSON, KML ou KMZ).');
                if ($f['size'] > 15 * 1024 * 1024) throw new InvalidArgumentException('Arquivo maior que 15 MB. Simplifique a geometria no QGIS antes de enviar.');
                $nomeArq = basename((string) $f['name']);
                if (!preg_match('/\.(geojson|json|kml|kmz)$/i', $nomeArq)) throw new InvalidArgumentException('Use um arquivo .geojson, .json, .kml ou .kmz.');
                $itens = geo_ler_arquivo((string) file_get_contents($f['tmp_name']), $nomeArq, $txt('campo_nome', 60));
                if (count($itens) > 500) throw new InvalidArgumentException('O arquivo tem mais de 500 polígonos. Separe por tipo antes de importar.');
                $plano = geo_planejar($itens, $alvo === 'areas' ? 'areas_risco' : 'bairros');
                $tipo = (string) ($_POST['tipo'] ?? 'deslizamento'); $nivel = (string) ($_POST['nivel'] ?? 'alto');
                if ($alvo === 'areas' && (!isset(TIPOS_AREA[$tipo]) || !isset(NIVEIS_AREA[$nivel]))) throw new InvalidArgumentException('Escolha o tipo e o grau de risco das áreas.');
                $tk = bin2hex(random_bytes(12));
                $fonte = mb_substr(trim($txt('fonte', 100) ?: $nomeArq), 0, 100) . ' · ' . date('d/m/Y');
                file_put_contents(pasta_importacoes() . "/$tk.json", json_encode(['alvo' => $alvo, 'plano' => $plano, 'fonte' => $fonte, 'tipo' => $tipo, 'nivel' => $nivel, 'arquivo' => $nomeArq, 'usuario' => (int) $eu['id']]));
                $_SESSION['importacoes'][$tk] = true;
                redirecionar($volta($alvo, 0, '&importar=' . $tk));
            case 'geo_gravar':
                $tk = preg_replace('/[^a-f0-9]/', '', (string) ($_POST['tk'] ?? ''));
                $arq = pasta_importacoes() . "/$tk.json";
                if (!$tk || empty($_SESSION['importacoes'][$tk]) || !is_file($arq)) throw new InvalidArgumentException('A prévia expirou. Envie o arquivo de novo.');
                $imp = json_decode((string) file_get_contents($arq), true);
                $n = $imp['alvo'] === 'areas' ? geo_gravar_areas($imp['plano'], $imp['fonte'], $imp['tipo'], $imp['nivel']) : geo_gravar_bairros($imp['plano'], $imp['fonte']);
                @unlink($arq); unset($_SESSION['importacoes'][$tk]);
                bairros(true); areas_risco(true);
                $msg = "Importação concluída: {$n['criados']} criado(s), {$n['atualizados']} atualizado(s).";
                if (!empty($_POST['recalcular'])) { $r = recalcular_localizacao_avisos(); $msg .= " Avisos abertos conferidos: {$r['total']} ({$r['bairro']} mudaram de bairro, {$r['area']} de área)."; }
                auditar('cadastro_importar', $imp['alvo'] === 'areas' ? 'areas_risco' : 'bairros', null, $imp['arquivo'] . " · {$n['criados']} novos, {$n['atualizados']} atualizados");
                flash($msg); redirecionar($volta($imp['alvo']));
            case 'recalcular':
                $r = recalcular_localizacao_avisos(!empty($_POST['todos']));
                auditar('cadastro_recalcular', 'avisos', null, "{$r['total']} avisos; {$r['bairro']} bairro; {$r['area']} área");
                flash("Avisos conferidos: {$r['total']}. Mudaram de bairro: {$r['bairro']}. Mudaram de área de risco: {$r['area']}."); redirecionar($volta($aba));

            // ---------- Modelos de alerta ----------
            case 'modelo_salvar':
                $tit = $txt('titulo', 120); $tipo = (string) ($_POST['tipo'] ?? ''); $nivel = (string) ($_POST['nivel'] ?? '');
                if (mb_strlen($tit) < 3) throw new InvalidArgumentException('Informe o título do modelo.');
                if (!isset(TIPOS_MODELO[$tipo]) || !isset(NIVEIS[$nivel])) throw new InvalidArgumentException('Escolha o tipo e o nível.');
                $ass = $txt('assunto', 160); $corpo = mb_substr(trim((string) ($_POST['corpo'] ?? '')), 0, 4000);
                if (mb_strlen($ass) < 5 || mb_strlen($corpo) < 10) throw new InvalidArgumentException('Preencha o assunto e o texto.');
                $dados = [$tit, $tipo, $nivel, $ass, $corpo, (int) ($_POST['ordem'] ?? 0), (int) !empty($_POST['ativo']) || !$pid ? 1 : 0, agora()];
                if ($pid) q('UPDATE modelos_alerta SET titulo=?, tipo=?, nivel=?, assunto=?, corpo=?, ordem=?, ativo=?, atualizado_em=? WHERE id=?', [...$dados, $pid]);
                else $pid = q_ins('INSERT INTO modelos_alerta (titulo,tipo,nivel,assunto,corpo,ordem,ativo,atualizado_em) VALUES (?,?,?,?,?,?,?,?)', $dados);
                auditar('cadastro_modelo', 'modelos_alerta', $pid, $tit);
                flash('Modelo salvo.'); redirecionar($volta('modelos', $pid));
            case 'modelo_excluir':
                $m = q_row('SELECT * FROM modelos_alerta WHERE id=?', [$pid]);
                if (!$m) throw new InvalidArgumentException('Modelo não encontrado.');
                q('DELETE FROM modelos_alerta WHERE id=?', [$pid]);
                auditar('cadastro_modelo_apagar', 'modelos_alerta', $pid, $m['titulo']);
                flash('Modelo apagado. Os alertas já enviados não mudam.'); redirecionar($volta('modelos'));

            // ---------- Secretarias ----------
            case 'sec_salvar':
                $nome = $txt('nome', 100); $email = strtolower($txt('email', 160));
                if (mb_strlen($nome) < 3) throw new InvalidArgumentException('Informe o nome da secretaria.');
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('E-mail inválido.');
                if (q_val('SELECT id FROM secretarias WHERE nome=? AND id<>?', [$nome, $pid])) throw new InvalidArgumentException('Já existe uma secretaria com esse nome.');
                $dados = [$nome, $email ?: null, (int) ($_POST['ordem'] ?? 0)];
                if ($pid) q('UPDATE secretarias SET nome=?, email=?, ordem=?, ativo=? WHERE id=?', [...$dados, (int) !empty($_POST['ativo']), $pid]);
                else $pid = q_ins('INSERT INTO secretarias (nome,email,ordem,ativo,criado_em) VALUES (?,?,?,1,?)', [...$dados, agora()]);
                auditar('cadastro_secretaria', 'secretarias', $pid, $nome . ($email ? " · $email" : ''));
                flash('Secretaria salva.'); redirecionar($volta('secretarias', $pid));
            case 'sec_excluir':
                $s = q_row('SELECT * FROM secretarias WHERE id=?', [$pid]);
                if (!$s) throw new InvalidArgumentException('Secretaria não encontrada.');
                if ((int) q_val('SELECT COUNT(*) FROM avisos WHERE secretaria=?', [$s['nome']])) throw new InvalidArgumentException('Há casos encaminhados a esta secretaria. Desative-a em vez de apagar.');
                q('DELETE FROM secretarias WHERE id=?', [$pid]);
                auditar('cadastro_secretaria_apagar', 'secretarias', $pid, $s['nome']);
                flash('Secretaria apagada.'); redirecionar($volta('secretarias'));

            // ---------- Configurações ----------
            case 'config_salvar':
                $env = (array) ($_POST['cfg'] ?? []);
                $novos = [];
                foreach (CONFIG_EDITAVEL as $k => $def) $novos[$k] = config_valor_do_form($k, $def[2] === 'bool' ? !empty($env[$k]) : ($env[$k] ?? ''));
                $mudou = [];
                foreach ($novos as $k => $v) {
                    if ($v === cfg($k)) continue;
                    config_salvar($k, $v === config_valor_arquivo($k) ? null : $v, (int) $eu['id']);
                    $mudou[] = $k;
                }
                if ($mudou) auditar('cadastro_config', 'configuracoes', null, implode(', ', $mudou));
                flash($mudou ? count($mudou) . ' configuração(ões) alterada(s).' : 'Nada mudou.'); redirecionar($volta('config'));
            case 'config_restaurar':
                $k = (string) ($_POST['chave'] ?? '');
                config_salvar($k, null, (int) $eu['id']);
                auditar('cadastro_config', 'configuracoes', null, "$k: valor do arquivo");
                flash('Voltou ao valor do arquivo de configuração.'); redirecionar($volta('config'));
        }
        throw new InvalidArgumentException('Ação desconhecida.');
    } catch (InvalidArgumentException $e) { $erro = $e->getMessage(); }
}

// ---------- Dados da aba ----------
$imp = null;
if (in_array($aba, ['bairros', 'areas'], true) && !empty($_GET['importar'])) {
    $tk = preg_replace('/[^a-f0-9]/', '', (string) $_GET['importar']);
    $arq = pasta_importacoes() . "/$tk.json";
    if (!empty($_SESSION['importacoes'][$tk]) && is_file($arq)) { $imp = json_decode((string) file_get_contents($arq), true); $imp['tk'] = $tk; }
}
$geo = null; // polígonos para o mapa da aba
if ($aba === 'bairros') {
    $lista = q_all('SELECT b.*, (SELECT COUNT(*) FROM avisos a WHERE a.bairro_id=b.id) n_avisos FROM bairros b ORDER BY b.nome');
    $geo = $imp ? array_map(fn($i) => ['nome' => $i['nome'], 'acao' => $i['acao'], 'g' => $i['geometria']], $imp['plano']) : array_map(fn($b) => ['id' => (int) $b['id'], 'nome' => $b['nome'], 'g' => json_decode($b['geojson'], true), 'ilus' => (bool) $b['ilustrativo']], $lista);
} elseif ($aba === 'areas') {
    $lista = q_all('SELECT r.*, (SELECT COUNT(*) FROM avisos a WHERE a.area_risco_id=r.id) n_avisos FROM areas_risco r ORDER BY r.ativo DESC, r.nome');
    $geo = $imp ? array_map(fn($i) => ['nome' => $i['nome'], 'acao' => $i['acao'], 'g' => $i['geometria'], 'area' => true], $imp['plano']) : array_map(fn($a) => ['id' => (int) $a['id'], 'nome' => $a['nome'], 'g' => json_decode($a['geojson'], true), 'nivel' => $a['nivel'], 'area' => true, 'ativo' => (bool) $a['ativo']], $lista);
} elseif ($aba === 'categorias') $lista = q_all('SELECT c.*, (SELECT COUNT(*) FROM avisos a WHERE a.categoria_id=c.id) n_avisos FROM categorias c ORDER BY c.ordem, c.nome');
elseif ($aba === 'modelos') $lista = q_all('SELECT * FROM modelos_alerta ORDER BY ativo DESC, ordem, id');
elseif ($aba === 'secretarias') $lista = q_all('SELECT s.*, (SELECT COUNT(*) FROM avisos a WHERE a.secretaria=s.nome) n_casos FROM secretarias s ORDER BY s.ativo DESC, s.ordem, s.nome');
$sel = null;
if ($id && isset($lista)) foreach ($lista as $r) if ((int) $r['id'] === $id) $sel = $r;

$opc = fn(array $op, ?string $atual) => implode('', array_map(fn($k, $v) => '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $atual ? ' selected' : '') . '>' . e($v) . '</option>', array_keys($op), $op));
$apagar = fn(string $acao, int $id, string $conf) => '<form method="post" data-confirmar="' . e($conf) . '">' . csrf_campo() . '<input type="hidden" name="acao" value="' . e($acao) . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-claro btn-peq" type="submit">Apagar</button></form>';
$check = fn(string $nome, bool $marcado, string $rot, bool $travado = false) => '<label class="check"><input type="checkbox" name="' . e($nome) . '" value="1"' . ($marcado ? ' checked' : '') . ($travado ? ' disabled' : '') . '> ' . e($rot) . '</label>';
cabecalho(['titulo' => 'Cadastros', 'area' => 'painel', 'nav' => 'painel/cadastros.php', 'mapa' => $geo !== null, 'js' => $geo !== null ? ['cadastros.js'] : []]);
?>
<div class="wrap">
  <div class="cab-pagina"><div><h1><?= icone('edit', 26) ?> Cadastros</h1><p class="peq">Tabelas do sistema. Toda alteração fica na auditoria.</p></div></div>
  <nav class="abas" aria-label="Cadastros"><?php foreach (ABAS as $k => [$rot, $ic]): ?><a href="<?= e($volta($k)) ?>"<?= $k === $aba ? ' class="ativo" aria-current="page"' : '' ?>><?= icone($ic, 18) ?> <?= e($rot) ?></a><?php endforeach; ?></nav>
  <?php if ($erro): ?><div class="aviso-flash flash-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>

<?php if ($aba === 'categorias'): ?>
  <div class="grade g2 espaco">
    <section class="card"><h2>Categorias de risco</h2>
      <div class="rolagem"><table class="tab"><tr><th>Categoria</th><th>Prioridade</th><th>Avisos</th><th>Situação</th></tr>
      <?php foreach ($lista as $c): ?><tr><td><a href="<?= e($volta('categorias', (int) $c['id'])) ?>"><?= icone($c['icone'], 18) ?> <?= e($c['nome']) ?></a></td><td><?= e(PRIORIDADES[$c['prioridade_padrao']] ?? $c['prioridade_padrao']) ?></td><td><?= (int) $c['n_avisos'] ?></td><td><?= $c['ativo'] ? 'Ativa' : 'Desativada' ?></td></tr><?php endforeach; ?>
      </table></div><p class="espaco"><a class="btn btn-claro btn-peq" href="<?= e($volta('categorias', 0, '&novo=1')) ?>"><?= icone('plus', 16) ?> Nova categoria</a></p></section>
    <?php if ($sel || !empty($_GET['novo'])): $c = $sel ?? ['id' => 0, 'nome' => '', 'prioridade_padrao' => 'media', 'icone' => 'cat-outro', 'orientacao' => '', 'checklist' => '[]', 'ordem' => count($lista) + 1, 'ativo' => 1, 'slug' => '', 'n_avisos' => 0]; ?>
    <section class="card"><h2><?= $c['id'] ? 'Editar categoria' : 'Nova categoria' ?></h2>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="cat_salvar"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <div class="campo"><label for="c-nome">Nome (como o morador vê)</label><input id="c-nome" type="text" name="nome" required maxlength="100" value="<?= e($c['nome']) ?>"></div>
        <div class="grade g2"><div class="campo"><label for="c-prio">Prioridade inicial</label><select id="c-prio" name="prioridade_padrao"><?= $opc(PRIORIDADES, $c['prioridade_padrao']) ?></select></div>
          <div class="campo"><label for="c-ic">Ícone</label><select id="c-ic" name="icone"><?= $opc(ICONES_CATEGORIA, $c['icone']) ?></select></div></div>
        <div class="campo"><label for="c-ori">Orientação ao morador (aparece depois do envio)</label><input id="c-ori" type="text" name="orientacao" maxlength="255" value="<?= e($c['orientacao']) ?>"></div>
        <div class="campo"><label for="c-chk">Checklist da vistoria (um item por linha)</label><textarea id="c-chk" name="checklist" rows="6"><?= e(implode("\n", json_decode_arr($c['checklist']))) ?></textarea></div>
        <div class="grade g2"><div class="campo"><label for="c-ord">Ordem na lista</label><input id="c-ord" type="number" name="ordem" value="<?= (int) $c['ordem'] ?>"></div>
          <?php if ($c['id']): ?><div class="campo"><?= $check('ativo', (bool) $c['ativo'], 'Ativa (aparece no formulário)', $c['slug'] === 'pedido-ajuda') ?></div><?php endif; ?></div>
        <p class="peq">Uma área de risco mapeada sobe a prioridade em um nível; avisos somados também.</p>
        <div class="linha-btn"><button class="btn btn-laranja btn-peq" type="submit">Salvar</button></div></form>
      <?php if ($c['id'] && !in_array($c['slug'], ['pedido-ajuda', 'outro'], true) && !$c['n_avisos']): ?><div class="linha-btn espaco"><?= $apagar('cat_excluir', (int) $c['id'], 'Apagar a categoria ' . $c['nome'] . '?') ?></div><?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

<?php elseif ($aba === 'bairros' || $aba === 'areas'): $ehArea = $aba === 'areas'; ?>
  <?php if ($imp): $novos = count(array_filter($imp['plano'], fn($i) => $i['acao'] === 'criar')); ?>
  <section class="card espaco"><h2>Prévia da importação: <?= e($imp['arquivo']) ?></h2>
    <p><?= count($imp['plano']) ?> polígono(s): <strong><?= $novos ?> novo(s)</strong> e <strong><?= count($imp['plano']) - $novos ?> atualização(ões)</strong> (mesmo nome de um já cadastrado: o limite é trocado). Nada foi gravado ainda.</p>
    <?php if ($ehArea): ?><p class="peq">Áreas novas entram como <strong><?= e(TIPOS_AREA[$imp['tipo']]) ?></strong>, risco <strong><?= e(NIVEIS_AREA[$imp['nivel']]) ?></strong>. Dá para ajustar cada uma depois.</p><?php endif; ?>
    <div id="mapa-cad" class="mapa"></div>
    <div class="rolagem espaco"><table class="tab"><tr><th>Nome no arquivo</th><th>O que acontece</th><th>Pontos</th><th>Atenção</th></tr>
    <?php foreach ($imp['plano'] as $i): ?><tr><td><?= e($i['nome']) ?></td><td><?= $i['acao'] === 'criar' ? 'Cria' : 'Atualiza o limite' ?></td><td><?= (int) $i['vertices'] ?></td>
      <td><?= $i['duplicado_no_arquivo'] ? 'Nome repetido no arquivo: as partes viram um só. ' : '' ?><?= $i['longe'] ? 'Fica a ' . (int) $i['longe'] . ' km do centro da cidade: confira o arquivo.' : '' ?></td></tr><?php endforeach; ?>
    </table></div>
    <form method="post" class="espaco"><?= csrf_campo() ?><input type="hidden" name="acao" value="geo_gravar"><input type="hidden" name="tk" value="<?= e($imp['tk']) ?>">
      <?= $check('recalcular', true, 'Depois de gravar, conferir o bairro e a área de risco dos avisos abertos') ?>
      <div class="linha-btn espaco"><button class="btn btn-laranja" type="submit">Gravar a importação</button><a class="btn btn-claro" href="<?= e($volta($aba)) ?>">Cancelar</a></div></form>
  </section>
  <?php else: ?>
  <div class="grade g2 espaco">
    <section class="card"><h2><?= $ehArea ? 'Áreas de risco' : 'Bairros' ?></h2>
      <div id="mapa-cad" class="mapa"></div>
      <div class="rolagem espaco"><table class="tab">
      <?php if ($ehArea): ?><tr><th>Área</th><th>Tipo · risco</th><th>Avisos</th><th>Origem</th></tr>
        <?php foreach ($lista as $a): ?><tr><td><a href="<?= e($volta('areas', (int) $a['id'])) ?>"><?= e($a['nome']) ?></a><?= $a['ativo'] ? '' : ' <span class="peq">(desativada)</span>' ?></td><td><?= e(TIPOS_AREA[$a['tipo']] ?? $a['tipo']) ?> · <?= e(NIVEIS_AREA[$a['nivel']] ?? $a['nivel']) ?></td><td><?= (int) $a['n_avisos'] ?></td><td class="peq"><?= $a['ilustrativo'] ? 'Ilustrativa' : e((string) $a['fonte']) ?></td></tr><?php endforeach; ?>
      <?php else: ?><tr><th>Bairro</th><th>Avisos</th><th>Origem</th></tr>
        <?php foreach ($lista as $b): ?><tr><td><a href="<?= e($volta('bairros', (int) $b['id'])) ?>"><?= e($b['nome']) ?></a></td><td><?= (int) $b['n_avisos'] ?></td><td class="peq"><?= $b['ilustrativo'] ? 'Ilustrativo' : e((string) $b['fonte']) ?></td></tr><?php endforeach; ?>
      <?php endif; ?></table></div></section>
    <div>
    <?php if ($sel): ?>
      <section class="card"><h2>Editar <?= $ehArea ? 'área' : 'bairro' ?></h2>
        <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="<?= $ehArea ? 'area_salvar' : 'bairro_salvar' ?>"><input type="hidden" name="id" value="<?= (int) $sel['id'] ?>">
          <div class="campo"><label for="g-nome">Nome</label><input id="g-nome" type="text" name="nome" required value="<?= e($sel['nome']) ?>"></div>
          <?php if ($ehArea): ?>
          <div class="grade g2"><div class="campo"><label for="g-tipo">Tipo</label><select id="g-tipo" name="tipo"><?= $opc(TIPOS_AREA, $sel['tipo']) ?></select></div>
            <div class="campo"><label for="g-niv">Grau de risco</label><select id="g-niv" name="nivel"><?= $opc(NIVEIS_AREA, $sel['nivel']) ?></select></div></div>
          <div class="campo"><label for="g-b">Bairro</label><select id="g-b" name="bairro_id"><option value="">—</option><?= $opc(array_column(bairros(), 'nome', 'id'), (string) $sel['bairro_id']) ?></select></div>
          <div class="campo"><label for="g-d">Descrição</label><input id="g-d" type="text" name="descricao" maxlength="255" value="<?= e((string) $sel['descricao']) ?>"></div>
          <div class="campo"><?= $check('ativo', (bool) $sel['ativo'], 'Ativa (aparece no mapa e sobe a prioridade dos avisos dentro dela)') ?></div>
          <?php endif; ?>
          <p class="peq">Origem do limite: <?= $sel['ilustrativo'] ? 'ilustrativo (demonstração)' : e((string) $sel['fonte'] ?: '—') ?>. Para trocar o desenho, importe um arquivo com o mesmo nome.</p>
          <div class="linha-btn"><button class="btn btn-laranja btn-peq" type="submit">Salvar</button></div></form>
        <?php if (!$sel['n_avisos']): ?><div class="linha-btn espaco"><?= $apagar($ehArea ? 'area_excluir' : 'bairro_excluir', (int) $sel['id'], 'Apagar ' . $sel['nome'] . '?') ?></div><?php endif; ?>
      </section>
    <?php endif; ?>
      <section class="card<?= $sel ? ' espaco' : '' ?>"><h2>Importar arquivo oficial</h2>
        <p class="peq"><?= $ehArea ? 'Setores de risco do Serviço Geológico do Brasil (SGB/CPRM), do plano municipal ou desenhados no QGIS/Google Earth.' : 'Limites de bairros da Prefeitura (Planejamento/Cadastro) ou do IBGE.' ?> Formatos: GeoJSON, KML ou KMZ, em WGS84 (EPSG:4326). Nomes iguais aos já cadastrados atualizam o limite; os outros são criados. Você vê a prévia antes de gravar.</p>
        <form method="post" enctype="multipart/form-data"><?= csrf_campo() ?><input type="hidden" name="acao" value="geo_ler"><input type="hidden" name="alvo" value="<?= e($aba) ?>">
          <div class="campo"><label for="i-arq">Arquivo</label><input id="i-arq" type="file" name="arquivo" required accept=".geojson,.json,.kml,.kmz"></div>
          <div class="grade g2"><div class="campo"><label for="i-campo">Campo com o nome (opcional)</label><input id="i-campo" type="text" name="campo_nome" placeholder="Ex.: NM_BAIRRO"><p class="dica">Vazio: o sistema procura "nome", "name", "NM_BAIRRO"…</p></div>
            <div class="campo"><label for="i-fonte">Origem dos dados</label><input id="i-fonte" type="text" name="fonte" maxlength="100" placeholder="Ex.: SGB/CPRM 2024"></div></div>
          <?php if ($ehArea): ?><div class="grade g2"><div class="campo"><label for="i-tipo">Tipo das áreas novas</label><select id="i-tipo" name="tipo"><?= $opc(TIPOS_AREA, 'deslizamento') ?></select></div>
            <div class="campo"><label for="i-niv">Grau de risco</label><select id="i-niv" name="nivel"><?= $opc(NIVEIS_AREA, 'alto') ?></select></div></div><?php endif; ?>
          <button class="btn btn-laranja btn-peq" type="submit"><?= icone('download', 16) ?> Ver prévia</button></form>
      </section>
      <section class="card espaco"><h2>Conferir avisos</h2>
        <p class="peq">Recalcula o bairro e a área de risco dos avisos pelos limites atuais. Os encerrados ficam como estavam, a não ser que você marque abaixo.</p>
        <form method="post" data-confirmar="Recalcular o bairro e a área de risco dos avisos?"><?= csrf_campo() ?><input type="hidden" name="acao" value="recalcular"><?= $check('todos', false, 'Incluir avisos encerrados') ?>
          <button class="btn btn-claro btn-peq espaco" type="submit">Recalcular</button></form></section>
    </div>
  </div>
  <?php endif; ?>
  <script type="application/json" id="geo-dados" nonce="<?= csp_nonce() ?>"><?= json_encode(['itens' => $geo, 'sel' => $id, 'mapa' => cfg('mapa'), 'tiles' => cfg('mapa_tiles')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php elseif ($aba === 'modelos'): ?>
  <div class="grade g2 espaco">
    <section class="card"><h2>Modelos de alerta</h2>
      <p class="peq">Textos prontos para a tela de alertas. No texto, <code>{bairros}</code> vira a lista de bairros escolhidos e <code>{ponto_apoio}</code> o ponto de apoio.</p>
      <div class="rolagem"><table class="tab"><tr><th>Modelo</th><th>Nível</th><th>Situação</th></tr>
      <?php foreach ($lista as $m): ?><tr><td><a href="<?= e($volta('modelos', (int) $m['id'])) ?>"><?= e($m['titulo']) ?></a></td><td><?= e(NIVEIS[$m['nivel']] ?? $m['nivel']) ?></td><td><?= $m['ativo'] ? 'Ativo' : 'Desativado' ?></td></tr><?php endforeach; ?>
      </table></div><p class="espaco"><a class="btn btn-claro btn-peq" href="<?= e($volta('modelos', 0, '&novo=1')) ?>"><?= icone('plus', 16) ?> Novo modelo</a></p></section>
    <?php if ($sel || !empty($_GET['novo'])): $m = $sel ?? ['id' => 0, 'titulo' => '', 'tipo' => 'chuva', 'nivel' => 'amarelo', 'assunto' => '', 'corpo' => '', 'ordem' => 0, 'ativo' => 1]; ?>
    <section class="card"><h2><?= $m['id'] ? 'Editar modelo' : 'Novo modelo' ?></h2>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="modelo_salvar"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
        <div class="campo"><label for="m-tit">Título (só para a equipe)</label><input id="m-tit" type="text" name="titulo" required maxlength="120" value="<?= e($m['titulo']) ?>"></div>
        <div class="grade g2"><div class="campo"><label for="m-tipo">Tipo</label><select id="m-tipo" name="tipo"><?= $opc(TIPOS_MODELO, $m['tipo']) ?></select></div>
          <div class="campo"><label for="m-niv">Nível</label><select id="m-niv" name="nivel"><?= $opc(NIVEIS, $m['nivel']) ?></select></div></div>
        <div class="campo"><label for="m-ass">Assunto do e-mail</label><input id="m-ass" type="text" name="assunto" required maxlength="160" value="<?= e($m['assunto']) ?>"></div>
        <div class="campo"><label for="m-corpo">Texto</label><textarea id="m-corpo" name="corpo" rows="8" required><?= e($m['corpo']) ?></textarea></div>
        <div class="grade g2"><div class="campo"><label for="m-ord">Ordem</label><input id="m-ord" type="number" name="ordem" value="<?= (int) $m['ordem'] ?>"></div>
          <?php if ($m['id']): ?><div class="campo"><?= $check('ativo', (bool) $m['ativo'], 'Ativo (aparece na tela de alertas)') ?></div><?php endif; ?></div>
        <div class="linha-btn"><button class="btn btn-laranja btn-peq" type="submit">Salvar</button></div></form>
      <?php if ($m['id']): ?><div class="linha-btn espaco"><?= $apagar('modelo_excluir', (int) $m['id'], 'Apagar o modelo ' . $m['titulo'] . '? Os alertas já enviados não mudam.') ?></div><?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

<?php elseif ($aba === 'secretarias'): ?>
  <div class="grade g2 espaco">
    <section class="card"><h2>Secretarias</h2>
      <p class="peq">Para onde a Defesa Civil encaminha casos que não são dela. Com e-mail cadastrado, a secretaria recebe o link do caso por e-mail; sem e-mail, o operador copia o link.</p>
      <div class="rolagem"><table class="tab"><tr><th>Secretaria</th><th>E-mail</th><th>Casos</th><th>Situação</th></tr>
      <?php foreach ($lista as $s): ?><tr><td><a href="<?= e($volta('secretarias', (int) $s['id'])) ?>"><?= e($s['nome']) ?></a></td><td class="peq"><?= e((string) $s['email'] ?: '—') ?></td><td><?= (int) $s['n_casos'] ?></td><td><?= $s['ativo'] ? 'Ativa' : 'Desativada' ?></td></tr><?php endforeach; ?>
      </table></div><p class="espaco"><a class="btn btn-claro btn-peq" href="<?= e($volta('secretarias', 0, '&novo=1')) ?>"><?= icone('plus', 16) ?> Nova secretaria</a></p></section>
    <?php if ($sel || !empty($_GET['novo'])): $s = $sel ?? ['id' => 0, 'nome' => '', 'email' => '', 'ordem' => count($lista) + 1, 'ativo' => 1, 'n_casos' => 0]; ?>
    <section class="card"><h2><?= $s['id'] ? 'Editar secretaria' : 'Nova secretaria' ?></h2>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="sec_salvar"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
        <div class="campo"><label for="s-nome">Nome</label><input id="s-nome" type="text" name="nome" required maxlength="100" value="<?= e($s['nome']) ?>"></div>
        <div class="campo"><label for="s-email">E-mail institucional (opcional)</label><input id="s-email" type="email" name="email" maxlength="160" value="<?= e((string) $s['email']) ?>"></div>
        <div class="grade g2"><div class="campo"><label for="s-ord">Ordem</label><input id="s-ord" type="number" name="ordem" value="<?= (int) $s['ordem'] ?>"></div>
          <?php if ($s['id']): ?><div class="campo"><?= $check('ativo', (bool) $s['ativo'], 'Ativa (aparece no encaminhamento)') ?></div><?php endif; ?></div>
        <div class="linha-btn"><button class="btn btn-laranja btn-peq" type="submit">Salvar</button></div></form>
      <?php if ($s['id'] && !$s['n_casos']): ?><div class="linha-btn espaco"><?= $apagar('sec_excluir', (int) $s['id'], 'Apagar a secretaria ' . $s['nome'] . '?') ?></div><?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

<?php else: /* config */
  $salvos = []; foreach (q_all('SELECT chave, atualizado_em FROM configuracoes') as $r) $salvos[$r['chave']] = $r['atualizado_em'];
  $grupos = []; foreach (CONFIG_EDITAVEL as $k => $d) $grupos[$d[0]][$k] = $d; ?>
  <p class="peq espaco">Valores alterados aqui valem sobre o arquivo de configuração do servidor. Banco de dados, chaves, ambiente e segurança só mudam no arquivo.</p>
  <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="config_salvar">
  <div class="grade g2">
  <?php foreach ($grupos as $g => $itens): ?>
    <section class="card"><h2><?= e($g) ?></h2>
    <?php foreach ($itens as $k => [$_, $rot, $tipo, $ajuda]): $v = cfg($k); $fid = 'cfg-' . str_replace('.', '-', $k); ?>
      <div class="campo">
      <?php if ($tipo === 'bool'): ?><?= str_replace('name="', 'id="' . $fid . '" name="', $check('cfg[' . $k . ']', (bool) $v, $rot)) ?>
      <?php else: ?><label for="<?= e($fid) ?>"><?= e($rot) ?></label>
        <?php if ($tipo === 'textarea'): ?><textarea id="<?= e($fid) ?>" name="cfg[<?= e($k) ?>]" rows="3"><?= e((string) $v) ?></textarea>
        <?php else: ?><input id="<?= e($fid) ?>" type="<?= $tipo === 'int' ? 'number' : ($tipo === 'email' ? 'email' : ($tipo === 'tel' ? 'tel' : 'text')) ?>" name="cfg[<?= e($k) ?>]" value="<?= e((string) $v) ?>"<?= $tipo === 'int' ? ' min="1"' : '' ?>><?php endif; ?>
      <?php endif; ?>
      <?php if ($ajuda || isset($salvos[$k])): ?><p class="dica"><?= e($ajuda) ?><?= isset($salvos[$k]) ? ' Alterado pela tela em ' . e(data_br($salvos[$k])) . '.' : '' ?></p><?php endif; ?>
      </div>
    <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <p class="espaco"><button class="btn btn-laranja" type="submit">Salvar configurações</button></p></form>
  <?php if ($salvos): ?><section class="card espaco"><h2>Voltar ao valor do arquivo</h2><div class="linha-btn">
    <?php foreach ($salvos as $k => $_): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="config_restaurar"><input type="hidden" name="chave" value="<?= e($k) ?>"><button class="btn btn-claro btn-peq" type="submit"><?= e(CONFIG_EDITAVEL[$k][1] ?? $k) ?></button></form><?php endforeach; ?>
  </div></section><?php endif; ?>
<?php endif; ?>
</div>
<?php rodape();
