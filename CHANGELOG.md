# Histórico de versões

Formato: [versionamento semântico](https://semver.org/lang/pt-BR/). A versão instalada está no arquivo `VERSION` (aparece em `/saude.php?t=TOKEN` e no manifesto de cada backup). Cada versão tem uma tag `vX.Y.Z` no Git; para voltar: `git checkout vX.Y.Z` e `php tools/migrar.php` (migrações não voltam sozinhas: se a versão nova mudou o banco, restaure o backup feito antes da atualização).

- **1.0.0** será a versão do lançamento em produção (VPS).
- Para publicar as tags pela primeira vez (do seu computador): `git fetch origin && git tag -a v0.1.0 47eb23a231c9 -m "Protótipo aprovado" && git tag -a v0.9.0 origin/claude/eager-brahmagupta-atm8nd -m "Versão final em homologação" && git push origin v0.1.0 v0.9.0`.
- Mudança que só corrige: sobe o último número (1.0.1). Função nova sem quebrar nada: o do meio (1.1.0). Mudança que exige ação na instalação (config novo obrigatório, migração que não volta): o primeiro.

## 0.10.2 — 28/12/2026 · telas prontas para uso real

- Textos de simulação ("Alerta enviado (simulado)", "nenhum e-mail sai de verdade", "Card de demonstração", "Placa de demonstração", "Dados fictícios" no boletim) só aparecem quando o e-mail está simulado ou a demonstração está ligada.
- **Correção:** com o Brevo ligado, o botão de teste do alerta dizia "Teste enviado", mas nenhum e-mail saía. Agora sai de verdade e, se falhar, a tela mostra o motivo.
- Chuva acumulada e sugestões por chuva só na demonstração, até a integração com o Cemaden (depois do lançamento).
- Progresso do alerta com envio real atualiza sozinho com as aberturas e os erros que chegam pelo Brevo.

## 0.10.1 — 28/12/2026 · banco se atualiza no deploy

- **Correção do erro 500 depois do login** quando o código novo sobe e o banco continua antigo: fora de produção o site aplica as migrações sozinho no primeiro acesso (`migrar_automatico` no config); o deploy do cPanel e o cron também aplicam.
- **Página de manutenção** (503, com 199 e 193) no lugar do erro 500 quando o banco está fora do ar, desatualizado ou com migração em erro. Em produção a atualização continua manual, com backup antes.
- Migração interrompida continua do comando em que parou; duas atualizações ao mesmo tempo não se atropelam.

## 0.10.0 — 15/12/2026 · redesign escuro (cara de site)

- **Visual novo em todo o sistema** (site público e painel), inspirado nas referências enviadas pelo Cassiano: fundo azul-marinho escuro em degradê, laranja e branco como apoio, títulos grandes, botões em pílula, cartões escuros de borda fina, brilhos suaves.
- **Tipografia:** Plus Jakarta Sans (variável, servida localmente, 27 KB) no lugar de Atkinson Hyperlegible Next + Barlow Semi Condensed.
- **Ícones:** uma família só, de contorno (Phosphor regular + categorias de risco e marca redesenhadas só com traço), gerada por `tools/gerar_icones.php`.
- **Página inicial em formato de site:** atalhos grandes ("Avisar um risco", "Perigo agora? Ligue 199", alertas, o que fazer, protocolo), como funciona em 3 passos, canais de alerta, perguntas frequentes e chamada final.
- **Painel com barra lateral** no computador (todos os 15 itens visíveis); no celular, abas roláveis.
- Mapas escurecidos para combinar com o tema; documentos para imprimir (laudo, FIDE, boletim) continuam claros.
- Acessibilidade mantida: axe (WCAG 2.1 AA) sem falhas, foco visível, alvos grandes, "reduzir movimento" respeitado. Antes/depois em `docs/design/escuro/`.

## 0.9.0 — 15/12/2026 · versão final em homologação

Construída sobre o protótipo aprovado, em 7 etapas (`ETAPAS-FINAL.md`).
- **Fundação:** migrações de banco, ambientes (desenvolvimento/homologação/produção), demonstração desligada em produção, CSP com nonce e cabeçalhos de segurança.
- **Contas:** senha forte, bloqueio por tentativas, verificação em duas etapas (obrigatória para coordenador e operador), sessões, auditoria de ações e de consultas a dados pessoais.
- **Proteção de dados:** dados pessoais cifrados, fotos privadas com link assinado, links sem login com validade, antispam, prazos de guarda automáticos, pedidos de titular, documentos de LGPD e RIPD.
- **Cadastros:** categorias, bairros, áreas, modelos, secretarias e configurações pela tela; importação de polígonos oficiais (GeoJSON/KML/KMZ).
- **Comunicação:** e-mail real pelo Brevo com filas no cron, webhooks, dupla confirmação e descadastro; aviso ao plantão.
- **Fluxos:** laudo selado e verificável, retificação por nova versão, FIDE, moderação, página leve de crise.
- **Qualidade e operação:** testes automáticos (unidade, segurança, ponta a ponta, acessibilidade WCAG 2.1 AA) e PHPStan no GitHub Actions em MySQL 5.7, MariaDB 10.3 e 10.11; backup cifrado diário e a cada hora no modo crise, com cópia externa; auditoria selada por corrente de hashes; troca da chave de criptografia; saúde para monitor externo; teste de carga; guia da VPS, manual de operação e manuais da equipe.

## 0.1.0 — 14/12/2026 · protótipo de demonstração

Todos os módulos da proposta com dados fictícios, simulador de eventos, e-mail e notificações simulados. Apresentado e aprovado pela Prefeitura em 14/12/2026.
