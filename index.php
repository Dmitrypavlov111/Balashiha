<?php
declare(strict_types=1);

/**
 * Front controller «Услуги Балашихи».
 * Все запросы (кроме существующих файлов/папок) приходят сюда через .htaccess.
 * PHP 8.1+
 */

require __DIR__ . '/app/Core/helpers.php';
require __DIR__ . '/app/Core/data.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $path = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) require $path;
    }
});

use App\Core\Auth;
use App\Core\View;
use App\Controllers\HomeController;
use App\Controllers\CatalogController;
use App\Controllers\OrderController;
use App\Controllers\AuthController;
use App\Controllers\AccountController;
use App\Controllers\CabinetController;
use App\Controllers\AdminController;
use App\Controllers\NotificationController;

Auth::start();

// PATH_INFO надёжнее REQUEST_URI при включённых вложенных путях
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// --- Статические файлы (CSS/JS/изображения) ---
// При запуске через `php -S host:port index.php` все запросы идут сюда,
// поэтому отдаём существующие файлы из /assets напрямую.
if (preg_match('#^/assets/[a-zA-Z0-9._/\-]+$#', $path)) {
    $file = __DIR__ . $path;
    if (is_file($file)) {
        $types = [
            'css'  => 'text/css; charset=UTF-8',
            'js'   => 'application/javascript; charset=UTF-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
            'woff2'=> 'font/woff2',
        ];
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=3600');
        readfile($file);
        exit;
    }
}
$path = '/' . trim($path, '/');
if ($path !== '/' && str_ends_with($path, '/')) {
    $path = rtrim($path, '/') ?: '/';
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch (true) {
        // --- Главная ---
        case $path === '/' && $method === 'GET':
            HomeController::index();
            break;

        // --- Каталог специалистов по категории ---
        case preg_match('#^/uslugi/([a-z0-9\-]+)$#', $path, $m) && $method === 'GET':
            CatalogController::category($m[1]);
            break;

        case $path === '/masters' && $method === 'GET':
            CatalogController::all();
            break;

        // --- Профиль специалиста ---
        case preg_match('#^/master/(\d+)$#', $path, $m) && $method === 'GET':
            CatalogController::master((int)$m[1]);
            break;

        // --- Создание заказа (мастер-форма) ---
        case $path === '/order' && $method === 'GET':
            OrderController::form();
            break;
        case $path === '/order' && $method === 'POST':
            OrderController::create();
            break;
        case preg_match('#^/order/(\d+)$#', $path, $m) && $method === 'GET':
            OrderController::done((int)$m[1]);
            break;

        // --- Авторизация ---
        case $path === '/register' && $method === 'GET':
            AuthController::registerForm();
            break;
        case $path === '/register' && $method === 'POST':
            AuthController::register();
            break;
        case $path === '/login' && $method === 'GET':
            AuthController::loginForm();
            break;
        case $path === '/login' && $method === 'POST':
            AuthController::login();
            break;
        case $path === '/logout' && $method === 'GET':
            AuthController::logout();
            break;
        case $path === '/forgot-password' && $method === 'GET':
            AuthController::forgotForm();
            break;
        case $path === '/forgot-password' && $method === 'POST':
            AuthController::forgot();
            break;
        case $path === '/reset-password' && $method === 'GET':
            AuthController::resetForm();
            break;
        case $path === '/reset-password' && $method === 'POST':
            AuthController::reset();
            break;

        // --- Кабинет заказчика ---
        case $path === '/account' && $method === 'GET':
            AccountController::index();
            break;
        case $path === '/account/pick' && $method === 'POST':
            AccountController::pick();
            break;
        case $path === '/account/complete' && $method === 'POST':
            AccountController::complete();
            break;
        case $path === '/account/review' && $method === 'POST':
            AccountController::review();
            break;

        // --- Кабинет специалиста ---
        case $path === '/cabinet' && $method === 'GET':
            CabinetController::index();
            break;
        case $path === '/cabinet/profile' && $method === 'POST':
            CabinetController::saveProfile();
            break;
        case $path === '/cabinet/respond' && $method === 'POST':
            CabinetController::respond();
            break;

        // --- Уведомления ---
        case $path === '/notifications' && $method === 'GET':
            NotificationController::index();
            break;

        // --- Администрирование ---
        case $path === '/admin' && $method === 'GET':
            AdminController::index();
            break;
        case $path === '/admin/order-status' && $method === 'POST':
            AdminController::orderStatus();
            break;
        case $path === '/admin/verify' && $method === 'POST':
            AdminController::verify();
            break;

        default:
            http_response_code(404);
            View::render('pages/404', ['title' => 'Страница не найдена']);
    }
} catch (Throwable $e) {
    // Подробная ошибка — только в лог сервера; наружу — обезличенное сообщение.
    // Текст исключения может содержать пути, SQL и данные конфигурации.
    error_log($e->__toString());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $cfg = @require __DIR__ . '/config/config.php';
    $debug = !empty($cfg['debug']);
    echo View::render('pages/500', [
        'title'   => 'Ошибка',
        'message' => $debug ? $e->getMessage() : 'Что-то пошло не так. Попробуйте обновить страницу или повторите позже.',
    ]);
}
