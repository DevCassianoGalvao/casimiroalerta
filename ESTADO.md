# Estado atual do projeto

**Atualizado em 28/12/2026 · versão 0.10.2** (`VERSION`, histórico em `CHANGELOG.md`)

Este arquivo responde "de onde a gente está partindo". Atualize no fim de cada rodada de trabalho.

## Em uma frase

A versão final está **construída e testada, em homologação na hospedagem cPanel**. Ainda não está em produção. O lançamento depende das pendências da Prefeitura (abaixo) e da migração para a VPS.

## Linha do tempo

| Data | Marco |
|---|---|
| 11/12/2026 | Protótipo de demonstração construído (`PLANO.md`, `ETAPAS.md`) |
| 14/12/2026 | Apresentado e **aprovado pela Prefeitura** · v0.1.0 |
| 15/12/2026 | Versão final: 7 etapas concluídas (`PLANO-FINAL.md`, `ETAPAS-FINAL.md`) · v0.9.0 |
| 15/12/2026 | Rodada de segurança, backup e qualidade (ver "O que mudou por último") |
| 15/12/2026 | Redesign escuro com cara de site (público e painel) · v0.10.0 |
| 28/12/2026 | Banco se atualiza no deploy; página de manutenção no lugar do erro 500 · v0.10.1 |
| a definir | Homologação na VPS, treinamento, lançamento · v1.0.0 |

## O que o sistema tem hoje

- **Morador (site, sem app):** aviso de risco com foto e GPS, protocolo, alertas por e-mail por bairro, pedido de ajuda / "estou seguro", guia, mapa público, modo crise com página leve, pedidos de LGPD.
- **Defesa Civil (painel):** fila e mapa, aviso por telefone, casos com resposta ao morador, encaminhamento a secretarias, moderação, alertas (com texto pronto para o IDAP e card para redes), modo crise, sala de situação, recuperação e FIDE, prevenção e cadastro de vulneráveis, cadastros, usuários, envios, auditoria.
- **Campo (celular):** casos do agente, vistoria, laudo selado e verificável em `/verificar/`.
- **Segurança e dados:** verificação em duas etapas obrigatória para coordenador e operador; dados pessoais cifrados, com troca de chave; fotos privadas; auditoria selada por corrente de hashes; prazos de guarda automáticos; CSP, CSRF, HTTPS.
- **Operação:** backup cifrado diário e a cada hora no modo crise, com cópia externa automática; `/saude.php` para monitor externo; conferência diária de integridade (laudos e auditoria); cron a cada minuto.
- **Qualidade:** 40 testes de regras e segurança + 21 de ponta a ponta no navegador (com acessibilidade WCAG 2.1 AA) + PHPStan, rodando no GitHub a cada push em MySQL 5.7, MariaDB 10.3 e 10.11; teste de carga em `tests/carga.php`.

## O que mudou por último (28/12/2026)

- O site no cPanel dava erro 500 depois do login: código v0.10.0 com o banco do protótipo. Agora o banco se atualiza sozinho fora de produção e, se não der, aparece a página de manutenção. Servidor do cPanel atualizado e conferido em 28/12/2026 (login e painel abrem). Falta criar o cron no cPanel.

- Telas sem restos de simulação quando o envio é real; o teste de alerta agora sai mesmo pelo Brevo; chuva só na demonstração (v0.10.2).

### Antes (15/12/2026)

- 2FA obrigatório também para o operador.
- Troca da `chave_app` sem parar o sistema (`tools/trocar_chave.php`).
- Auditoria encadeada por hash (migração 007) e `tools/verificar_integridade.php`.
- Backup a cada hora no modo crise; cópia externa automática (`backup.copia_externa`).
- PHPStan e acessibilidade (axe) no CI; correções de acessibilidade.
- Script de teste de carga; RIPD (rascunho); versões (`VERSION`, `CHANGELOG.md`, tags).
- Decisão: mapa do OpenStreetMap público também em produção (decisão 21 do `CLAUDE.md`).

## Pendências

### Do desenvolvimento (antes do lançamento)
- [ ] Instalar a homologação na VPS (`docs/operacao/vps.md`) e treinar a equipe lá
- [ ] Rodar o teste de carga na VPS (meta: 200 simultâneos, p95 < 2 s, < 1% de erros)
- [ ] Ensaio completo de recuperação: VPS nova a partir do backup, cronometrado
- [ ] Corrigir o que o pentest encontrar
- [ ] Nome do sistema e validação do visual escuro (v0.10.0) com a Prefeitura
- [ ] Marcar a v1.0.0 no lançamento
- [ ] Publicar as tags `v0.1.0` e `v0.9.0` no GitHub (o ambiente do Claude não tem permissão para enviar tags; comandos na mensagem desta rodada e no `CHANGELOG.md`)

### Da Prefeitura / do Cassiano
- [ ] **Domínio/subdomínio** da homologação e da produção (precisa de HTTPS)
- [ ] Escolher e contratar a VPS
- [ ] Conta do Brevo com o domínio do remetente autenticado (SPF, DKIM, DMARC)
- [ ] Destino da cópia externa do backup (armazenamento de objetos) e cofre de senhas com acesso da Prefeitura (`chave_app`, `backup.chave`)
- [ ] Pentest externo
- [ ] LGPD (`docs/lgpd/pendencias.md`): decreto municipal, contato do encarregado, prazos de guarda, parecer sobre vulneráveis, aprovação dos documentos e do RIPD
- [ ] Polígonos oficiais de bairros e áreas de risco (`docs/dados-oficiais.md`)
- [ ] Contrato: valores, prazos, SLA de suporte, propriedade do código, cláusulas de dados

### Em espera (decidido não fazer agora)
- Chuva real do Cemaden e avisos do INMET: depois do lançamento. Até lá, o bloco de chuva só aparece na demonstração.
- Aviso de erros do PHP pelo Telegram (o plantão por Telegram já existe; só o alerta de erro técnico ficou para depois).
- Mapa servido pela própria VPS ou provedor contratado: só se o OpenStreetMap público bloquear ou ficar lento.
- Modo offline para o agente de campo.

## Onde está cada coisa

| Assunto | Arquivo |
|---|---|
| Contexto e decisões | `CLAUDE.md` (seção "Decisões já tomadas") |
| Requisitos | `PRD.md`, `VERSAO-FINAL.md` |
| Plano e andamento da versão final | `PLANO-FINAL.md`, `ETAPAS-FINAL.md` |
| Instalar, configurar, testar | `README.md` |
| Produção e operação | `docs/operacao/` (VPS, nginx, backup, manual de operação) |
| Manuais da equipe | `docs/manuais/` |
| LGPD | `docs/lgpd/` (inventário, RIPD, política, incidente, contrato, pendências) |
| Histórico de versões | `CHANGELOG.md` |
