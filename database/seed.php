<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/database.php';
require_once __DIR__ . '/demo_passwords.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$users = [
    ['Roberto', 'roberto@example.test', 'administrador'],
    ['Carlos', 'carlos@example.test', 'funcionario'],
    ['Mariana', 'mariana@example.test', 'funcionario'],
];

$tickets = [
    ['carlos-impressora', 'Carlos', 'Impressora do financeiro sem conexão', 'O computador não encontra a impressora na rede.', 'hardware', 'alta', 'pendente', null],
    ['carlos-vpn', 'Carlos', 'VPN não conecta pela manhã', 'O acesso remoto falha antes da autenticação.', 'rede', 'media', 'em_atendimento', 'A equipe está verificando o serviço de VPN.'],
    ['mariana-email', 'Mariana', 'Erro ao abrir o e-mail corporativo', 'A caixa de entrada mostra uma mensagem de erro.', 'software', 'media', 'pendente', null],
    ['mariana-monitor', 'Mariana', 'Segundo monitor sem imagem', 'A tela deixa de receber sinal ao ligar o computador.', 'hardware', 'baixa', 'resolvido', 'O cabo foi substituído e a imagem voltou.'],
];

try {
    $config = databaseConfig();
    $environment = getenv('APP_ENV');
    if (($environment === false ? ($config['APP_ENV'] ?? null) : $environment) !== 'local') {
        throw new DomainException('O seed de demonstração exige APP_ENV=local.');
    }
    $passwords = demoPasswords($config);

    $pdo = database();
    $pdo->beginTransaction();

    $insertUser = $pdo->prepare(
        'INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE id = id'
    );
    $findUser = $pdo->prepare('SELECT id, nome, perfil, password_hash FROM users WHERE email = ?');
    $ids = [];

    foreach ($users as [$name, $email, $role]) {
        $password = $passwords[$name];
        $insertUser->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        $findUser->execute([$email]);
        $user = $findUser->fetch();
        if (!$user || $user['nome'] !== $name || $user['perfil'] !== $role
            || !password_verify($password, $user['password_hash'])) {
            throw new DomainException('Um e-mail de demonstração já pertence a outra conta.');
        }
        $ids[$name] = $user['id'];
    }

    $insertTicket = $pdo->prepare(
        'INSERT INTO tickets (seed_key, user_id, titulo, descricao, categoria, prioridade, status, resposta)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id'
    );
    foreach ($tickets as [$key, $name, $title, $description, $category, $priority, $status, $response]) {
        $insertTicket->execute([$key, $ids[$name], $title, $description, $category, $priority, $status, $response]);
    }

    $pdo->commit();
    fwrite(STDOUT, "Seed confirmado: 3 contas fictícias e 4 chamados de exemplo.\n");
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $error instanceof DomainException ? $error->getMessage() . PHP_EOL : "Falha ao inicializar os dados de demonstração.\n");
    exit(1);
}
