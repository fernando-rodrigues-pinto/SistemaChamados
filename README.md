# Sistema Seguro de Chamados

MVP da atividade final de Desenvolvimento Full Stack. Funcionários abrem e acompanham seus chamados. Administradores veem a fila completa, identificam os autores, respondem e conduzem o atendimento de Pendente a Em atendimento e Resolvido.

## Pré-requisitos

- PHP 8.4 ou superior com `pdo_mysql`, `mbstring` e `session`. A suíte também usa `curl` e `dom`.
- MariaDB ou MySQL 8.0.16+ com InnoDB e suporte a CHECK. O esquema foi exercitado em MariaDB 12.3.2.
- Cliente de banco `mariadb` ou `mysql`, Git e uma janela de terminal para a aplicação.

## Configurar o banco

Escolha o passo a passo para [Linux](#linux) ou [Windows](#windows).

### Linux

Use uma instância local e um banco de demonstração. Os comandos a seguir pressupõem MariaDB em execução, com acesso administrativo via `sudo mariadb` e conexão TCP da aplicação em `127.0.0.1:3306`. A conta recebe permissões de manipulação de dados somente no banco indicado. O SQL de definição é executado pelo operador administrativo.

```bash
test -f .env || (umask 077 && cp .env.example .env)
chmod 600 .env

chamados_db_password=$(php -r '
    $file = ".env";
    $content = file_get_contents($file);
    $password = parse_ini_file($file, false, INI_SCANNER_RAW)["DB_PASSWORD"] ?? "";
    if ($password === "") {
        $password = bin2hex(random_bytes(24));
        $content = preg_replace("/^DB_PASSWORD=$/m", "DB_PASSWORD=" . $password, $content, 1, $changed);
        if ($changed !== 1 || file_put_contents($file, $content, LOCK_EX) === false) {
            fwrite(STDERR, "Falha ao gravar a senha local." . PHP_EOL);
            exit(1);
        }
    }
    if (!preg_match("/^[a-f0-9]{48}$/D", $password)) {
        fwrite(STDERR, "Para senha personalizada, configure o usuário diretamente no banco." . PHP_EOL);
        exit(1);
    }
    echo $password;
') && sudo mariadb <<SQL
CREATE DATABASE IF NOT EXISTS sistema_chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'chamados_app'@'127.0.0.1' IDENTIFIED BY '$chamados_db_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON sistema_chamados.* TO 'chamados_app'@'127.0.0.1';
SQL
unset chamados_db_password

sudo mariadb sistema_chamados < database/schema.sql
```

Se a sua instância exigir senha administrativa, use o cliente com a opção de senha interativa. Para uma instância por socket Unix, preencha `DB_SOCKET` e crie a conta de aplicação para o host `localhost`. O seed preserva alterações feitas nos exemplos existentes e repõe exemplos excluídos ao ser executado de novo. Se um e-mail de exemplo já estiver associado a outra conta, a transação é revertida.

### Windows

#### Instalar PHP e MariaDB

1. Baixe o ZIP do PHP 8.4 ou superior, variante **x64 Non Thread Safe (NTS)**, e extraia em `C:\php`. Instale o Microsoft Visual C++ Redistributable x64 exigido pela distribuição. [Instalação do PHP no Windows](https://www.php.net/manual/en/install.windows.manual.php)
2. Copie `C:\php\php.ini-development` para `C:\php\php.ini` se o arquivo ainda não existir. No `php.ini`, configure as linhas abaixo. Se uma linha já existir com `;` no início, remova o `;`.

   ```ini
   extension_dir = "C:\php\ext"
   extension=pdo_mysql
   extension=mbstring
   extension=curl
   ```

3. Instale o MariaDB pelo MSI. Crie uma instância como serviço do Windows, defina a senha de `root` e habilite TCP/IP na porta `3306`. No `Path` do seu usuário, adicione `C:\php` e a pasta `bin` da instalação do MariaDB. [Instalação do MariaDB no Windows](https://mariadb.com/docs/server/server-management/install-and-upgrade-mariadb/installing-mariadb/binary-packages/installing-mariadb-msi-packages-on-windows)
4. Abra um novo PowerShell na raiz do projeto e verifique a instalação. A lista de módulos deve conter os cinco nomes do filtro. Se o instalador tiver disponibilizado `mysql.exe`, use esse nome no lugar de `mariadb.exe` nos comandos.

   ```powershell
   php -v
   php --ini
   php -m | Select-String '^(pdo_mysql|mbstring|session|curl|dom)$'
   mariadb.exe --version
   ```

#### Criar o banco e carregar os exemplos

Na raiz do projeto, crie o `.env` se necessário e abra o arquivo. Para uma conta de banco nova, gere uma senha com o comando abaixo e cole o valor em `DB_PASSWORD`. Mantenha `DB_HOST=127.0.0.1`, `DB_PORT=3306` e `DB_SOCKET=` vazio.

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php -r 'echo bin2hex(random_bytes(24)), PHP_EOL;'
notepad.exe .env
```

Conecte-se como `root` a partir da raiz do projeto. O cliente pede a senha definida no instalador.

```powershell
mariadb.exe --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --password
```

No console do MariaDB, substitua `SENHA_DO_ENV` pela senha de `DB_PASSWORD` e execute os comandos. Se a conta `chamados_app` já existir, use no `.env` a senha dessa conta. `SOURCE` lê o arquivo SQL a partir do diretório em que o cliente foi iniciado. [Comandos do cliente MariaDB](https://mariadb.com/docs/server/clients-and-utilities/mariadb-client/mariadb-command-line-client)

```sql
CREATE DATABASE IF NOT EXISTS sistema_chamados CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'chamados_app'@'127.0.0.1' IDENTIFIED BY 'SENHA_DO_ENV';
GRANT SELECT, INSERT, UPDATE, DELETE ON sistema_chamados.* TO 'chamados_app'@'127.0.0.1';
USE sistema_chamados;
SOURCE database/schema.sql;
SHOW TABLES;
EXIT;
```

Quando `SHOW TABLES` listar `users` e `tickets`, volte ao PowerShell e siga a seção de contas de demonstração.

## Contas de demonstração

No `.env` da raiz do projeto, defina `APP_ENV=local` e preencha uma senha distinta para cada conta. As chaves de `.env.example` têm valores vazios. Em um `.env` já existente, acrescente as chaves. As variáveis do processo, quando definidas, têm prioridade sobre o `.env`.

| Perfil | E-mail fictício | Variável de senha |
| --- | --- | --- |
| Roberto · Administrador | `roberto@example.test` | `SEED_PASSWORD_ROBERTO` |
| Carlos · Funcionário | `carlos@example.test` | `SEED_PASSWORD_CARLOS` |
| Mariana · Funcionária | `mariana@example.test` | `SEED_PASSWORD_MARIANA` |

Use senhas de pelo menos 8 caracteres e até 72 bytes. Para gerar um valor aleatório, execute `php -r 'echo bin2hex(random_bytes(24)), PHP_EOL;'` uma vez por conta. Depois de criar as tabelas e preencher as variáveis, rode `php database/seed.php` na raiz. Use os mesmos valores ao executar `php tests/http.php`.

Se o banco de demonstração ainda contém as contas do seed antigo, inicialize uma base de demonstração nova com as novas senhas. O seed preserva contas existentes e reverte a transação quando as credenciais configuradas divergem das gravadas.

## Executar e testar no Linux e no Windows

Na raiz do projeto, inicie a aplicação com `php -S 127.0.0.1:8080 -t public` e abra `http://127.0.0.1:8080/`. O comando funciona no Bash e no PowerShell. O servidor de desenvolvimento expõe apenas `public/`.

Em outro terminal aberto na raiz do projeto, execute `php tests/http.php` com a mesma configuração de banco. Use um banco de demonstração com os chamados do seed em seus estados iniciais. A suíte usa HTTP real, confere dados em PDO e imprime cada status e a contagem final. Um código de saída diferente de zero indica que a validação ficou incompleta. [Evidências da sessão](TESTES.md)

## Arquivos do projeto

- `public/` reúne o controlador frontal e o CSS local.
- `app/` contém configuração, conexão PDO, autenticação, sessão, permissões, validação, ações e templates.
- `database/` contém o esquema e o seed CLI.
- `tests/http.php` executa a checagem dos 12 cenários obrigatórios e do fluxo funcional.
- [Planejamento](PLANEJAMENTO.md) · [Auditoria](SEGURANCA.md) · [Prompts](PROMPTS.md)

O histórico é um repositório Git comum. Neste checkout, a sessão montou `.git` como somente leitura e os metadados locais ficaram em `.local/git`. Use `git --git-dir=.local/git --work-tree=. status` nesta pasta. Em um clone comum, use `git status`.
