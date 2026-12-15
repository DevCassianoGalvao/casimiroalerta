# Inventário de dados pessoais — Casimiro Alerta

Registro das operações de tratamento (LGPD, art. 37). **Rascunho para revisão da Procuradoria e do encarregado.**

- **Controlador:** Prefeitura Municipal de Casimiro de Abreu (Defesa Civil municipal).
- **Encarregado:** Ouvidoria Municipal (Ato 0763/2026). Contatos publicados na página de privacidade.
- **Operador:** desenvolvedor contratado (hospedagem, manutenção e suporte) e o serviço de envio de e-mails (Brevo, quando ligado).
- **Local dos dados:** servidor contratado pela Prefeitura ou pelo operador (hoje hospedagem cPanel; no lançamento, servidor dedicado). Fotos guardadas fora da pasta pública. Cópias de segurança cifradas.

## Operações

| # | Processo | Titulares | Dados | Sensível? | Finalidade | Base legal | Quem acessa | Prazo de guarda | Onde |
|---|---|---|---|---|---|---|---|---|---|
| 1 | Aviso de risco pelo site | Moradores | local (GPS), descrição, fotos; opcionais: nome, telefone, e-mail; identificador aleatório do aparelho | Não | atender o risco e dar retorno | art. 7º III e art. 23 (Lei 12.608/2012) | coordenação, plantão, agente atribuído; secretaria só o caso encaminhado | contato: 2 anos após encerrar; fotos: 5 anos (laudo: tabela de temporalidade) | `avisos` (contato cifrado), `aviso_fotos`, pasta `storage/avisos` |
| 2 | Aviso recebido por telefone | Moradores | idem 1, digitado pelo operador | Não | idem | idem | idem | idem | idem |
| 3 | Pedido de ajuda / "estou seguro" | Moradores e inscritos | localização, nome e telefone (opcionais) | Não | socorro e contagem de pessoas seguras | art. 7º VII (vida) e art. 23 | coordenação e plantão | localização: 1 ano | `pedidos_ajuda`, `avisos` |
| 4 | Alertas por e-mail | Inscritos | e-mail, bairros, data/hora/IP/versão do aceite, aberturas e cliques | Não | aviso preventivo | art. 7º I (consentimento) | coordenação e plantão (só totais na tela) | enquanto inscrito; não confirmados: 7 dias; descadastro: apagado na hora (fica hash) | `inscritos`, `inscrito_bairros`, `alerta_envios`, `descadastros` |
| 5 | Pessoas que precisam de ajuda para sair de casa | Acamados, idosos sozinhos, pessoas com deficiência e seus contatos | nome, endereço, contato, telefone, condição, observação | **Sim (saúde)** | prioridade na retirada | art. 11 II "b" e "e" | coordenação e plantão, com registro de cada consulta | revisão anual; sem revisão em 2 anos: apagado | `vulneraveis` (cifrado) |
| 6 | Famílias atingidas | Responsável e família | nome, endereço, telefone, número de pessoas, necessidades | Pode conter saúde em "necessidades" | assistência e pedido federal (S2iD/FIDE) | art. 7º III e art. 23 | coordenação e plantão | 5 anos; depois anonimizado | `familias` (cifrado) |
| 7 | Pedido do titular | Qualquer pessoa | nome, contato, descrição | Não | responder ao art. 18 | art. 7º II | coordenação e encarregado | 5 anos | `pedidos_titular` (cifrado) |
| 8 | Contas do painel | Servidores | nome, e-mail, matrícula, perfil, senha (hash), 2FA (cifrado), sessões, IP | Não | controle de acesso | art. 7º II e III | coordenação | enquanto ativo + 5 anos de auditoria | `usuarios`, `sessoes`, `auditoria` |
| 9 | Trilha de auditoria | Servidores e titulares citados | quem, o quê, quando, IP | Não | segurança e prestação de contas | art. 7º II, art. 37 e 46 | coordenação | 5 anos | `auditoria` |
| 10 | Responsável de abrigo / ponto de apoio | Voluntários e servidores | nome e telefone | Não | contato operacional | art. 7º III | coordenação e plantão | enquanto o ponto existir | `pontos_apoio` |

## Compartilhamentos
- **Secretarias municipais:** só o caso encaminhado, por link com validade (60 dias), sem dados de contato do morador.
- **Serviço de e-mail (Brevo):** e-mail do destinatário e conteúdo do alerta, só para entrega.
- **Defesa Civil estadual e federal (S2iD/FIDE):** números do evento; nomes só quando o formulário oficial exigir.
- **Nenhum** compartilhamento para fins comerciais, eleitorais ou de propaganda.

## Medidas de segurança (art. 46)
HTTPS obrigatório; contas individuais; senha mínima de 12 caracteres e bloqueio de senhas comuns; 2FA obrigatório para coordenação e operação; bloqueio por tentativas; sessão que expira; cifragem (libsodium) de contato do morador, vulneráveis, famílias e pedidos de titulares; fotos fora da pasta pública com link assinado; registro de toda consulta a dado pessoal, com a auditoria selada por corrente de hashes; retenção automática; cópias de segurança; cabeçalhos de segurança (CSP, HSTS).
