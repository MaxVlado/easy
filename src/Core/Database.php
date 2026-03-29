<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class Database
{
    protected static ?PDO $pdo = null;

    /** @param array{dsn: string, username: string, password: string} $config */
    public static function connect(array $config): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                $config['dsn'],
                $config['username'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ],
            );
        }

        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new \RuntimeException('Database not connected. Call Database::connect() first.');
        }

        return self::$pdo;
    }
}
