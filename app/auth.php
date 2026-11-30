<?php

declare(strict_types=1);

function homeAction(?array $user): never
{
    redirect($user === null ? '/login' : dashboardPath($user));
}

function loginAction(?array $user): void
{
    if ($user !== null) {
        redirect(dashboardPath($user));
    }

    $email = '';
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = emailInput($_POST);
        $password = passwordInput($_POST, 'senha');
        $account = false;

        if (validEmail($email) && $password !== '') {
            $statement = database()->prepare('SELECT id, perfil, password_hash FROM users WHERE email = ?');
            $statement->execute([$email]);
            $account = $statement->fetch();
        }

        $dummyHash = '$2y$12$ZhkPzJdbFPdPDHrvvLhuyecpf3o2WDUksDYXAXdJ2imxQl9UdULQu';
        $verified = password_verify($password, $account['password_hash'] ?? $dummyHash);
        if ($account && $verified) {
            authenticateSession((int) $account['id']);
            redirect(dashboardPath($account));
        }

        http_response_code(401);
        $error = 'E-mail ou senha incorretos.';
    }

    render('login', 'Entrar', null, compact('email', 'error'));
}

function registerAction(?array $user): void
{
    if ($user !== null) {
        redirect(dashboardPath($user));
    }

    $values = ['nome' => '', 'email' => ''];
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $values = ['nome' => textInput($_POST, 'nome'), 'email' => emailInput($_POST)];
        $password = passwordInput($_POST, 'senha');
        $confirmation = passwordInput($_POST, 'confirmacao');

        if (!validText($values['nome'], 120)) {
            $errors['nome'] = 'Informe um nome com até 120 caracteres.';
        }
        if (!validEmail($values['email'])) {
            $errors['email'] = 'Informe um e-mail válido de até 254 caracteres.';
        }
        if (mb_strlen($password, 'UTF-8') < 8) {
            $errors['senha'] = 'Use pelo menos 8 caracteres e no máximo 72 bytes.';
        }
        if ($confirmation === '' || $password !== $confirmation) {
            $errors['confirmacao'] = 'Digite a mesma senha nos dois campos.';
        }

        if ($errors === []) {
            $pdo = database();
            $statement = $pdo->prepare(
                "INSERT INTO users (nome, email, password_hash, perfil) VALUES (?, ?, ?, 'funcionario')"
            );

            try {
                $statement->execute([$values['nome'], $values['email'], password_hash($password, PASSWORD_DEFAULT)]);
                notify('Conta criada. Entre com seu e-mail e sua senha.');
                redirect('/login');
            } catch (PDOException $error) {
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }

                $errors['email'] = 'Já existe uma conta com este e-mail. Você pode entrar com ela.';
            }
        }

        http_response_code(422);
    }

    render('register', 'Criar conta', null, compact('values', 'errors'));
}

function logoutAction(?array $user): never
{
    endSession();
    redirect('/login');
}
