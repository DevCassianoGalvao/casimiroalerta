<?php
/**
 * Configuração dos testes automáticos (local e GitHub Actions).
 * Parte do config.example.php e troca só o necessário. Banco à parte (padrão: ca_teste).
 * Variáveis: DB_HOST, DB_PORTA, DB_NOME, DB_USUARIO, DB_SENHA, BASE_URL.
 * Uso: CASIMIRO_CONFIG=tests/config.teste.php php tests/run.php
 */
$c = require __DIR__ . '/../app/config.example.php';
$c['ambiente'] = 'desenvolvimento';
$c['debug'] = true;
$c['demo'] = true;
$c['demo_logins'] = true;
$c['db'] = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'porta' => (int) (getenv('DB_PORTA') ?: 3306),
    'nome' => getenv('DB_NOME') ?: 'ca_teste',
    'usuario' => getenv('DB_USUARIO') ?: 'root',
    'senha' => getenv('DB_SENHA') ?: '',
];
$c['base_url'] = getenv('BASE_URL') ?: 'http://127.0.0.1:8790';
// Chave fixa só para teste (32 bytes em base64). Nunca use em homologação ou produção.
$c['chave_app'] = 'dGVzdGUtdGVzdGUtdGVzdGUtdGVzdGUtdGVzdGUtMTI=';
$c['upload_dir'] = sys_get_temp_dir() . '/casimiro-teste-fotos';
$c['crise_estatica'] = ['ativo' => true, 'arquivo' => sys_get_temp_dir() . '/casimiro-teste-crise.html'];
$c['backup'] = ['pasta' => sys_get_temp_dir() . '/casimiro-teste-backups', 'manter' => 3, 'chave' => ''];
$c['saude_token'] = 'token-de-saude-para-teste-123456';
$c['email']['motor'] = 'simulado';
// Segundo servidor dos testes, em modo produção (confere o que some em produção).
if (getenv('TESTE_PRODUCAO')) {
    $c['ambiente'] = 'producao';
    $c['debug'] = false;
    $c['forcar_https'] = false;
    $c['hsts'] = false;
}
// Uso real fora de produção: sem demonstração e com um Brevo falso (tests/fixtures/brevo-falso.php).
if (getenv('TESTE_REAL')) {
    $c['demo'] = false;
    $c['exigir_2fa'] = [];
    $c['email']['motor'] = 'brevo';
    $c['brevo'] = ['api_key' => 'chave-de-teste', 'webhook_token' => '', 'url' => getenv('TESTE_REAL')];
}
return $c;
