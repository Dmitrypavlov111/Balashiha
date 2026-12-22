<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Repo;
use App\Core\View;

final class CatalogController
{
    public static function category(string $slug): void
    {
        $category = Repo::categoryBySlug($slug);
        if (!$category) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Категория не найдена']);
            return;
        }
        $masters = Repo::masters(['category_id' => (int)$category['id']]);
        $questions = json_decode((string)$category['questions'], true) ?: [];

        View::render('pages/category', [
            'title'     => $category['name'] . ' в Балашихе — специалисты и цены',
            'category'  => $category,
            'masters'   => $masters,
            'questions' => $questions,
        ]);
    }

    public static function all(): void
    {
        View::render('pages/category', [
            'title'     => 'Все специалисты Балашихи',
            'category'  => null,
            'masters'   => Repo::masters(),
            'questions' => [],
        ]);
    }

    public static function master(int $id): void
    {
        $master = Repo::master($id);
        if (!$master) {
            http_response_code(404);
            View::render('pages/404', ['title' => 'Специалист не найден']);
            return;
        }
        $reviews = Repo::masterReviews($id);

        // Примеры работ: категории мастера, чтобы клиент мог сразу создать заказ
        View::render('pages/master', [
            'title'   => $master['name'] . ' — специалист в Балашихе',
            'master'  => $master,
            'reviews' => $reviews,
        ]);
    }
}
