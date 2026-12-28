# Instalação na VPS (produção)

Roteiro para a migração do cPanel para a VPS dedicada, no fim do desenvolvimento. Escrito para **Ubuntu Server 24.04 LTS**; em Debian 12 os comandos são os mesmos.

O sistema não precisa de Node, Composer nem Docker no servidor: só Nginx, PHP-FPM e MariaDB.

## 0. Antes de começar

- **Domínio** definido e o DNS apontando para o IP da VPS (registro A, e AAAA se houver IPv6).
- **Conta do Brevo** com o domínio remetente autenticado (SPF, DKIM, DMARC).
- **Chaves novas** para produção (não reaproveite as da homologação):
  ```bash
  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"   # chave_app
  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"   # backup.chave
  php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"         # brevo.webhook_token, saude_token, sala_token
  ```
  Guarde `chave_app` e `backup.chave` também **fora do servidor** (cofre de senhas da Prefeitura). Sem a `chave_app` os contatos cifrados não abrem; sem a `backup.chave` os backups não abrem.
- **Tamanho sugerido:** 2 vCPU, 4 GB de RAM, 60 GB SSD. Folga para o pico de um evento.

## 1. Sistema e usuário

```bash
sudo apt update && sudo apt full-upgrade -y
sudo apt install -y nginx mariadb-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-curl php8.3-zip php8.3-xml php8.3-gd unzip git ufw fail2ban unattended-upgrades certbot python3-certbot-nginx
sudo dpkg-reconfigure -plow unattended-upgrades     # atualizações de segurança automáticas
sudo timedatectl set-timezone America/Sao_Paulo
sudo adduser --disabled-password --gecos "" casimiro   # dono dos arquivos; o PHP-FPM roda como ele
```

**SSH:** entre só com chave. Em `/etc/ssh/sshd_config`: `PasswordAuthentication no`, `PermitRootLogin no`. Depois `sudo systemctl restart ssh` (teste numa segunda janela antes de fechar a primeira).

## 2. Firewall e fail2ban

```bash
sudo ufw default deny incoming
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

`/etc/fail2ban/jail.local`:
```ini
[sshd]
enabled = true

[nginx-limit-req]
enabled = true
logpath = /var/log/nginx/error.log
maxretry = 20
findtime = 60
bantime = 600
```
`sudo systemctl restart fail2ban`. O sistema já limita tentativas de login e de envio de aviso por conta própria; o fail2ban corta abuso antes de chegar ao PHP.

## 3. Banco (MariaDB)

```bash
sudo mariadb-secure-installation        # senha do root, sem usuário anônimo, sem acesso remoto
sudo mariadb -e "CREATE DATABASE casimiro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'casimiro'@'localhost' IDENTIFIED BY 'SENHA-FORTE';
  GRANT ALL PRIVILEGES ON casimiro.* TO 'casimiro'@'localhost'; FLUSH PRIVILEGES;"
```
O MariaDB escuta só em `127.0.0.1` por padrão (`bind-address`). Não abra a porta 3306 no firewall.

## 4. Código

```bash
sudo -iu casimiro
git clone https://github.com/DevCassianoGalvao/casimiroalerta.git app
cd app
cp app/config.example.php app/config.php && chmod 640 app/config.php
mkdir -p storage/avisos storage/backups && chmod 750 storage storage/avisos storage/backups
```
Preencha `app/config.php`: `ambiente => 'producao'`, `demo => false`, bloco `db`, `base_url` (com https), `chave_app`, `email`/`brevo`, `telegram`, `plantao`, `backup` (`ativo => true`, `chave`), `saude_token`, encarregado (LGPD).

Repositório privado: use uma *deploy key* só de leitura (GitHub → Settings → Deploy keys).

```bash
php tools/instalar.php          # migrações, dados iniciais e o primeiro coordenador
```

**Vindo do cPanel (dados da homologação):** em vez do `instalar.php`, faça um backup lá (`php tools/backup.php`), copie a pasta para a VPS e restaure: `php tools/restaurar.php storage/backups/AAAAMMDD-HHMMSS --producao`. A `chave_app` tem de ser a mesma da origem, senão os contatos cifrados não abrem. Em seguida, apague usuários e dados de teste que não devem ir para produção.

## 5. PHP-FPM

`/etc/php/8.3/fpm/pool.d/casimiro.conf`:
```ini
[casimiro]
user = casimiro
group = casimiro
listen = /run/php/casimiro.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 20
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500
php_admin_value[expose_php] = Off
php_admin_value[display_errors] = Off
php_admin_value[log_errors] = On
php_admin_value[upload_max_filesize] = 12M
php_admin_value[post_max_size] = 40M
php_admin_value[memory_limit] = 256M
php_admin_value[session.cookie_secure] = 1
php_admin_value[session.cookie_httponly] = 1
php_admin_value[session.cookie_samesite] = Lax
php_admin_value[open_basedir] = /home/casimiro/app:/tmp
```
Remova o pool `www.conf` se não for usado. `sudo systemctl restart php8.3-fpm`.

`pm.max_children`: cada processo usa ~40 MB; 20 cabem folgados em 4 GB junto com o MariaDB. Em pico, quem segura o tranco é a página leve `crise.html`, que não passa pelo PHP.

## 6. Nginx e HTTPS

Copie `docs/operacao/nginx.conf` para `/etc/nginx/sites-available/casimiro`, troque o domínio e:
```bash
sudo ln -s /etc/nginx/sites-available/casimiro /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d alerta.SEU-DOMINIO.gov.br --redirect -m EMAIL-DO-RESPONSAVEL --agree-tos
```
O certbot renova sozinho (`systemctl list-timers | grep certbot`). Confira a nota em https://www.ssllabs.com/ssltest/.

## 7. Cron

`sudo crontab -u casimiro -e`:
```
* * * * * php /home/casimiro/app/tools/cron.php >/dev/null 2>&1
```
Uma linha só: filas de e-mail, plantão, escalonamento, página de crise, limpeza, prazos da LGPD e o backup diário (quando `backup.ativo`).

## 8. Backup fora do servidor

O backup diário fica em `storage/backups`. **Isso não basta:** se a VPS se perder, os backups vão junto. Configure o `rclone` para um armazenamento de objetos (S3, Backblaze B2, Wasabi etc.; `rclone config` como o usuário `casimiro`) e ponha no config:
```php
'copia_externa' => 'rclone copy {pasta} remoto:casimiro-backups/{nome}',
```
O sistema roda o comando depois de cada backup (diário e de crise) e a saúde acusa se a cópia falhar ou se não houver cópia configurada em produção. Use um bucket com retenção/bloqueio de objeto (object lock): assim nem quem invadir o servidor consegue apagar as cópias.
Detalhes e teste de restauração em `docs/operacao/backup.md`.

## 9. Monitoramento

- Cadastre `https://SEU-DOMINIO/saude.php` num monitor externo (UptimeRobot, Uptime Kuma, Better Stack). HTTP 503 = algo essencial falhou. Com `?t=saude_token` aparece o detalhe de cada checagem (não ponha o token em monitor público).
- O painel **Envios** mostra o cron, as filas e os erros de e-mail.
- Logs: `/var/log/nginx/`, `journalctl -u php8.3-fpm`. O `logrotate` já vem configurado para eles.

## 10. Atualização (deploy)

```bash
sudo -iu casimiro
cd app && php tools/backup.php --sem-fotos     # antes de qualquer atualização
git pull --ff-only
php tools/migrar.php
php tools/verificar_integridade.php
```
Entre o `git pull` e o `migrar.php`, se houver migração nova, o site mostra a página de manutenção: rode os dois em seguida.
Sem passo de build. Se algo der errado: `git checkout <commit anterior>` e, se a migração mexeu em dados, `php tools/restaurar.php <pasta> --producao`.

## 11. Conferência final antes de abrir ao público

- [ ] `https://SEU-DOMINIO/saude.php?t=TOKEN` com tudo `ok` (cron, e-mail Brevo, mapa, backup, segurança)
- [ ] Login de coordenador com 2FA; senhas da equipe trocadas no primeiro acesso
- [ ] Simulador, caixa de demonstração e logins de demonstração **não** aparecem
- [ ] E-mail de teste na tela Envios chega e o webhook do Brevo registra o evento
- [ ] Mensagem de teste do plantão chega no Telegram
- [ ] `crise.html` abre e se atualiza ao mudar o texto do modo crise
- [ ] Backup criado, copiado para fora e **restaurado** num banco de teste (`backup.md`)
- [ ] Contato do encarregado (LGPD) e política de privacidade revisados (`docs/lgpd/pendencias.md`)
- [ ] Polígonos oficiais de bairros e áreas importados (`docs/dados-oficiais.md`)
