# Andamento da versão final

Plano em `PLANO-FINAL.md`.

- [x] Etapa 1 — Fundação (migrações, ambientes, demonstração só fora de produção, cabeçalhos de segurança)
  - [x] Migrações versionadas (`sql/migrations`, tabela `migracoes`, `tools/migrar.php`)
  - [x] `seed-inicial.sql` (categorias, modelos) e `seed-demo.sql` (fictício)
  - [x] `tools/instalar.php` novo: migra, carrega dados iniciais, cria o primeiro coordenador; `--demo` recusado em produção
  - [x] `ambiente` no config; simulador, caixa de demonstração, logins de demonstração e reset desligados em produção
  - [x] CSP com nonce (sem script inline nem `onclick`), HSTS, X-Frame-Options, Referrer-Policy, Permissions-Policy, COOP
  - [x] HTTPS forçado em produção; IP e protocolo do proxy só com `confiar_proxy`
  - [x] Páginas de confirmação e resposta do e-mail saíram de `/demo/` para `/alertas/`
  - [x] `sala_token` vazio por padrão
- [x] Etapa 2 — Contas e acesso (usuários, senha, 2FA, sessão, auditoria)
  - [x] Tela de usuários (criar com senha temporária, editar perfil, desativar, reativar, zerar 2FA, desbloquear, encerrar sessões); nunca fica sem coordenador
  - [x] Política de senha (12+, lista de senhas comuns, sem nome/e-mail/matrícula) e troca obrigatória no primeiro acesso
  - [x] "Esqueci minha senha": link de uso único de 30 min, sem revelar se o e-mail existe; fila `emails_saida`
  - [x] 2FA por app autenticador (TOTP, segredo cifrado com libsodium), obrigatório para coordenador fora da demonstração, 10 códigos de recuperação
  - [x] Bloqueio por conta (5 erros = 15 min) além do limite por IP
  - [x] Sessões registradas: expiram por inatividade (30 min painel, 240 min campo), lista em "Minha conta", encerrar uma ou todas
  - [x] Trilha de auditoria (`auditoria`): logins, falhas, ações POST da API, contas, exportações e consulta a dados pessoais (caso com contato, famílias, vulneráveis); tela com filtro e CSV
- [x] Etapa 3 — Proteção de dados (fotos, links, protocolo, antispam, criptografia, retenção, titular)
  - [x] Fotos em `storage/avisos` (fora do public), servidas por `foto.php` com HMAC e validade; SHA-256 da foto gravada e do original; `tools/mover_fotos.php`
  - [x] Links de abrigo e secretaria com validade (`validade_links_dias`) e botão "Novo link"
  - [x] Consulta de protocolo pelo número exige o código de consulta (6 caracteres); limite de 30 consultas/h por IP
  - [x] Antispam por aparelho (cookie com hash), limite por aparelho e por IP; "Marcar como trote" e bloqueio do aparelho após N trotes em 90 dias
  - [x] Cifra (libsodium) de contato do aviso, famílias, vulneráveis e pedidos do titular; `tools/cifrar_dados.php`; o reset da demonstração cifra o seed
  - [x] Vulneráveis com revisão periódica; famílias anonimizadas no prazo
  - [x] Aceite versionado no cadastro de alertas (versão, data, IP); descadastro só por POST, apaga o e-mail e guarda só o hash
  - [x] Rotinas de retenção e limpeza em `tools/cron.php` (`rotinas`), prazos no config
  - [x] Política de privacidade, pedido do titular (art. 18) com protocolo e prazo de 15 dias, tela **LGPD** no painel
  - [x] `docs/lgpd/`: inventário, política, termo de uso, roteiro de incidente, cláusulas para o contrato, pendências com a Prefeitura
- [ ] Etapa 4 — Cadastros administrativos e importação de dados oficiais
- [ ] Etapa 5 — Comunicação real (Brevo, fila, webhooks, Telegram)
- [ ] Etapa 6 — Fluxos (laudo, FIDE, moderação, crise estática, mapas)
- [ ] Etapa 7 — Qualidade e operação (testes, CI, backup, VPS, manuais)
