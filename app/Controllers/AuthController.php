<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Repo;
use App\Core\View;

final class AuthController
{
    private static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'cli';
    }

    /** Усиленная политика паролей: длина + разнообразие. */
    public static function passwordProblem(string $pass): ?string
    {
        if (strlen($pass) < 10) return 'Пароль — минимум 10 символов.';
        if (!preg_match('/[A-Za-zА-Яа-я]/', $pass)) return 'Добавьте буквы в пароль.';
        if (!preg_match('/\d/', $pass)) return 'Добавьте цифры в пароль.';
        if (preg_match('/^(?:.)\1+$/', $pass)) return 'Пароль слишком простой.';
        return null;
    }
    public static function registerForm(): void
    {
        View::render('pages/register', [
            'title'  => 'Регистрация',
            'errors' => [],
            'old'    => [],
            'categories' => Repo::categories(),
        ]);
    }

    public static function register(): void
    {
        csrf_check();

        $role = ($_POST['role'] ?? 'client') === 'master' ? 'master' : 'client';
        $name  = trim((string)($_POST['name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');

        $errors = [];
        if (mb_strlen($name) < 2) $errors['name'] = 'Укажите имя.';
        if (!Auth::validPhone($phone)) $errors['phone'] = 'Введите корректный телефон.';
        $passErr = self::passwordProblem($pass);
        if ($passErr !== null) $errors['password'] = $passErr;
        if ($pass !== $pass2) $errors['password2'] = 'Пароли не совпадают.';
        if (Database::run('SELECT id FROM users WHERE phone = ?', [Auth::normalizePhone($phone)])->fetch()) {
            $errors['phone'] = 'Этот телефон уже зарегистрирован. Войдите.';
        }

        if ($role === 'master') {
            $cats = array_map('intval', (array)($_POST['categories'] ?? []));
            if (!$cats) $errors['categories'] = 'Выберите хотя бы одну категорию услуг.';
        }

        if ($errors) {
            http_response_code(422);
            View::render('pages/register', [
                'title' => 'Регистрация', 'errors' => $errors, 'old' => $_POST,
                'categories' => Repo::categories(),
            ]);
            return;
        }

        Database::run(
            'INSERT INTO users (name, phone, password_hash, role) VALUES (?, ?, ?, ?)',
            [$name, Auth::normalizePhone($phone), password_hash($pass, PASSWORD_DEFAULT), $role]
        );
        $uid = (int)Database::pdo()->lastInsertId();

        if ($role === 'master') {
            $cats = array_map('intval', (array)$_POST['categories']);
            foreach ($cats as $cid) {
                Database::run('INSERT INTO specialist_categories (user_id, category_id) VALUES (?, ?)', [$uid, $cid]);
            }
            Database::run(
                'INSERT INTO specialist_profiles (user_id, about, price_from, districts, experience_years)
                 VALUES (?, ?, NULL, \'\', NULL)',
                [$uid, trim((string)($_POST['about'] ?? ''))]
            );
        }

        Auth::attempt($phone, $pass);
        flash_set('ok', $role === 'master'
            ? 'Добро пожаловать! Заполните анкету в кабинете — так клиенты вас быстрее выберут.'
            : 'Готово! Теперь можно оформлять заказы.');
        redirect($role === 'master' ? '/cabinet' : '/account');
    }

    public static function loginForm(): void
    {
        View::render('pages/login', ['title' => 'Вход', 'errors' => [], 'old' => []]);
    }

    public static function login(): void
    {
        csrf_check();
        $phone = (string)($_POST['phone'] ?? '');
        $pass  = (string)($_POST['password'] ?? '');

        // Защита от перебора: 5 неудачных попыток за 15 минут на пару «телефон+IP»
        $key = 'login:' . Auth::normalizePhone($phone) . ':' . self::clientIp();
        if (RateLimiter::tooMany($key)) {
            http_response_code(429);
            View::render('pages/login', [
                'title'  => 'Вход',
                'errors' => ['phone' => 'Слишком много попыток входа. Повторите через '
                    . (int)ceil(RateLimiter::retryAfter($key) / 60) . ' мин. или восстановите пароль.'],
                'old'    => ['phone' => $phone],
            ]);
            return;
        }

        if (Auth::attempt($phone, $pass)) {
            RateLimiter::clear($key);
            $role = Auth::role();
            flash_set('ok', 'С возвращением, ' . e(Auth::user()['name']) . '!');
            redirect($role === 'master' ? '/cabinet' : ($role === 'admin' ? '/admin' : '/account'));
        }

        RateLimiter::hit($key);
        http_response_code(422);
        View::render('pages/login', [
            'title'  => 'Вход',
            'errors' => ['phone' => 'Телефон или пароль не подходят.'],
            'old'    => $_POST,
        ]);
    }

    /** Забыли пароль: запрос кода восстановления (демо — код показывается в dev-режиме). */
    public static function forgotForm(): void
    {
        View::render('pages/forgot', ['title' => 'Восстановление пароля', 'errors' => [], 'sent' => false]);
    }

    public static function forgot(): void
    {
        csrf_check();
        $phone = trim((string)($_POST['phone'] ?? ''));
        $errors = [];
        if (!Auth::validPhone($phone)) {
            $errors['phone'] = 'Введите корректный телефон.';
        }
        $sent = false;
        if (!$errors) {
            $key = 'forgot:' . self::clientIp();
            if (RateLimiter::tooMany($key, 3, 3600)) {
                $errors['phone'] = 'Слишком много запросов. Попробуйте позже.';
            } else {
                RateLimiter::hit($key);
                $user = Database::run('SELECT id FROM users WHERE phone = ?', [Auth::normalizePhone($phone)])->fetch();
                if ($user) {
                    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    Database::run(
                        'INSERT INTO password_resets (user_id, code_hash, expires_at) VALUES (?, ?, datetime(\'now\', \'+30 minutes\'))',
                        [(int)$user['id'], password_hash($code, PASSWORD_DEFAULT)]
                    );
                    // TODO: отправить SMS/e-mail с кодом $code (SMS-шлюз). Пока — лог + показ в dev.
                    error_log("Password reset code for user {$user['id']}: $code");
                    $cfg = @require dirname(__DIR__, 2) . '/config/config.php';
                    $sent = true;
                    $_SESSION['reset_debug'] = !empty($cfg['debug']) ? $code : null;
                } else {
                    $sent = true; // не раскрываем, существует ли телефон
                }
            }
        }
        View::render('pages/forgot', [
            'title' => 'Восстановление пароля', 'errors' => $errors, 'sent' => $sent,
        ]);
    }

    public static function resetForm(): void
    {
        View::render('pages/reset', [
            'title'  => 'Новый пароль',
            'errors' => [],
            'phone'  => trim((string)($_GET['phone'] ?? '')),
            'debug'  => $_SESSION['reset_debug'] ?? null,
        ]);
    }

    public static function reset(): void
    {
        csrf_check();
        $phone = trim((string)($_POST['phone'] ?? ''));
        $code  = trim((string)($_POST['code'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password2'] ?? '');

        $errors = [];
        if (!Auth::validPhone($phone)) $errors['phone'] = 'Введите корректный телефон.';
        $passErr = self::passwordProblem($pass);
        if ($passErr) $errors['password'] = $passErr;
        if ($pass !== $pass2) $errors['password2'] = 'Пароли не совпадают.';

        if (!$errors) {
            $rows = Database::run(
                'SELECT pr.* FROM password_resets pr JOIN users u ON u.id = pr.user_id
                 WHERE u.phone = ? AND pr.used = 0 AND pr.expires_at > datetime(\'now\')
                 ORDER BY pr.id DESC LIMIT 3',
                [Auth::normalizePhone($phone)]
            )->fetchAll();
            $okRow = null;
            foreach ($rows as $row) {
                if (password_verify($code, $row['code_hash'])) { $okRow = $row; break; }
            }
            if (!$okRow) {
                $errors['code'] = 'Код неверный или срок его действия истёк.';
            } else {
                Database::run('UPDATE users SET password_hash = ? WHERE phone = ?',
                    [password_hash($pass, PASSWORD_DEFAULT), Auth::normalizePhone($phone)]);
                Database::run('UPDATE password_resets SET used = 1 WHERE user_id = ?', [$okRow['user_id']]);
                unset($_SESSION['reset_debug']);
                flash_set('ok', 'Пароль обновлён. Войдите с новым паролем.');
                redirect('/login');
            }
        }

        http_response_code(422);
        View::render('pages/reset', [
            'title' => 'Новый пароль', 'errors' => $errors, 'phone' => $phone,
            'debug' => $_SESSION['reset_debug'] ?? null,
        ]);
    }

    public static function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}
