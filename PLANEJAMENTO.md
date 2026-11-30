# Planejamento do Sistema Seguro de Chamados

## MVP e critérios de aceitação

| MoSCoW | Entrega | Dependência | Critério de aceitação |
| --- | --- | --- | --- |
| Must | Modelagem e inicialização | PHP com PDO MySQL e MariaDB | Duas tabelas com relação 1:N, e-mails únicos e domínios controlados. O seed cria Roberto, Carlos e Mariana e pode ser repetido sem duplicar dados. |
| Must | Cadastro e autenticação (RF01–RF02) | Banco e seed | Cadastro com confirmação de senha e perfil funcionário. Login por hash, renovação da sessão e logout que invalida a sessão. |
| Must | Acesso e gestão de chamados (RF03–RF04) | Sessão, CSRF e banco | Funcionário vê seus chamados e só altera ou exclui os próprios pendentes. Administrador vê todos, responde, percorre o fluxo e pode excluir qualquer chamado. |
| Must | Painel (RF05) | Consultas autorizadas | As três contagens por status refletem o escopo e os registros atuais do banco. O painel administrativo identifica o autor. |
| Must | Segurança, validação e entrega (RS01–RS10) | Mecanismos implementados | Executar os 12 cenários da Seção 8 via HTTP local e consultas ao banco. Registrar resultados reais, revisão e correções. |
| Should | Leitura e operação da interface | Formulários e painel | Navegação por teclado, rótulos claros, erros associados aos campos e tabela legível em telas estreitas. |
| Could | Organização visual do painel | Interface operacional | Hierarquia tipográfica e cores semânticas para acelerar a leitura dos estados. |
| Won’t | Desafios adicionais da Seção 12 | Fora do MVP | O script obrigatório verifica a entrega. A aplicação fica limitada aos fluxos das seções 3 e 4. |

## Arquitetura e decisões

- PHP nativo com um controlador frontal em `public/index.php`. Somente `public/` é servido. Configuração, PDO, sessão, autorização, CSRF, validação, ações e views ficam em módulos em `app/`.
- MariaDB com InnoDB e UTF-8. A FK impede exclusão de autores com chamados. As restrições do banco complementam as validações de domínio do servidor.
- A matriz de perfis é aplicada na entrada de cada rota privada. As consultas por ID e os predicados de escrita impõem propriedade e estado atual no banco. A transição usa o estado anterior esperado na atualização para preservar a ordem sob concorrência.
- Dados entram no banco via parâmetros de PDO e são escapados ao renderizar HTML. As mutações usam POST e token de sessão.
- A Fase 0 confirmou PHP e MariaDB nativos, HTTP em `127.0.0.1:8080`, banco `sistema_chamados`, usuário `chamados_app` e senha própria via `.env`. Confirmou também CSS local, resposta administrativa opcional e independente da mudança de status, e autorização para criar um repositório Git público.
- O painel serve como fila de trabalho. A lista aparece logo após os indicadores. Títulos levam ao detalhe e cada estado tem rótulo textual. A interface usa componentes HTML nativos e CSS local. Referências consultadas sobre especificidade ao contexto e legibilidade de dados. [Nielsen Norman Group](https://www.nngroup.com/articles/ux-context-design/) · [GOV.UK Design System](https://design-system.service.gov.uk/components/table/)
