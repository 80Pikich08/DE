<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('KOROCHKI_DB_HOST') ?: 'localhost';
    $port = getenv('KOROCHKI_DB_PORT') ?: '3306';
    $dbname = getenv('KOROCHKI_DB_NAME') ?: 'korochki';
    $username = getenv('KOROCHKI_DB_USER') ?: 'root';
    $password = getenv('KOROCHKI_DB_PASSWORD');
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password === false ? '' : $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

