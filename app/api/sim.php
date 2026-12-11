<?php
declare(strict_types=1);

function api_co_sim_lista(): void
{
    $out = [];
    foreach (cenarios() as $k => $c) $out[] = ['id' => $k, 'nome' => $c['nome'], 'desc' => $c['desc'], 'passos' => count($c['passos']), 'duracao' => end($c['passos'])[0]];
    json_out(['cenarios' => $out]);
}

function api_co_sim_iniciar(): void
{
    $k = entrada()['cenario'] ?? '';
    $c = cenarios()[$k] ?? null;
    if (!$c) throw new InvalidArgumentException('Cenário inválido.');
    q('UPDATE simulacoes SET ativo=0');
    $id = q_ins('INSERT INTO simulacoes (cenario,passo,total,ativo,criado_em) VALUES (?,?,?,?,?)', [$k, 0, count($c['passos']), 1, agora()]);
    json_out(['id' => $id, 'passos' => array_map(fn($p) => ['t' => $p[0]], $c['passos']), 'duracao' => end($c['passos'])[0]]);
}

function api_co_sim_passo(): void
{
    $d = entrada();
    $s = q_row('SELECT * FROM simulacoes WHERE id=? AND ativo=1', [(int) ($d['id'] ?? 0)]);
    if (!$s) erro_json('Simulação não está ativa.', 409);
    $idx = (int) ($d['idx'] ?? -1);
    if ($idx !== (int) $s['passo']) json_out(['ok' => true, 'ignorado' => true, 'passo' => (int) $s['passo']]);
    $txt = sim_aplicar_passo((int) $s['id'], $s['cenario'], $idx);
    q('UPDATE simulacoes SET passo=passo+1 WHERE id=?', [$s['id']]);
    json_out(['ok' => true, 'texto' => $txt, 'passo' => $idx + 1, 'fim' => $idx + 1 >= (int) $s['total']]);
}

function api_co_sim_parar(): void
{
    q('UPDATE simulacoes SET ativo=0');
    json_out(['ok' => true]);
}
function api_co_sim_limpar(): void { json_out(['ok' => true] + demo_limpar_simulacao()); }
function api_co_sim_resetar(): void { demo_resetar(); json_out(['ok' => true]); }
