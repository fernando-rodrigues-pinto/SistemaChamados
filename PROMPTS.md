# Prompts e decisões

## Pedido inicial

> Construir, validar com testes locais reais, auditar e documentar o MVP do Sistema Seguro de Chamados especificado no arquivo `AF.pdf` anexado, operando diretamente no repositório local via CLI.

O pedido exigiu a leitura integral do PDF e inspeção somente de leitura antes da confirmação. A ordem da execução solicitada foi planejamento e estrutura, banco e seed, autenticação e proteções, CRUD e RBAC, auditoria com a suíte e documentação. Cada etapa pediu seu próprio commit. As restrições foram PHP nativo, ausência de build front-end, exclusão dos desafios adicionais, validação e autorização no servidor e evidência real antes de marcar os testes como aprovados.

## Perguntas e respostas da Fase 0

| Pergunta apresentada | Resposta do usuário |
| --- | --- |
| PHP nativo e MariaDB isolado, HTTP em `127.0.0.1:8080`? | “Sim.” |
| Banco `sistema_chamados`, usuário `chamados_app` e senha gerada no `.env`? | “Sim.” |
| Como tratar `.git` somente leitura e o remoto? | “Você pode configurar tudo e criar um repositorio publico.” |
| CSS local simples e resposta administrativa opcional, independente do status? | “Sim. Apenas evite design slop de IA, faça uma busca de o que isso significa e use boas práticas de design UI/UX.” |

## Aplicação das diretrizes

- A execução do trabalho foi feita com GPT 6.2 Sol (`medium effort`). Em paralelo, o responsável pelo projeto usou um segundo agente no Gemini (Neon 4, `high effort`) para validar o trabalho ao longo da execução.
- O planejamento usou MoSCoW, dependências e critérios verificáveis para RF01–RF05 e RS01–RS10.
- O pedido de interface motivou buscas por `AI design slop UI AI generated web design generic purple gradients excessive rounded cards definition design slop` e por referências de tabelas, formulários e foco. Foram usados o contexto da fila interna, a distinção por perfil e os estados operacionais para orientar a interface. [Nielsen Norman Group](https://www.nngroup.com/articles/ux-context-design/) · [GOV.UK Design System](https://design-system.service.gov.uk/components/error-summary/)
- O pedido de auditoria foi verificar métodos, sessão, controle por perfil e proprietário, CSRF, escape HTML, PDO, validação e exposição de erros. Os achados e as correções estão em [SEGURANCA.md](SEGURANCA.md).
- O pedido determinou execução HTTP e verificação no banco para aprovar os 12 cenários. [TESTES.md](TESTES.md) registra o bloqueio de rede e identifica separadamente as verificações locais concluídas.
