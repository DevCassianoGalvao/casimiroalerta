# Casimiro Alerta — contexto do projeto

Leia este arquivo e o `PRD.md` antes de qualquer trabalho.

## O que é
Sistema web de gestão de riscos e alertas para a **Defesa Civil de Casimiro de Abreu (RJ)**. A Prefeitura procurou o Cassiano depois de conhecer o **Friburgo no Mapa**, sistema que ele fez para o site de um vereador de Nova Friburgo. Lá, o morador marca um problema da cidade no mapa (buraco, lâmpada etc.) com foto e protocolo, e o gabinete cobra a Prefeitura.

Aqui a lógica muda:
- **O dono é a Prefeitura / Defesa Civil.** É um sistema institucional. Nada de marca política nem referência ao vereador ou ao Friburgo no Mapa na interface.
- **O tema é risco:** barranco, rachadura, árvore, rio subindo, alagamento, bueiro entupido, erosão na orla.
- **A comunicação vai nos dois sentidos:** o morador avisa e a Defesa Civil responde e alerta.

Nome de trabalho: **Casimiro Alerta**. Não está fechado: a Prefeitura escolhe. As outras opções são Alerta Casimiro, Casimiro Seguro e Defesa Civil na Mão.

## Situação atual
- Já existe uma proposta comercial em PDF, que foi apresentada ou vai ser apresentada à Prefeitura: `docs/Casimiro-Alerta-Proposta.pdf`. O PRD segue essa proposta.
- **Protótipo de demonstração construído** (dez/2026) conforme `PLANO.md`: todos os módulos M1 a M6, extras E1 a E11 e simulador com 4 cenários. Como instalar e o roteiro: `README.md`. Andamento: `ETAPAS.md`.
- **Projeto aprovado pela Prefeitura em 14/12/2026.** Começa a versão final. O que falta está em `VERSAO-FINAL.md`; o plano de ação, com a análise de LGPD de Casimiro de Abreu, em `PLANO-FINAL.md`; o andamento em `ETAPAS-FINAL.md`.
- Ainda não há identidade visual definida. Vamos discutir depois, provavelmente com as cores da Prefeitura e da Defesa Civil (laranja e azul).
- Valores e prazos comerciais ainda não foram definidos.

## Decisões já tomadas
1. **Sem API do WhatsApp.** O sistema não dispara WhatsApp nem SMS. A Defesa Civil municipal já tem o canal oficial: o **IDAP**, sistema federal em que ela mesma escreve o alerta e desenha a área no mapa. O IDAP envia por SMS 40199, WhatsApp, Telegram, Google, TV por assinatura e cell broadcast ("Defesa Civil Alerta"). Nosso sistema **complementa** o IDAP e não concorre com ele.
2. **Alertas próprios por e-mail, via API do Brevo** (e-mail transacional). O morador se cadastra numa caixa (pop-up) com e-mail e bairro(s). Há dois tipos de envio: **geral** (cidade inteira) e **por bairro** (o gestor escolhe os bairros). A mensagem pode vir de um modelo pronto ou ser escrita na hora.
3. **O e-mail não é canal de emergência.** É para aviso preventivo e detalhe por bairro. Emergência é 199/193 e IDAP, e isso aparece em todas as telas.
4. **Sem aplicativo para baixar:** é um site responsivo, pensado primeiro para o celular.
5. **Não substitui 199/193.** O botão de emergência fica sempre visível.
6. **Stack fechada (dez/2026):** HTML, CSS e JavaScript puro no front; PHP 8 sem framework no back; MySQL. Hospedagem cPanel do Cassiano, deploy por Git a partir do repositório `DevCassianoGalvao/casimiroalerta`. Mapa com Leaflet + OpenStreetMap. Cuidados: confirmar versão do MySQL/MariaDB do servidor (funções espaciais) e usar cron do cPanel para filas.
7. **Fase atual = protótipo de demonstração (dez/2026).** Para apresentar à Defesa Civil na segunda, 14/12/2026. Tem todos os módulos da proposta, dados fictícios, simulador de eventos, e-mail e notificações simulados. Não é a versão final: ela será feita após aprovação e pode ir para uma VPS dedicada. Plano em `PLANO.md`. As perguntas em aberto do PRD serão levadas à reunião.
8. **Banco do protótipo:** MySQL do cPanel, versão não confirmada. O código deve rodar em MySQL 5.7+ e MariaDB 10.3+: nada de funções espaciais no banco; polígonos guardados como GeoJSON em texto e o cálculo de ponto no polígono feito em PHP.
9. **Domínio em espera:** o Cassiano ainda vai decidir o subdomínio da demonstração. Perguntar só no final do desenvolvimento. Lembrar que precisa de SSL (GPS só funciona em HTTPS).

10. **Convenções do código do protótipo:** configuração em `app/config.php` (nunca no código); API única em `public/api/?a=<ação>` com prefixos `pub_`/`pn_`/`co_`/`ag_` por permissão; e-mail simulado (caixa em `/demo/caixa.php`); datas do seed se ajustam a "agora" no primeiro acesso (`meta.datas_ajustadas`); bairros e áreas de risco são ilustrativos (`tools/gerar_seed.php`).

11. **Design do protótipo (redesign dez/2026, branch `claude/design-ui`):** cores base mantidas (vêm do config) com paleta ampliada em tokens no topo de `public/assets/css/app.css` (`--azul-50…950`, `--laranja-50/100/600`, `--vermelho-50…900`, `--amarelo-100…900`, `--verde-100/900`, neutros `--texto`, `--suave`, `--linha`, `--linha-campo`; escala `--t-*`, espaços `--e1…e8`, raios `--raio-s/raio/raio-l`). **Fontes locais** em `public/assets/vendor/fonts` (OFL): *Atkinson Hyperlegible Next* variável (texto, feita para legibilidade) e *Barlow Semi Condensed* 700 (títulos, números e emblemas; lembra placa de sinalização). **Ícones:** sprite `public/assets/icons.svg` gerado por `tools/gerar_icones.php` a partir do *Phosphor Icons* (MIT, peso bold) + desenhos próprios no estilo duotone para as categorias de risco e a marca (escudo com serra e mar). Nível, prioridade e status sempre com cor + ícone (máscara CSS gerada no fim do `app.css`) + texto. A faixa de emergência fica acima de tudo, inclusive dos pop-ups. Antes/depois em `docs/design/`.
12. **Versão final (dez/2026):** desenvolvimento continua na hospedagem cPanel atual; a migração para uma VPS dedicada (ainda não escolhida) acontece no fim, antes do lançamento. O código deve ficar portátil. Nada vai para produção durante o desenvolvimento: o sistema todo é construído e testado no cPanel e só no fim é instalado na VPS e entra em produção.
13. **LGPD:** não foi achado decreto municipal regulamentando a LGPD (confirmar com a Procuradoria); vale a Lei 13.709/2018, capítulo do poder público. O encarregado foi designado pelo Ato 0763/2026 (Ouvidoria Municipal). Bases legais, prazos de guarda e obrigações em `PLANO-FINAL.md`, seção 1. Contato do encarregado fica no config, nunca fixo no código.
14. **Fundação da versão final (15/12/2026):** banco muda só por migração (`sql/migrations/NNN_*.sql`, nunca editar uma já aplicada; `php tools/migrar.php` após cada deploy). `ambiente` no config (`desenvolvimento`/`homologacao`/`producao`). Simulador, caixa de demonstração, logins de demonstração e reset só existem fora de produção (`demo_ativo()`/`exigir_demo()`); o treinamento da equipe acontece na homologação, não há "modo treinamento" em produção. CSP com nonce: nada de `<script>` inline sem `nonce="<?= csp_nonce() ?>"` e nada de `onclick`/`onchange` (usar `data-imprimir`, `data-fechar-modal`, `data-auto-envio` ou listener em JS).
15. **Contas e auditoria (15/12/2026):** `auditar(acao, recurso, id, detalhe)` para toda ação relevante; `log_acesso()` para consulta a dado pessoal (grava em `auditoria` com ação `ver`). POST da API com prefixo `pn_`/`co_`/`ag_` é auditado automaticamente. E-mail transacional sempre por `email_enviar()` (fila `emails_saida`). Dado sensível cifrado com `cifrar()`/`decifrar()` (`app/lib/cripto.php`, chave `chave_app`). Página que precisa abrir com troca de senha/2FA pendente usa `exigir_login([], false, true)`.

16. **Proteção de dados (15/12/2026):** dado pessoal novo entra em `CAMPOS_CIFRADOS` (`app/lib/cripto.php`) e é lido com `decifrar_linha(s)`. Foto de aviso só por `foto_url()` (assinada, fora do public, em `storage/avisos`). Link sem login sempre com validade (`link_expira()`). Prazos de guarda no bloco `retencao` do config e aplicados por `tools/cron.php` (`app/lib/rotinas.php`); rotina nova entra em `rotinas_lista()`. Pendências que dependem da Prefeitura (contato do encarregado, prazos, contrato) em `docs/lgpd/pendencias.md`.
17. **Cadastros (15/12/2026):** categorias, bairros, áreas, modelos, secretarias e parte das configurações são mantidos pela tela `painel/cadastros.php`. Configuração editável pela tela só entra pela lista `CONFIG_EDITAVEL` (`app/lib/cadastros.php`); o resto fica no arquivo. Secretarias vêm da tabela `secretarias` (a const `SECRETARIAS` é só reserva). Categorias, áreas e modelos têm `ativo`: o que tem histórico se desativa, não se apaga. Polígonos oficiais entram por importação (GeoJSON/KML/KMZ, WGS84), nunca editando o seed.
18. **Comunicação (15/12/2026):** e-mail só por `email_enviar()` (fila `emails_saida`) ou pela fila de alertas (`alerta_envios`); o motor vem de `email.motor` (`simulado`/`brevo`) e o envio real exige `base_url`. Alertas saem um por pessoa (descadastro no cabeçalho). Eventos do Brevo chegam em `public/webhooks/brevo.php?t=` e ficam em `webhook_eventos` só com hash do e-mail. Plantão (Telegram + e-mail) por `plantao_notificar()`, sem dados pessoais, uma vez por caso e motivo. Cron a cada minuto; o código está em `app/lib/envio.php`.
19. **Fluxos (15/12/2026):** laudo de vistoria é selado na hora (`laudo_selar()`, `app/lib/fluxos.php`) e mostrado só a partir de `vistorias.conteudo`; nunca dar UPDATE em vistoria selada: correção é nova versão (`substitui_id`, motivo). Assinatura eletrônica simples pelo login; gov.br só se a Prefeitura exigir. Relato e fotos do morador só aparecem fora da tela do caso por `aviso_relato()` e `fotos_visiveis()` (moderação). Mudança no modo crise chama `crise_estatica_atualizar()`. Blocos do mapa vêm de `mapa_provedor()`; em produção, provedor contratado (o OSM público não permite).

## Stack
PHP 8 + MySQL sem framework, hospedagem própria com cPanel e deploy por Git ("Update from Remote" + "Deploy HEAD Commit"), mesmo padrão do Friburgo no Mapa. Front em HTML, CSS e JavaScript puro. Mapa com Leaflet + OpenStreetMap.

## Como trabalhar neste projeto
- **Primeiro debater, depois construir.** Antes de escrever código, revise o PRD e traga as dúvidas, os riscos e as sugestões. Feche as decisões em aberto (seção "Perguntas em aberto" do PRD) com o Cassiano e só então monte o plano de ação por fases.
- O Cassiano escreve em português e prefere respostas curtas e diretas, com crítica honesta.
- Ao terminar cada ajuste: faça commit e push **e já leve para a branch padrão do GitHub** (abrir o PR e fazer o merge na hora, sem perguntar). Hoje a branch padrão é `claude/eager-brahmagupta-atm8nd` (não existe `main`); confira com `gh api repos/DevCassianoGalvao/casimiroalerta --jq .default_branch`.
- Registre as decisões novas neste arquivo (seção "Decisões já tomadas") para não se perderem.
