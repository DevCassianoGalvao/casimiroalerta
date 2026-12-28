<?php
/**
 * Configuração do Casimiro Alerta.
 * Copie para app/config.php e ajuste. Nome, cores, telefones e textos ficam aqui.
 * app/config.php nunca vai para o Git.
 */
return [
    // ---------- Ambiente ----------
    // 'desenvolvimento' | 'homologacao' | 'producao'.
    // Em produção: simulador, caixa de demonstração, logins de demonstração e reset ficam desligados
    // mesmo que 'demo' esteja true; HTTPS é forçado e o HSTS é enviado.
    'ambiente' => 'desenvolvimento',
    'debug' => false,                   // mostra erros na tela (nunca em produção)
    'forcar_https' => false,            // redireciona HTTP para HTTPS (padrão: só em produção)
    'hsts' => false,                    // Strict-Transport-Security (padrão: só em produção)
    // Depois de um deploy, o site aplica sozinho as migrações do banco (padrão: sim fora de produção, não em produção).
    // 'migrar_automatico' => true,
    'confiar_proxy' => false,           // true só atrás de proxy/CDN confiável (lê X-Forwarded-Proto e o IP real)

    // ---------- LGPD ----------
    'controlador' => 'Prefeitura Municipal de Casimiro de Abreu',
    // Encarregado pelo tratamento de dados (DPO). Hoje: Ouvidoria Municipal (Ato 0763/2026). Confirme os contatos oficiais.
    'encarregado' => ['nome' => 'Ouvidoria Municipal', 'email' => '', 'telefone' => '', 'endereco' => '', 'ato' => 'Ato 0763/2026'],
    'privacidade_versao' => '2026-12',  // muda quando o texto da política mudar (fica gravado em cada aceite)
    'privacidade_data' => '15/12/2026',
    // Prazos de guarda (em dias). Sugestão técnica: validar com a Procuradoria e a tabela de temporalidade do município.
    'retencao' => [
        'contato_aviso_dias' => 730,            // nome/telefone/e-mail do morador, contados do encerramento do aviso
        'fotos_dias' => 1825,                   // fotos de avisos sem vistoria (as do laudo ficam)
        'inscrito_nao_confirmado_dias' => 7,
        'vulneravel_sem_revisao_dias' => 730,
        'familias_dias' => 1825,                // depois disso, anonimizadas
        'auditoria_dias' => 1825,
        'emails_dias' => 90,                    // cópia dos e-mails enviados
        'localizacao_resposta_dias' => 365,     // localização do "estou seguro / preciso de ajuda"
    ],
    'validade_links_dias' => ['abrigo' => 30, 'secretaria' => 60],
    'limite_avisos_dispositivo_hora' => 10,
    'trotes_para_bloquear' => 2,        // avisos falsos do mesmo aparelho em 90 dias

    // ---------- Segurança das contas ----------
    // Chave para cifrar dados sensíveis (segredo do 2FA e, depois, dados pessoais). OBRIGATÓRIA em produção.
    // Gere com: php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"  e guarde uma cópia fora do servidor.
    'chave_app' => '',
    // Só durante a troca de chave: a chave velha. Veja docs/operacao/manual-operacao.md ("Trocar a chave_app").
    'chave_app_anterior' => '',
    'exigir_2fa' => ['coordenador', 'operador'], // perfis obrigados a usar app autenticador (não vale com 'demo' ligado)
    'login_max_falhas' => 5,            // erros seguidos até bloquear a conta
    'login_bloqueio_min' => 15,         // minutos de bloqueio
    'sessao_inatividade_min' => 30,     // painel: sessão expira após X minutos sem uso
    'sessao_inatividade_campo_min' => 240, // agente de campo (celular na vistoria)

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
    'limite_avisos_ip_hora' => 60,     // antispam por IP (alto: muitas casas saem pelo mesmo IP da operadora)
    'chuva' => ['limite_1h' => 30, 'limite_24h' => 80, 'limite_72h' => 140],
    'agrupar_prioridade_alta' => 3,    // a partir de N avisos agrupados o caso sobe para alta

    // ---------- Mapa ----------
    'mapa' => ['lat' => -22.5000, 'lng' => -42.1500, 'zoom' => 11],
    // Provedor dos blocos do mapa. O OpenStreetMap público serve para desenvolvimento;
    // a política dele não permite o tráfego de produção de um serviço público. Em produção,
    // contrate um provedor (ex.: MapTiler, Stadia, Carto) e restrinja a chave ao domínio.
    // {chave} na url é trocado pela chave. Exemplo MapTiler:
    //   'url' => 'https://api.maptiler.com/maps/streets-v2/256/{z}/{x}/{y}.png?key={chave}',
    //   'atribuicao' => '&copy; MapTiler &copy; colaboradores do OpenStreetMap',
    'mapa_provedor' => [
        'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        'atribuicao' => '&copy; colaboradores do <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        'chave' => '',
        'max_zoom' => 19,
    ],
    // ---------- Operação ----------
    // Backup diário pelo cron (tools/backup.php faz na mão). Copie a pasta para fora do servidor.
    // 'chave': 32 bytes em base64 (php -r "echo base64_encode(random_bytes(32));"); sem ela o backup sai aberto.
    // Guarde a chave fora do servidor: sem ela o backup não abre.
    // 'pasta' vazia = storage/backups.
    // Com o modo crise ligado, sai também um backup só do banco a cada 'intervalo_crise' segundos (mantém 'manter_crise').
    // 'copia_externa': comando rodado depois de cada backup, com {pasta} e {nome}. Ex.: 'rclone copy {pasta} remoto:casimiro-backups/{nome}'.
    'backup' => ['ativo' => false, 'pasta' => '', 'manter' => 14, 'fotos' => true, 'chave' => '', 'intervalo_crise' => 3600, 'manter_crise' => 48, 'copia_externa' => ''],
    // Token para ver o detalhe de /saude.php (monitoramento). Texto aleatório de 16+ caracteres.
    'saude_token' => '',
    // Página leve do modo crise (public/crise.html), gerada a cada mudança e conferida pelo cron.
    'crise_estatica' => ['ativo' => true],
    'mostrar_areas_publico' => true,    // pergunta 7 da reunião: mostrar áreas de risco ao público?

    // ---------- Demonstração (só fora de produção) ----------
    'demo' => true,
    'demo_logins' => true,              // botões "entrar como…" na tela de login
    'demo_senha' => 'demo123',
    'sala_token' => '',                 // link da sala de situação sem login (TV). Vazio = desligado. Use um valor longo e aleatório.

    // ---------- Sistema ----------
    'base_url' => '',                   // vazio = detectar. Ex.: https://alerta.exemplo.com.br
    'base_path' => '',                  // só se o site ficar numa subpasta do domínio. Ex.: '/casimiroalerta'
    'timezone' => 'America/Sao_Paulo',
    'upload_dir' => dirname(__DIR__) . '/storage/avisos', // FORA da pasta pública; as fotos saem por public/foto.php
    'upload_max_mb' => 8,

    // ---------- E-mail ----------
    // 'simulado': nada sai (aparece na caixa de demonstração). 'brevo': envio real pela API transacional.
    // O envio é feito pelo cron (tools/cron.php a cada minuto) e, nos alertas, também enquanto a tela de progresso está aberta.
    'email' => [
        'motor' => 'simulado',
        'remetente' => 'alerta@exemplo.com',      // domínio verificado no Brevo (SPF, DKIM e DMARC no DNS)
        'remetente_nome' => 'Defesa Civil de Casimiro de Abreu',
        'responder_para' => '',                   // vazio = sem resposta
        'concorrencia' => 6,                      // requisições simultâneas ao Brevo
        'lote_alertas' => 600,                    // e-mails de alerta por execução do cron
        'lote_transacional' => 100,
        'tentativas' => 6,                        // depois disso o envio fica como erro
    ],
    'brevo' => [
        'api_key' => '',                          // Brevo → SMTP & API → API Keys
        'webhook_token' => '',                    // 32+ caracteres aleatórios; vai na URL do webhook (?t=...)
        // 'url' => 'https://api.brevo.com/v3',   // só para testes
    ],

    // ---------- Aviso ao plantão ----------
    // Caso novo de prioridade alta e caso alto parado há mais de 'escalonamento_min' minutos.
    // A mensagem não leva dados pessoais do morador: protocolo, tipo, bairro e o link do painel.
    'telegram' => [
        'ativo' => false,
        'bot_token' => '',                        // criado com o @BotFather; o bot entra só no grupo da equipe
        'chat_id' => '',                          // id do grupo do plantão (começa com -100…)
    ],
    'plantao' => [
        'emails' => [],                           // ex.: ['plantao@exemplo.gov.br']
    ],
];
