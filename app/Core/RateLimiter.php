<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Защита от перебора паролей (brute force).
 * Счётчик попыток — файлы в data/ratelimit/ (не требуются таблицы).
 */
final class RateLimiter
{
    private const DIR = __DIR__ . '/../../data/ratelimit';

    /**
     * @param string $key    идентификатор (логин+IP)
     * @param int    $max    допустимых попыток
     * @param int    $window окно в секундах
     */
    public static function tooMany(string $key, int $max = 5, int $window = 900): bool
    {
        $file = self::file($key);
        $hits = self::read($file, $window);
        return count($hits) >= $max;
    }

    public static function hit(string $key): void
    {
        $file = self::file($key);
        $hits = self::read($file, 900);
        $hits[] = time();
        @file_put_contents($file, implode(',', $hits), LOCK_EX);
    }

    public static function clear(string $key): void
    {
        @unlink(self::file($key));
    }

    /** Сколько секунд ждать до следующей попытки. */
    public static function retryAfter(string $key, int $window = 900): int
    {
        $hits = self::read(self::file($key), $window);
        if (!$hits) return 0;
        return max(1, ($hits[0] + $window) - time());
    }

    private static function file(string $key): string
    {
        if (!is_dir(self::DIR)) @mkdir(self::DIR, 0775, true);
        return self::DIR . '/' . sha1($key) . '.txt';
    }

    private static function read(string $file, int $window): array
    {
        if (!is_file($file)) return [];
        $raw = (string)@file_get_contents($file);
        $hits = array_filter(array_map('intval', explode(',', $raw)));
        $from = time() - $window;
        return array_values(array_filter($hits, fn($t) => $t >= $from));
    }
}
