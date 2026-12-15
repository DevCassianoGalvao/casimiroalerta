# Manual de operação (quem mantém o sistema)

Para o responsável técnico. Instalação na VPS: `vps.md`. Backup: `backup.md`. LGPD: `docs/lgpd/`.

## Rotina

| Quando | O que | Como |
|---|---|---|
| Sempre | Monitor externo em `/saude.php` | alerta por e-mail/Telegram quando der 503 |
| Toda semana | Olhar a tela **Envios** (coordenador) | erros de e-mail, fila parada, devoluções e reclamações de spam |
| Toda semana | Atualizações do servidor | `unattended-upgrades` faz as de segurança; reinicie quando pedir (`/var/run/reboot-required`) |
| Todo mês | Conferir os laudos | `php tools/verificar_laudos.php` (sai com erro se algum laudo foi alterado) |
| Todo mês | Revisar contas | tela **Usuários**: desativar quem saiu da equipe; tela **Auditoria**: acessos estranhos |
| A cada 3 meses | Teste de restauração | `backup.md` |
| Todo ano | Trocar tokens | `saude_token`, `brevo.webhook_token`, `sala_token`, `telegram.bot_token` (ver abaixo) |

## Atualizar o sistema

**Desenvolvimento/homologação (cPanel):** "Update from Remote" + "Deploy HEAD Commit" no Git do cPanel e depois, no Terminal do cPanel, `php tools/migrar.php`.

**Produção (VPS):** `vps.md`, seção 10. Sempre: backup antes, `git pull --ff-only`, `php tools/migrar.php`.

Regras:
- O banco só muda por migração (`sql/migrations/NNN_*.sql`). Nunca edite uma migração já aplicada: crie outra.
- Antes de subir, os testes têm de passar (`php tests/run.php` e `node tests/e2e/run.js`; o GitHub roda os dois a cada push).

## O cron

Uma linha, a cada minuto: `php tools/cron.php`. Cada rotina tem o seu intervalo:

| Rotina | Intervalo | Faz |
|---|---|---|
| `emails` | todo minuto | envia a fila de e-mails transacionais |
| `alertas` | todo minuto | envia os alertas (um e-mail por inscrito) |
| `plantao` | todo minuto | avisa o plantão (Telegram + e-mail) |
| `escalonamento` | 1 min | caso urgente sem resposta vai para o plantão |
| `crise_estatica` | todo minuto | regera `crise.html` se o modo crise mudou |
| `limpeza` | 1 h | antispam, links e sessões vencidas |
| `retencao` | 1 dia | aplica os prazos de guarda da LGPD (bloco `retencao` do config) |
| `backup` | 1 dia | backup automático (se `backup.ativo`) |

Para rodar uma rotina na mão: `php tools/cron.php`. A saúde acusa falha se o cron ficar mais de 10 minutos parado.

## Saúde (`/saude.php`)

Sem token: só `ok`, `alerta` ou `falha` (503). Com `?t=saude_token`: cada checagem.

| Checagem | Falha quando | O que fazer |
|---|---|---|
| banco | não conecta | MariaDB parado (`systemctl status mariadb`), senha errada no config |
| migracoes | há migração pendente | `php tools/migrar.php` |
| cron | parado há mais de 10 min | conferir o crontab e rodar `php tools/cron.php` na mão para ver o erro |
| fila_emails | e-mails parados ou com erro | tela Envios; chave do Brevo; limite da conta |
| fotos | pasta sem escrita | permissões de `storage/avisos` (dono = usuário do PHP) |
| disco | pouco espaço | apagar backups antigos (já copiados para fora), logs |
| backup | mais de 26 h sem backup | `php tools/backup.php` na mão e ver o erro |
| crise_estatica | página desatualizada | permissão de escrita em `public/` para `crise.html` |
| email | motor simulado em produção | `email.motor = 'brevo'` e `base_url` |
| mapa | (só informa) | o mapa usa o OSM público; se o fundo do mapa parar de carregar, preencher `mapa_provedor` |
| seguranca | HTTPS, chave ou demo fora do padrão | seguir a mensagem |

## Incidentes

**Sistema fora do ar durante um evento:**
1. A população tem 199/193 e o IDAP. O sistema não é o canal de emergência; não atrase o socorro tentando consertar.
2. Se o PHP caiu mas o Nginx está no ar, `crise.html` continua aparecendo (é estática).
3. Ver `/saude.php?t=...`, `journalctl -u php8.3-fpm -n 100`, `/var/log/nginx/error.log`.
4. Sobrecarga: aumentar `pm.max_children` com cuidado (memória) ou subir a VPS de plano.

**Suspeita de invasão ou vazamento de dados:** siga `docs/lgpd/roteiro-incidente.md` (comunicação ao encarregado e, se for o caso, à ANPD e aos titulares em até 3 dias úteis). Não apague logs nem a auditoria; tire um backup do estado atual antes de mexer.

**Conta de servidor comprometida:** desative a conta na tela Usuários (encerra as sessões), troque a senha dela e confira a Auditoria a partir do último acesso legítimo.

## Trocar chaves e tokens

| Chave | Como trocar | Cuidado |
|---|---|---|
| `saude_token` | trocar no config e no monitor externo | nenhum |
| `brevo.webhook_token` | trocar no config e na URL do webhook no painel do Brevo | eventos no meio da troca se perdem (só estatística) |
| `sala_token` | trocar no config | a TV da sala precisa do link novo |
| `telegram.bot_token` | gerar outro no @BotFather e trocar no config | testar pela tela Envios |
| senha do banco | `ALTER USER` no MariaDB e config | fazer as duas coisas juntas |
| `backup.chave` | trocar no config | **os backups antigos continuam precisando da chave antiga: guarde as duas** |
| `chave_app` | **não troque sem planejar**: ela abre os contatos cifrados | precisa de rotina de re-cifra; fale com o desenvolvedor |

## Pedidos de titular (LGPD)

O morador faz o pedido (acesso, correção, exclusão etc., art. 18) pelo site e recebe um protocolo. Na tela **LGPD (titular)** o coordenador vê os pedidos, encaminha ao encarregado (Ouvidoria), registra a resposta e encerra. Prazo de resposta: 15 dias. A resposta fica cifrada e cada passo vai para a Auditoria. Bases legais e prazos de guarda: `PLANO-FINAL.md`, seção 1, e `docs/lgpd/`.

Inscrito em alertas não precisa pedir: o link de descadastro vai em todo e-mail.
