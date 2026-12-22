<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Notifier;
use App\Core\Repo;
use App\Core\View;

/** Кабинет специалиста: анкета, лента заказов, отклики. */
final class CabinetController
{
    public static function index(): void
    {
        $user = Auth::require('master', 'admin');

        $profile = Database::run('SELECT * FROM specialist_profiles WHERE user_id = ?', [$user['id']])->fetch();
        if (!$profile) {
            Database::run('INSERT INTO specialist_profiles (user_id) VALUES (?)', [$user['id']]);
            $profile = Database::run('SELECT * FROM specialist_profiles WHERE user_id = ?', [$user['id']])->fetch();
        }

        $myCategories = Database::run(
            'SELECT category_id FROM specialist_categories WHERE user_id = ?',
            [$user['id']]
        )->fetchAll(\PDO::FETCH_COLUMN);

        $orders = Repo::ordersForMaster((int)$user['id']);
        $myResponses = Database::run(
            'SELECT r.*, o.description, o.district, o.status AS order_status, c.name AS category_name
             FROM responses r
             JOIN orders o ON o.id = r.order_id
             JOIN categories c ON c.id = o.category_id
             WHERE r.master_id = ? ORDER BY r.created_at DESC LIMIT 50',
            [$user['id']]
        )->fetchAll();

        $stats = [
            'responses' => (int)Database::run('SELECT COUNT(*) c FROM responses WHERE master_id = ?', [$user['id']])->fetch()['c'],
            'reviews'   => (int)Database::run('SELECT COUNT(*) c FROM reviews WHERE master_id = ?', [$user['id']])->fetch()['c'],
        ];

        View::render('pages/cabinet', [
            'title'        => 'Кабинет специалиста',
            'profile'      => $profile,
            'myCategories' => $myCategories,
            'categories'   => Repo::categories(),
            'orders'       => $orders,
            'myResponses'  => $myResponses,
            'stats'        => $stats,
            'districts'    => DISTRICTS,
        ]);
    }

    /** Сохранить анкету. */
    public static function saveProfile(): void
    {
        $user = Auth::require('master', 'admin');
        csrf_check();

        $about = trim((string)($_POST['about'] ?? ''));
        $price = (int)($_POST['price_from'] ?? 0) ?: null;
        $exp   = (int)($_POST['experience_years'] ?? 0) ?: null;
        $districts = implode(', ', array_map('strval', (array)($_POST['districts'] ?? [])));
        $cats  = array_map('intval', (array)($_POST['categories'] ?? []));
        if (!$cats) {
            flash_set('error', 'Выберите хотя бы одну категорию.');
            redirect('/cabinet');
        }

        Database::run(
            'UPDATE specialist_profiles SET about = ?, price_from = ?, experience_years = ?, districts = ? WHERE user_id = ?',
            [$about, $price, $exp, mb_substr($districts, 0, 250), $user['id']]
        );
        Database::run('DELETE FROM specialist_categories WHERE user_id = ?', [$user['id']]);
        foreach ($cats as $cid) {
            Database::run('INSERT INTO specialist_categories (user_id, category_id) VALUES (?, ?)', [$user['id'], $cid]);
        }
        flash_set('ok', 'Анкета сохранена.');
        redirect('/cabinet');
    }

    /** Откликнуться на заказ. */
    public static function respond(): void
    {
        $user = Auth::require('master', 'admin');
        csrf_check();

        $orderId = (int)($_POST['order_id'] ?? 0);
        $price   = (int)($_POST['price'] ?? 0) ?: null;
        $comment = trim((string)($_POST['comment'] ?? ''));

        $order = Database::run("SELECT * FROM orders WHERE id = ? AND status = 'open'", [$orderId])->fetch();
        $mine  = Database::run(
            'SELECT 1 FROM specialist_categories sc WHERE sc.user_id = ? AND sc.category_id = ?',
            [$user['id'], $order['category_id'] ?? 0]
        )->fetch();

        if (!$order || !$mine) {
            flash_set('error', 'Заказ недоступен для отклика.');
            redirect('/cabinet');
        }
        if (mb_strlen($comment) < 5) {
            flash_set('error', 'Добавьте пару слов о себе и условиях — так клиент выберет вас чаще.');
            redirect('/cabinet');
        }

        try {
            Database::run(
                'INSERT INTO responses (order_id, master_id, price, comment) VALUES (?, ?, ?, ?)',
                [$orderId, $user['id'], $price, $comment]
            );
            // Уведомляем заказчика — аналог push/SMS на Profi.ru
            Notifier::push((int)$order['client_id'], 'new_response',
                'На ваш заказ №' . $orderId . ' откликнулся специалист: ' . $user['name'] .
                ($price ? ' (цена от ' . $price . ' ₽)' : '') . '. Выберите исполнителя в «Мои заказы».',
                $orderId);
            flash_set('ok', 'Отклик отправлен! Клиент увидит вашу цену и сообщение.');
        } catch (\PDOException $e) {
            flash_set('error', 'Вы уже откликались на этот заказ.');
        }
        redirect('/cabinet');
    }
}
