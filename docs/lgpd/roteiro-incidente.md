# Roteiro de resposta a incidente de segurança

Incidente: acesso não autorizado, vazamento, perda, alteração ou indisponibilidade de dados pessoais. Base: LGPD art. 48 e Resolução CD/ANPD 15/2024 (comunicação à ANPD e aos titulares em até **3 dias úteis** do conhecimento, quando o incidente puder causar risco ou dano relevante).

## Primeira hora — conter
1. Quem perceber avisa a coordenação da Defesa Civil e o desenvolvedor (operador) por telefone.
2. O desenvolvedor isola o problema: troca senhas do banco e do servidor, troca `chave_app` só se ela tiver vazado (seguir o procedimento de rotação), encerra todas as sessões (`UPDATE sessoes SET revogada_em=NOW()`), desativa contas suspeitas na tela **Usuários**, tira o site do ar se for preciso (o 199/193 e o IDAP continuam funcionando).
3. Guardar evidências: cópia dos logs do servidor, exportação CSV da **Auditoria** do período, cópia do banco.

## Até 24 horas — avaliar
4. Que dados foram afetados? Usar o `docs/lgpd/inventario.md` e a auditoria. Dados sensíveis (vulneráveis, famílias) aumentam a gravidade.
5. Quantos titulares e quais riscos (golpe, exposição de condição de saúde, localização).
6. O desenvolvedor entrega um relatório técnico curto ao encarregado.

## Até 3 dias úteis — comunicar
7. O **encarregado** (Ouvidoria) decide, com a Procuradoria, a comunicação à **ANPD** (formulário no site da ANPD) e aos **titulares** (e-mail, aviso no site), com: descrição, dados envolvidos, riscos, medidas tomadas e contato.
8. Registrar o incidente mesmo que não seja comunicado (a Resolução exige manter registro por no mínimo 5 anos).

## Depois
9. Corrigir a causa, testar, restaurar backup se necessário (`docs/` manual de operação).
10. Revisão em reunião: o que falhou, o que muda.

## Contatos (preencher)
- Coordenação da Defesa Civil: ____________
- Encarregado (Ouvidoria Municipal): ____________
- Desenvolvedor / operador: ____________
- Procuradoria: ____________
