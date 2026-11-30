<?php

declare(strict_types=1);

function databaseConfig(): array
{
    $file = dirname(__DIR__) . '/.env';
    $config = is_readable($file) ? @parse_ini_file($file, false, INI_SCANNER_RAW) : false;
    if ($config === false) {
        throw new RuntimeException('Configuração de banco indisponível.');
    }

    foreach (['DB_NAME', 'DB_USER', 'DB_PASSWORD'] as $key) {
        if (!isset($config[$key]) || !is_string($config[$key]) || $config[$key] === '') {
            throw new RuntimeException('Configuração de banco incompleta.');
        }
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $config['DB_NAME'])) {
        throw new RuntimeException('Nome de banco inválido.');
    }

    return $config;
}
