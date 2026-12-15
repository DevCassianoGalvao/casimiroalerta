# Versão final — o que falta

Versão 1 · 15/12/2026 · projeto aprovado pela Prefeitura em 14/12/2026.

Este documento lista o que separa o protótipo de um sistema em produção. Ele foi escrito depois de revisar o código do protótipo (login, API, upload, banco, deploy) e serve de base para o plano de ação da versão final.

**Premissa de hospedagem:** o desenvolvimento continua na hospedagem cPanel atual. A migração para uma VPS dedicada acontece no fim, antes do lançamento oficial. Por isso, o código deve ficar portátil: nada que só funcione no cPanel.

**Regra de ouro:** nenhum dado real (morador, foto, e-mail, pessoa vulnerável) entra no sistema antes da Fase 0 estar pronta.

---

## 1. O que o protótipo já faz bem e será aproveitado
- Estrutura do código, regras de negócio (prioridade por área de risco, agrupamento de duplicados, ponto no polígono) e todas as telas.
- Base de segurança: `password_hash`, CSRF em todo POST, PDO com prepared statements, escape de saída, upload reencodado com GD (sem EXIF), pasta de uploads sem execução de PHP, `session_regenerate_id` no login, cookie `HttpOnly` + `SameSite`, configuração fora do Git.
- Design (tokens, fontes locais, ícones), acessibilidade de base e funcionamento no celular.

---

## 2. Segurança (prioridade máxima)

### 2.1 Retirar tudo o que é de demonstração
- Botões "entrar como…", senha `demo123` e faixa "dados fictícios": hoje ligados por `demo`/`demo_logins` no config. Na produção, o código de demonstração deve sair ou ficar impossível de ligar.
- **Resetar demonstração** (`co_sim_resetar`) apaga as fotos e reimporta o `seed.sql`. Em produção isso destruiria dados reais. Precisa sair da produção.
- **Simulador:** hoje grava na mesma base dos casos reais. Virar um **modo treinamento isolado** (base separada ou registros marcados que nunca aparecem em relatórios, fila real e mural).
- **`sql/schema.sql` começa com `DROP TABLE`.** Rodar isso por engano em produção apaga tudo. Trocar por **migrações versionadas** (arquivos numerados, aplicados uma vez, nunca destrutivos) e separar o seed de demonstração dos dados iniciais reais.
- `sala_token` fixo (`tv-demo-2026`) e `limite_avisos_ip_hora` alto de propósito: rever.

### 2.2 Contas e acesso
- **Tela de usuários** (só coordenador): criar, editar perfil, desativar e redefinir senha. Hoje só dá pelo phpMyAdmin.
- **Senha forte obrigatória**, troca no primeiro acesso e **"esqueci minha senha"** com link de uso único e prazo curto.
- **2FA (TOTP, app autenticador)** obrigatório para coordenador e recomendado para operadores. Dá para fazer em PHP puro, sem biblioteca externa.
- **Bloqueio por conta** após várias senhas erradas (hoje o limite é só por IP).
- **Sessão com prazo:** encerrar após inatividade (ex.: 30 min no painel; mais longo para a TV da sala de situação), "sair de todos os dispositivos" e derrubar a sessão quando o usuário é desativado.
- **Perfis revisados** com a Defesa Civil: quem vê dados pessoais, quem envia alerta para a cidade, quem liga o modo crise.

### 2.3 Links sem login (abrigo, secretaria, protocolo, e-mail)
- Hoje valem para sempre. Precisam de **validade e revogação** (ex.: link do abrigo vale durante o evento; o coordenador pode gerar outro).
- Evitar que o link vaze por cabeçalho Referer (`Referrer-Policy: no-referrer` nessas páginas).
- Protocolo: permitir consultar com **número do protocolo + um dado de conferência** (ex.: últimos dígitos do telefone), para quem perdeu o link.

### 2.4 Cabeçalhos e configuração do servidor
- Forçar HTTPS e enviar **HSTS**.
- **Content-Security-Policy** (só scripts do próprio site; hoje dá, porque as bibliotecas são locais), `X-Content-Type-Options`, `X-Frame-Options`/`frame-ancestors`, `Referrer-Policy`, `Permissions-Policy` (liberar só a geolocalização).
- `debug` sempre desligado em produção; páginas de erro sem detalhes técnicos.
- Cookie de sessão com `Secure` sempre (hoje depende de detectar HTTPS).

### 2.5 Fotos e arquivos
- As fotos ficam em `public/uploads` e qualquer pessoa com o endereço abre. Com nome aleatório é difícil adivinhar, mas foto de casa e de pessoas é dado pessoal. **Servir as fotos por PHP**, com checagem de permissão, e guardar fora da pasta pública.
- Limite de tamanho também no servidor (`upload_max_filesize`, `post_max_size`) e limite de fotos por aviso.

### 2.6 Antispam sem barrar morador
- O limite por IP bloqueia muita gente atrás do mesmo IP de operadora (CGNAT) em dia de chuva. Combinar: limite por dispositivo (cookie), tempo mínimo de preenchimento, honeypot e limite por IP bem mais alto.
- Painel para o operador **marcar aviso como trote** e bloquear o dispositivo.

### 2.7 Trilha de auditoria ("guarda tudo como prova")
- Registro **só de acréscimo** de toda ação no painel: quem fez, o quê, quando, de qual IP. Hoje existe `aviso_historico` e `log_acesso` só para vulneráveis.
- Registro de **toda visualização de dado pessoal** (telefone, e-mail, endereço de morador, vulneráveis, famílias).
- Hash (SHA-256) de cada foto original no momento do envio, para provar que não foi alterada.

### 2.8 Dados sensíveis
- Cadastro de vulneráveis tem **dado de saúde** (dado sensível na LGPD). **Criptografar esses campos** no banco (libsodium, nativo do PHP), com a chave fora do banco e fora do Git.
- O mesmo vale para telefone e endereço de famílias atingidas.

### 2.9 Revisão antes do lançamento
- Revisão de segurança do código inteiro e varredura com ferramenta (ex.: OWASP ZAP) no ambiente de homologação.

---

## 3. LGPD e governança (depende da Prefeitura)
- **Contrato** com papéis claros: Prefeitura controladora, Cassiano operador; cláusulas de sigilo, backup, incidentes e devolução dos dados no fim do contrato.
- **Encarregado (DPO)** da Prefeitura indicado na política de privacidade.
- **Política de privacidade e termos de uso** aprovados pelo jurídico (hoje `privacidade.php` é rascunho).
- **Base legal do cadastro de vulneráveis** (parecer do jurídico).
- **Retenção:** por quanto tempo guardar avisos, fotos, contatos e inscritos; rotina automática de anonimização.
- **Registro do aceite** (data, hora, versão do texto) no cadastro de alertas e no aviso com contato.
- **Direitos do titular:** pedido de cópia e de exclusão dos dados; descadastro em um clique.

---

## 4. Ferramenta: o que falta para funcionar de verdade

### 4.1 Cadastros administrativos (hoje vêm do seed)
- Usuários (item 2.2).
- Categorias de risco e prioridade padrão de cada uma.
- **Bairros e localidades:** importar os limites oficiais (GeoJSON/KML/Shapefile) e editar.
- **Áreas de risco:** importar a setorização do Serviço Geológico do Brasil e o Plano de Contingência; editar.
- Modelos de alerta (criar e editar; hoje só lista).
- Secretarias e órgãos para encaminhamento, com e-mail de contato.
- Pontos de apoio e abrigos (já existe; revisar).
- Textos, telefones e configurações gerais pelo painel, sem mexer no arquivo.

### 4.2 E-mail de verdade (Brevo)
- Conta e **domínio da Prefeitura** com SPF, DKIM e DMARC.
- **Fila de envio com cron**, em lotes, com nova tentativa em caso de falha.
- **Webhooks do Brevo** para entregues, abertos, devolvidos e denúncias de spam; remover endereços que devolvem.
- Confirmação de cadastro (double opt-in) e descadastro reais.
- Confirmar com o Brevo o tipo de envio permitido para alerta em massa (campanha × transacional) e o plano pago necessário.
- Opcional: e-mail ao morador quando o status do aviso dele muda (se deixou contato).

### 4.3 Aviso ao plantão
- Hoje só funciona com o painel aberto (consulta a cada 5 s + som).
- Opções: **web push** (funciona com o navegador fechado; no iPhone exige instalar o site na tela inicial) ou **bot de Telegram só para a equipe**. Decidir com a Defesa Civil.
- Escalonamento: aviso de prioridade alta parado há X minutos avisa o coordenador.

### 4.4 Ajustes de fluxo
- **Modo treinamento** no lugar do simulador (item 2.1).
- **Laudo de vistoria:** definir se basta nome + matrícula ou se precisa de assinatura gov.br. Avaliar PDF gerado no servidor (arquivo guardado, com hash) em vez de imprimir pelo navegador.
- **Relatório do evento** com os campos do **FIDE** atual (pegar o modelo oficial).
- **Mapa público:** confirmar o que a Prefeitura aprovou mostrar (avisos individuais ou só alertas e áreas; áreas de risco públicas ou não).
- **Moderação:** ocultar foto ou texto ofensivo, sem apagar do histórico.
- **Página de crise estática:** gerar HTML ao salvar, para aguentar pico de acesso.

### 4.5 Integrações futuras (depois do lançamento)
- Chuva real do Cemaden e avisos do INMET, no lugar da chuva simulada.
- Waze for Cities (interdições no Waze).
- NUPDEC (moradores voluntários com login).

---

## 5. Infraestrutura

### 5.1 Agora, no cPanel
- **Dois ambientes separados**, cada um com banco próprio: **homologação** (testes e treinamento) e **produção** (dados reais). O protótipo atual pode virar a homologação.
- **Backup diário** do banco e das fotos, guardado **fora do servidor** (outro provedor), com pelo menos 30 dias e **teste de restauração** mensal.
- **Monitoramento:** aviso de site fora do ar (ex.: UptimeRobot) e de erros do PHP para o Cassiano.
- **Cron** para a fila de e-mail, a limpeza e o backup.
- **PHP 8.2 ou superior.** Usuário do banco só com as permissões necessárias.
- **Mapa:** os servidores públicos do OpenStreetMap não são para uso pesado em produção (política de uso). Contratar um provedor de mapas (há planos gratuitos) ou fazer cache próprio dos blocos.
- **CDN na frente (ex.: Cloudflare grátis):** protege contra ataques e segura pico nas páginas públicas. Cuidado para não guardar em cache o painel nem a página de crise desatualizada.

### 5.2 Na VPS (fim do desenvolvimento)
- Nginx ou Apache + PHP-FPM + MariaDB, só o necessário instalado.
- Firewall (só 80/443 e SSH), SSH só com chave, fail2ban, atualizações de segurança automáticas.
- HTTPS com renovação automática (Let's Encrypt).
- Backup externo, monitoramento e logs como no item 5.1.
- Deploy por Git com script, sem depender do `.cpanel.yml`.
- Plano de migração: ensaio em homologação, janela fora da temporada de chuva se possível, DNS com TTL baixo, volta rápida se der problema.
- **SLA:** definir horário de suporte e o que acontece se o sistema cair de madrugada em dia de chuva.

---

## 6. Qualidade de código e operação
- **Testes automáticos:** regras de negócio (ponto no polígono, prioridade, duplicados, permissões) e um teste de ponta a ponta dos fluxos principais com Playwright.
- **GitHub Actions:** checar sintaxe e rodar os testes a cada mudança.
- **Migrações de banco** (item 2.1) e versões numeradas do sistema, com registro de mudanças.
- **Acessibilidade:** auditoria WCAG AA e teste em celulares reais com 4G fraco.
- **Documentação:** manual do usuário por perfil, roteiro de treinamento e manual de operação (backup, restauração, incidente).

---

## 7. Ordem sugerida
| Fase | Conteúdo |
|---|---|
| 0 — Fundação segura | migrações, separar homologação × produção, retirar demonstração, usuários, senha forte, 2FA, sessão com prazo, cabeçalhos, auditoria, fotos protegidas, backup e monitoramento |
| 1 — Dados oficiais e cadastros | importar bairros e áreas de risco, cadastros administrativos, modelos de alerta, secretarias |
| 2 — Comunicação real | Brevo com domínio da Prefeitura, fila e webhooks, aviso ao plantão (push ou Telegram), links com validade |
| 3 — LGPD e fluxos | criptografia de dados sensíveis, retenção, termos, laudo, FIDE, moderação, modo treinamento |
| 4 — Pré-lançamento | testes, revisão de segurança, acessibilidade, treinamento da equipe, piloto com a Defesa Civil |
| 5 — VPS e lançamento | montar a VPS, migrar, divulgar à população |
| 6 — Evolução | Cemaden/INMET, Waze for Cities, NUPDEC |

## 8. O que precisamos da Prefeitura
1. O que pediram de mudança na reunião de 14/12.
2. Respostas das perguntas em aberto (seção 10 do `PLANO.md`).
3. Arquivos oficiais de bairros e áreas de risco, Plano de Contingência e modelo do FIDE.
4. Conta do Brevo e acesso ao DNS para o domínio e o e-mail.
5. Contrato, encarregado (DPO), política de privacidade e base legal do cadastro de vulneráveis.
6. Lista da equipe (nomes, perfis) e como o plantão quer ser avisado.
