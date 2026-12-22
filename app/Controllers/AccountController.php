<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Notifier;
use App\Core\Repo;
use App\Core\View;

/** Кабинет заказчика: его заказы, отклики, выбор мастера, отзывы. */
final class AccountController
{
    public static function index(): void
    {
        $user = Auth::require('client', 'admin');

        $orders = Database::run(
            'SELECT o.*, c.name AS category_name,
                    (SELECT COUNT(*) FROM responses r WHERE r.order_id = o.id) AS responses_count
             FROM orders o JOIN categories c ON c.id = o.category_id
             WHERE o.client_id = ? ORDER BY o.created_at DESC',
            [$user['id']]
        )->fetchAll();

        // Отклики (выбранный мастер — первым) и отзыв по каждому заказу
        foreach ($orders as &$o) {
            $o['responses'] = Database::run(
                'SELECT r.*, u.name AS master_name, p.price_from,
                        CASE WHEN o.selected_master_id = r.master_id THEN 1 ELSE 0 END AS is_selected
                 FROM responses r
                 JOIN users u ON u.id = r.master_id
                 JOIN orders o ON o.id = r.order_id
                 LEFT JOIN specialist_profiles p ON p.user_id = r.master_id
                 WHERE r.order_id = ?
                 ORDER BY is_selected DESC, r.created_at',
                [$o['id']]
            )->fetchAll();
            $o['review'] = Repo::reviewByOrder((int)$o['id']);
        }
        unset($o);

        View::render('pages/account', [
            'title'  => 'Мои заказы',
            'orders' => $orders,
        ]);
    }

    /** Выбрать исполнителя по отклику. */
    public static function pick(): void
    {
        $user = Auth::require('client', 'admin');
        csrf_check();

        $orderId  = (int)($_POST['order_id'] ?? 0);
        $masterId = (int)($_POST['master_id'] ?? 0);

        $order = Database::run('SELECT * FROM orders WHERE id = ? AND client_id = ?', [$orderId, $user['id']])->fetch();
        if (!$order || $order['status'] !== 'open') {
            flash_set('error', 'Заказ недоступен.');
            redirect('/account');
        }
        $resp = Database::run('SELECT id FROM responses WHERE order_id = ? AND master_id = ?', [$orderId, $masterId])->fetch();
        if (!$resp) {
            flash_set('error', 'Отклик не найден.');
            redirect('/account');
        }

        Database::run(
            "UPDATE orders SET status = 'in_progress', selected_master_id = ? WHERE id = ? AND client_id = ?",
            [$masterId, $orderId, $user['id']]
        );
        // Уведомления мастерам: выбранному — о старте работы, остальным — об отказе
        Notifier::notifyMaster($masterId, $orderId, 'assigned',
            'Клиент выбрал вас исполнителем. Свяжитесь с заказчиком и приступайте к работе.');
        foreach ($respAll = Database::run('SELECT master_id FROM responses WHERE order_id = ?', [$orderId])->fetchAll() as $rr) {
            if ((int)$rr['master_id'] !== $masterId) {
                Notifier::notifyMaster((int)$rr['master_id'], $orderId, 'not_selected',
                    'По заказу №' . $orderId . ' клиент выбрал другого исполнителя. Спасибо за отклик!');
            }
        }
        flash_set('ok', 'Исполнитель выбран! После выполнения работы отметьте заказ завершённым и оставьте отзыв.');
        redirect('/account');
    }

    /** Завершить заказ. */
    public static function complete(): void
    {
        $user = Auth::require('client', 'admin');
        csrf_check();

        $orderId = (int)($_POST['order_id'] ?? 0);
        $n = Database::run(
            "UPDATE orders SET status = 'done' WHERE id = ? AND client_id = ? AND status = 'in_progress'",
            [$orderId, $user['id']]
        )->rowCount();
        if ($n > 0) {
            $order = Database::run('SELECT selected_master_id FROM orders WHERE id = ?', [$orderId])->fetch();
            if ($order && $order['selected_master_id']) {
                Notifier::notifyMaster((int)$order['selected_master_id'], $orderId, 'completed',
                    'Клиент подтвердил выполнение заказа №' . $orderId . '. Не забудьте получить оплату.');
            }
        }
        flash_set('ok', 'Заказ завершён. Не забудьте оставить отзыв — это поможет другим заказчикам.');
        redirect('/account');
    }

    /** Оставить отзыв (один на заказ). */
    public static function review(): void
    {
        $user = Auth::require('client', 'admin');
        csrf_check();

        $orderId = (int)($_POST['order_id'] ?? 0);
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 0)));
        $text    = trim((string)($_POST['text'] ?? ''));

        $order = Database::run(
            "SELECT * FROM orders WHERE id = ? AND client_id = ? AND status IN ('in_progress','done')",
            [$orderId, $user['id']]
        )->fetch();
        if (!$order) {
            flash_set('error', 'Отзыв можно оставить только по выполненному заказу.');
            redirect('/account');
        }
        if (Repo::reviewByOrder($orderId)) {
            flash_set('error', 'По этому заказу отзыв уже оставлен.');
            redirect('/account');
        }

        // Исполнитель заказа — выбранный клиентом мастер (selected_master_id).
        // Фолбэк на первый отклик — только для заказов, созданных до введения выбора.
        $masterId = (int)($order['selected_master_id'] ?? 0);
        if (!$masterId) {
            $legacy = Database::run(
                'SELECT master_id FROM responses WHERE order_id = ? ORDER BY id LIMIT 1',
                [$orderId]
            )->fetch();
            $masterId = (int)($legacy['master_id'] ?? 0);
        }
        if (!$masterId) {
            flash_set('error', 'Не найден исполнитель заказа.');
            redirect('/account');
        }

        Database::run(
            'INSERT INTO reviews (order_id, master_id, author_id, rating, text) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $masterId, $user['id'], $rating, $text]
        );
        Notifier::notifyMaster($masterId, $orderId, 'reviewed',
            'Клиент оставил отзыв (оценка ' . $rating . '/5) по заказу №' . $orderId . '.');
        flash_set('ok', 'Спасибо! Отзыв опубликован.');
        redirect('/account');
    }
}
