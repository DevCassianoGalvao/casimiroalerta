<?php
/**
 * Configuração do Casimiro Alerta (protótipo).
 * Copie para app/config.php e ajuste. Nome, cores, telefones e textos ficam aqui.
 */
return [
    // ---------- Banco (MySQL 5.7+ ou MariaDB 10.3+) ----------
    'db' => [
        'host' => '127.0.0.1',
        'porta' => 3306,
        'nome' => 'casimiro_alerta',
        'usuario' => 'casimiro',
        'senha' => 'casimiro',
    ],

    // ---------- Identidade (nome ainda não fechado: a Prefeitura escolhe) ----------
    'nome' => 'Casimiro Alerta',
    'nome_curto' => 'Casimiro Alerta',
    'orgao' => 'Defesa Civil de Casimiro de Abreu',
    'cidade' => 'Casimiro de Abreu (RJ)',
    'cores' => [
        'azul' => '#0B2A4A',        // azul-marinho
        'azul_claro' => '#1D4E89',
        'laranja' => '#F28C28',     // laranja de destaque (fundos)
        'laranja_texto' => '#A84E00', // laranja escuro, contraste AA em texto sobre branco
        'fundo' => '#F4F6F9',
    ],

    // ---------- Telefones e canais oficiais ----------
    'telefones' => [
        'defesa_civil' => '199',
        'bombeiros' => '193',
        'samu' => '192',
        'policia' => '190',
        'sms_idap' => '40199',
    ],
    'idap_limite_caracteres' => 160,

    // ---------- Textos ----------
    'faixa_demo' => 'Ambiente de demonstração · dados fictícios',
    'aviso_email' => 'O e-mail é um aviso preventivo e não é canal de emergência. Em emergência, ligue 199 ou 193.',

    // ---------- Regras ----------
    'duplicado_metros' => 150,
    'escalonamento_min' => 10,         // caso de prioridade alta parado há mais de X min fica destacado
    'tempo_minimo_form_seg' => 3,      // antispam
    'limite_avisos_ip_hora' => 30,     // antispam (alto de propósito: demonstração)
    'chuva' => ['limite_1h' => 30, 'limite_24h' => 80, 'limite_72h' => 140],
    'agrupar_prioridade_alta' => 3,    // a partir de N avisos agrupados o caso sobe para alta

    // ---------- Mapa ----------
    'mapa' => ['lat' => -22.5000, 'lng' => -42.1500, 'zoom' => 11],
    'mapa_tiles' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    'mostrar_areas_publico' => true,    // pergunta 7 da reunião: mostrar áreas de risco ao público?

    // ---------- Demonstração ----------
    'demo' => true,
    'demo_logins' => true,              // botões "entrar como…" na tela de login
    'demo_senha' => 'demo123',
    'sala_token' => 'tv-demo-2026',     // link da sala de situação sem login (TV). Troque ou deixe vazio.

    // ---------- Sistema ----------
    'base_url' => '',                   // vazio = detectar. Ex.: https://alerta.exemplo.com.br
    'base_path' => '',                  // só se o site ficar numa subpasta do domínio. Ex.: '/casimiroalerta'
    'timezone' => 'America/Sao_Paulo',
    'upload_dir' => dirname(__DIR__) . '/public/uploads/avisos',
    'upload_max_mb' => 8,

    // E-mail: SIMULADO no protótipo. Nada sai de verdade.
    'brevo' => ['ativo' => false, 'api_key' => '', 'remetente' => 'alerta@exemplo.com'],
];
