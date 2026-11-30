<?php

declare(strict_types=1);

function currentUser(): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        return null;
    }

    $statement = database()->prepare('SELECT id, nome, perfil FROM users WHERE id = ?');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    if (!$user || !in_array($user['perfil'], ['funcionario', 'administrador'], true)) {
        endSession();
        return null;
    }

    return $user;
}

function requireRole(?array $user, string $role): void
{
    if ($user === null) {
        redirect('/login');
    }

    if ($role !== 'autenticado' && $user['perfil'] !== $role) {
        throw new HttpError('Seu perfil não tem permissão para acessar esta página.', 403);
    }
}

function dashboardPath(array $user): string
{
    return $user['perfil'] === 'administrador' ? '/admin' : '/chamados';
}
