<?php
/**
 * Instala ou atualiza o banco pela linha de comando.
 *
 *   php tools/instalar.php
 *       Aplica as migrações, carrega os dados iniciais (categorias, modelos de alerta)
 *       e, se ainda não houver usuário, cria o primeiro coordenador (pergunta nome, e-mail e senha).
 *
 *   php tools/instalar.php --demo
 *       Igual, mas carrega os dados FICTÍCIOS de demonstração (sql/seed-demo.sql), apagando os dados atuais.
 *       Recusado em produção.
 *
 * Lê app/config.php.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/bootstrap.php';

$demo = in_array('--demo', $argv, true);
echo 'Ambiente: ' . ambiente() . "\n";

$feitas = migrar(fn(string $m) => print("$m\n"));
echo $feitas ? 'Migrações aplicadas: ' . count($feitas) . "\n" : "Migrações: banco em dia.\n";

if ($demo) {
    if (!demo_ativo()) { fwrite(STDERR, "Recusado: dados de demonstração só fora de produção e com 'demo' => true no config.\n"); exit(1); }
    echo "Carregando dados de demonstração (apaga os dados atuais)... ";
    importar_sql(APP_ROOT . '/sql/seed-demo.sql');
    demo_garantir_datas();
    echo "ok\nPronto. Entre em /painel/ com coordenador@exemplo.com / " . cfg('demo_senha') . "\n";
    exit(0);
}

$n = importar_sql(APP_ROOT . '/sql/seed-inicial.sql');
echo "Dados iniciais conferidos ($n comandos).\n";

if ((int) q_val('SELECT COUNT(*) FROM usuarios') > 0) { echo "Já existem usuários. Nada mais a fazer.\n"; exit(0); }

echo "\nPrimeiro acesso: crie o coordenador.\n";
$ler = function (string $rot, bool $oculto = false): string {
    echo $rot . ': ';
    $tty = $oculto && DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
    if ($tty) system('stty -echo');
    $v = trim((string) fgets(STDIN));
    if ($tty) { system('stty echo'); echo "\n"; }
    return $v;
};
$nome = $ler('Nome');
$email = strtolower($ler('E-mail'));
if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Nome ou e-mail inválido.\n"); exit(1); }
$senha = $ler('Senha (mín. 12 caracteres)', true);
if (mb_strlen($senha) < 12) { fwrite(STDERR, "Senha curta demais.\n"); exit(1); }
if ($senha !== $ler('Repita a senha', true)) { fwrite(STDERR, "As senhas não conferem.\n"); exit(1); }
q('INSERT INTO usuarios (nome,email,senha_hash,perfil,ativo) VALUES (?,?,?,?,1)', [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), 'coordenador']);
echo "Coordenador criado. Entre em /painel/ com $email.\n";
