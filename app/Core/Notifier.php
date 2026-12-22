<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Внутрисайтовые уведомления («колокольчик»).
 * Пишет в таблицу notifications; читает — шапка кабинета.
 * При подключении SMS-шлюза сюда же добавляется отправка (см. config: sms).
 */
final class Notifier
{
    /** Создать уведомление пользователю. */
    public static function push(int $userId, string $type, string $text, ?int $orderId = null): void
    {
        try {
            Database::run(
                'INSERT INTO notifications (user_id, type, text, order_id) VALUES (?, ?, ?, ?)',
                [$userId, $type, mb_substr($text, 0, 500), $orderId]
            );
        } catch (\Throwable $e) {
            // Уведомления не должны ронять бизнес-операцию
            error_log('Notifier: ' . $e->getMessage());
        }
    }

    /** Уведомить мастера о событии по заказу. */
    public static function notifyMaster(int $masterId, int $orderId, string $type, string $text): void
    {
        self::push($masterId, $type, $text, $orderId);
    }

    /** Уведомить всех мастеров категории о новом заказе. */
    public static function notifyNewOrder(array $order): void
    {
        $masters = Database::run(
            'SELECT sc.user_id FROM specialist_categories sc WHERE sc.category_id = ?',
            [$order['category_id']]
        )->fetchAll(\PDO::FETCH_COLUMN);

        $title = mb_substr((string)$order['description'], 0, 120);
        foreach ($masters as $mid) {
            self::push((int)$mid, 'new_order',
                'Новый заказ №' . $order['id'] . ': «' . $title . '». Район: ' . $order['district'] . '. Откликнитесь в кабинете!',
                (int)$order['id']);
        }
    }

    /** Последние уведомления пользователя (для колокольчика). */
    public static function forUser(int $userId, int $limit = 20): array
    {
        return Database::run(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int)$limit,
            [$userId]
        )->fetchAll();
    }

    public static function unreadCount(int $userId): int
    {
        return (int)Database::run(
            'SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId]
        )->fetch()['c'];
    }

    public static function markAllRead(int $userId): void
    {
        Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}
