<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/validation.php';

function demoPasswords(array $config): array
{
    $passwords = [];
    foreach (['Roberto', 'Carlos', 'Mariana'] as $name) {
        $key = 'SEED_PASSWORD_' . strtoupper($name);
        $environmentValue = getenv($key);
        $password = passwordInput($environmentValue === false ? $config : [$key => $environmentValue], $key);
        if (mb_strlen($password, 'UTF-8') < 8) {
            throw new DomainException("Configure $key com uma senha válida de pelo menos 8 caracteres e no máximo 72 bytes.");
        }
        $passwords[$name] = $password;
    }

    return $passwords;
}
