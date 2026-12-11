# Plano de ação — protótipo de demonstração

Versão 2 · 11/12/2026 · apresentação na segunda-feira, 14/12/2026.

## 1. O que é este protótipo
- Um sistema **funcionando de verdade** (PHP + MySQL), com **todos os módulos da proposta**, para a Defesa Civil ver, clicar e dizer se é isso que precisa.
- **Não é a versão final.** A versão final será feita depois que a proposta for aprovada, com as decisões em aberto fechadas, e pode ir para uma VPS dedicada.
- Todos os dados são **fictícios**. Uma faixa discreta "Ambiente de demonstração · dados fictícios" aparece em todas as telas.
- Nada sai do sistema de verdade: **e-mail e notificações são simulados** (ficam visíveis dentro do próprio sistema). Ninguém de fora recebe nada por engano.

## 2. Decisões do protótipo
| Tema | Decisão no protótipo | Na versão final |
|---|---|---|
| Stack | HTML, CSS, JS puro, PHP 8 sem framework, MySQL | a mesma |
| Hospedagem | cPanel do Cassiano, num subdomínio dele | VPS dedicada (a decidir) |
| E-mail (Brevo) | envio simulado: fila, "caixa de entrada" de demonstração, números de entrega fictícios. Opcional: envio real só para um e-mail de teste, se houver chave do Brevo | Brevo com domínio da Prefeitura |
| Aviso ao plantão | notificação do navegador + som com o painel aberto (consulta a cada 5 s) | web push de verdade |
| Bairros e áreas de risco | nomes reais das localidades; limites e áreas **aproximados e marcados como ilustrativos** | arquivos oficiais (Prefeitura e Serviço Geológico do Brasil) |
| Fotos dos avisos | ilustrações por categoria (sem fotos de pessoas reais) | fotos do morador |
| PDF (laudo, relatórios) | página própria para impressão → "Salvar como PDF" do navegador | gerar PDF no servidor |
| Bibliotecas | Leaflet, Leaflet.heat e Chart.js **copiadas para o projeto** (sem depender de CDN) | as mesmas |
| Login | um usuário por perfil, com botões de "entrar como…" na tela de login da demo | senha forte + 2FA |
| Numeração dos módulos | segue a proposta (M1 a M6) | a mesma |

## 3. Estrutura do código
```
/public            raiz do site (document root no cPanel)
  index.php        página pública (normal ou modo crise)
  aviso/           formulário de aviso em 3 passos
  protocolo/       acompanhamento do caso
  alertas/         cadastro e mural de alertas
  guia/            o que fazer + SMS 40199
  painel/          área da Defesa Civil (login)
  campo/           vistoria pelo celular
  api/             endpoints JSON (fila, mapa, simulador)
  assets/          css, js, vendor (Leaflet, Chart.js), ícones, ilustrações
/app               config, conexão, sessão, CSRF, helpers, regras
/sql               schema.sql, seed.sql (dados fictícios)
/docs              proposta e materiais
.cpanel.yml        deploy pelo Git do cPanel
```

Tabelas principais: `usuarios`, `bairros`, `areas_risco`, `categorias`, `avisos`, `aviso_fotos`, `aviso_historico` (só acréscimo, nunca editado), `vistorias`, `inscritos`, `inscrito_bairros`, `modelos_alerta`, `alertas`, `alerta_envios`, `crise` (estado atual), `pontos_apoio`, `interdicoes`, `pedidos_ajuda`, `familias`, `danos`, `vulneraveis`, `log_acesso`, `simulacoes`.

## 4. Módulos e o que cada um mostra

### M1 — O morador avisa (público, celular)
- Página inicial com mapa (só alertas e áreas, sem avisos individuais), botão "Avisar um risco" e faixa fixa "Emergência? 199 · 193".
- Aviso em 3 passos: categoria → local (GPS + ajuste no mapa, bairro detectado sozinho) → foto e descrição → protocolo.
- Foto comprimida no navegador antes do envio; rascunho salvo se a conexão cair.
- Sugestão de duplicado: aviso a menos de 150 m de caso aberto da mesma categoria soma ao caso.
- Página do protocolo com linha do tempo e resposta da Defesa Civil.

### M2 — Painel e vistoria
- Mapa com avisos (cor por prioridade), áreas de risco e bairros, com liga/desliga de camadas.
- Fila do plantão com prioridade alta / média / monitorar, tempo de espera e filtros.
- Detalhe do caso: fotos, mapa, mudança de status, resposta pública, atribuição de agente, histórico completo.
- Aviso por telefone (operador registra em nome do morador).
- Aviso urgente: notificação do navegador e som; caso alto parado há mais de 10 min fica destacado (escalonamento).
- Vistoria no celular (`/campo`): casos do agente, "abrir rota" (Google Maps/Waze), checklist por tipo, fotos, decisão, laudo para imprimir/PDF.

### M3 — Alertas por e-mail
- Pop-up de cadastro (e-mail + vários bairros + aceite LGPD) e página "Receber alertas"; confirmação simulada.
- Envio no painel: alcance (cidade ou bairros), nível (informativo / amarelo / laranja / vermelho), modelo pronto ou texto livre, ponto de apoio de referência do bairro.
- Pré-visualização do e-mail como no celular, contagem de destinatários, confirmação dupla para a cidade inteira, "enviar teste só para mim".
- Envio simulado com fila e números de entrega e abertura; botões "estou seguro / preciso de ajuda" funcionando na caixa de entrada de demonstração.
- Mural público de alertas; opção de retificar ou cancelar um alerta.
- Página do SMS 40199 com passo a passo e QR Code.

### M4 — Modo crise
- Botão no painel (só coordenador) com confirmação.
- Página pública muda: nível e texto do evento, pontos de apoio com lotação (vagas / quase lotado / lotado), ruas interditadas no mapa, rotas recomendadas desenhadas pela Defesa Civil, "estou seguro / preciso de ajuda", onde doar e ser voluntário.
- "Preciso de ajuda" entra na fila como prioridade alta, com localização.
- Edição de abrigos e interdições em tempo real pelo painel.

### M5 — Recuperação
- Cadastro de famílias atingidas (desalojada / desabrigada, pessoas, necessidades) e de danos (residências, vias, pontes, equipamentos públicos).
- Relatório do evento para imprimir/PDF e exportar em CSV, organizado nos blocos do FIDE (sem integração com o S2iD).

### M6 — Prevenção
- Guia "o que fazer": enchente, deslizamento, ventania e ressaca (antes / durante / depois), kit de emergência e telefones.
- Cadastro de pessoas que precisam de ajuda para sair, visível só para coordenação e plantão, com registro de cada acesso.

### Relatórios (transversal)
- Indicadores: avisos por período, tempo médio até a primeira resposta, casos por status, inscritos por bairro (destaque para bairros em área de risco).
- Gráficos por categoria e bairro, mapa de calor do histórico, alertas enviados. Exportação CSV e impressão.

### Extras do protótipo
| # | Ideia | Onde entra | Prioridade |
|---|---|---|---|
| E1 | **Prioridade por área de risco:** aviso dentro de área mapeada sobe de prioridade e ganha a etiqueta "Área de risco" | M1/M2 | P1 |
| E2 | **Texto pronto para o IDAP:** versão curta do alerta, no limite de caracteres do SMS, com botão copiar | M3 | P1 |
| E3 | **Card do alerta para redes sociais:** imagem gerada no navegador (nível, bairros, orientação) para baixar e postar | M3 | P2 |
| E4 | **Sala de situação:** tela cheia para TV com mapa ao vivo, fila, abrigos, alertas ativos e chuva | painel | P1 |
| E5 | **QR Code das áreas de risco:** placa para imprimir por área; o QR abre o aviso com o local preenchido e divulga o cadastro de alertas | M1/M6 | P1 |
| E6 | **Link do abrigo sem login:** o responsável atualiza a lotação pelo celular com um link secreto | M4 | P1 |
| E7 | **Encaminhar a outra secretaria:** Obras, Meio Ambiente etc. recebem link sem login para atualizar o caso; o morador vê a resposta | M2 | P2 |
| E8 | **Boletim do dia:** resumo de uma página (avisos, vistorias, alertas, casos abertos) para imprimir/PDF | relatórios | P2 |
| E9 | **Chuva simulada no painel:** acumulado de 1 h, 24 h e 72 h alimentado pelo simulador; regra "passou de X mm em bairro com área de risco → sugerir alerta" | painel/simulador | P1 |
| E10 | **Botão "Ouvir":** leitura em voz alta do alerta e do guia (recurso do próprio navegador) | M3/M6 | P3 |
| E11 | **Funciona sem internet:** guia e página de crise ficam guardados no celular depois da primeira visita (service worker) | público | P3 |

## 5. Dados fictícios
- Localidades de Casimiro de Abreu (sede, Barra de São João, Rio Dourado, Professor Souza e bairros), com limites aproximados.
- Áreas de risco ilustrativas: margem do Rio São João, encostas, orla de Barra de São João.
- 5 usuários: coordenador, 2 operadores, 2 agentes.
- Cerca de 120 avisos nos últimos 12 meses, em todos os status, com histórico coerente (para relatórios e mapa de calor).
- Cerca de 400 inscritos nos alertas, distribuídos por bairro.
- 15 alertas já enviados no mural, 8 modelos de alerta.
- 6 pontos de apoio, 20 famílias e 30 danos de um evento passado fictício.
- 25 pessoas no cadastro de vulneráveis.
- Nomes, e-mails e telefones gerados, todos claramente falsos (ex.: domínio `@exemplo.com`).

## 6. Simulador de eventos
Fica no painel, só para o coordenador. Ele não precisa de nenhum programa rodando no servidor: o navegador de quem apresenta comanda a simulação, passo a passo.

- **Cenários prontos:**
  1. Chuva forte com o Rio São João subindo (Barra de São João e margens).
  2. Deslizamento em encosta após chuva contínua.
  3. Ressaca e erosão na orla.
  4. Ventania com queda de árvores.
- **Velocidade:** 1×, 5× ou 20×. Pausar e retomar.
- **O que acontece:** avisos de moradores chegando no mapa e na fila (com notificação), avisos repetidos se agrupando, pedidos de ajuda, abrigos enchendo, sugestão de alerta para os bairros afetados e de ligar o modo crise.
- **Botões "Resetar demonstração"** (volta ao estado inicial) e **"Limpar simulação"** (apaga só o que a simulação criou).
- **Tela dividida para apresentar:** celular do morador de um lado, painel do outro.

## 7. Cronograma até segunda
As prioridades seguem o roteiro da apresentação. Se o tempo apertar, o que é P3 vira "mostrar em tela estática".

| Quando | Bloco | Prioridade |
|---|---|---|
| Sex 11 | Base: estrutura, schema, conexão, layout, login por perfil, bairros e áreas de risco | P1 |
| Sex 11 | M1: página inicial, aviso em 3 passos, protocolo, E1 prioridade por área, E5 QR Code | P1 |
| Sáb 12 | M2: mapa do painel, fila, detalhe do caso, status, resposta, histórico, notificação | P1 |
| Sáb 12 | Simulador (cenário 1) + E9 chuva simulada + seed de dados fictícios + reset | P1 |
| Sáb 12 | M4: modo crise completo + E6 link do abrigo | P1 |
| Sáb 12 | E4 sala de situação | P1 |
| Dom 13 | M3: cadastro, envio simulado, pré-visualização, mural, 40199, E2 texto para o IDAP | P1 |
| Dom 13 | M2: vistoria no celular + laudo, E7 encaminhar a secretaria | P2 |
| Dom 13 | Relatórios, mapa de calor, E8 boletim do dia, E3 card para redes | P2 |
| Dom 13 | M5 recuperação, M6 guia e vulneráveis, cenários 2 a 4, E10 ouvir, E11 sem internet | P3 |
| Seg 14 (manhã) | Deploy no cPanel, teste no celular, ensaio do roteiro, plano B | P1 |

## 8. Roteiro da apresentação (cerca de 20 min)
1. O problema (1 slide ou fala): avisos espalhados, sem foto, sem local.
2. No celular: o morador lê o QR Code da placa de uma área de risco e avisa um barranco cedendo → recebe o protocolo. O aviso entra como prioridade alta por estar em área de risco.
3. No painel: o aviso chega com notificação, o operador despacha, o agente faz a vistoria no celular, o morador vê a resposta. Um bueiro é encaminhado a Obras.
4. Sala de situação na TV + simulador: chuva forte, rio subindo. A chuva acumulada passa do limite, o sistema sugere alerta, a fila enche, os avisos se agrupam.
5. O coordenador manda alerta laranja para os bairros da margem: e-mail, texto pronto para o IDAP e card para as redes saem do mesmo texto.
6. Mostra o e-mail que o morador recebe e o botão "preciso de ajuda" entrando na fila.
7. Liga o modo crise: a página pública muda, o responsável do abrigo atualiza a lotação pelo link, ruas interditadas no mapa.
8. Dia seguinte: famílias e danos cadastrados, relatório pronto para o FIDE, boletim do dia.
9. Relatórios do ano e mapa de calor.
10. Perguntas para eles (seção 10).

## 9. Riscos da apresentação e plano B
- **Internet da sala:** os mapas dependem da internet. Levar roteador do celular e um vídeo curto gravado do roteiro.
- **GPS:** só funciona com HTTPS. Confirmar SSL no subdomínio (AutoSSL do cPanel).
- **Hospedagem fora do ar:** ter o sistema rodando também no notebook (PHP embutido + MySQL local).
- **Dado fictício confundido com real:** faixa de demonstração em todas as telas, e falar isso no início.

## 10. Perguntas para levar à reunião
O protótipo serve para fechar as perguntas em aberto do PRD com quem decide:
1. Endereço do site: subdomínio da Prefeitura? Quem cuida do DNS?
2. Conta do Brevo e domínio de envio da Prefeitura.
3. Lista oficial de bairros e localidades, com os limites.
4. Áreas de risco: setorização própria, Plano de Contingência digital ou só o arquivo do Serviço Geológico do Brasil?
5. Equipe: quantos operadores e agentes, plantão 24 h, como querem ser avisados.
6. Mapa público: mostrar só alertas e áreas (nossa sugestão) ou também os avisos?
7. Mostrar as áreas de risco ao público?
8. Laudo: basta nome e matrícula, ou precisa de assinatura gov.br?
9. Cadastro de vulneráveis: base legal e encarregado de dados (LGPD) da Prefeitura.
10. Nome final e identidade visual.
11. Modelo comercial, prazos e fases.

## 11. Depois da apresentação
1. Registrar o retorno da Defesa Civil e fechar as perguntas no PRD.
2. Decidir a hospedagem final (VPS) e o domínio.
3. Montar o plano da versão final por fases, aproveitando o que servir do protótipo e refazendo o que for só de demonstração (envio real, push, segurança completa, dados oficiais).

### Ideias para a versão final (apresentar como próximos passos)
- **Chuva real:** pluviômetros do Cemaden e avisos meteorológicos do INMET entrando como sugestão de alerta (substitui a chuva simulada do E9).
- **Waze for Cities:** programa gratuito para prefeituras; as interdições do painel aparecem no Waze.
- **NUPDEC:** moradores voluntários dos Núcleos Comunitários de Proteção e Defesa Civil com login próprio e avisos com prioridade maior.
- **Linha do tempo oficial do evento:** registro automático de tudo o que aconteceu, para relatório e prestação de contas.
