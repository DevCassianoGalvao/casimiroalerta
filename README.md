# Casimiro Alerta

Sistema de gestão de riscos e alertas para a **Defesa Civil de Casimiro de Abreu (RJ)**.
O protótipo foi apresentado e aprovado em 14/12/2026; agora está em construção a **versão final** (`VERSAO-FINAL.md`, `PLANO-FINAL.md`, andamento em `ETAPAS-FINAL.md`). Nada vai para produção durante o desenvolvimento.

O config tem um `ambiente`: `desenvolvimento`, `homologacao` ou `producao`. Fora de produção, com `'demo' => true`, valem os dados fictícios, o simulador e a caixa de e-mail de demonstração. Em produção tudo isso fica desligado.

- Stack: HTML, CSS e JavaScript puros · PHP 8 sem framework e sem Composer · MySQL 5.7+ / MariaDB 10.3+ (sem funções espaciais).
- Mapas: Leaflet + OpenStreetMap. Bibliotecas (Leaflet, Leaflet.heat, Chart.js, qrcode-generator) já estão em `public/assets/vendor`, sem CDN.
- **Estado atual e pendências: `ESTADO.md`.** Versão: `VERSION` e `CHANGELOG.md`.
- Contexto, decisões e requisitos: `CLAUDE.md`, `PRD.md`, `PLANO.md`. Andamento das etapas: `ETAPAS.md`.

---

## 1. Instalar no cPanel

1. **Subdomínio.** No cPanel, crie o subdomínio e **aponte a raiz do documento para a pasta `public`** do projeto (ex.: `/home/USUARIO/casimiro-alerta/public`). Ative o **SSL (AutoSSL)**: o GPS do celular só funciona em HTTPS.
2. **Banco.** Em *MySQL® Databases*, crie o banco, o usuário e dê todos os privilégios ao usuário no banco.
3. **Configurar.** Copie `app/config.example.php` para `app/config.php` (no Gerenciador de Arquivos) e preencha o bloco `db` (host, nome, usuário, senha) e o `ambiente`. Nome, cores, telefones e textos também ficam nesse arquivo. Se for usar a TV da sala de situação sem login, defina `sala_token` com um valor longo e aleatório.
4. **Criar as tabelas (SSH ou Terminal do cPanel).** `php tools/instalar.php` aplica as migrações, carrega os dados iniciais e pede nome, e-mail e senha do primeiro coordenador. Para a demonstração com dados fictícios: `php tools/instalar.php --demo` (recusado em produção). Depois de cada deploy, fora de produção, o site aplica as migrações sozinho no primeiro acesso (`migrar_automatico` no config); em produção, rode `php tools/migrar.php` (seguro rodar várias vezes; `--status` só lista o que falta). Sem SSH: importe no phpMyAdmin os arquivos de `sql/migrations/` em ordem e depois `sql/seed-inicial.sql` (ou `sql/seed-demo.sql`).
5. **Deploy pelo Git.** Edite `.cpanel.yml` (troque `CPANELUSER` e a pasta de destino). Em *Git™ Version Control* → o repositório → **Update from Remote** e **Deploy HEAD Commit**. O deploy não sobrescreve `app/config.php` nem as fotos enviadas.
6. **Fotos e cron.** As fotos ficam fora da pasta pública, em `storage/avisos` (o deploy cria a pasta com 750; o `.htaccess` de `storage/` nega acesso direto) e são servidas por `foto.php` com link assinado. No *Cron Jobs* do cPanel, crie `* * * * * php /home/USUARIO/casimiro-alerta/tools/cron.php` (a cada minuto: filas de e-mail e alertas, avisos ao plantão, escalonamento, limpeza e prazos de guarda da LGPD; cada rotina tem seu intervalo; `--forcar --verbose` para rodar na mão). Quem vem do protótipo roda uma vez `php tools/mover_fotos.php` (tira as fotos de `public/uploads`) e, com a `chave_app` preenchida, `php tools/cifrar_dados.php` (cifra contato de avisos, famílias e vulneráveis).
7. **E-mail (Brevo).** Sem configurar, o sistema fica no motor `simulado` (nada sai; a caixa de demonstração mostra as mensagens). Para enviar de verdade:
   - No Brevo, cadastre e autentique o domínio remetente (registros **SPF, DKIM e DMARC** no DNS) e crie uma **chave de API** (SMTP & API → API Keys).
   - No `app/config.php`: `base_url` (endereço público com https, usado nos links dos e-mails), bloco `email` (`motor` = `brevo`, `remetente`, `remetente_nome`, `responder_para`) e bloco `brevo` (`api_key` e `webhook_token`, um texto aleatório de 24 caracteres ou mais).
   - No Brevo, em Transactional → Settings → Webhook, cadastre `https://SEU-DOMINIO/webhooks/brevo.php?t=WEBHOOK_TOKEN` com os eventos entregue, aberto, clique, hard bounce, e-mail inválido, bloqueado, spam e descadastro. Bounce e spam tiram o e-mail da lista.
   - Cada alerta sai como uma mensagem por pessoa (com link de descadastro no cabeçalho), em lotes pelo cron; falha temporária tenta de novo com espera crescente.
   - A tela **Envios** (coordenador) mostra o motor, o que falta configurar, se o cron está rodando, contagens, erros e eventos do webhook, e tem botões para e-mail de teste, processar a fila e repetir os que falharam.
8. **Plantão (Telegram e e-mail).** Avisos de prioridade alta e casos parados além do prazo avisam o plantão. Crie um bot com o @BotFather, ponha o bot no grupo do plantão, pegue o `chat_id` do grupo e preencha o bloco `telegram` (`ativo`, `bot_token`, `chat_id`). Em `plantao.emails`, os e-mails que também recebem. A mensagem leva protocolo, categoria, bairro e link do painel, nunca dados do morador.
9. **Mapa.** O mapa usa os blocos públicos do OpenStreetMap, também em produção (decisão do projeto). Eles não têm garantia e a política de uso proíbe uso pesado: se houver bloqueio ou lentidão, preencha o bloco `mapa_provedor` do config com um provedor (MapTiler, Stadia, Carto etc.) ou com blocos servidos pela própria VPS (`url` com `{chave}`, `atribuicao`, `chave`).
10. **Página leve de crise.** O sistema grava `public/crise.html` (HTML puro, sem banco) sempre que o modo crise, os abrigos ou as interdições mudam, e o cron confere a cada minuto. A pasta `public` precisa aceitar escrita pelo PHP. É o link para divulgar em pico de acesso (redes, texto do IDAP, rádio).
11. **Laudos.** Todo laudo é selado ao salvar a vistoria: recebe número (`LV-AAAA-NNNNN`), código de verificação e hash SHA-256, e não pode mais ser editado; correção gera nova versão com motivo. Qualquer pessoa confere o papel em `/verificar/`. `php tools/verificar_integridade.php` confere todos (rode depois de restaurar um backup).
12. **Backup.** Preencha o bloco `backup` (`ativo => true`, `chave` com `base64_encode(random_bytes(32))`): o cron faz um backup cifrado por dia em `storage/backups` (banco + fotos + manifesto com SHA-256) e mantém os últimos 14. Na mão: `php tools/backup.php` (`--sem-fotos`, `--listar`). Restaurar: `php tools/restaurar.php storage/backups/PASTA`. Copie os backups para fora do servidor e guarde `chave_app` e `backup.chave` fora dele: `docs/operacao/backup.md`.
13. **Saúde.** `/saude.php` responde `ok`/`alerta`/`falha` (503 em falha) para um monitor externo; com `saude_token` no config, `?t=TOKEN` mostra cada checagem (banco, migrações, cron, filas, fotos, disco, backup, e-mail, mapa, segurança).
14. **Teste.** Abra o site, entre em `/painel/` e confira. As datas do seed se ajustam sozinhas para "agora" no primeiro acesso.

> Dica: no painel do coordenador, **Simulador → Resetar demonstração** volta tudo ao estado inicial antes de cada apresentação.

**Se o servidor for MySQL/MariaDB antigo:** o código usa só SQL comum (sem funções espaciais, sem tipo JSON). Confirme a versão em *MySQL® Databases* ou no phpMyAdmin (rodapé).

### Testes automáticos

- `php tests/run.php` cria o banco `ca_teste` (ou o de `DB_NOME`), sobe um servidor local e roda os testes de unidade e de segurança (permissões, CSRF, XSS, SQL, fotos assinadas, links vencidos, bloqueio de login, modo produção). Variáveis: `DB_HOST`, `DB_PORTA`, `DB_USUARIO`, `DB_SENHA`, `DB_NOME`. `php tests/run.php laudo` roda só os testes com "laudo" no nome.
- `npm install && npx playwright install chromium && node tests/e2e/run.js` percorre os fluxos no navegador (morador, operador, agente, coordenador, alerta) e confere que nenhuma página tem erro de JavaScript ou de CSP.
- O GitHub Actions (`.github/workflows/testes.yml`) roda tudo a cada push em PHP 8.1 + MySQL 5.7, PHP 8.3 + MariaDB 10.3 e PHP 8.3 + MariaDB 10.11.
- `CASIMIRO_CONFIG=/caminho/config.php` faz o sistema usar outro arquivo de config (testes, restauração de teste).

- `php tests/carga.php https://ENDERECO --simultaneos=200 --segundos=60` simula o pico de um evento (só leitura; rode de outro computador, na homologação). Meta: p95 < 2 s e erros < 1%.
- Análise estática com `php phpstan.phar analyse` (baixe o `phpstan.phar` do GitHub do PHPStan; o CI já faz).

### Produção (VPS) e operação

`docs/operacao/vps.md` (instalação: Nginx, PHP-FPM, MariaDB, HTTPS, firewall, cron, backup externo), `docs/operacao/nginx.conf`, `docs/operacao/backup.md` e `docs/operacao/manual-operacao.md` (rotina, saúde, incidentes, troca de chaves). Manuais da equipe por perfil: `docs/manuais/`.

## 2. Rodar no notebook (plano B)

Precisa de PHP 8 (com `pdo_mysql`, `gd`, `mbstring`) e MySQL/MariaDB.

```bash
# 1) banco
mysql -uroot -e "CREATE DATABASE casimiro_alerta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                 CREATE USER 'casimiro'@'localhost' IDENTIFIED BY 'casimiro';
                 GRANT ALL ON casimiro_alerta.* TO 'casimiro'@'localhost';"
# 2) configuração (o padrão já usa casimiro/casimiro em 127.0.0.1)
cp app/config.example.php app/config.php
# 3) tabelas e dados fictícios
php tools/instalar.php --demo
# 4) servidor
php -S 127.0.0.1:8080 -t public
```

Abra `http://127.0.0.1:8080/`. O GPS funciona em `localhost`. Sem internet, os mapas ficam sem o fundo do OpenStreetMap (os polígonos e pontos continuam aparecendo): leve o roteador do celular e um vídeo curto do roteiro.

## 3. Logins de demonstração

Na tela `/painel/login.php` há botões **"entrar como…"**. Senha de todos: `demo123`.

| Perfil | E-mail | O que vê |
|---|---|---|
| Coordenador | `coordenador@exemplo.com` | tudo, inclusive modo crise e simulador |
| Operador de plantão | `operador1@exemplo.com`, `operador2@exemplo.com` | fila, alertas, relatórios, recuperação, prevenção |
| Agente de campo | `agente1@exemplo.com`, `agente2@exemplo.com` | só `/campo` (vistoria no celular) |

Outros endereços de demonstração:
- Caixa de entrada simulada: `/demo/caixa.php?email=morador.demo@exemplo.com`
- Sala de situação para a TV (sem login): `/painel/sala.php?t=tv-demo-2026` (token em `app/config.php`)
- Placas com QR Code das áreas de risco: `/painel/placas.php`

## 4. Roteiro da apresentação (cerca de 20 min)

Prepare: **Simulador → Resetar demonstração**. Abra duas abas: o celular (ou a "tela dividida" do simulador) e o painel como coordenador.

1. **O problema** (fala): avisos espalhados, sem foto e sem local.
2. **No celular:** `/painel/placas.php` mostra a placa; o morador lê o QR (ou abra `/aviso/?area=encosta-professor-souza`), escolhe *barranco cedendo*, o local já vem marcado, tira uma foto, envia e recebe o **protocolo**. O aviso entra como **prioridade alta, com a etiqueta "Área de risco"**.
3. **No painel:** o aviso chega com **notificação e som** (clique em "Ativar aviso sonoro"). Abra o caso, atribua ao agente, publique uma resposta. O agente (`agente1`) abre `/campo/`, faz a **vistoria** no celular e gera o **laudo**. Um bueiro é **encaminhado a Obras** (link sem login); a secretaria atualiza e o morador vê a resposta no protocolo.
4. **Sala de situação + simulador:** abra `/painel/sala.php` na TV. No **Simulador**, cenário 1 (chuva forte, rio subindo), velocidade 5× ou 20×. A chuva passa do limite, o sistema **sugere alerta**, a fila enche, os avisos se **agrupam**.
5. **Alerta:** clique em **Preparar alerta** na sugestão (bairros da margem, nível laranja). Em **Alertas** saem, do mesmo texto, o **e-mail**, o **texto pronto para o IDAP** e o **card para as redes**. Envie (a fila simulada mostra entregues e abertos).
6. **E-mail do morador:** abra a caixa de entrada de demonstração; clique em **Preciso de ajuda** e veja o pedido entrar na fila como prioridade alta.
7. **Modo crise:** em **Modo crise**, ligue (confirmação). A página pública muda para o modo emergência. Abra o **link do abrigo** (sem login) e atualize a lotação; adicione uma rua interditada no mapa.
8. **Dia seguinte:** **Recuperação** (famílias e danos do evento fictício) → **Relatório do evento (FIDE)** → **Boletim do dia**.
9. **Relatórios do ano:** gráficos, mapa de calor, inscritos por bairro com destaque das áreas de risco, exportação CSV.
10. **Perguntas para eles:** seção 10 do `PLANO.md`.

Cenários 2 a 4 do simulador: deslizamento, ressaca e ventania. Botões **Limpar simulação** (apaga só o que a simulação criou) e **Resetar demonstração**.

## 5. Estrutura

```
public/        raiz do site (document root): index.php, aviso/, protocolo/, alertas/, guia/,
               painel/, campo/, abrigo/, secretaria/, demo/ (só fora de produção), api/ (JSON), assets/, sw.js
app/           config, bootstrap (conexão, sessão, CSRF), lib/ (geo, domínio, e-mail simulado, simulador), api/
sql/           migrations/ (NNN_*.sql, aplicadas em ordem), seed-inicial.sql, seed-demo.sql (gerado por tools/gerar_seed.php)
tools/         instalar.php, migrar.php, cron.php, mover_fotos.php, cifrar_dados.php, gerar_seed.php, gerar_icones.php
storage/       fotos dos avisos (fora do document root; não vai para o Git)
docs/dados-oficiais.md  como importar bairros e áreas de risco oficiais
docs/lgpd/     inventário de dados, política, termo de uso, roteiro de incidente, cláusulas e pendências
.cpanel.yml    deploy pelo Git
```

API: `public/api/?a=<ação>`. Prefixos: `pub_` público, `pn_` operador/coordenador, `co_` só coordenador, `ag_` qualquer usuário logado. Todo POST exige o token CSRF.

## 6. Segurança básica (mesmo sendo demo)

`password_hash`, CSRF em todos os POST, escape de saída, PDO com prepared statements, upload validado (tipo real, tamanho, reencode com GD sem EXIF, pasta sem execução de PHP), antispam (honeypot, tempo mínimo, limite por IP), cookie de sessão `HttpOnly` + `SameSite`. Versão final (Etapa 2): contas individuais com senha forte, 2FA por app autenticador (obrigatório para coordenador), bloqueio por tentativas, sessões que expiram e podem ser encerradas, trilha de auditoria. Primeiro acesso de cada pessoa: o coordenador cria a conta em **Usuários** e passa a senha temporária; a pessoa troca e, se for coordenador, ativa o 2FA. Em produção, preencha `chave_app` no config (instruções no `config.example.php`).

Proteção de dados (Etapa 3): contato do morador, famílias, vulneráveis e pedidos de titular cifrados no banco (libsodium, `chave_app`); fotos privadas com link assinado de validade curta e hash SHA-256; links sem login (abrigo, secretaria) com validade e botão para gerar outro; consulta de protocolo pelo número exige o código de 6 letras entregue ao morador; limite por aparelho e bloqueio após trotes; descadastro só por POST, apagando o e-mail; política de privacidade (`/privacidade.php`) e pedido do titular (`/meus-dados.php`, tratado em **Painel → LGPD**); prazos de guarda no bloco `retencao` do config, aplicados pelo cron. Dados do encarregado ficam no config (`encarregado`). Documentos em `docs/lgpd/`.

Cadastros (Etapa 4): em **Painel → Cadastros** o coordenador mantém categorias (com checklist da vistoria), bairros e áreas de risco (importação de GeoJSON/KML/KMZ com prévia no mapa), modelos de alerta, secretarias (com e-mail para o encaminhamento) e as configurações de uso diário (nome, telefones, textos, encarregado, regras). Esses valores ficam na tabela `configuracoes` e valem sobre o arquivo; banco, chaves, ambiente e segurança só mudam no `app/config.php`.

## 7. Limites do protótipo

- **Bairros e áreas de risco da demonstração são ilustrativos.** Os oficiais entram por **Painel → Cadastros → Importar arquivo oficial** (GeoJSON, KML ou KMZ; passo a passo em `docs/dados-oficiais.md`).
- E-mail simulado (Brevo não integrado); aviso do plantão por notificação do navegador e consulta a cada 5 s (sem web push); chuva simulada (sem Cemaden/INMET); PDF pelo "Salvar como PDF" do navegador.
- Fotos dos avisos de demonstração são ilustrações por categoria.
