<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Notifier;
use App\Core\View;

/** Страница уведомлений пользователя. */
final class NotificationController
{
    public static function index(): void
    {
        $user = Auth::require('client', 'master', 'admin');
        $items = Notifier::forUser((int)$user['id'], 100);
        Notifier::markAllRead((int)$user['id']);

        View::render('pages/notifications', [
            'title' => 'Уведомления',
            'items' => $items,
        ]);
    }
}
