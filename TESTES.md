# Testes da Seção 8 do AF.pdf

## Execução registrada

Nesta sessão, PHP 8.5.12 e MariaDB 12.3.2 estavam instalados. O comando `php -S 127.0.0.1:8080 -t public` retornou `Failed to listen on 127.0.0.1:8080`. Uma tentativa de criar o socket TCP retornou `Operation not permitted`. O MariaDB isolado inicializou o diretório de dados, mas teve a abertura do socket Unix negada com `Bind on unix socket: Operation not permitted`. O seed via PDO retornou `Falha ao inicializar os dados de demonstração.`

A execução de `php tests/http.php` terminou com código 1 na primeira requisição real a `GET http://127.0.0.1:8080/login`. O cURL retornou `Could not connect to server`. O script registrou **0 aprovados, 0 reprovados, 12 não testados**. A tabela indica os critérios programados para uma execução com HTTP e banco disponíveis.

| Nº | Cenário | Evidência exigida pela suíte | Resultado |
| --- | --- | --- | --- |
| 1 | Acesso sem autenticação | GET em painel, área administrativa e detalhe responde 303 para o login. | Não testado |
| 2 | Credenciais inválidas | POST de login responde 401 com mensagem genérica e a sessão segue anônima. | Não testado |
| 3 | Armazenamento de senhas | PDO encontra hashes reconhecidos e confirma os três exemplos por `password_verify()`. | Não testado |
| 4 | IDOR | Carlos recebe 404 ao tentar ler, editar ou excluir um chamado de Mariana. O banco confirma o registro intacto. | Não testado |
| 5 | Escalonamento de privilégios | Cadastro enviando `perfil=administrador` recebe 303 e a nova conta fica como funcionária. Duplicata preserva perfil e hash. | Não testado |
| 6 | Acesso administrativo indevido | Carlos recebe 403 em `/admin`. Roberto recebe 200 e vê autores e contadores globais. | Não testado |
| 7 | Manipulação de status | POST de Carlos para avançar status recebe 403 e preserva o chamado. | Não testado |
| 8 | SQL Injection | Formulário aceita título com aspas e metacaracteres SQL como dados literais. PDO confirma o título e o total de usuários. | Não testado |
| 9 | XSS | Formulário armazena marcação HTML na descrição. A página retorna o texto literal e o DOM não contém o elemento enviado. | Não testado |
| 10 | CSRF | Falta de token, token inválido e token com tipo errado recebem 403. O banco confirma ausência de mutação. | Não testado |
| 11 | Restrição de edição | Carlos consegue consultar seu chamado em atendimento. As tentativas de edição e exclusão recebem 409 e preservam a linha. | Não testado |
| 12 | Logout | GET recebe 405. POST válido termina a sessão, expira o cookie e o acesso privado com o cookie antigo volta ao login. | Não testado |

A suíte também verifica criação e edição válidas, campos forçados no servidor, resposta independente, ordem do fluxo e exclusões autorizadas. Ela usa um banco de demonstração recém-inicializado, cria registros próprios com um identificador aleatório e os remove ao terminar.

## Verificações locais concluídas

- `php -l` passou para o código PHP e o script de testes.
- `mariadbd --no-defaults --bootstrap` aplicou `database/schema.sql` ao banco isolado. Um par usuário/chamado válido foi aceito e revertido em transação. FK inexistente, e-mail duplicado com diferença de maiúsculas e perfil fora do domínio foram recusados com 1452, 1062 e 1265, respectivamente.
- `php-cgi`, com diretório temporário para sessões e requisições entregues por stdin, retornou os status a seguir. Essa execução validou partes do controlador sem usar um servidor HTTP.
  - `GET /chamados`, `GET /admin` e `GET /chamado?id=1` sem sessão retornaram 303 para `/login`.
  - `GET /login` retornou 200, token de formulário e cookie com HttpOnly e SameSite=Lax.
  - `POST /login` e `POST /cadastro` sem token retornaram 403.
  - `POST /login` com e-mail em formato inválido e token válido retornou 401. Com um e-mail válido, a indisponibilidade do banco resultou em 500 genérico, sem detalhes SQL no HTML.
  - `POST /cadastro` com dados inválidos e token válido retornou 422 com resumo de erros e campos marcados.
  - `GET /logout` retornou 405 e `Allow: POST`.
- PHP CLI confirmou que a entrada longa excedia o limite de descrição, verificou o escape de texto e executou o parser de HTML usado na suíte. A captura pelo Firefox headless terminou com sinal 11, deixando a inspeção visual em navegador pendente.
