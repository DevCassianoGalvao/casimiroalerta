<?php
require __DIR__ . '/../../app/bootstrap.php';
$u = exigir_login(['coordenador', 'operador']);
$t = (string) ($_GET['t'] ?? '');
if ($t !== '') auditar('exportar', 'exportacao', null, 'CSV: ' . mb_substr($t, 0, 40));
function csv(string $nome, array $cab, array $linhas): never
{
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $nome . '"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    fputcsv($o, $cab, ';'); foreach ($linhas as $l) fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $l), ';'); exit;
}
if ($t === 'avisos') {
    $de = date('Y-m-d H:i:s', time() - max(7, (int) ($_GET['dias'] ?? 365)) * 86400);
    $r = q_all('SELECT a.protocolo,a.criado_em,c.nome cat,b.nome bairro,a.prioridade,a.status,a.origem,a.lat,a.lng,a.primeira_resposta_em,a.encerrado_em FROM avisos a JOIN categorias c ON c.id=a.categoria_id LEFT JOIN bairros b ON b.id=a.bairro_id WHERE a.caso_pai_id IS NULL AND a.criado_em>=? AND a.origem<>"simulacao" ORDER BY a.criado_em', [$de]);
    csv('avisos.csv', ['Protocolo', 'Data', 'Categoria', 'Bairro', 'Prioridade', 'Status', 'Origem', 'Latitude', 'Longitude', 'Primeira resposta', 'Encerrado em'], array_map(fn($x) => [$x['protocolo'], $x['criado_em'], $x['cat'], $x['bairro'], $x['prioridade'], STATUS[$x['status']] ?? $x['status'], $x['origem'], $x['lat'], $x['lng'], $x['primeira_resposta_em'], $x['encerrado_em']], $r));
} elseif ($t === 'alertas') {
    $r = q_all('SELECT id,criado_em,nivel,alcance,assunto,total,entregues,abertos,erros,status FROM alertas WHERE status<>"teste" ORDER BY criado_em');
    csv('alertas.csv', ['Id', 'Data', 'Nível', 'Alcance', 'Assunto', 'Destinatários', 'Entregues', 'Abertos', 'Erros', 'Situação'], array_map('array_values', $r));
} elseif ($t === 'inscritos') {
    $r = q_all('SELECT b.nome, COUNT(i.id) n FROM bairros b LEFT JOIN inscrito_bairros ib ON ib.bairro_id=b.id LEFT JOIN inscritos i ON i.id=ib.inscrito_id AND i.confirmado=1 GROUP BY b.id,b.nome ORDER BY b.nome');
    csv('inscritos-por-bairro.csv', ['Bairro', 'Inscritos confirmados'], array_map('array_values', $r));
}
http_response_code(404); echo 'Exportação inexistente.';
