<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Аутентификация на сессиях (без внешних зависимостей).
 * Роли: client — заказчик, master — специалист, admin — администратор.
 */
final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** Попытка входа по телефону и паролю. */
    public static function attempt(string $phone, string $password): bool
    {
        $stmt = Database::run(
            'SELECT * FROM users WHERE phone = ?',
            [self::normalizePhone($phone)]
        );
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            return true;
        }
        return false;
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) return null;
        static $cache = null;
        if ($cache !== null && (int)$cache['id'] === (int)$_SESSION['user_id']) {
            return $cache;
        }
        $stmt = Database::run('SELECT id, name, phone, role, created_at FROM users WHERE id = ?', [$_SESSION['user_id']]);
        $cache = $stmt->fetch() ?: null;
        return $cache;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    /** Пускает только указанные роли, иначе — на страницу входа. */
    public static function require(string ...$roles): array
    {
        $user = self::user();
        if (!$user) {
            flash_set('warn', 'Сначала войдите или зарегистрируйтесь.');
            redirect('/login');
        }
        if ($roles && !in_array($user['role'], $roles, true)) {
            http_response_code(403);
            exit('Доступ запрещён.');
        }
        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** +7 (XXX) XXX-XX-XX → 79XXXXXXXXX */
    public static function normalizePhone(string $phone): string
    {
        $d = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($d, '8')) $d = '7' . substr($d, 1);
        return $d;
    }

    public static function validPhone(string $phone): bool
    {
        return (bool)preg_match('/^7\d{10}$/', self::normalizePhone($phone));
    }
}
