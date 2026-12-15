<?php
/** Ajudante dos testes de ponta a ponta: roda uma consulta no banco de teste e imprime JSON. Só linha de comando. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
putenv('CASIMIRO_CONFIG=' . __DIR__ . '/../config.teste.php');
require __DIR__ . '/../../app/bootstrap.php';
if (!str_contains((string) cfg('db.nome'), 'teste')) { fwrite(STDERR, "Só no banco de teste.\n"); exit(1); }
$q = $argv[1] ?? '';
if ($q === '--reset') { migrar(); importar_sql(APP_ROOT . '/sql/seed-demo.sql'); demo_garantir_datas(); cifrar_pendentes(); rotinas_executar(true); echo '"ok"'; exit; }
if ($q === '--cron') { echo json_encode(rotinas_executar(true), JSON_UNESCAPED_UNICODE); exit; }
if ($q === '--crise-arquivo') { echo json_encode(crise_estatica_caminho()); exit; }
$st = db()->query($q);
echo json_encode($st->columnCount() ? $st->fetchAll(PDO::FETCH_NUM) : [], JSON_UNESCAPED_UNICODE);
