# Plano de ação — versão final

Versão 1 · 15/12/2026. Base: `VERSAO-FINAL.md` (o que falta) e o protótipo aprovado em 14/12/2026.

## Premissas
- **Nada vai para produção durante o desenvolvimento.** O sistema inteiro é construído e testado na hospedagem cPanel atual, num ambiente de desenvolvimento/homologação. No fim, ele é instalado numa VPS dedicada e entra em produção.
- O código fica **portátil**: roda igual no cPanel e na VPS (PHP 8.2+, MySQL 5.7+/MariaDB 10.3+, sem extensões raras).
- Sem framework e sem Composer, como no protótipo. Só recursos nativos do PHP (PDO, GD, sodium, openssl, curl).
- O que depende da Prefeitura (conta do Brevo, DNS, arquivos oficiais, jurídico) fica **pronto para ligar**: o código existe, testado com dados de exemplo, e é ativado pela configuração.

## 1. LGPD em Casimiro de Abreu

### O que foi encontrado
- **Encarregado (DPO):** o Portal da Transparência do município tem uma página de LGPD e informa que o encarregado foi designado pelo **Ato 0763/2026, de 29/07/2026**. A função é exercida pela **Ouvidoria Municipal**, acumulando as atribuições ([transparencia.casimirodeabreu.rj.gov.br/lgpd](https://transparencia.casimirodeabreu.rj.gov.br/lgpd)).
- **Decreto municipal regulamentando a LGPD:** **não foi encontrado** em pesquisa pública. Isso não prova que não exista. **Confirmar no Diário Oficial do município com a Procuradoria.** Se existir, ele pode trazer regras próprias (inventário de dados, comitê, prazos internos), e o sistema se ajusta a elas.
- Enquanto isso, vale a **LGPD federal (Lei 13.709/2018)**, em especial o capítulo do poder público (arts. 23 a 30), e as resoluções da ANPD.

### Como o sistema se enquadra
| Tratamento | Base legal (LGPD) | Observação |
|---|---|---|
| Aviso de risco (local, foto, descrição) | art. 7º, III e art. 23 (execução de política pública: proteção e defesa civil, Lei 12.608/2012) | contato do morador é opcional |
| Pedido de ajuda / "estou seguro" | art. 7º, VII (proteção da vida) e art. 23 | |
| Cadastro nos alertas por e-mail | art. 7º, I (consentimento) | double opt-in, aceite registrado com data, hora e versão do texto; descadastro em um clique |
| Cadastro de pessoas vulneráveis (acamado, deficiência = **dado de saúde, sensível**) | art. 11, II, "b" (política pública) e "e" (proteção da vida) | criptografia, acesso só coordenação e plantão, registro de cada acesso. **Pedir parecer da Procuradoria.** |
| Famílias atingidas e danos | art. 7º, III e art. 23 | dados para assistência e para o pedido federal (S2iD) |
| Usuários do painel (servidores) | art. 7º, II e III | registros de acesso para segurança |

### Obrigações que o sistema vai atender
- **Transparência (art. 23, I):** página de privacidade com finalidade, base legal, dados coletados, prazo de guarda, compartilhamentos e **contato do encarregado** (configurável).
- **Direitos do titular (art. 18):** formulário para pedir confirmação, cópia, correção ou exclusão; o pedido entra numa fila no painel e é respondido pela Ouvidoria/encarregado. Descadastro de e-mail imediato.
- **Segurança (art. 46):** controle de acesso por perfil, 2FA, criptografia de dados sensíveis, trilha de auditoria, backups, fotos protegidas.
- **Registro das operações (art. 37):** inventário de dados (`docs/lgpd/inventario.md`) entregue à Prefeitura.
- **Incidentes (art. 48 e Resolução CD/ANPD 15/2024):** roteiro de resposta a incidente no manual de operação; o sistema registra eventos de segurança para apoiar a comunicação no prazo.
- **Retenção:** prazos configuráveis e rotina automática de anonimização (padrão sugerido abaixo, **a validar com a Procuradoria e a tabela de temporalidade de documentos do município**).

| Dado | Prazo padrão sugerido | Depois do prazo |
|---|---|---|
| Contato do morador (nome, telefone, e-mail) no aviso | 2 anos após o encerramento | apagado; o aviso continua para estatística |
| Fotos de avisos | 5 anos | apagadas, exceto as ligadas a laudo ou evento com pedido federal |
| Inscritos não confirmados | 7 dias | apagados |
| Inscritos descadastrados | imediato | e-mail apagado (fica só um hash para evitar reenvio) |
| Cadastro de vulneráveis | revisão anual obrigatória | sem revisão em 2 anos: apagado |
| Famílias atingidas | 5 anos após o evento | anonimizado |
| Registros de acesso e auditoria | 5 anos | apagados |

### Documentos para a Prefeitura (rascunhos que vamos entregar)
`docs/lgpd/`: inventário de dados, política de privacidade, termo de uso, roteiro de incidente e minuta de cláusulas de proteção de dados para o contrato (Prefeitura controladora, Cassiano operador). **Todos precisam de revisão da Procuradoria.**

## 2. Etapas de desenvolvimento

Cada etapa termina com testes, commit e merge na branch padrão. O andamento fica em `ETAPAS-FINAL.md`.

### Etapa 1 — Fundação
- Migrações versionadas (`sql/migrations/NNN_*.sql` + `tools/migrar.php`). O `schema.sql` destrutivo sai do fluxo normal.
- Ambientes no config: `desenvolvimento`, `homologacao`, `producao`. Em produção, recursos de demonstração não ligam.
- Seed separado: `sql/seed-demo.sql` (fictício, só fora de produção) e `sql/seed-inicial.sql` (categorias, níveis, modelos básicos).
- Simulador e demonstração **só existem fora de produção** (decisão de 15/12/2026): o treinamento da equipe acontece na homologação, que tem banco próprio. Em produção o simulador, a caixa de e-mail de demonstração, os logins de demonstração e o reset respondem 404. Isso evita misturar registro de treino com caso real.
- Cabeçalhos de segurança (CSP com nonce, HSTS, frame-ancestors, Referrer-Policy, Permissions-Policy) e HTTPS forçado.

### Etapa 2 — Contas e acesso
- Tela de usuários (coordenador): criar, editar, desativar, redefinir senha.
- Política de senha (mínimo 12 caracteres, bloqueio de senhas comuns), troca no primeiro acesso, "esqueci minha senha" com link de uso único (30 min).
- 2FA por app autenticador (TOTP), obrigatório para coordenador, com códigos de recuperação.
- Bloqueio por conta após tentativas erradas; sessão expira por inatividade; sessões registradas e revogáveis.
- Trilha de auditoria de todas as ações do painel e de toda visualização de dado pessoal; tela de consulta para o coordenador.

### Etapa 3 — Proteção de dados
- Fotos fora da pasta pública, servidas por PHP com checagem; hash SHA-256 de cada original.
- Links sem login (abrigo, secretaria) com validade e revogação; protocolo consultado por número só com conferência.
- Antispam por dispositivo + IP com limite alto (CGNAT); marcar trote.
- Criptografia (libsodium) de campos sensíveis: vulneráveis, famílias, contato do morador.
- Retenção automática, aceite versionado, pedidos do titular, página de privacidade completa.

### Etapa 4 — Cadastros administrativos
- Categorias e prioridades; bairros e áreas de risco com **importação de GeoJSON e KML**; modelos de alerta; secretarias com e-mail; configurações gerais (textos, telefones, encarregado).

### Etapa 5 — Comunicação real
- Camada de e-mail com dois motores: **simulado** (desenvolvimento) e **Brevo** (API v3), escolhidos no config.
- Fila de envio processada por **cron**, em lotes, com nova tentativa; webhooks do Brevo (entregue, aberto, devolvido, spam).
- Confirmação de cadastro e descadastro reais; e-mail ao morador quando o caso muda (se deixou e-mail).
- Aviso ao plantão: **Telegram** (bot só da equipe) e e-mail; escalonamento por cron quando caso alto fica parado.

### Etapa 6 — Fluxos
- Laudo de vistoria fechado (imutável depois de assinado), com hash e versão para impressão.
- Relatório do evento organizado nos blocos do FIDE; exportação CSV.
- Moderação: ocultar foto/texto sem apagar do histórico.
- Página de crise estática gerada ao salvar (aguenta pico).
- Provedor de mapas configurável (OSM em desenvolvimento; provedor contratado em produção).

### Etapa 7 — Qualidade e operação
- Testes automáticos (regras, permissões, segurança) e ponta a ponta (Playwright); GitHub Actions.
- Scripts de backup e restauração; endpoint de saúde para monitoramento.
- Guia de instalação na VPS (Nginx/Apache, PHP-FPM, MariaDB, firewall, fail2ban, HTTPS, cron, backup).
- Manual do usuário por perfil e manual de operação.

## 3. Depende da Prefeitura (não bloqueia o desenvolvimento)
1. Confirmar se existe decreto municipal da LGPD e enviar o texto.
2. Contato oficial do encarregado para a página de privacidade.
3. Parecer da Procuradoria sobre o cadastro de vulneráveis e os prazos de guarda.
4. Arquivos oficiais de bairros e áreas de risco; modelo do FIDE usado.
5. Conta do Brevo e acesso ao DNS (SPF, DKIM, DMARC).
6. Equipe (nomes e perfis) e como o plantão quer ser avisado (Telegram, e-mail).
