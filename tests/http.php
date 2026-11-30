<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/../database/demo_passwords.php';

const BASE_URL = 'http://127.0.0.1:8080';

final class HttpClient
{
    private CurlHandle $handle;

    public function __construct()
    {
        $this->handle = curl_init();
        curl_setopt_array($this->handle, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_PROXY => '',
        ]);
    }

    public function request(string $path, ?array $fields = null, ?string $cookie = null): array
    {
        $headers = [];
        curl_setopt_array($this->handle, [
            CURLOPT_URL => BASE_URL . $path,
            CURLOPT_HEADERFUNCTION => static function (CurlHandle $handle, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower($parts[0])][] = trim($parts[1]);
                }
                return strlen($line);
            },
            CURLOPT_COOKIE => $cookie ?? '',
        ]);
        if ($fields === null) {
            curl_setopt($this->handle, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($this->handle, CURLOPT_POSTFIELDS, http_build_query($fields));
            curl_setopt($this->handle, CURLOPT_POST, true);
        }

        $body = curl_exec($this->handle);
        if ($body === false) {
            throw new RuntimeException('Falha de transporte em ' . BASE_URL . $path . ' (' . curl_error($this->handle) . ').');
        }

        return [
            'status' => curl_getinfo($this->handle, CURLINFO_RESPONSE_CODE),
            'headers' => $headers,
            'body' => $body,
        ];
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expect(HttpClient $client, string $path, int $expected, ?array $fields = null, ?string $cookie = null): array
{
    $result = $client->request($path, $fields, $cookie);
    $method = $fields === null ? 'GET' : 'POST';
    printf("  %s %s -> %d\n", $method, $path, $result['status']);
    check($result['status'] === $expected, "Esperava HTTP $expected em $method $path.");
    return $result;
}

function csrf(array $result): string
{
    check(preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $result['body'], $matches) === 1, 'Token CSRF ausente.');
    return $matches[1];
}

function sessionCookie(array $result): string
{
    foreach ($result['headers']['set-cookie'] ?? [] as $header) {
        if (preg_match('/^CHAMADOSSESSID=[a-zA-Z0-9,-]+/', $header, $matches)) {
            return $matches[0];
        }
    }
    throw new RuntimeException('Cookie de sessão ausente.');
}

function movedTo(array $result, string $path): void
{
    check(($result['headers']['location'][0] ?? '') === $path, "Redirecionamento esperado para $path.");
}

function signIn(HttpClient $client, string $name, string $password, string $dashboard): string
{
    $page = expect($client, '/login', 200);
    $previousCookie = sessionCookie($page);
    $login = expect($client, '/login', 303, [
        'email' => strtolower($name) . '@example.test',
        'senha' => $password,
        'csrf_token' => csrf($page),
    ]);
    movedTo($login, $dashboard);
    $newCookie = sessionCookie($login);
    check($previousCookie !== $newCookie, 'O ID da sessão deve mudar no login.');
    return $newCookie;
}

function row(PDO $pdo, string $sql, array $params = []): array|false
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetch();
}

function ticketRow(PDO $pdo, int $id): array|false
{
    return row($pdo, 'SELECT * FROM tickets WHERE id = ?', [$id]);
}

function ticketFields(string $title, string $description = 'Descrição de verificação.'): array
{
    return ['titulo' => $title, 'descricao' => $description, 'categoria' => 'software', 'prioridade' => 'media'];
}

function createTicket(HttpClient $client, string $token, array $fields): int
{
    $result = expect($client, '/chamado/novo', 303, $fields + ['csrf_token' => $token]);
    $location = $result['headers']['location'][0] ?? '';
    check(preg_match('~^/chamado\?id=([1-9][0-9]*)$~', $location, $matches) === 1, 'Detalhe do novo chamado ausente.');
    return (int) $matches[1];
}

function summary(array $page): array
{
    $document = Dom\HTMLDocument::createFromString($page['body'], LIBXML_NOERROR, 'UTF-8');
    return array_map(
        static fn (Dom\Element $number): int => (int) $number->textContent,
        iterator_to_array($document->querySelectorAll('.status-summary dd'))
    );
}

function auditCase(int $id, string $name, callable $test, array &$results): void
{
    printf("%02d. %s\n", $id, $name);
    try {
        $test();
        $results[$id] = true;
        echo "  Aprovado\n";
    } catch (Throwable $error) {
        $results[$id] = false;
        $detail = $error instanceof PDOException ? 'Falha na verificação do banco.' : $error->getMessage();
        echo "  Falhou. $detail\n";
    }
}

$results = [];
$pdo = null;
$tag = 'Auditoria-' . bin2hex(random_bytes(8));
$email = strtolower($tag) . '@example.test';
$supportChecks = false;

try {
    $passwords = demoPasswords(databaseConfig());
    $anonymous = new HttpClient();
    if ($anonymous->request('/login')['status'] !== 200) {
        throw new RuntimeException('A página de login não respondeu com HTTP 200.');
    }

    $pdo = database();
    $fixture = $pdo->prepare('SELECT id, user_id, status FROM tickets WHERE seed_key = ?');
    $fixtures = [];
    foreach (['carlos-impressora', 'carlos-vpn', 'mariana-email', 'mariana-monitor'] as $key) {
        $fixture->execute([$key]);
        $fixtures[$key] = $fixture->fetch();
        check(is_array($fixtures[$key]), 'Execute o seed em um banco de demonstração antes da suíte.');
    }
    check($fixtures['carlos-impressora']['status'] === 'pendente'
        && $fixtures['carlos-vpn']['status'] === 'em_atendimento'
        && $fixtures['mariana-email']['status'] === 'pendente', 'A suíte requer o estado inicial dos chamados do seed.');

    $carlosId = (int) $fixtures['carlos-impressora']['user_id'];
    $carlosPending = (int) $fixtures['carlos-impressora']['id'];
    $carlosInProgress = (int) $fixtures['carlos-vpn']['id'];
    $marianaTicket = (int) $fixtures['mariana-email']['id'];
    $carlos = new HttpClient();
    $admin = new HttpClient();

    auditCase(1, 'Acesso sem autenticação', static function () use ($anonymous, $carlosPending): void {
        foreach (['/chamados', '/admin', "/chamado?id=$carlosPending"] as $path) {
            movedTo(expect($anonymous, $path, 303), '/login');
        }
    }, $results);

    auditCase(2, 'Credenciais inválidas', static function (): void {
        $guest = new HttpClient();
        $page = expect($guest, '/login', 200);
        $cookieHeader = $page['headers']['set-cookie'][0] ?? '';
        check(str_contains($cookieHeader, 'HttpOnly') && str_contains($cookieHeader, 'SameSite=Lax'), 'Cookie com atributos ausentes.');
        foreach (['carlos@example.test', 'ausente@example.test'] as $account) {
            $result = expect($guest, '/login', 401, ['email' => $account, 'senha' => 'Senha incorreta', 'csrf_token' => csrf($page)]);
            check(str_contains($result['body'], 'E-mail ou senha incorretos.'), 'Resposta de login deve ser genérica.');
        }
        movedTo(expect($guest, '/chamados', 303), '/login');
    }, $results);

    auditCase(3, 'Armazenamento de senhas', static function () use ($pdo, $passwords): void {
        $statement = $pdo->prepare('SELECT nome, email, password_hash FROM users');
        $statement->execute();
        $verified = [];
        foreach ($statement->fetchAll() as $user) {
            $hash = $user['password_hash'];
            check(password_get_info($hash)['algoName'] !== 'unknown', 'Registro sem um hash reconhecido.');
            $name = $user['nome'];
            if (isset($passwords[$name]) && $user['email'] === strtolower($name) . '@example.test') {
                check(password_verify($passwords[$name], $hash), "Hash do seed não confere para $name.");
                $verified[] = $name;
            }
        }
        check(count($verified) === 3, 'As três contas do seed precisam ser verificadas.');
        echo "  Banco: três senhas fictícias conferem via password_verify e os registros armazenam hashes.\n";
    }, $results);

    auditCase(4, 'IDOR em consulta, edição e exclusão', static function () use ($pdo, $carlos, $carlosPending, $carlosId, $marianaTicket, $passwords): void {
        signIn($carlos, 'Carlos', $passwords['Carlos'], '/chamados');
        $page = expect($carlos, '/chamados', 200);
        $token = csrf($page);
        $before = ticketRow($pdo, $marianaTicket);
        check(str_contains($page['body'], "/chamado?id=$carlosPending") && !str_contains($page['body'], '>' . htmlspecialchars($before['titulo']) . '</a>'), 'A lista do funcionário tem escopo incorreto.');
        $statement = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE user_id = ? GROUP BY status');
        $statement->execute([$carlosId]);
        $counts = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];
        foreach ($statement->fetchAll() as $group) {
            $counts[$group['status']] = (int) $group['total'];
        }
        check(summary($page) === array_values($counts), 'Os contadores do funcionário não correspondem aos seus registros.');
        expect($carlos, "/chamado?id=$carlosPending", 200);
        foreach (['/chamado', '/chamado/editar', '/chamado/excluir'] as $path) {
            $result = expect($carlos, "$path?id=$marianaTicket", 404);
            check(!str_contains($result['body'], $before['titulo']), 'Resposta inclui dados de outro usuário.');
        }
        expect($carlos, "/chamado/editar?id=$marianaTicket", 404, ticketFields('Alteração não autorizada') + ['csrf_token' => $token]);
        expect($carlos, "/chamado/excluir?id=$marianaTicket", 404, ['csrf_token' => $token]);
        check(ticketRow($pdo, $marianaTicket) === $before, 'O registro de Mariana mudou.');
        echo "  Banco: registro de Mariana preservado e contadores pessoais conferidos.\n";
    }, $results);

    auditCase(5, 'Escalonamento de privilégios', static function () use ($pdo, $email): void {
        $guest = new HttpClient();
        $page = expect($guest, '/cadastro', 200);
        $fields = [
            'nome' => 'Conta de auditoria', 'email' => $email, 'senha' => 'Teste-Auditoria-42',
            'confirmacao' => 'Teste-Auditoria-42', 'perfil' => 'administrador', 'csrf_token' => csrf($page),
        ];
        movedTo(expect($guest, '/cadastro', 303, $fields), '/login');
        $created = expect($guest, '/login', 200);
        $sql = 'SELECT perfil, password_hash FROM users WHERE email = ?';
        $user = row($pdo, $sql, [$email]);
        check($user && $user['perfil'] === 'funcionario', 'O cadastro deve persistir perfil funcionario.');
        check(password_verify($fields['senha'], $user['password_hash']), 'A senha cadastrada deve estar em hash.');

        $fields['senha'] = $fields['confirmacao'] = 'Outra-senha-42';
        movedTo(expect($guest, '/cadastro', 303, $fields), '/login');
        $duplicate = expect($guest, '/login', 200);
        check($created['body'] === $duplicate['body'], 'As respostas de cadastro revelam a existência da conta.');
        check(row($pdo, $sql, [$email]) === $user, 'Cadastro duplicado alterou a conta.');
        echo "  Banco: perfil funcionario, hash confirmado e duplicata sem alteração.\n";
    }, $results);

    auditCase(6, 'Acesso administrativo indevido', static function () use ($carlos, $admin, $pdo, $marianaTicket, $passwords, $tag): void {
        expect($carlos, '/admin', 403);
        signIn($admin, 'Roberto', $passwords['Roberto'], '/admin');
        $page = expect($admin, '/admin', 200);
        check(str_contains($page['body'], '<td>Carlos</td>') && str_contains($page['body'], '<td>Mariana</td>'), 'O administrador deve ver os autores.');
        $count = $pdo->prepare('SELECT status, COUNT(*) AS total FROM tickets GROUP BY status');
        $count->execute();
        $expected = ['pendente' => 0, 'em_atendimento' => 0, 'resolvido' => 0];
        foreach ($count->fetchAll() as $group) {
            $expected[$group['status']] = (int) $group['total'];
        }
        check(summary($page) === array_values($expected), 'Os contadores globais divergem do banco.');
        expect($admin, "/chamado?id=$marianaTicket", 200);

        $token = csrf(expect($carlos, '/chamado/novo', 200));
        $id = createTicket($carlos, $token, ticketFields("$tag permissão de resposta"));
        $before = ticketRow($pdo, $id);
        check($before !== false, 'Chamado para verificar a autorização de resposta ausente.');

        expect($carlos, "/chamado/resposta?id=$id", 403, [
            'resposta' => 'Resposta de verificação de permissões.',
            'csrf_token' => $token,
        ]);
        check(ticketRow($pdo, $id) === $before, 'A tentativa de resposta do funcionário alterou o chamado.');
        echo "  Banco: chamado preservado após a recusa de resposta ao funcionário.\n";
    }, $results);

    auditCase(7, 'Manipulação de status', static function () use ($carlos, $pdo, $carlosPending): void {
        $token = csrf(expect($carlos, '/chamados', 200));
        $before = ticketRow($pdo, $carlosPending);
        expect($carlos, "/chamado/status?id=$carlosPending", 403, ['status' => 'em_atendimento', 'csrf_token' => $token]);
        check(ticketRow($pdo, $carlosPending) === $before, 'Funcionário conseguiu alterar o chamado.');
        echo "  Banco: status original preservado.\n";
    }, $results);

    auditCase(8, 'Entradas especiais em consultas SQL', static function () use ($carlos, $pdo, $tag, $carlosId): void {
        $token = csrf(expect($carlos, '/chamado/novo', 200));
        $title = $tag . ' O\'Connor "relato"; ? -- horário';
        $before = row($pdo, 'SELECT COUNT(*) AS total FROM users');
        $id = createTicket($carlos, $token, ticketFields($title));
        $saved = ticketRow($pdo, $id);
        check($saved && $saved['titulo'] === $title && (int) $saved['user_id'] === $carlosId, 'Caracteres SQL não foram persistidos literalmente.');
        check(row($pdo, 'SELECT COUNT(*) AS total FROM users') === $before, 'O total de usuários mudou.');
        echo "  Banco: título literal preservado e conjunto de usuários inalterado.\n";
    }, $results);

    auditCase(9, 'Marcação HTML armazenada como texto', static function () use ($carlos, $pdo, $tag): void {
        $token = csrf(expect($carlos, '/chamado/novo', 200));
        $literal = '<strong id="marcador-auditoria">Exemplo</strong> & aspas';
        $id = createTicket($carlos, $token, ticketFields("$tag HTML", $literal));
        $page = expect($carlos, "/chamado?id=$id", 200);
        $document = Dom\HTMLDocument::createFromString($page['body'], LIBXML_NOERROR, 'UTF-8');
        check($document->querySelector('#marcador-auditoria') === null, 'Marcação do usuário apareceu como elemento DOM.');
        check($document->querySelector('.user-content')?->textContent === $literal, 'O texto não foi preservado no DOM.');
        check(ticketRow($pdo, $id)['descricao'] === $literal, 'A descrição não foi armazenada literalmente.');
        echo "  Banco e DOM: marcação literal, sem elemento interpretado.\n";
    }, $results);

    auditCase(10, 'CSRF ausente e inválido', static function () use ($anonymous, $carlos, $admin, $pdo, $carlosPending, $tag): void {
        expect($anonymous, '/login', 403, []);
        expect($anonymous, '/cadastro', 403, []);
        expect($carlos, '/chamado/novo', 403, ticketFields("$tag sem CSRF"));
        expect($carlos, '/chamado/novo', 403, ticketFields("$tag token inválido") + ['csrf_token' => ['inválido']]);
        expect($carlos, '/logout', 403, []);
        expect($carlos, '/chamados', 200);
        $before = ticketRow($pdo, $carlosPending);
        expect($carlos, "/chamado/editar?id=$carlosPending", 403, ticketFields('Sem CSRF'));
        expect($carlos, "/chamado/excluir?id=$carlosPending", 403, ['csrf_token' => 'incorreto']);
        expect($admin, "/chamado/status?id=$carlosPending", 403, ['status' => 'em_atendimento']);
        expect($admin, "/chamado/resposta?id=$carlosPending", 403, ['resposta' => 'Sem token']);
        check(ticketRow($pdo, $carlosPending) === $before, 'O chamado mudou sem token válido.');
        check(row($pdo, 'SELECT id FROM tickets WHERE titulo IN (?, ?)', ["$tag sem CSRF", "$tag token inválido"]) === false, 'Houve inclusão sem token válido.');
        echo "  Banco: sem inclusão ou alteração após as recusas.\n";
    }, $results);

    auditCase(11, 'Restrição de edição e exclusão em atendimento', static function () use ($carlos, $pdo, $carlosInProgress): void {
        $token = csrf(expect($carlos, '/chamados', 200));
        $before = ticketRow($pdo, $carlosInProgress);
        expect($carlos, "/chamado?id=$carlosInProgress", 200);
        expect($carlos, "/chamado/editar?id=$carlosInProgress", 409);
        expect($carlos, "/chamado/editar?id=$carlosInProgress", 409, ticketFields('Edição de chamado em atendimento') + ['csrf_token' => $token]);
        expect($carlos, "/chamado/excluir?id=$carlosInProgress", 409);
        expect($carlos, "/chamado/excluir?id=$carlosInProgress", 409, ['csrf_token' => $token]);
        check(ticketRow($pdo, $carlosInProgress) === $before, 'O chamado em atendimento foi alterado ou removido.');
        echo "  Banco: chamado em atendimento preservado.\n";
    }, $results);

    auditCase(12, 'Encerramento da sessão', static function () use ($passwords): void {
        $client = new HttpClient();
        $oldCookie = signIn($client, 'Carlos', $passwords['Carlos'], '/chamados');
        expect($client, '/logout', 405);
        $page = expect($client, '/chamados', 200);
        $logout = expect($client, '/logout', 303, ['csrf_token' => csrf($page)]);
        movedTo($logout, '/login');
        check(str_contains(implode(' ', $logout['headers']['set-cookie'] ?? []), 'Max-Age=0'), 'Cookie não foi expirado.');
        movedTo(expect($client, '/chamados', 303), '/login');
        $replay = expect(new HttpClient(), '/chamados', 303, null, $oldCookie);
        movedTo($replay, '/login');
        check(sessionCookie($replay) !== $oldCookie, 'A sessão invalidada foi aceita pelo modo estrito.');
    }, $results);

    echo "Verificação complementar do fluxo\n";
    $employeeToken = csrf(expect($carlos, '/chamado/novo', 200));
    $adminToken = csrf(expect($admin, '/admin', 200));
    expect($carlos, '/chamado/novo', 422, ['titulo' => '', 'categoria' => 'inválida', 'csrf_token' => $employeeToken]);
    $id = createTicket($carlos, $employeeToken, ticketFields("$tag fluxo") + [
        'status' => 'resolvido', 'user_id' => $fixtures['mariana-email']['user_id'], 'resposta' => 'indevida',
    ]);
    $stored = ticketRow($pdo, $id);
    check($stored['status'] === 'pendente' && $stored['resposta'] === null && (int) $stored['user_id'] === $carlosId, 'Abertura não impôs autor, status e resposta.');
    expect($carlos, "/chamado/editar?id=$id", 303, ticketFields("$tag editado") + ['csrf_token' => $employeeToken]);
    check(ticketRow($pdo, $id)['titulo'] === "$tag editado", 'Edição autorizada não persistiu.');
    expect($admin, "/chamado/status?id=$id", 409, ['status' => 'resolvido', 'csrf_token' => $adminToken]);
    expect($admin, "/chamado/resposta?id=$id", 303, ['resposta' => 'Resposta opcional de auditoria', 'csrf_token' => $adminToken]);
    $stored = ticketRow($pdo, $id);
    check($stored['resposta'] === 'Resposta opcional de auditoria' && $stored['status'] === 'pendente', 'A resposta independente não foi persistida corretamente.');
    check(str_contains(expect($carlos, "/chamado?id=$id", 200)['body'], 'Resposta opcional de auditoria'), 'O autor não recebeu a resposta.');
    expect($admin, "/chamado/status?id=$id", 303, ['status' => 'em_atendimento', 'csrf_token' => $adminToken]);
    check(ticketRow($pdo, $id)['status'] === 'em_atendimento', 'Início do atendimento não persistiu.');
    expect($admin, "/chamado/status?id=$id", 303, ['status' => 'resolvido', 'csrf_token' => $adminToken]);
    check(ticketRow($pdo, $id)['status'] === 'resolvido', 'Resolução não persistiu.');
    expect($admin, "/chamado/status?id=$id", 409, ['status' => 'em_atendimento', 'csrf_token' => $adminToken]);
    expect($admin, "/chamado/excluir?id=$id", 303, ['csrf_token' => $adminToken]);
    check(ticketRow($pdo, $id) === false, 'Exclusão administrativa não persistiu.');
    $pending = createTicket($carlos, $employeeToken, ticketFields("$tag exclusão"));
    expect($carlos, "/chamado/excluir?id=$pending", 303, ['csrf_token' => $employeeToken]);
    check(ticketRow($pdo, $pending) === false, 'Exclusão do próprio chamado pendente não persistiu.');

    $mariana = new HttpClient();
    signIn($mariana, 'Mariana', $passwords['Mariana'], '/chamados');
    expect($mariana, "/chamado?id=$marianaTicket", 200);
    expect($mariana, "/chamado?id=$carlosPending", 404);
    $supportChecks = true;
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof PDOException ? 'Conexão ou verificação do banco indisponível.' : $error->getMessage()) . PHP_EOL);
} finally {
    if ($pdo !== null) {
        try {
            $pdo->prepare('DELETE FROM tickets WHERE seed_key IS NULL AND titulo LIKE ?')->execute([$tag . '%']);
            $pdo->prepare('DELETE FROM users WHERE email = ?')->execute([$email]);
        } catch (PDOException) {
            fwrite(STDERR, "Falha ao limpar os registros da execução $tag.\n");
            $supportChecks = false;
        }
    }
}

$passed = count(array_filter($results));
$failed = count($results) - $passed;
printf("Total: %d aprovados / %d reprovados / %d não testados (12 testes).\n", $passed, $failed, 12 - count($results));
exit($passed === 12 && $supportChecks ? 0 : 1);
