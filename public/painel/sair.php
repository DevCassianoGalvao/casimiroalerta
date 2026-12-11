<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
$_SESSION = [];
session_destroy();
redirecionar(url('painel/login.php'));
