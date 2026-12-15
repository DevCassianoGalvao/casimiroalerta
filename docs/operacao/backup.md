# Backup e restauração

## O que entra no backup

`php tools/backup.php` cria `storage/backups/AAAAMMDD-HHMMSS/` com:

| Arquivo | Conteúdo |
|---|---|
| `banco.sql.gz` | o banco inteiro (estrutura e dados), feito em PHP, sem depender do `mysqldump` |
| `fotos.tar.gz` | as fotos de `storage/avisos` (sai com `--sem-fotos`) |
| `manifesto.json` | data, ambiente, migrações, linhas por tabela, quantidade de laudos e o SHA-256 de cada arquivo |

Com `backup.chave` no config, os dois arquivos saem cifrados (`.enc`, libsodium). Use sempre em produção: o banco tem e-mails de inscritos e dados de vulneráveis. Os contatos dos avisos já estão cifrados com a `chave_app` também dentro do backup.

**Para restaurar é preciso das duas chaves:** `backup.chave` (abre o arquivo) e `chave_app` (abre os contatos cifrados). Guarde as duas fora do servidor.

## Automático

Com `'backup' => ['ativo' => true, ...]`, o cron faz um backup por dia e mantém os últimos `manter` (padrão 14). A saúde (`/saude.php`) avisa se o último backup tiver mais de 26 horas.

**Durante o modo crise** sai também um backup só do banco a cada hora (`backup.intervalo_crise`), em pastas `AAAAMMDD-HHMMSS-crise`, com retenção à parte (`manter_crise`, padrão 48): no pior caso perde-se uma hora de avisos e vistorias, não um dia. As fotos continuam no backup diário. A saúde avisa se o modo crise estiver ligado sem backup de crise recente. Copie também essas pastas para fora (o `rclone copy --max-age 48h` já pega).

## Cópia para fora do servidor (obrigatório)

Backup que fica só no servidor some junto com ele. Copie todo dia:

- **VPS:** `rclone copy` para armazenamento de objetos (ver `vps.md`), ou `rsync` para um servidor da Prefeitura.
- **cPanel (desenvolvimento):** o backup do próprio cPanel, ou baixar a pasta de vez em quando.

Regra 3-2-1: três cópias, em dois meios diferentes, uma fora do local.

## Restaurar

```bash
php tools/backup.php --listar                               # lista e confere cada backup
php tools/restaurar.php storage/backups/20261215-030000     # pede para digitar RESTAURAR
```
Em produção também exige `--producao`. A restauração:
1. confere cada arquivo com o SHA-256 do manifesto (recusa se algo mudou);
2. decifra (com `backup.chave`), recria as tabelas e devolve as fotos;
3. roda as migrações (o backup pode ser de uma versão anterior);
4. confere a corrente dos laudos selados e mostra se algo não bate;
5. registra a restauração na auditoria.

## Teste de restauração (a cada 3 meses)

Backup que nunca foi restaurado não é backup. Num banco à parte:
```bash
mysql -e "CREATE DATABASE casimiro_teste_restauracao CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
# copie app/config.php para /tmp/config.restauracao.php e troque db.nome para casimiro_teste_restauracao
CASIMIRO_CONFIG=/tmp/config.restauracao.php php tools/restaurar.php storage/backups/ULTIMO --sem-fotos
CASIMIRO_CONFIG=/tmp/config.restauracao.php php tools/verificar_integridade.php
mysql -e "DROP DATABASE casimiro_teste_restauracao"
```
Anote a data e o resultado no registro de operação. Em produção o `restaurar.php` pede `--producao` também nesse banco, porque o ambiente vem do config.
