<?php

declare(strict_types=1);

final class HttpError extends RuntimeException
{
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $view, string $title, ?array $user = null, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $notice = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);

    require __DIR__ . '/views/layout.php';
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function notify(string $message): void
{
    $_SESSION['notice'] = $message;
}

function secureHeaders(): void
{
    header_remove('X-Powered-By');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
}
