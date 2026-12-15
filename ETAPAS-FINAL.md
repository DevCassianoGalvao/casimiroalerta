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
- [ ] Etapa 2 — Contas e acesso (usuários, senha, 2FA, sessão, auditoria)
- [ ] Etapa 3 — Proteção de dados (fotos, links, protocolo, antispam, criptografia, retenção, titular)
- [ ] Etapa 4 — Cadastros administrativos e importação de dados oficiais
- [ ] Etapa 5 — Comunicação real (Brevo, fila, webhooks, Telegram)
- [ ] Etapa 6 — Fluxos (laudo, FIDE, moderação, crise estática, mapas)
- [ ] Etapa 7 — Qualidade e operação (testes, CI, backup, VPS, manuais)
