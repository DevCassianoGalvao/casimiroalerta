# Etapas do protótipo

Legenda: `[ ]` a fazer · `[x]` feito · `[~]` parcial

## Etapa 1 — Base e M1 (P1)
- [ ] Estrutura, config, conexão, sessão, CSRF, helpers, layout, `.cpanel.yml`
- [ ] `schema.sql` e `seed.sql` (gerado por `tools/gerar_seed.php`): bairros, áreas de risco, ~120 avisos, 400 inscritos etc.
- [ ] Login por perfil com botões "entrar como…"
- [ ] M1: página inicial com mapa, aviso em 3 passos, protocolo com linha do tempo
- [ ] E1 prioridade por área de risco · E5 QR Code das áreas (placas)

## Etapa 2 — Painel, simulador, crise (P1)
- [ ] M2: mapa do painel, fila, detalhe do caso, status, resposta, atribuição, histórico, notificação, escalonamento, aviso por telefone
- [ ] Simulador (cenário 1) + E9 chuva simulada + reset/limpar
- [ ] M4: modo crise (público + painel) + E6 link do abrigo
- [ ] E4 sala de situação

## Etapa 3 — M3 Alertas por e-mail (P1)
- [ ] Cadastro (pop-up e página), confirmação simulada, mural, SMS 40199 com QR
- [ ] Envio: alcance, nível, modelo/texto livre, pré-visualização, teste, confirmação dupla, fila simulada
- [ ] Caixa de entrada de demonstração com "estou seguro / preciso de ajuda"
- [ ] E2 texto para o IDAP · retificar/cancelar alerta

## Etapa 4 — P2
- [ ] Vistoria no celular (`/campo`) + laudo para imprimir
- [ ] E7 encaminhar a outra secretaria
- [ ] Relatórios, gráficos, mapa de calor, CSV · E8 boletim do dia · E3 card para redes

## Etapa 5 — P3
- [ ] M5 recuperação (famílias, danos, relatório FIDE, CSV)
- [ ] M6 guia "o que fazer" e cadastro de vulneráveis com log de acesso
- [ ] Cenários 2 a 4 do simulador · E10 ouvir · E11 sem internet

## Fechamento
- [ ] Testes no Playwright (celular e desktop), console sem erros
- [ ] README (cPanel, notebook, logins, roteiro) e resumo final
