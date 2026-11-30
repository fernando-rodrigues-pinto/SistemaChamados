<?php

declare(strict_types=1);

function csrfToken(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function requireCsrf(mixed $submitted): void
{
    $expected = $_SESSION['csrf_token'] ?? null;
    if (!is_string($expected) || !is_string($submitted) || !hash_equals($expected, $submitted)) {
        throw new HttpError('O formulário expirou ou é inválido. Volte à página, atualize e tente novamente.', 403);
    }
}

function csrfField(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}
