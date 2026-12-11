# PRD — Casimiro Alerta

Sistema de gestão de riscos e alertas para a Defesa Civil de Casimiro de Abreu (RJ).
Versão 0.1 · dezembro de 2026 · rascunho para debate.

---

## 1. Problema
Hoje a informação sobre risco chega à Defesa Civil espalhada: ligação, WhatsApp, rede social, recado de vizinho. Chega sem foto, sem localização exata e sem registro. Os alertas oficiais (IDAP) existem, mas são curtos e não dão o detalhe do bairro. Depois de um desastre, o levantamento de famílias atingidas e de danos é feito às pressas, em papel ou planilha. Isso atrasa o pedido de reconhecimento federal (S2iD) e os recursos que dependem dele.

## 2. Objetivo
Um sistema único em que:
1. O morador avisa um risco com foto, ponto no mapa e protocolo.
2. A Defesa Civil prioriza os avisos, faz a vistoria em campo e responde.
3. A Defesa Civil manda alertas por e-mail para a cidade inteira ou só para os bairros afetados.
4. Num evento grave, o site vira a central oficial de informação (modo crise).
5. Depois do evento, os dados de famílias e de danos ficam organizados para relatório e pedido de recurso.

## 3. Usuários
| Perfil | Quem é | O que faz |
|---|---|---|
| Morador | qualquer pessoa, pelo celular, sem login | avisa um risco, acompanha o protocolo, se cadastra nos alertas, usa o modo crise |
| Operador de plantão | servidor da Defesa Civil | vê a fila, despacha, responde, envia alertas |
| Agente de campo | servidor da Defesa Civil, no celular | faz a vistoria: fotos, laudo, decisão |
| Coordenador / admin | chefia da Defesa Civil | tudo acima + usuários, configurações, relatórios, modo crise |

## 4. Escopo por módulo

### M1 — Aviso de risco (público)
- Formulário em 3 passos: categoria → local (GPS com ajuste no mapa, ou endereço/bairro) → foto(s) e descrição.
- Categorias iniciais, cada uma com uma prioridade padrão editável: rachadura em casa ou muro, barranco cedendo / deslizamento, árvore com risco de queda, rio ou canal subindo, rua alagada, bueiro entupido, erosão na orla, outro.
- Contato opcional (nome, telefone, e-mail) para receber retorno.
- Gera um protocolo e um link de acompanhamento (sem login).
- Banner fixo: "Emergência agora? Ligue 199 ou 193".
- Agrupamento: um aviso a menos de X metros de um caso aberto da mesma categoria é sugerido como duplicado e somado ao caso existente.
- Antispam: honeypot, tempo mínimo de preenchimento, limite por IP.
- Envio resiliente: se a conexão cair, o rascunho fica salvo no navegador e o envio é tentado de novo.
- Avisos por telefone: o operador registra o aviso pelo painel em nome do morador.

### M2 — Painel da Defesa Civil
- Mapa com:
  - os avisos, coloridos por prioridade e status
  - a camada das áreas de risco (setorização ou suscetibilidade do Serviço Geológico do Brasil para o município, importada em GeoJSON/KML)
  - o limite dos bairros
- Fila do plantão ordenada por prioridade e tempo, com filtros (status, categoria, bairro, período).
- Status do caso: novo → em análise → equipe a caminho → vistoriado → (interditado | monitorar | sem risco | encaminhado a outro órgão) → encerrado.
- Resposta pública ao morador (aparece no protocolo).
- Notificação ao plantão quando chega um aviso de prioridade alta (e-mail e, se aprovado, web push).
- Histórico completo de cada caso: quem fez o quê e quando.

### M3 — Vistoria em campo (agente, no celular)
- Lista dos casos atribuídos ao agente, rota no mapa (abre no Google Maps/Waze).
- Registro: fotos, checklist simples por tipo de risco, laudo em texto, decisão (interditar / monitorar / sem risco / encaminhar), assinatura do agente.
- Gera o PDF do laudo de vistoria.

### M4 — Alertas por e-mail (Brevo)
- **Cadastro:** pop-up na primeira visita e página fixa "Receber alertas". Campos: e-mail, bairro(s) (vários), aceite LGPD. Confirmação por e-mail (double opt-in) e descadastro em um clique.
- **Envio pelo painel:**
  - Alcance: cidade inteira, ou um ou mais bairros.
  - Nível: informativo / atenção (amarelo) / alerta (laranja) / máximo (vermelho).
  - Mensagem: modelo pronto (por tipo de risco e nível, editável pelo admin) ou texto livre.
  - Pré-visualização e contagem de destinatários antes de enviar. Confirmação dupla para envio à cidade inteira.
- O e-mail traz botões para: ver no mapa, estou seguro e preciso de ajuda. Os dois últimos abrem o site com um token do inscrito.
- Envio pela API transacional do Brevo, em lotes, com fila e repetição automática em caso de falha. O registro guarda alcance, total enviado, entregues, abertos e erros.
- Todo alerta enviado fica publicado no **mural de alertas** do site.
- O site também divulga o cadastro oficial no **SMS 40199** (passo a passo e QR Code).

### M5 — Modo crise
- Um interruptor no painel (só coordenador) muda a página inicial pública para o modo emergência:
  - aviso no topo, com o nível e um texto curto
  - pontos de apoio e abrigos (nome, endereço, situação: vagas / quase lotado / lotado)
  - ruas interditadas (linhas ou pontos no mapa)
  - botões "estou seguro" e "preciso de ajuda" (com localização; o pedido de ajuda entra na fila do plantão como prioridade alta)
  - onde doar e como ser voluntário
  - 199 / 193 em destaque
- Tudo é editável pelo painel em tempo real.

### M6 — Recuperação (pós-desastre)
- Cadastro de famílias atingidas: responsável, endereço, número de pessoas, situação (desalojada / desabrigada), necessidades, fotos.
- Registro de danos: residências, vias, pontes, equipamentos públicos, com local e foto.
- Relatório exportável (PDF e planilha) organizado para apoiar o preenchimento do FIDE / S2iD. **Não há integração direta com o S2iD.**

### M7 — Prevenção
- Guia "o que fazer" em enchente, deslizamento, ventania e ressaca (antes, durante, depois), com kit de emergência e telefones.
- Cadastro de pessoas que precisam de ajuda para sair de casa (acamados, idosos sozinhos, pessoas com deficiência): é feito pelo próprio morador ou pela Defesa Civil, e só a coordenação e o plantão podem ver.

### Relatórios (transversal)
Avisos por bairro, categoria e período; tempo médio de resposta; casos por status; mapa de calor do histórico; alertas enviados. Exportação em CSV/PDF.

## 5. Fora do escopo (v1)
- Disparo de WhatsApp ou SMS próprio (o canal para isso é o IDAP).
- Integração automática com o IDAP ou o S2iD (não há API pública conhecida; confirmar).
- Aplicativo nativo (Android/iOS).
- Integração com pluviômetros e réguas de nível (fica para a fase 2: verificar dados do Cemaden e do INEA).

## 6. Requisitos não funcionais
- **Primeiro o celular** e páginas leves (o público acessa no 4G fraco ou com pouco sinal durante a chuva).
- **Acessibilidade:** contraste AA, fontes grandes, linguagem simples.
- **LGPD:** dados pessoais e de pessoas vulneráveis com acesso por perfil, log de acesso, política de privacidade, retenção definida, descadastro fácil.
- **Segurança:** login do painel com senha forte e 2FA para o coordenador, CSRF, rate limit, uploads validados (imagens redimensionadas e com o EXIF limpo).
- **Disponibilidade:** o site precisa aguentar picos de acesso em dia de chuva forte. A página pública e o modo crise ficam em cache, e as imagens são otimizadas.
- **Backups diários** do banco e das fotos.

## 7. Integrações
| Serviço | Uso | Observação |
|---|---|---|
| Brevo (API transacional) | alertas e confirmação de cadastro por e-mail | conta e domínio de envio da Prefeitura (SPF/DKIM) |
| OpenStreetMap + Leaflet | mapas | grátis |
| Serviço Geológico do Brasil | camada das áreas de risco | importar o arquivo do município |
| Web Push (opcional) | aviso no celular do plantão e, talvez, do morador | grátis, sem API de terceiros |

## 8. Fases sugeridas (a validar)
1. **MVP:** M1 aviso de risco + M2 painel e fila + protocolo público + mapa com áreas de risco + login por perfil.
2. **Alertas:** M4 cadastro, envio por e-mail, mural de alertas, divulgação do 40199.
3. **Campo e crise:** M3 vistoria pelo celular, laudo em PDF, M5 modo crise.
4. **Recuperação e prevenção:** M6 famílias e danos, relatórios, M7 guia e cadastro de vulneráveis.
5. **Evolução:** web push, pluviômetros, outras cidades (produto reutilizável, com o nome local trocado).

## 9. Métricas de sucesso
- Tempo entre o aviso e a primeira resposta da Defesa Civil.
- % de avisos com foto e localização precisa.
- Número de moradores cadastrados nos alertas, por bairro, com destaque para os bairros em área de risco.
- Tempo para fechar o relatório de danos depois de um evento.

## 10. Perguntas em aberto (debater antes de construir)
1. ~~**Stack:** manter PHP 8 + MySQL sem framework (padrão do Cassiano), ou há motivo para mudar?~~ **Decidido:** HTML, CSS, JavaScript puro, PHP 8 sem framework e MySQL, na hospedagem cPanel do Cassiano, com deploy por Git.
2. **Hospedagem:** fica no servidor do Cassiano ou no da Prefeitura? Que domínio (subdomínio da Prefeitura)?
3. **Brevo:** a conta é da Prefeitura ou do Cassiano? Qual o volume esperado (plano gratuito vs. pago)? Que domínio remetente?
4. **Bairros:** de onde vem a lista oficial de bairros e localidades de Casimiro de Abreu, e o limite de cada um (para o envio por bairro e o mapa)?
5. **Áreas de risco:** a Defesa Civil tem setorização própria ou o Plano de Contingência em formato digital? Ou usamos só o arquivo do Serviço Geológico do Brasil?
6. **Equipe:** quantos operadores e agentes? O plantão é 24h? Como ele quer ser avisado de um caso urgente?
7. **Web push:** entra no MVP só para o plantão?
8. **Moderação:** avisos e fotos do público ficam visíveis para outros moradores no mapa público, ou o mapa público mostra só os alertas e as áreas? (Sugestão: não expor os avisos individuais, por privacidade e para não gerar pânico.)
9. **Identidade visual e nome final:** dependem da Prefeitura.
10. **Modelo comercial:** valor da implantação e da mensalidade, SLA de suporte, quem é dono dos dados (a Prefeitura).
11. **Reutilização:** já estruturar como produto para várias cidades (multi-cidade), ou fazer só para Casimiro e generalizar depois?
