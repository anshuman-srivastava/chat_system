<?php
declare(strict_types=1);

function openDatabase(): PDO
{
    $host = getenv('DB_HOST');
    $database = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    $port = getenv('DB_PORT') ?: '3306';
    if ($host === false || $host === '' || $database === false || $database === '' ||
        $user === false || $user === '' || $password === false ||
        !preg_match('/^[0-9]{1,5}$/D', $port) || (int)$port < 1 || (int)$port > 65535 ||
        str_contains($host, ';') || str_contains($database, ';')) {
        throw new RuntimeException('Database configuration is missing or invalid.');
    }

    return new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
}
