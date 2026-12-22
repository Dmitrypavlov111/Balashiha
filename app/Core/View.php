<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Простой рендер: шаблон страницы оборачивается в layout.
 * render('pages/home', ['title' => '...', ...]) печатает готовый HTML.
 */
final class View
{
    public static function render(string $template, array $data = []): void
    {
        $base = dirname(__DIR__, 2) . '/templates';
        $content = self::capture($base . '/' . $template . '.php', $data);
        $data['content'] = $content;
        echo self::capture($base . '/layout.php', $data);
    }

    /** Отдельный partial внутри других шаблонов. */
    public static function partial(string $name, array $data = []): void
    {
        echo self::capture(dirname(__DIR__, 2) . '/templates/partials/' . $name . '.php', $data);
    }

    private static function capture(string $file, array $data): string
    {
        if (!is_file($file)) {
            throw new \RuntimeException("Шаблон не найден: $file");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string)ob_get_clean();
    }
}
