# Segurança

| Requisito | Onde é aplicado | Decisão |
| --- | --- | --- |
| RS01 | `app/auth.php` · `registerAction()` e `loginAction()`; `database/seed.php` | `password_hash(PASSWORD_DEFAULT)` gera o hash com sal e `password_verify()` confere a senha. O banco guarda o hash em `VARCHAR(255)`. O limite de 72 bytes evita o truncamento do bcrypt. |
| RS02 | `public/index.php` e `app/access.php` · `currentUser()`, `requireRole()` | Toda rota privada exige sessão com ID válido e conta existente. O perfil vem do banco em cada requisição autenticada. |
| RS03 | `public/index.php` e `app/access.php` · `requireRole()` | A matriz de rotas restringe as ações de cada perfil. A visibilidade dos controles acompanha essa matriz. |
| RS04 | `app/database.php` · `database()`; `app/tickets.php` · `ticketForUser()` | PDO desativa emulação. Valores entram por parâmetros. Os trechos SQL adicionados condicionalmente são constantes do servidor. |
| RS05 | `app/http.php` · `e()` e `secureHeaders()`; `app/views/` | Os templates escapam valores dinâmicos no contexto HTML. A política de conteúdo veda scripts e restringe formulários e estilos à origem. |
| RS06 | `app/tickets.php` · `ticketForUser()`, `dashboardTickets()`; `app/ticket_actions.php` · `ticketEditAction()`, `ticketDeleteAction()` | Consultas pessoais usam o ID autenticado. Um chamado de terceiro responde 404 para funcionário. As escritas repetem os predicados de proprietário e estado para lidar com mudanças concorrentes. |
| RS07 | `app/csrf.php` · `csrfToken()`, `requireCsrf()`; `public/index.php` | Cada POST passa pelo token de 32 bytes aleatórios associado à sessão. A comparação usa `hash_equals()`. |
| RS08 | `app/session.php` · `startSession()`, `authenticateSession()`, `endSession()` | Cookies com HttpOnly e SameSite=Lax, modo estrito e Secure quando o servidor indica HTTPS. O login troca o ID e o logout expira o cookie e destrói a sessão. |
| RS09 | `app/validation.php`; `app/tickets.php` · `ticketErrors()`; `app/ticket_actions.php` · `ticketStatusAction()`, `ticketResponseAction()` | Validação de tipo, codificação, tamanho e escolhas. A transição usa a regra de próximo estado e atualiza somente a linha com o estado anterior esperado. |
| RS10 | `app/auth.php` · `registerAction()`; `database/seed.php` | O INSERT público fixa `funcionario`. O seed cria Roberto via CLI com `APP_ENV=local` e rejeita colisões de identidade. |

## Achados e correções

| ID | Severidade | Achado | Correção e verificação |
| --- | --- | --- | --- |
| A01 | Média | O seed e o README continham as senhas fixas das contas fictícias, incluindo a de Roberto. | O seed exige `APP_ENV=local` e lê `SEED_PASSWORD_ROBERTO`, `SEED_PASSWORD_CARLOS` e `SEED_PASSWORD_MARIANA` do ambiente do processo ou do `.env` local. O README documenta a configuração sem publicar valores. A suíte usa as mesmas variáveis. |
| A02 | Informativa | O ambiente da auditoria recusou sockets TCP e Unix. A suíte parou na conexão inicial, com os 12 cenários sem execução HTTP. | Pendente. A suíte será executada no terminal local fora do sandbox, com PHP e MariaDB em execução. [Testes](TESTES.md) |
| A03 | Informativa | A suíte cobria a resposta autorizada pelo administrador e a falta de CSRF, mas faltava verificar a recusa para um funcionário com token válido. | O caso 6 usa a sessão de Carlos e o token confirmado na criação de um chamado temporário. O teste espera HTTP 403 no POST de resposta e compara a linha inteira antes e depois. A execução HTTP fica pendente em A02. |

### Achados da revisão inicial

| Achado | Evidência | Correção e verificação |
| --- | --- | --- |
| Enumeração no cadastro, baixa | A revisão de `registerAction()` encontrou resposta 422 e mensagem específica no caminho de e-mail duplicado. Uma conta nova recebia 303. | Ambos os caminhos agora retornam 303 e apresentam a mesma mensagem no login. A restrição UNIQUE continua em vigor. O caso 5 compara respostas e confirma no banco que a duplicata preserva a conta. Essa comparação HTTP com PDO ficou pendente. |
| Custo excessivo ao normalizar texto, baixa | A expressão regular de `textInput()` levou 226 ms em PHP CLI para normalizar a amostra de 18.008 caracteres com espaço interno. | `mb_trim()` processou a mesma amostra em 0,228 ms nesta sessão. A validação rejeitou a amostra por exceder 4.000 caracteres. |
| Identificação de versão PHP no cabeçalho, informativa | O PHP-CGI retornava `X-Powered-By: PHP/8.5.12`. | `secureHeaders()` remove o cabeçalho. As respostas CGI verificadas após a correção já vieram sem ele. |

A revisão percorreu os métodos HTTP de todas as rotas, os parâmetros aceitos pelos INSERTs, as consultas por proprietário, os predicados de atualização e exclusão, e os contextos dos valores renderizados. A resposta CGI de falha de conexão retornou 500 genérico. O log identifica classe, arquivo e linha sem expor SQL ou parâmetros ao navegador.

O desenvolvimento usa HTTP no loopback. Em HTTPS o cookie recebe Secure quando `HTTPS` é sinalizado pelo servidor. Os dados do seed são fictícios e destinados ao banco de demonstração.
