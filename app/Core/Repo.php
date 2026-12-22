<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Запросы к данным, общие для нескольких контроллеров.
 */
final class Repo
{
    public static function categories(): array
    {
        return Database::run('SELECT * FROM categories ORDER BY sort, name')->fetchAll();
    }

    public static function categoryBySlug(string $slug): ?array
    {
        $stmt = Database::run('SELECT * FROM categories WHERE slug = ?', [$slug]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Специалисты с рейтингом и числом отзывов.
     * Для sqlite/mysql одинаково: AVG + COUNT по LEFT JOIN.
     */
    public static function masters(array $opts = []): array
    {
        $sql = 'SELECT u.id, u.name,
                       p.about, p.price_from, p.districts, p.experience_years, p.is_verified,
                       COALESCE(r.avg_rating, 0) AS rating,
                       COALESCE(r.cnt, 0)       AS reviews_count
                FROM users u
                JOIN specialist_profiles p ON p.user_id = u.id
                LEFT JOIN (
                    SELECT master_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt
                    FROM reviews GROUP BY master_id
                ) r ON r.master_id = u.id
                WHERE u.role = \'master\'';
        $params = [];
        if (!empty($opts['category_id'])) {
            $sql .= ' AND u.id IN (SELECT user_id FROM specialist_categories WHERE category_id = ?)';
            $params[] = $opts['category_id'];
        }
        if (!empty($opts['verified_only'])) {
            $sql .= ' AND p.is_verified = 1';
        }
        $sql .= ' ORDER BY rating DESC, reviews_count DESC, u.id';
        if (!empty($opts['limit'])) {
            $sql .= ' LIMIT ' . (int)$opts['limit'];
        }
        return Database::run($sql, $params)->fetchAll();
    }

    public static function master(int $id): ?array
    {
        $stmt = Database::run(
            'SELECT u.id, u.name, u.created_at,
                    p.about, p.price_from, p.districts, p.experience_years, p.is_verified,
                    COALESCE(r.avg_rating, 0) AS rating,
                    COALESCE(r.cnt, 0)       AS reviews_count
             FROM users u
             JOIN specialist_profiles p ON p.user_id = u.id
             LEFT JOIN (SELECT master_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt
                        FROM reviews GROUP BY master_id) r ON r.master_id = u.id
             WHERE u.id = ? AND u.role = \'master\'',
            [$id]
        );
        $m = $stmt->fetch();
        if (!$m) return null;
        $m['categories'] = Database::run(
            'SELECT c.id, c.name, c.slug FROM specialist_categories sc
             JOIN categories c ON c.id = sc.category_id WHERE sc.user_id = ?',
            [$id]
        )->fetchAll();
        return $m;
    }

    public static function masterReviews(int $masterId): array
    {
        return Database::run(
            'SELECT r.rating, r.text, r.created_at, u.name AS author, o.id AS order_id
             FROM reviews r
             JOIN users u ON u.id = r.author_id
             JOIN orders o ON o.id = r.order_id
             WHERE r.master_id = ? ORDER BY r.created_at DESC LIMIT 50',
            [$masterId]
        )->fetchAll();
    }

    /** Открытые заказы по категориям специалиста (для его ленты). */
    public static function ordersForMaster(int $userId, array $opts = []): array
    {
        return Database::run(
            'SELECT o.*, c.name AS category_name, c.slug AS category_slug
             FROM orders o
             JOIN categories c ON c.id = o.category_id
             JOIN specialist_categories sc ON sc.category_id = o.category_id
             WHERE sc.user_id = ? AND o.status = \'open\'
             ORDER BY o.created_at DESC
             LIMIT 100',
            [$userId]
        )->fetchAll();
    }

    /** Отзыв клиента по заказу, если уже оставлен. */
    public static function reviewByOrder(int $orderId): ?array
    {
        $stmt = Database::run('SELECT * FROM reviews WHERE order_id = ?', [$orderId]);
        return $stmt->fetch() ?: null;
    }
}
