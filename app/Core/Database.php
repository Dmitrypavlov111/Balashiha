<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Единое подключение к базе (PDO).
 * Поддерживает MySQL (продакшен на reg.ru) и SQLite (локальная разработка) —
 * выбор делается строкой DSN в config/config.php.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        $cfg = require dirname(__DIR__, 2) . '/config/config.php';
        $db  = $cfg['db'];
        self::$pdo = new PDO($db['dsn'], $db['user'] ?? '', $db['pass'] ?? '', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return self::$pdo;
    }

    /** Подставляет префикк плейсхолдеров под драйвер (? для mysql, ?1..?N для sqlite тоже подходит). */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
