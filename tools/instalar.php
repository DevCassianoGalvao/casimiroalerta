<?php
/**
 * Instala o banco pela linha de comando (plano B no notebook ou SSH no servidor):
 *   php tools/instalar.php
 * Lê app/config.php, importa sql/schema.sql e sql/seed.sql e ajusta as datas para "agora".
 */
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
$pdo = db();
foreach (['schema.sql', 'seed.sql'] as $arq) {
    echo "Importando $arq... ";
    foreach (explode(";\n", file_get_contents(APP_ROOT . '/sql/' . $arq)) as $cmd) {
        $cmd = trim(preg_replace('/^--.*$/m', '', $cmd));
        if ($cmd !== '') $pdo->exec($cmd);
    }
    echo "ok\n";
}
demo_garantir_datas();
echo "Pronto. Entre em /painel/ com coordenador@exemplo.com / " . cfg('demo_senha') . "\n";
