<?php
require __DIR__ . '/../../app/bootstrap.php';
sessao();
if ($u = usuario()) auditar('logout', 'usuarios', (int) $u['id']);
sessao_fechar();
redirecionar(url('painel/login.php'));
