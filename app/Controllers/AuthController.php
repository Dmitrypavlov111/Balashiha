<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Repo;
use App\Core\View;

final class AuthController
{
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
        if (strlen($pass) < 6) $errors['password'] = 'Пароль — минимум 6 символов.';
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

        if (Auth::attempt($phone, $pass)) {
            $role = Auth::role();
            flash_set('ok', 'С возвращением, ' . e(Auth::user()['name']) . '!');
            redirect($role === 'master' ? '/cabinet' : ($role === 'admin' ? '/admin' : '/account'));
        }

        http_response_code(422);
        View::render('pages/login', [
            'title'  => 'Вход',
            'errors' => ['phone' => 'Телефон или пароль не подходят.'],
            'old'    => $_POST,
        ]);
    }

    public static function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}
