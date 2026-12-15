# Manual do coordenador

Tudo do `operador.md`, mais as telas abaixo. Coordenador (e operador) é obrigado a usar a verificação em duas etapas (**Minha conta**). Guarde os códigos de recuperação em lugar seguro.

## Usuários
Criar conta (nome, e-mail, perfil: coordenador, operador ou agente). O sistema mostra uma senha temporária uma única vez: passe-a à pessoa por um canal seguro (pessoalmente ou por telefone). No primeiro acesso ela cria a senha dela. Quem sai da equipe é **desativado**, não apagado (a auditoria precisa do nome). Desativar encerra as sessões abertas da pessoa.

## Cadastros
Categorias de risco, bairros, áreas de risco, modelos de alerta, secretarias e parte das configurações.
- O que já tem histórico se **desativa**, não se apaga.
- Bairros e áreas oficiais entram por **importação** (GeoJSON, KML ou KMZ em WGS84). Veja `docs/dados-oficiais.md`.

## Envios
Situação das filas de e-mail e de alertas, erros, devoluções, reclamações de spam, e o teste do plantão (Telegram e e-mail). Se algo estiver parado, avise o responsável técnico.

## Relatório do evento (FIDE)
**Relatórios → Relatório do evento**: reúne os casos, danos e famílias atingidas do evento e completa os blocos do FIDE (formulário de informações do desastre do Sistema Nacional). Os campos que o sistema não sabe (mortos, feridos, prejuízo etc.) você preenche no formulário da própria tela. Exporta CSV para copiar no S2iD.

## Auditoria
Quem fez o quê e quando: logins, mudanças em casos, envios, consultas a dados pessoais. Use para conferir acessos estranhos.

## LGPD (titular)
Pedidos dos moradores sobre os próprios dados (art. 18). Prazo de 15 dias. Encaminhe ao encarregado (Ouvidoria Municipal), registre a resposta e encerre o pedido.

## Modo crise
Liga e desliga o modo de evento, escreve o texto da página pública, marca interdições, rotas e pontos de apoio. Cada abrigo pode receber um link sem senha para atualizar a ocupação (`links-sem-login.md`).
