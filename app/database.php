<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function database(): PDO
{
    $config = databaseConfig();
    $socket = $config['DB_SOCKET'] ?? '';

    if ($socket !== '') {
        if (!is_string($socket) || str_contains($socket, ';')) {
            throw new RuntimeException('Socket de banco inválido.');
        }
        $connection = 'unix_socket=' . $socket;
    } else {
        $host = $config['DB_HOST'] ?? '127.0.0.1';
        $port = filter_var($config['DB_PORT'] ?? '3306', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if (!is_string($host) || !preg_match('/^[a-zA-Z0-9.:-]+$/D', $host) || $port === false) {
            throw new RuntimeException('Endereço de banco inválido.');
        }
        $connection = "host=$host;port=$port";
    }

    $pdo = new PDO("mysql:$connection;dbname={$config['DB_NAME']};charset=utf8mb4", $config['DB_USER'], $config['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->prepare("SET time_zone = '+00:00'")->execute();

    return $pdo;
}
