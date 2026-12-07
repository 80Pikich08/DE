<?php
declare(strict_types=1);

final class Database
{
    private ?PDO $pdo = null;

    public function connection(): PDO
    {
        if ($this->pdo === null) {
            $host = getenv('ANKETA_DB_HOST') ?: 'localhost';
            $port = getenv('ANKETA_DB_PORT') ?: '3306';
            $name = getenv('ANKETA_DB_NAME') ?: 'anketa_student';
            $user = getenv('ANKETA_DB_USER') ?: 'root';
            $password = getenv('ANKETA_DB_PASSWORD');
            $this->pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                $user,
                $password === false ? '' : $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $this->pdo->exec('SET time_zone = ' . $this->pdo->quote(date('P')));
        }

        return $this->pdo;
    }

    public function transaction(callable $work): mixed
    {
        $pdo = $this->connection();
        $pdo->beginTransaction();
        try {
            $result = $work($pdo);
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
