<?php

declare(strict_types=1);

function startSession(): void
{
    $secure = in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true);
    session_name('CHAMADOSSESSID');
    session_cache_limiter('');
    if (!session_start([
        'use_strict_mode' => 1,
        'use_cookies' => 1,
        'use_only_cookies' => 1,
        'use_trans_sid' => 0,
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $secure,
    ])) {
        throw new RuntimeException('Falha ao iniciar a sessão.');
    }
}

function authenticateSession(int $userId): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Falha ao renovar a sessão.');
    }

    $_SESSION = ['user_id' => $userId];
}

function endSession(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    if (!session_destroy()) {
        throw new RuntimeException('Falha ao encerrar a sessão.');
    }
}
