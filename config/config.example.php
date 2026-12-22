<?php
/**
 * Конфигурация сайта.
 * Скопируйте этот файл в config.php и подставьте свои данные.
 * На хостинге reg.ru (ispmanager) данные базы: раздел «Базы данных».
 */

return [
    // ВАЖНО: после заливки на сервер включите вывод ошибок в лог, а не на экран:
    // ini_set('display_errors', '0'); error_reporting(E_ALL);
    'debug' => false,

    'db' => [
        // Для MySQL на reg.ru:
        'dsn'  => 'mysql:host=localhost;dbname=ИМЯ_БАЗЫ;charset=utf8mb4',
        'user' => 'ПОЛЬЗОВАТЕЛЬ_БАЗЫ',
        'pass' => 'ПАРОЛЬ_БАЗЫ',
        // Для локальной разработки на SQLite можно указать:
        // 'dsn' => 'sqlite:' . __DIR__ . '/../data/app.sqlite',
    ],
    'site' => [
        'name'    => 'Услуги Балашихи',
        'city'    => 'Балашиха',
    ],
];
