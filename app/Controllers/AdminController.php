<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

/** Простая админ-панель: статистика, заказы, верификация специалистов. */
final class AdminController
{
    public static function index(): void
    {
        Auth::require('admin');

        $stats = [
            'users'    => (int)Database::run('SELECT COUNT(*) c FROM users')->fetch()['c'],
            'masters'  => (int)Database::run("SELECT COUNT(*) c FROM users WHERE role='master'")->fetch()['c'],
            'orders'   => (int)Database::run('SELECT COUNT(*) c FROM orders')->fetch()['c'],
            'open'     => (int)Database::run("SELECT COUNT(*) c FROM orders WHERE status='open'")->fetch()['c'],
            'reviews'  => (int)Database::run('SELECT COUNT(*) c FROM reviews')->fetch()['c'],
        ];

        $orders = Database::run(
            'SELECT o.*, c.name AS category_name, u.name AS client_name, u.phone AS client_phone
             FROM orders o JOIN categories c ON c.id = o.category_id JOIN users u ON u.id = o.client_id
             ORDER BY o.created_at DESC LIMIT 100'
        )->fetchAll();

        $masters = Database::run(
            "SELECT u.id, u.name, u.phone, p.is_verified, p.price_from
             FROM users u JOIN specialist_profiles p ON p.user_id = u.id
             WHERE u.role = 'master' ORDER BY p.is_verified, u.id"
        )->fetchAll();
        // Категории собираем отдельно — так запрос одинаково работает в MySQL и SQLite
        $catRows = Database::run(
            'SELECT sc.user_id, c.name FROM specialist_categories sc
             JOIN categories c ON c.id = sc.category_id'
        )->fetchAll();
        $catsByUser = [];
        foreach ($catRows as $cr) {
            $catsByUser[$cr['user_id']][] = $cr['name'];
        }
        foreach ($masters as &$m) {
            $m['cats'] = implode(', ', $catsByUser[$m['id']] ?? []);
        }
        unset($m);

        View::render('pages/admin', [
            'title'   => 'Администрирование',
            'stats'   => $stats,
            'orders'  => $orders,
            'masters' => $masters,
        ]);
    }

    public static function orderStatus(): void
    {
        Auth::require('admin');
        csrf_check();

        $id = (int)($_POST['order_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if (in_array($status, ['open', 'in_progress', 'done', 'cancelled'], true)) {
            Database::run('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
            flash_set('ok', 'Статус заказа обновлён.');
        }
        redirect('/admin');
    }

    public static function verify(): void
    {
        Auth::require('admin');
        csrf_check();

        $id = (int)($_POST['user_id'] ?? 0);
        $val = !empty($_POST['verified']) ? 1 : 0;
        Database::run('UPDATE specialist_profiles SET is_verified = ? WHERE user_id = ?', [$val, $id]);
        flash_set('ok', 'Галочка «проверен» обновлена.');
        redirect('/admin');
    }
}
