# Manual de operação (quem mantém o sistema)

Para o responsável técnico. Instalação na VPS: `vps.md`. Backup: `backup.md`. LGPD: `docs/lgpd/`.

## Rotina

| Quando | O que | Como |
|---|---|---|
| Sempre | Monitor externo em `/saude.php` | alerta por e-mail/Telegram quando der 503 |
| Toda semana | Olhar a tela **Envios** (coordenador) | erros de e-mail, fila parada, devoluções e reclamações de spam |
| Toda semana | Atualizações do servidor | `unattended-upgrades` faz as de segurança; reinicie quando pedir (`/var/run/reboot-required`) |
| Todo mês | Conferir laudos e auditoria | `php tools/verificar_integridade.php` (o cron já confere todo dia; sai com erro se algum laudo ou registro de auditoria foi alterado) |
| Todo mês | Revisar contas | tela **Usuários**: desativar quem saiu da equipe; tela **Auditoria**: acessos estranhos |
| A cada 3 meses | Teste de restauração | `backup.md` |
| Todo ano | Trocar tokens | `saude_token`, `brevo.webhook_token`, `sala_token`, `telegram.bot_token` (ver abaixo) |

## Atualizar o sistema

**Desenvolvimento/homologação (cPanel):** "Update from Remote" + "Deploy HEAD Commit" no Git do cPanel. O banco se atualiza sozinho: no próprio deploy ou no primeiro acesso ao site. Se a atualização falhar, o site mostra a página "Sistema em atualização" e o motivo fica no log de erros do PHP; `php tools/migrar.php` no Terminal mostra o erro na tela e continua de onde parou.

**Produção (VPS):** `vps.md`, seção 10. Sempre: backup antes, `git pull --ff-only`, `php tools/migrar.php`. Em produção o banco não se atualiza sozinho: entre o `git pull` e o `migrar.php` o site mostra a página de manutenção (com 199 e 193), então rode os dois em seguida.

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
| `auditoria_selo` | todo minuto | sela os registros novos da auditoria na corrente de hashes |
| `limpeza` | 1 h | antispam, links e sessões vencidas |
| `retencao` | 1 dia | aplica os prazos de guarda da LGPD (bloco `retencao` do config) |
| `backup` | 1 dia | backup automático (se `backup.ativo`) |
| `backup_crise` | 1 h | com o modo crise ligado: backup só do banco |
| `integridade` | 1 dia | confere laudos e auditoria; problema aparece na saúde |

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
| backup | mais de 26 h sem backup, cópia externa falhou ou ausente, modo crise sem backup recente | `php tools/backup.php` na mão e ver o erro; testar o comando de `copia_externa` |
| integridade | laudo ou auditoria alterados | `php tools/verificar_integridade.php`; tratar como incidente (roteiro de incidente) e comparar com o último selo guardado no manifesto do backup |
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
| `chave_app` | ver "Trocar a chave_app" abaixo | backups antigos continuam na chave velha: guarde-a com eles |

### Trocar a chave_app

Faça se a chave vazou ou se alguém que a conhecia saiu da equipe. O sistema continua no ar durante a troca.

1. Gere a nova: `php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"`.
2. No `app/config.php`: `'chave_app' => 'NOVA'` e `'chave_app_anterior' => 'VELHA'`. A partir daí o sistema lê com as duas e grava com a nova.
3. Confira: `php tools/trocar_chave.php` (só conta, não muda nada).
4. Recifre: `php tools/trocar_chave.php --aplicar`. Tem de terminar com "0 pendentes" e nenhum valor que "não abre".
5. Apague `chave_app_anterior` do config e guarde a chave velha no cofre, junto dos backups feitos com ela.

Efeitos: links de foto abertos naquele momento deixam de abrir (vencem em poucas horas de qualquer forma); os hashes de e-mail antigos (descadastros, eventos do Brevo) deixam de bater, o que só afeta estatística. As contas com verificação em duas etapas continuam funcionando (o segredo é recifrado).

## Pedidos de titular (LGPD)

O morador faz o pedido (acesso, correção, exclusão etc., art. 18) pelo site e recebe um protocolo. Na tela **LGPD (titular)** o coordenador vê os pedidos, encaminha ao encarregado (Ouvidoria), registra a resposta e encerra. Prazo de resposta: 15 dias. A resposta fica cifrada e cada passo vai para a Auditoria. Bases legais e prazos de guarda: `PLANO-FINAL.md`, seção 1, e `docs/lgpd/`.

Inscrito em alertas não precisa pedir: o link de descadastro vai em todo e-mail.
