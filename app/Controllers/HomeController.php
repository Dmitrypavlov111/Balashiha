<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Repo;
use App\Core\View;

final class HomeController
{
    public static function index(): void
    {
        $categories = Repo::categories();
        $masters    = Repo::masters(['limit' => 6]);

        $recentReviews = Database::run(
            'SELECT r.rating, r.text, u.name AS master_name, a.name AS author_name
             FROM reviews r
             JOIN users u ON u.id = r.master_id
             JOIN users a ON a.id = r.author_id
             ORDER BY r.created_at DESC LIMIT 6'
        )->fetchAll();

        $stats = [
            'masters' => (int)Database::run("SELECT COUNT(*) c FROM users WHERE role='master'")->fetch()['c'],
            'orders'  => (int)Database::run('SELECT COUNT(*) c FROM orders')->fetch()['c'],
            'reviews' => (int)Database::run('SELECT COUNT(*) c FROM reviews')->fetch()['c'],
        ];

        View::render('pages/home', [
            'title'         => 'Услуги Балашихи — специалисты для дома и семьи',
            'categories'      => $categories,
            'masters'         => $masters,
            'recentReviews'   => $recentReviews,
            'stats'           => $stats,
        ]);
    }
}
