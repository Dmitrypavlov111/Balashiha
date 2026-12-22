<?php
declare(strict_types=1);

/** Экранирование вывода в HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Редирект и остановка скрипта. */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Форматирование даты по-русски. */
function ru_date(?string $date): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    $months = [1=>'января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . (date('Y', $ts) !== date('Y') ? ' ' . date('Y', $ts) : '');
}

/** «5 отзывов / 2 отзыва / 1 отзыв». */
function plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $d = $n % 10;
    if ($n > 10 && $n < 20) return $many;
    if ($d > 1 && $d < 5) return $few;
    if ($d === 1) return $one;
    return $many;
}

/** Сумма с разделителями: 12500 → «12 500 ₽». */
function money(?int $n): string
{
    if ($n === null) return '—';
    return number_format($n, 0, '.', ' ') . ' ₽';
}

/** Звёзды рейтинга (0–5). */
function stars_html(float $rating): string
{
    $full = (int)round($rating);
    $out = '<span class="stars" aria-hidden="true">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<svg viewBox="0 0 24 24" class="star' . ($i <= $full ? ' star--full' : '') . '"><path d="M12 2.6l2.9 5.9 6.5.9-4.7 4.6 1.1 6.4L12 17.4l-5.8 3 1.1-6.4L2.6 9.4l6.5-.9z"/></svg>';
    }
    return $out . '</span>';
}

/** Аватар с инициалами (цвет из имени). */
function avatar_html(string $name, string $cls = 'avatar'): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = mb_strtoupper(mb_substr($parts[0] ?? 'П', 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
    $hue = (crc32($name) % 360);
    return '<span class="' . e($cls) . '" style="--av-h:' . $hue . '">' . e($initials) . '</span>';
}

/** Флеш-сообщения для показа один раз. */
function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Иконка из SVG-спрайта (partials/icons.php). */
function icon(string $name, string $cls = 'icon'): string
{
    return '<svg class="' . e($cls) . '" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
}

/** CSRF. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Ошибка проверки формы. Обновите страницу и попробуйте снова.');
    }
}
