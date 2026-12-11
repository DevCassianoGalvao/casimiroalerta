# Brief para o Claude Design · Apresentação completa do Casimiro Alerta

> Cole este arquivo no Claude Design e anexe as imagens listadas na seção 9 (pasta `docs/design/depois/` do repositório).
> Peça: **"Monte uma apresentação de slides seguindo este brief, slide por slide."**

---

## 1. O que é para fazer

Uma apresentação de slides **completa** do **Casimiro Alerta**, sistema de gestão de riscos e alertas da **Defesa Civil de Casimiro de Abreu (RJ)**.

A apresentação tem dois usos:
1. **Reunião com a Defesa Civil e a Prefeitura** (segunda, 14/12/2026): mostrar o que o sistema faz e fechar as decisões em aberto.
2. **Material de treinamento:** a equipe (coordenador, operadores de plantão e agentes de campo) aprende a usar **todas as funcionalidades**, tela por tela.

Por isso cada funcionalidade precisa de: **o que é**, **quem usa**, **onde fica** (endereço da tela) e **como usar** (passos curtos).

Tamanho esperado: **30 a 34 slides**, formato 16:9, com notas do apresentador em cada slide.

## 2. Público e tom

- **Público:** coordenador e equipe da Defesa Civil, secretários e técnicos da Prefeitura. Gente prática, que trabalha sob pressão em dia de chuva. Nem todos são da área de tecnologia.
- **Tom:** institucional, claro e direto. Frases curtas, verbos no imperativo nos passos ("Toque em", "Escolha", "Envie").
- **Português do Brasil.** Sem jargão técnico (nada de "API", "endpoint", "frontend" nos slides; pode aparecer só nas notas).
- **Proibido:** qualquer marca política, nome de vereador ou partido, e qualquer referência a "Friburgo no Mapa". O dono do sistema é a Prefeitura / Defesa Civil.
- O nome **"Casimiro Alerta" é provisório.** A Prefeitura escolhe o nome final (outras opções: Alerta Casimiro, Casimiro Seguro, Defesa Civil na Mão). Mostrar isso no slide de decisões.

## 3. Identidade visual (seguir o sistema já construído)

**Cores** (as mesmas do site):

| Uso | Cor |
|---|---|
| Azul-marinho principal (fundos de destaque, títulos) | `#0B2A4A` |
| Azul secundário (links, informativo) | `#1D4E89` |
| Azul muito claro (superfícies) | `#EEF3F9` |
| Laranja de destaque (botão principal, marcadores) | `#F28C28` |
| Laranja escuro para texto sobre branco | `#A84E00` |
| Vermelho de emergência | `#B3261E` |
| Amarelo "Atenção" | `#FFC83D` |
| Verde "seguro / vagas" | `#1B6E3C` |
| Fundo claro | `#F4F6F9` |
| Texto | `#13202E` |

**Níveis de alerta** (sempre cor + ícone + texto, nunca só cor):
Informativo (azul, ícone "i") · Atenção (amarelo, triângulo) · Alerta (laranja, losango) · Máximo (vermelho, sirene).

**Tipografia:**
- Títulos e números grandes: **Barlow Semi Condensed**, peso 700 (lembra placa de sinalização).
- Texto: **Atkinson Hyperlegible Next** (feita para leitura fácil).
- Se não tiver essas fontes, usar equivalentes condensadas para título e uma sem serifa bem legível para texto.

**Elementos gráficos:**
- Marcador laranja curto (barra de 44 × 5 px) acima dos títulos de seção.
- Padrão de linhas onduladas suaves (curvas de nível) em fundos azul-marinho.
- Ilustração da paisagem de Casimiro: serra ao fundo, rio descendo, casas, mar e um sinal de alerta laranja no alto da serra (ver a imagem da página inicial).
- Ícones de traço sólido arredondado (estilo Phosphor Icons, peso bold).
- Faixa vermelha "Emergência agora? 199 · 193" como elemento recorrente no rodapé dos slides do morador.
- Pouca sombra, cantos arredondados (12 a 18 px), muito espaço em branco. Evitar visual genérico de "cartõezinhos brancos com sombra".

**Layout sugerido:** capa e aberturas de seção em azul-marinho com a ilustração; slides de funcionalidade com a captura de tela à direita (celular em moldura de aparelho, painel em moldura de navegador) e o texto à esquerda.

## 4. Mensagens principais (o fio da apresentação)

1. O morador **avisa** o risco pelo celular, com local e foto, e recebe um **protocolo**.
2. A Defesa Civil **organiza tudo numa fila só**, com prioridade, e **responde** ao morador.
3. A Defesa Civil **alerta** a população por e-mail, por bairro, e o sistema já prepara o texto do **IDAP** e o card das redes.
4. Em evento grave, o **modo crise** transforma o site numa página de emergência.
5. Depois do evento, a **recuperação** e os **relatórios** saem prontos.
6. **Não substitui o 199/193 nem o IDAP. Complementa.**

## 5. Regras de conteúdo que não podem faltar

- **Emergência é 199 (Defesa Civil) e 193 (Bombeiros).** O botão fica visível em todas as telas.
- **O e-mail não é canal de emergência:** é aviso preventivo e detalhe por bairro.
- **O alerta oficial é o IDAP** (SMS 40199, WhatsApp, Telegram, TV, cell broadcast), que a própria Defesa Civil já opera. O sistema não manda SMS nem WhatsApp.
- **Não precisa baixar aplicativo:** é um site que funciona no celular.
- Tudo o que aparece é **protótipo com dados fictícios**. A faixa "Ambiente de demonstração · dados fictícios" aparece em todas as telas. Bairros e áreas de risco do mapa são **ilustrativos**.

## 6. Estrutura slide por slide

### Bloco A · Abertura

**Slide 1 · Capa**
- Título: **Casimiro Alerta**
- Subtítulo: Sistema de gestão de riscos e alertas · Defesa Civil de Casimiro de Abreu
- Rodapé: Protótipo de demonstração · dezembro de 2026
- Visual: fundo azul-marinho com a ilustração da paisagem e o escudo da marca (escudo laranja com serra e mar).

**Slide 2 · O problema**
- Hoje os avisos chegam espalhados: telefone, WhatsApp de servidor, rede social.
- Sem local exato, sem foto, sem registro.
- O morador não sabe se alguém viu. A equipe não tem visão do todo em dia de chuva.
- Visual: três ícones (telefone, mensagem, papel) se dispersando.

**Slide 3 · A solução em uma frase**
- "O morador avisa, a Defesa Civil organiza, responde e alerta."
- Diagrama em ciclo: Morador avisa → Fila do plantão → Vistoria → Resposta ao morador → Alerta por bairro → (volta ao morador).

**Slide 4 · Como ele se encaixa no que já existe**
- Diagrama com três caixas:
  - **199 / 193:** emergência agora (telefone).
  - **IDAP (SMS 40199):** alerta oficial federal, a Defesa Civil escreve e desenha a área.
  - **Casimiro Alerta:** avisos dos moradores, gestão dos casos, alertas preventivos por e-mail, modo crise e relatórios.
- Frase de destaque: **"Complementa o IDAP. Não concorre com ele."**

**Slide 5 · Quem usa**
Quatro perfis, com ícone e uma linha cada:
- **Morador:** avisa riscos, acompanha o protocolo, recebe alertas do bairro.
- **Operador de plantão:** recebe os avisos, despacha, responde, envia alertas.
- **Agente de campo:** faz a vistoria pelo celular e gera o laudo.
- **Coordenador:** tudo o que o operador faz, mais modo crise e simulador.
- Extra: **responsável por abrigo** e **outras secretarias** recebem um link próprio, sem precisar de login.

**Slide 6 · Mapa do sistema**
- Visão geral em blocos (estilo mapa do metrô ou árvore):
  - Site público: Início · Avisar um risco · Alertas · O que fazer · Meu protocolo
  - Painel: Fila e mapa · Aviso por telefone · Alertas · Modo crise · Sala de situação · Relatórios · Recuperação · Prevenção · Simulador
  - Campo: Vistoria no celular
  - Links sem login: Abrigo · Secretaria · Sala de situação na TV

### Bloco B · O morador (site público, no celular)

**Slide 7 · Abertura de seção: "O morador"**
- Fundo azul-marinho, ilustração, frase: "Tudo pelo celular, sem baixar aplicativo."

**Slide 8 · Página inicial**
- Onde: endereço principal do site.
- O que mostra: situação agora ("Nenhum alerta ativo" ou "2 alertas ativos agora"), botão **Avisar um risco**, botão **Receber alertas**, alertas ativos, mapa de alertas e áreas de risco, como funciona, cadastro no SMS 40199.
- Faixa vermelha de emergência sempre visível no rodapé.
- O mapa público **não mostra** avisos individuais de moradores, só alertas e áreas.
- Imagem: `cel-02-home.jpg` e `pc-02-home.jpg`.

**Slide 9 · Avisar um risco · passo 1: o que é**
- Onde: menu **Avisar**.
- Escolha o tipo: rachadura em casa ou muro, barranco cedendo ou deslizamento, árvore com risco de queda, rio ou canal subindo, rua alagada, bueiro entupido, erosão na orla, outro risco.
- Cada tipo mostra uma orientação rápida de segurança.
- Aviso no topo: "Perigo agora? Não use este formulário: ligue 199 ou 193."
- Imagem: `cel-03-aviso-passo1.jpg`.

**Slide 10 · Avisar um risco · passo 2: onde**
- Toque em **Usar a minha localização** (GPS) ou toque no mapa e arraste o marcador.
- O bairro é identificado sozinho.
- Se o local estiver numa **área de risco mapeada**, o aviso já entra com prioridade alta.
- Se já existir aviso parecido a menos de 150 m, o sistema pergunta se é o mesmo problema e **soma ao caso** (aumenta a prioridade).
- Campo opcional: rua, número ou ponto de referência.

**Slide 11 · Avisar um risco · passo 3: detalhes e protocolo**
- Até 4 fotos (reduzidas no próprio celular para gastar menos internet), descrição e contato opcional.
- Se a internet cair, o aviso fica salvo no aparelho e o envio é tentado de novo.
- Ao enviar: **número de protocolo** (ex.: CA-2026-000123) e link para acompanhar.
- Imagem: `cel-05-aviso-passo3.jpg`.

**Slide 12 · Acompanhar o protocolo**
- Onde: menu **Protocolo** (digite o número) ou o link recebido.
- Mostra: situação atual, linha do tempo do caso, resposta da Defesa Civil, se foi encaminhado a outra secretaria.
- A página se atualiza sozinha.

**Slide 13 · Receber alertas por e-mail**
- Botão **Receber alertas** (pop-up): e-mail + um ou mais bairros + aceite da LGPD.
- Confirmação por e-mail. Sai quando quiser.
- Aviso fixo: o e-mail não é canal de emergência.
- **Mural de alertas** (menu Alertas): todos os alertas publicados, inclusive retificados e cancelados. Botão **Ouvir** lê o alerta em voz alta.
- Imagem: `cel-09-cadastro-modal.jpg`.

**Slide 14 · SMS 40199 e placas com QR Code**
- Página com o passo a passo para cadastrar o CEP no SMS 40199 (IDAP), com QR Code.
- **Placas das áreas de risco:** a Defesa Civil imprime uma placa por área. O morador lê o QR Code e o aviso já abre com o local marcado. A placa também divulga o cadastro de alertas.

**Slide 15 · O que fazer (prevenção)**
- Onde: menu **O que fazer**.
- Guias de enchente e alagamento, deslizamento, ventania e queda de árvores, ressaca e erosão: antes, durante e depois.
- Kit de emergência e telefones úteis. Botão **Ouvir** em cada guia.
- Funciona **sem internet** depois da primeira visita (o guia e a página de crise ficam guardados no celular).
- Formulário para cadastrar pessoa que precisa de ajuda para sair de casa.
- Imagem: `cel-07-guia.jpg`.

### Bloco C · O plantão (painel da Defesa Civil)

**Slide 16 · Abertura de seção: "O plantão"**
- Frase: "Uma fila só, com prioridade, e o mapa da cidade na tela."

**Slide 17 · Entrar no painel**
- Onde: link **Painel** (cadeado) no topo do site.
- Cada perfil vê telas diferentes.
- Na demonstração: botões "entrar como…" (senha de todos: demo123).
- Imagem: `pc-01-login.jpg`.

**Slide 18 · Fila do plantão e mapa**
- Indicadores no topo: casos abertos, prioridade alta, casos altos parados há mais de 10 min, pedidos de ajuda, avisos hoje, tempo médio até a primeira resposta.
- Mapa com avisos (cor por prioridade), áreas de risco, bairros, pontos de apoio e interdições, com liga/desliga de camadas.
- Fila com prioridade (Alta, Média, Monitorar), status, etiqueta "Área de risco", avisos somados, tempo de espera. Filtros por prioridade, status, categoria, bairro, período e busca.
- **Ative o aviso sonoro:** botão "Ativar aviso sonoro e notificações". Caso de prioridade alta parado há mais de 10 min fica destacado em vermelho, com ponto pulsando.
- Sugestões automáticas em amarelo (ex.: "Chuva acima do limite em Barra de São João: sugerimos enviar alerta laranja").
- Chuva acumulada (1 h, 24 h, 72 h) por estação. No protótipo é simulada; na versão final vem do Cemaden e do INMET.
- Imagem: `pc-10-painel.jpg` (e `cel-10-painel.jpg` para mostrar que funciona no celular).

**Slide 19 · Abrir e tratar um caso**
- Clique no caso na fila.
- Veja: descrição, fotos, local no mapa, contato do morador, alerta de área de risco.
- Ações: **mudar status** (novo, em análise, equipe a caminho, vistoriado, interditado, em monitoramento, sem risco, encaminhado, encerrado), **atribuir a um agente**, **mudar prioridade**, **publicar resposta ao morador**, **encaminhar a outra secretaria**, **nota interna**.
- Histórico completo: tudo fica registrado, com quem fez e quando; o que é interno não aparece para o morador.
- Botões **Abrir rota** e **Laudo**.
- Imagem: `pc-11-caso.jpg`.

**Slide 20 · Aviso por telefone**
- Onde: **Aviso por telefone**.
- O operador registra o aviso em nome de quem ligou, com os mesmos campos do site. O caso entra na mesma fila.

**Slide 21 · Encaminhar a outra secretaria**
- No caso, escolha a secretaria (Obras, Meio Ambiente etc.) e clique em **Encaminhar e gerar link**.
- A secretaria recebe um link **sem login**, atualiza a situação, e o morador vê a resposta no protocolo.
- Exemplo do roteiro: bueiro entupido encaminhado a Obras.

**Slide 22 · Vistoria em campo (agente)**
- Onde: **Campo** (o agente entra direto nessa tela pelo celular).
- Lista dos casos do agente → **Abrir rota** (Google Maps ou Waze) → checklist por tipo de risco → fotos → decisão.
- Gera o **laudo** pronto para imprimir ou salvar em PDF, com nome e matrícula.

### Bloco D · Alertar a população

**Slide 23 · Enviar um alerta por e-mail**
- Onde: **Alertas** no painel (ou botão **Preparar alerta** numa sugestão).
- Escolha: alcance (**cidade inteira** ou **bairros**), nível (informativo, atenção, alerta, máximo), modelo pronto ou texto livre, ponto de apoio de referência.
- Veja a **prévia do e-mail como no celular** e o número de destinatários.
- Cidade inteira pede **confirmação dupla**. Dá para mandar um **teste só para mim**.
- Depois do envio: entregues e abertos. Dá para **retificar** ou **cancelar** um alerta.

**Slide 24 · Um texto, três saídas**
- Do mesmo alerta saem:
  1. **E-mail** para os inscritos dos bairros.
  2. **Texto pronto para o IDAP**, no limite de 160 caracteres, com botão copiar (a Defesa Civil cola no IDAP).
  3. **Card para as redes sociais** (imagem quadrada com nível, bairros e orientação), pronto para baixar e postar.
- Visual: um texto no centro com três setas.

**Slide 25 · O que o morador recebe**
- E-mail com nível, bairros, o que fazer e ponto de apoio.
- Botões **Estou seguro** e **Preciso de ajuda**. "Preciso de ajuda" entra na fila como **prioridade alta**, com localização.
- Na demonstração: caixa de entrada simulada (nada sai de verdade).

### Bloco E · Modo crise

**Slide 26 · Ligar o modo crise**
- Onde: **Modo crise** no painel (só o coordenador liga, com confirmação).
- Edite: nível, título do aviso no topo, texto curto, onde doar, como ser voluntário.
- Desenhe no mapa **ruas interditadas** e **rotas recomendadas**.
- Cadastre e atualize **pontos de apoio e abrigos** (capacidade e ocupação).
- Imagem: `pc-14-crise-painel.jpg`.

**Slide 27 · A página pública em modo crise**
- O site inteiro vira página de emergência: faixa no nível do evento, título e orientação.
- Botões grandes **Estou seguro** e **Preciso de ajuda**.
- Mapa da emergência: abrigos (vagas, quase lotado, lotado), ruas interditadas, rotas recomendadas.
- Lista de abrigos com barra de lotação e **Como chegar**.
- Onde doar e como ser voluntário.
- Imagem: `cel-16-home-crise.jpg`.

**Slide 28 · Link do abrigo**
- Cada abrigo tem um **link secreto sem login**.
- O responsável atualiza a lotação pelo celular. A página pública e a sala de situação mudam na hora.

**Slide 29 · Sala de situação (TV)**
- Onde: **Sala de situação**, ou link próprio para deixar aberto numa TV sem login.
- Tela cheia escura: relógio, indicadores, mapa ao vivo, alertas ativos, fila, abrigos e chuva. Atualiza sozinha a cada 5 segundos.
- Imagem: `pc-17-sala.jpg`.

### Bloco F · Depois do evento e gestão

**Slide 30 · Recuperação**
- Onde: **Recuperação**.
- Cadastro de **famílias atingidas** (desalojadas ou desabrigadas, número de pessoas, necessidades) e de **danos** (residências, vias, pontes, equipamentos públicos).
- **Relatório do evento** organizado nos blocos do FIDE, para imprimir, salvar em PDF ou exportar em CSV (sem integração com o S2iD).
- **Boletim do dia:** resumo de uma página com avisos, vistorias, alertas e casos abertos.

**Slide 31 · Relatórios**
- Onde: **Relatórios**.
- Avisos por período, tempo médio até a primeira resposta, casos por status, gráficos por categoria e bairro.
- **Mapa de calor** do histórico de avisos.
- Inscritos nos alertas por bairro, com destaque para bairros com área de risco.
- Exportação CSV e impressão.

**Slide 32 · Prevenção e pessoas vulneráveis**
- Onde: **Prevenção** e **Vulneráveis**.
- Cadastro de pessoas que precisam de ajuda para sair (acamados, idosos sozinhos, pessoas com deficiência).
- Visível **só para coordenação e plantão**, com registro de cada acesso (LGPD).
- Placas com QR Code das áreas de risco para imprimir.

**Slide 33 · Simulador (para treinar e demonstrar)**
- Onde: **Simulador** (só coordenador).
- 4 cenários: chuva forte com o Rio São João subindo; deslizamento em encosta; ressaca e erosão na orla; ventania com queda de árvores.
- Velocidade 1×, 5× ou 20×, pausar e retomar.
- Mostra avisos chegando, avisos se agrupando, pedidos de ajuda, abrigos enchendo, sugestão de alerta e de modo crise.
- **Tela dividida:** celular do morador e painel lado a lado.
- **Limpar simulação** (apaga só o que a simulação criou) e **Resetar demonstração** (volta tudo ao início).
- Ótimo para **treinar a equipe** antes da época de chuva.
- Imagem: `pc-12-simulador.jpg`.

### Bloco G · Fechamento

**Slide 34 · Segurança e privacidade**
- Login por perfil, senhas protegidas, registro de tudo o que é feito nos casos.
- Fotos tratadas (sem dados de localização escondidos no arquivo).
- Contato do morador usado só para o aviso. Política de privacidade e LGPD no site.
- Versão final: senha forte obrigatória, verificação em duas etapas, backups.

**Slide 35 · O que é protótipo e o que vem na versão final**
Tabela de duas colunas:

| Hoje (protótipo) | Versão final |
|---|---|
| Dados fictícios, bairros e áreas ilustrativos | Bairros oficiais e áreas do Serviço Geológico do Brasil |
| E-mail simulado | Envio real pelo Brevo com o domínio da Prefeitura |
| Aviso ao plantão com o painel aberto | Notificação no celular mesmo com o painel fechado |
| Chuva simulada | Pluviômetros do Cemaden e avisos do INMET |
| PDF pelo navegador | PDF gerado pelo sistema |
| Hospedagem de teste | Servidor dedicado e domínio da Prefeitura |

Próximos passos possíveis: interdições aparecendo no Waze (Waze for Cities, gratuito), login para voluntários dos NUPDEC, linha do tempo oficial do evento.

**Slide 36 · Decisões que precisamos fechar com vocês**
1. Endereço do site e quem cuida do domínio.
2. Conta de e-mail (Brevo) e domínio de envio da Prefeitura.
3. Lista oficial de bairros e localidades, com limites.
4. Áreas de risco: qual base usar.
5. Equipe: quantos operadores e agentes, plantão 24 h, como querem ser avisados.
6. Mapa público: só alertas e áreas, ou também os avisos?
7. Mostrar as áreas de risco ao público?
8. Laudo: nome e matrícula bastam, ou precisa de assinatura gov.br?
9. Cadastro de vulneráveis: base legal e encarregado de dados (LGPD).
10. Nome final e identidade visual.
11. Modelo comercial, prazos e fases.

**Slide 37 · Encerramento**
- "Em emergência, sempre: **199 · 193**."
- Contato para dúvidas (deixar espaço para preencher).
- Visual: fundo azul-marinho com a ilustração e a faixa vermelha de emergência.

> Se ficar longo demais, junte os slides 20 e 21, 28 e 29, 32 e 34. O mínimo é manter todos os blocos.

## 7. Notas do apresentador

Em cada slide, escreva notas curtas (3 a 5 linhas) com:
- o que falar em voz alta;
- **o que clicar na demonstração ao vivo**, quando houver (ver o roteiro abaixo);
- uma pergunta para fazer à plateia, quando fizer sentido.

## 8. Roteiro da demonstração ao vivo (para as notas)

Antes de começar: no painel do coordenador, **Simulador → Resetar demonstração**. Abra duas abas: o celular (ou a tela dividida do simulador) e o painel.

1. No celular, leia o QR Code da placa (tela **Placas**) ou abra o aviso pela área da encosta. Escolha **barranco cedendo**: o local já vem marcado. Envie com foto e mostre o **protocolo**. O aviso entra como prioridade alta, com a etiqueta "Área de risco".
2. No painel, o aviso chega com **som e notificação**. Abra o caso, atribua ao agente e publique uma resposta.
3. Entre como **agente** no celular, faça a vistoria e gere o **laudo**.
4. Encaminhe um bueiro para **Obras**; abra o link da secretaria e atualize. O morador vê a resposta no protocolo.
5. Abra a **Sala de situação** na TV. No **Simulador**, rode o cenário 1 (chuva forte, rio subindo) em 5× ou 20×.
6. Clique em **Preparar alerta** na sugestão: bairros da margem, nível laranja. Mostre o e-mail, o texto do IDAP e o card. Envie.
7. Abra a **caixa de entrada de demonstração** e clique em **Preciso de ajuda**: o pedido entra na fila como prioridade alta.
8. Ligue o **Modo crise**. Mostre a página pública mudando, atualize a lotação pelo **link do abrigo** e desenhe uma rua interditada.
9. **Dia seguinte:** Recuperação, Relatório do evento (FIDE) e Boletim do dia.
10. **Relatórios do ano:** gráficos, mapa de calor, inscritos por bairro, exportação CSV.

Plano B: se a internet falhar, os mapas ficam sem o fundo do OpenStreetMap (os polígonos e pontos continuam). Ter um vídeo curto gravado do roteiro.

## 9. Imagens para anexar

Estão no repositório, pasta `docs/design/depois/` (capturas reais do protótipo):

| Arquivo | Usar no slide |
|---|---|
| `cel-02-home.jpg` / `pc-02-home.jpg` | 1 (fundo/ilustração), 8 |
| `cel-03-aviso-passo1.jpg` / `pc-03-aviso-passo1.jpg` | 9 |
| `cel-05-aviso-passo3.jpg` / `pc-05-aviso-passo3.jpg` | 11 |
| `cel-09-cadastro-modal.jpg` | 13 |
| `cel-07-guia.jpg` / `pc-07-guia.jpg` | 15 |
| `pc-01-login.jpg` | 17 |
| `pc-10-painel.jpg` / `cel-10-painel.jpg` | 18 |
| `pc-11-caso.jpg` | 19 |
| `cel-16-home-crise.jpg` / `pc-16-home-crise.jpg` | 27 |
| `pc-17-sala.jpg` | 29 |
| `pc-12-simulador.jpg` | 33 |
| `cel-04-aviso-passo2.jpg` | 10 |
| `cel-08-protocolo.jpg` | 12 |
| `cel-06-alertas.jpg` | 13 (mural de alertas) |
| `pc-18-novo.jpg` | 20 |
| `cel-19-campo.jpg` | 22 |
| `pc-13-alertas-painel.jpg` | 23 |
| `pc-14-crise-painel.jpg` | 26 |
| `pc-15-relatorios.jpg` | 31 |

As capturas de página inteira mostram a faixa vermelha de emergência no meio da imagem (ela é fixa no rodapé da tela). Ao recortar, prefira a parte de cima de cada captura ou coloque a faixa no rodapé da moldura do celular.

Telas sem captura (recuperação, boletim, abrigo, secretaria, placas, vulneráveis): usar ícone grande + passos, ou deixar espaço marcado "captura a inserir".
