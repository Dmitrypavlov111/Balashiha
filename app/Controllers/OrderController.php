<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Notifier;
use App\Core\Repo;
use App\Core\View;

final class OrderController
{
    /** Шаг 1 формы: выбор категории (если не задана) + вопросы. */
    public static function form(): void
    {
        $categories = Repo::categories();
        $category = null;
        $questions = [];

        if (!empty($_GET['category'])) {
            $category = Repo::categoryBySlug((string)$_GET['category']);
            if ($category) {
                $questions = json_decode((string)$category['questions'], true) ?: [];
            }
        }

        View::render('pages/wizard', [
            'title'      => 'Оформить заказ — Услуги Балашихи',
            'categories' => $categories,
            'category'   => $category,
            'questions'  => $questions,
            'errors'     => [],
            'old'        => $_GET,
        ]);
    }

    /** Приём заказа. */
    public static function create(): void
    {
        csrf_check();

        $category = Repo::categoryBySlug((string)($_POST['category_slug'] ?? ''));
        if (!$category) {
            flash_set('error', 'Выберите категорию услуги.');
            redirect('/order');
        }

        $errors = [];
        $name     = trim((string)($_POST['name'] ?? ''));
        $phone    = trim((string)($_POST['phone'] ?? ''));
        $district = trim((string)($_POST['district'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $budget   = (int)($_POST['budget'] ?? 0) ?: null;
        $dateRaw = trim((string)($_POST['desired_date'] ?? ''));
        $desiredDate = $dateRaw !== '' ? $dateRaw : null;

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Укажите имя.';
        }
        if (!Auth::validPhone($phone)) {
            $errors['phone'] = 'Введите телефон в формате +7 (XXX) XXX-XX-XX.';
        }
        if ($district === '') {
            $errors['district'] = 'Выберите район.';
        }
        if (mb_strlen($description) < 10) {
            $errors['description'] = 'Опишите задачу хотя бы в нескольких словах (минимум 10 символов).';
        }

        // Ответы на вопросы категории
        $questions = json_decode((string)$category['questions'], true) ?: [];
        $answers = [];
        foreach ($questions as $q) {
            $val = $_POST['q_' . $q['key']] ?? '';
            if (is_array($val)) $val = implode(', ', $val);
            $answers[$q['label']] = trim((string)$val);
            if (($q['type'] ?? '') === 'select' && trim((string)$val) === '') {
                $errors['q_' . $q['key']] = 'Ответьте на вопрос: ' . $q['label'];
            }
        }

        if ($errors) {
            http_response_code(422);
            View::render('pages/wizard', [
                'title'      => 'Оформить заказ — Услуги Балашихи',
                'categories' => Repo::categories(),
                'category'   => $category,
                'questions'  => $questions,
                'errors'     => $errors,
                'old'        => $_POST,
            ]);
            return;
        }

        // Заказчик: входим в существующий аккаунт с этим телефоном или создаём лёгкий
        $phoneNorm = Auth::normalizePhone($phone);
        $stmt = Database::run('SELECT id FROM users WHERE phone = ?', [$phoneNorm]);
        $client = $stmt->fetch();
        if ($client) {
            $clientId = (int)$client['id'];
            if (Auth::check()) {
                $clientId = (int)Auth::user()['id'];
            }
        } else {
            Database::run(
                "INSERT INTO users (name, phone, password_hash, role) VALUES (?, ?, ?, 'client')",
                [$name, $phoneNorm, password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]
            );
            $clientId = (int)Database::pdo()->lastInsertId();
        }

        Database::run(
            'INSERT INTO orders (client_id, category_id, answers, description, district, budget, desired_date)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$clientId, (int)$category['id'], json_encode($answers, JSON_UNESCAPED_UNICODE), $description, $district, $budget, $desiredDate]
        );
        $orderId = (int)Database::pdo()->lastInsertId();

        // Push-уведомления мастерам подходящей категории (аналог Profi.ru)
        Notifier::notifyNewOrder([
            'id'          => $orderId,
            'category_id' => (int)$category['id'],
            'description' => $description,
            'district'    => $district,
        ]);

        redirect('/order/' . $orderId . '?created=1');
    }

    /** Страница «заказ создан». */
    public static function done(int $id): void
    {
        $stmt = Database::run(
            'SELECT o.*, c.name AS category_name FROM orders o JOIN categories c ON c.id = o.category_id WHERE o.id = ?',
            [$id]
        );
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Заказ не найден']);
            return;
        }
        $answers = json_decode((string)$order['answers'], true) ?: [];

        View::render('pages/wizard-done', [
            'title'   => 'Заказ №' . $id . ' создан',
            'order'   => $order,
            'answers' => $answers,
            'created' => isset($_GET['created']),
        ]);
    }
}
