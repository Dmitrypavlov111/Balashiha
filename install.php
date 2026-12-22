<?php
declare(strict_types=1);

/**
 * Установщик «Услуги Балашихи».
 * Откройте в браузере /install.php один раз после заливки файлов и настройки config/config.php.
 * Установщик создаст таблицы и наполнит сайт стартовыми данными (категории, демо-мастера).
 *
 * Запуск из командной строки: php install.php
 */

require __DIR__ . '/app/Core/helpers.php';
require __DIR__ . '/app/Core/data.php';

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $path = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($path)) require $path;
    }
});

use App\Core\Database;

$isCli = PHP_SAPI === 'cli';
$nl = $isCli ? "\n" : "<br>";

// Для sqlite убедимся, что папка data существует
@mkdir(__DIR__ . '/data', 0775, true);

function out(string $msg, string $type = ''): void
{
    global $isCli;
    if ($isCli) { echo $msg . "\n"; return; }
    $cls = $type ? ' class="' . $type . '"' : '';
    echo "<p$cls>$msg</p>";
}

/** Разбить SQL-файл на отдельные инструкции (для поштучного exec с try/catch). */
function split_sql_statements(string $sql): array
{
    // убрать комментарии
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $out = [];
    foreach (explode(';', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') $out[] = $stmt;
    }
    return $out;
}

try {
    $pdo = Database::pdo();
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    out("Подключение к базе ($driver) — успешно.", "ok");

    // 1. Схема + идемпотентные миграции (ALTER не поддерживает IF NOT EXISTS — оборачиваем)
    $schemaFile = __DIR__ . '/install/schema.' . ($driver === 'mysql' ? 'mysql' : 'sqlite') . '.sql';
    if (!is_file($schemaFile)) {
        throw new RuntimeException("Файл схемы не найден: $schemaFile");
    }
    foreach (split_sql_statements((string)file_get_contents($schemaFile)) as $sql) {
        try { $pdo->exec($sql); }
        catch (Throwable $e) {
            // повторная установка: таблицы уже созданы, колонка добавлена и т.п.
            out('Пропущено (уже существует): ' . substr($e->getMessage(), 0, 80));
        }
    }
    out("Таблицы готовы.", "ok");

    // 2. Категории
    $count = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    if ($count === 0) {
        $i = 0;
        foreach (seed_categories() as $c) {
            Database::run(
                'INSERT INTO categories (name, slug, icon, description, questions, sort) VALUES (?, ?, ?, ?, ?, ?)',
                [$c['name'], $c['slug'], $c['icon'], $c['description'], json_encode($c['questions'], JSON_UNESCAPED_UNICODE), $i++]
            );
        }
        out("Категории услуг добавлены: " . $i . ".", "ok");
    } else {
        out("Категории уже есть ($count) — пропускаем.");
    }

    // 3. Демо-мастера (только в пустую базу, чтобы не путать с реальными данными)
    $usersCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($usersCount === 0) {
        $pass = password_hash('demo123', PASSWORD_DEFAULT);
        foreach (seed_masters() as [$name, $phone, $catSlug, $priceFrom, $exp, $verified, $districts, $about]) {
            Database::run(
                "INSERT INTO users (name, phone, password_hash, role) VALUES (?, ?, ?, 'master')",
                [$name, $phone, $pass]
            );
            $uid = (int)$pdo->lastInsertId();
            Database::run(
                'INSERT INTO specialist_profiles (user_id, about, price_from, districts, experience_years, is_verified) VALUES (?, ?, ?, ?, ?, ?)',
                [$uid, $about, $priceFrom, $districts, $exp, $verified]
            );
            $cat = Database::run('SELECT id FROM categories WHERE slug = ?', [$catSlug])->fetch();
            if ($cat) {
                Database::run('INSERT INTO specialist_categories (user_id, category_id) VALUES (?, ?)', [$uid, (int)$cat['id']]);
            }
        }
        out("Демо-мастера добавлены: " . count(seed_masters()) . ".", "ok");

        // Администратор (смените пароль сразу после установки!)
        Database::run(
            "INSERT INTO users (name, phone, password_hash, role) VALUES ('Администратор', '79000000000', ?, 'admin')",
            [password_hash('admin123', PASSWORD_DEFAULT)]
        );
        out("Создан администратор: телефон +79000000000, пароль admin123 — смените его!", "warn");
    } else {
        out("Пользователи уже есть — демо-данные пропускаем.");
    }

    out("Установка завершена." . ($isCli ? "" : " <strong>Удалите файл install.php с сервера.</strong>"), "ok");
} catch (Throwable $e) {
    http_response_code(500);
    out("ОШИБКА: " . e($e->getMessage()), "error");
    out("Проверьте config/config.php (данные базы из ispmanager: «Базы данных»).", "error");
}
