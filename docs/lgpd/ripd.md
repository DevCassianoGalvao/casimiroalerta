# Relatório de Impacto à Proteção de Dados Pessoais (RIPD) — Casimiro Alerta

**Rascunho técnico para revisão do encarregado (Ouvidoria Municipal) e da Procuradoria.** Segue a estrutura do modelo de RIPD da ANPD. As partes marcadas com **[Prefeitura]** dependem de decisão ou assinatura da Prefeitura.

| | |
|---|---|
| Controlador | Prefeitura Municipal de Casimiro de Abreu — Defesa Civil municipal |
| Encarregado | Ouvidoria Municipal (Ato 0763/2026) |
| Operador | desenvolvedor contratado (desenvolvimento, hospedagem, manutenção); Brevo (envio de e-mail, quando ligado) |
| Versão | 0.1 (rascunho), dezembro de 2026 |
| Revisão | a cada mudança relevante no sistema e, no mínimo, uma vez por ano |

## 1. Por que este relatório é necessário

O sistema trata **dado pessoal sensível de saúde** (cadastro de pessoas que precisam de ajuda para sair de casa: acamados, pessoas com deficiência, idosos sozinhos), dados de **pessoas em situação de vulnerabilidade** (famílias atingidas por desastre) e **localização** de moradores. A LGPD permite que a ANPD peça o RIPD ao poder público (art. 32) e ao controlador quando o tratamento se baseia em política pública e envolve dado sensível (arts. 4º §3º, 10 §3º e 38). Fazer antes do lançamento é a prática recomendada pela ANPD.

## 2. Descrição do tratamento

**Natureza.** Sistema web (site responsivo e painel interno) para a Defesa Civil receber avisos de risco dos moradores, atender os casos, vistoriar, emitir laudos, enviar alertas preventivos por e-mail e coordenar a resposta a desastres (abrigos, famílias atingidas, relatório federal FIDE/S2iD).

**Escopo.** Município de Casimiro de Abreu. Volume esperado: centenas de avisos por ano, picos em eventos de chuva; algumas milhares de inscrições nos alertas; dezenas de pessoas no cadastro de vulneráveis; famílias atingidas por evento. Dados e operações detalhados em `docs/lgpd/inventario.md` (registro do art. 37).

**Contexto.** Os titulares são moradores, muitos em situação de risco ou de vulnerabilidade, e servidores municipais. A relação é com o poder público, num contexto de emergência: o titular tem pouca margem para recusar quando pede socorro. Isso aumenta o dever de cuidado.

**Finalidades.**
1. Atender avisos de risco e dar retorno ao morador.
2. Socorro e contagem de pessoas em segurança durante eventos.
3. Alertas preventivos por e-mail (complementares ao IDAP, que é o canal oficial de emergência).
4. Priorizar a retirada de pessoas que não conseguem sair sozinhas.
5. Assistência às famílias atingidas e pedido de recursos federais.
6. Controle de acesso, segurança e prestação de contas (auditoria).

**Bases legais.** Art. 7º, III e art. 23 (execução de políticas públicas de proteção e defesa civil, Lei 12.608/2012); art. 7º, VII e art. 11, II, "e" (proteção da vida); art. 11, II, "b" (dado sensível em política pública); art. 7º, I (consentimento, só para os alertas por e-mail); art. 7º, II (obrigação legal: auditoria e pedidos de titulares). **[Prefeitura]** Parecer da Procuradoria sobre o cadastro de vulneráveis (`pendencias.md`, item 4).

**Ciclo de vida.** Coleta pelo site ou pelo operador (telefone) → guarda no banco, com os campos pessoais cifrados → uso pela equipe com permissão por perfil → compartilhamento mínimo (seção 4) → descarte automático pelos prazos do config (`retencao`), aplicado todo dia pelo cron.

## 3. Partes interessadas consultadas

| Parte | Como | Situação |
|---|---|---|
| Defesa Civil municipal | reunião de aprovação (14/12/2026) e homologação | feito / em andamento |
| Encarregado (Ouvidoria) | revisão deste relatório, da política de privacidade e do inventário | **[Prefeitura]** pendente |
| Procuradoria | bases legais, prazos de guarda, contrato | **[Prefeitura]** pendente |
| Assistência Social / Saúde | cadastro de vulneráveis: quem cadastra, como se obtém a ciência do titular ou responsável | **[Prefeitura]** sugerido |

## 4. Necessidade e proporcionalidade

- **Minimização:** o aviso funciona sem identificação (nome, telefone e e-mail são opcionais). Os alertas pedem só e-mail e bairro. O cadastro de vulneráveis guarda o mínimo para a retirada (nome, endereço, contato, condição resumida).
- **Qualidade:** o cadastro de vulneráveis exige revisão anual; sem revisão em 2 anos, o registro é apagado.
- **Transparência:** página de privacidade com finalidades, bases, prazos, compartilhamentos e contato do encarregado; termo de uso.
- **Direitos do titular:** formulário público (art. 18) com protocolo e fila no painel; prazo de 15 dias; descadastro dos alertas em um clique, em todo e-mail.
- **Compartilhamento mínimo:** secretarias recebem só o caso encaminhado, sem o contato do morador, por link com validade; Brevo recebe só o e-mail e o texto do alerta; o relatório federal leva números e, nomes, só quando o formulário oficial exigir. Nada para fins comerciais, eleitorais ou de propaganda.
- **Retenção:** prazos no config e aplicados automaticamente (tabela em `PLANO-FINAL.md`, seção 1). **[Prefeitura]** validar com a tabela de temporalidade.

## 5. Riscos identificados

Probabilidade (P) e impacto (I) de 1 (baixo) a 3 (alto); nível = P × I, avaliado **depois** das medidas já existentes.

| # | Risco | Dados afetados | P | I | Nível | Medidas já implantadas |
|---|---|---|---|---|---|---|
| R1 | Acesso indevido por servidor com conta (curiosidade, uso pessoal ou político) | vulneráveis, famílias, contato de moradores | 2 | 3 | 6 | perfis com mínimo necessário; cada consulta a dado pessoal registrada na auditoria (selada por corrente de hashes); termo de uso; manuais |
| R2 | Invasão de conta (senha vazada ou fraca) | todos os do painel | 1 | 3 | 3 | senha de 12+ caracteres com lista de senhas comuns, bloqueio por tentativas, verificação em duas etapas obrigatória para coordenador e operador, sessões com validade e encerráveis |
| R3 | Invasão do servidor ou vazamento do banco | todos | 1 | 3 | 3 | dados pessoais cifrados (libsodium) com chave fora do banco; fotos fora da pasta pública com link assinado; CSP, CSRF, cabeçalhos de segurança; firewall, fail2ban e atualizações automáticas (VPS); troca de chave sem parar o sistema |
| R4 | Perda de dados (falha, erro, ataque de sequestro) | todos | 1 | 3 | 3 | backup diário cifrado + backup a cada hora no modo crise; cópia externa automática com saúde acusando falha; restauração conferida (hash do manifesto, laudos e auditoria) |
| R5 | Exposição de dado de terceiros no relato ou na foto enviada pelo morador | terceiros (vizinhos, placas, rostos) | 2 | 2 | 4 | moderação (ocultar relato ou foto, com motivo e histórico); relato e fotos não aparecem em telas públicas sem moderação |
| R6 | Link sem senha (secretaria, abrigo) repassado a quem não deveria | caso encaminhado; ocupação do abrigo | 2 | 1 | 2 | link com validade; secretaria não vê contato do morador; nova emissão invalida o anterior |
| R7 | E-mail de alerta usado indevidamente (lista vendida, propaganda) | e-mails de inscritos | 1 | 2 | 2 | dupla confirmação; descadastro imediato (o e-mail é apagado); proibição contratual; envio um a um (ninguém vê a lista) |
| R8 | Transferência internacional: os blocos do mapa vêm do OpenStreetMap (servidores fora do Brasil) e o navegador do morador revela a eles o IP e a região do mapa vista | IP e área consultada | 3 | 1 | 3 | política de referência do navegador restrita; **[Prefeitura]** informar na página de privacidade; plano B documentado (`mapa_provedor`: provedor contratado ou mapa servido da própria VPS) |
| R9 | Transferência ao Brevo (empresa estrangeira) | e-mail e texto do alerta | 3 | 1 | 3 | só o necessário para entregar; eventos do Brevo guardados só com hash do e-mail; **[Prefeitura]** cláusulas contratuais / avaliação do art. 33 |
| R10 | Uso do cadastro de vulneráveis fora da finalidade (ex.: lista para outras ações da Prefeitura) | dado de saúde | 1 | 3 | 3 | acesso só coordenação e plantão; registro de cada acesso; finalidade única descrita na tela e na política |
| R11 | Dependência de uma só pessoa (operador) para chaves e manutenção | disponibilidade de todos | 2 | 2 | 4 | manual de operação e de instalação; **[Prefeitura]** cofre de senhas com acesso da Prefeitura (`pendencias.md`, item 6) |
| R12 | Guarda além do prazo | todos | 1 | 2 | 2 | retenção automática diária, registrada |

## 6. Medidas adicionais recomendadas

| Medida | Riscos | Responsável | Situação |
|---|---|---|---|
| Teste de invasão (pentest) externo antes do lançamento | R2, R3 | Prefeitura contrata; operador corrige | pendente |
| Teste de carga na homologação (`tests/carga.php`) | R4 (disponibilidade) | operador | script pronto; rodar na VPS |
| Ensaio completo de recuperação (VPS nova a partir do backup) | R4 | operador | pendente |
| Revisão trimestral da auditoria de acessos a vulneráveis pela coordenação | R1, R10 | Defesa Civil | a combinar |
| Procedimento de ciência do titular (ou responsável) no cadastro de vulneráveis | R10 | Defesa Civil + Assistência Social | a definir |
| Cofre de senhas com acesso da Prefeitura para `chave_app` e `backup.chave` | R4, R11 | Prefeitura + operador | pendente |
| Texto sobre mapa e e-mail (transferência internacional) na página de privacidade | R8, R9 | encarregado | pendente |
| Treinamento da equipe com os manuais (`docs/manuais/`), na homologação | R1, R5 | operador + Defesa Civil | a agendar |

## 7. Conclusão

Com as medidas implantadas, os riscos residuais estão em nível baixo a moderado. O mais alto (R1, acesso indevido por quem tem conta) depende sobretudo de gestão: auditoria revisada pela coordenação e treinamento. Recomenda-se lançar depois de cumprir as medidas pendentes da seção 6 marcadas para antes do lançamento (pentest, teste de carga, ensaio de recuperação, cofre de senhas e texto da política de privacidade).

## 8. Aprovação **[Prefeitura]**

| Função | Nome | Data | Assinatura |
|---|---|---|---|
| Responsável pela Defesa Civil | | | |
| Encarregado (Ouvidoria Municipal) | | | |
| Procuradoria | | | |
| Operador (desenvolvimento) | | | |
