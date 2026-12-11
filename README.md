# Casimiro Alerta · protótipo de demonstração

Sistema de gestão de riscos e alertas para a **Defesa Civil de Casimiro de Abreu (RJ)**.
Protótipo para a apresentação de **segunda-feira, 14/12/2026**. Todos os dados são **fictícios**, e-mail e notificações são **simulados** (nada sai de verdade) e uma faixa "Ambiente de demonstração · dados fictícios" aparece em todas as telas.

- Stack: HTML, CSS e JavaScript puros · PHP 8 sem framework e sem Composer · MySQL 5.7+ / MariaDB 10.3+ (sem funções espaciais).
- Mapas: Leaflet + OpenStreetMap. Bibliotecas (Leaflet, Leaflet.heat, Chart.js, qrcode-generator) já estão em `public/assets/vendor`, sem CDN.
- Contexto, decisões e requisitos: `CLAUDE.md`, `PRD.md`, `PLANO.md`. Andamento das etapas: `ETAPAS.md`.

---

## 1. Instalar no cPanel

1. **Subdomínio.** No cPanel, crie o subdomínio e **aponte a raiz do documento para a pasta `public`** do projeto (ex.: `/home/USUARIO/casimiro-alerta/public`). Ative o **SSL (AutoSSL)**: o GPS do celular só funciona em HTTPS.
2. **Banco.** Em *MySQL® Databases*, crie o banco, o usuário e dê todos os privilégios ao usuário no banco.
3. **Importar o SQL.** No *phpMyAdmin*, selecione o banco e importe, nesta ordem, `sql/schema.sql` e `sql/seed.sql`. (Alternativa por SSH: `php tools/instalar.php`, depois de criar o `app/config.php`.)
4. **Configurar.** Copie `app/config.example.php` para `app/config.php` (no Gerenciador de Arquivos) e preencha o bloco `db` (host, nome, usuário, senha). Nome, cores, telefones e textos também ficam nesse arquivo. Troque `sala_token` por um valor seu.
5. **Deploy pelo Git.** Edite `.cpanel.yml` (troque `CPANELUSER` e a pasta de destino). Em *Git™ Version Control* → o repositório → **Update from Remote** e **Deploy HEAD Commit**. O deploy não sobrescreve `app/config.php` nem as fotos enviadas.
6. **Permissão de escrita** em `public/uploads/avisos` (755; o deploy já cria a pasta).
7. **Teste.** Abra o site, entre em `/painel/` e confira. As datas do seed se ajustam sozinhas para "agora" no primeiro acesso.

> Dica: no painel do coordenador, **Simulador → Resetar demonstração** volta tudo ao estado inicial antes de cada apresentação.

**Se o servidor for MySQL/MariaDB antigo:** o código usa só SQL comum (sem funções espaciais, sem tipo JSON). Confirme a versão em *MySQL® Databases* ou no phpMyAdmin (rodapé).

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
php tools/instalar.php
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
               painel/, campo/, abrigo/, secretaria/, demo/, api/ (JSON), assets/, sw.js
app/           config, bootstrap (conexão, sessão, CSRF), lib/ (geo, domínio, e-mail simulado, simulador), api/
sql/           schema.sql, seed.sql (gerado por tools/gerar_seed.php)
tools/         gerar_seed.php, instalar.php
.cpanel.yml    deploy pelo Git
```

API: `public/api/?a=<ação>`. Prefixos: `pub_` público, `pn_` operador/coordenador, `co_` só coordenador, `ag_` qualquer usuário logado. Todo POST exige o token CSRF.

## 6. Segurança básica (mesmo sendo demo)

`password_hash`, CSRF em todos os POST, escape de saída, PDO com prepared statements, upload validado (tipo real, tamanho, reencode com GD sem EXIF, pasta sem execução de PHP), antispam (honeypot, tempo mínimo, limite por IP), cookie de sessão `HttpOnly` + `SameSite`. Faltam para a versão final: 2FA, senha forte obrigatória, backups, política de retenção de dados.

## 7. Limites do protótipo

- **Bairros e áreas de risco são aproximados e ilustrativos** (polígonos gerados, não são limites oficiais). Os nomes das localidades precisam ser conferidos com a Prefeitura.
- E-mail simulado (Brevo não integrado); aviso do plantão por notificação do navegador e consulta a cada 5 s (sem web push); chuva simulada (sem Cemaden/INMET); PDF pelo "Salvar como PDF" do navegador.
- Fotos dos avisos de demonstração são ilustrações por categoria.
