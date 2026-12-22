<?php
/** Общий каркас страниц. Ожидает: $title, $content. */
use App\Core\Auth;
use App\Core\Notifier;
$user = Auth::user();
$unread = $user ? Notifier::unreadCount((int)$user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Услуги Балашихи') ?></title>
<meta name="description" content="Услуги Балашихи — проверенные мастера и специалисты рядом с вами. Сантехники, электрики, уборка, репетиторы и многое другое.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect x='1' y='1' width='22' height='22' rx='6' fill='%23E85A3C'/%3E%3Cpath d='M12 5l2 5.2 5.5 1.8-5.5 1.8L12 19l-2-5.2-5.5-1.8 5.5-1.8z' fill='%23fff'/%3E%3C/svg%3E">
</head>
<body>
<?php \App\Core\View::partial('icons'); ?>

<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="/">
      <?= icon('logo', 'icon logo-mark') ?>
      <span class="logo-text">Услуги&nbsp;<em>Балашихи</em></span>
    </a>
    <nav class="main-nav" id="main-nav">
      <a href="/masters">Специалисты</a>
      <a href="/order">Оформить заказ</a>
      <?php if ($user): ?>
        <?php if ($user['role'] === 'master'): ?>
          <a href="/cabinet">Кабинет мастера</a>
        <?php elseif ($user['role'] === 'admin'): ?>
          <a href="/admin">Админка</a>
        <?php else: ?>
          <a href="/account">Мои заказы</a>
        <?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="header-actions">
      <?php if ($user): ?>
        <a class="notif-bell" href="/notifications" title="Уведомления" aria-label="Уведомления<?= $unread ? ' (' . $unread . ' новых)' : '' ?>">
          <svg viewBox="0 0 24 24" class="icon" aria-hidden="true"><path d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22zm7-6.5v-4a7 7 0 0 0-5-6.7V4a2 2 0 1 0-4 0v.8a7 7 0 0 0-5 6.7v4L3 18v1h18v-1l-2-2.5z"/></svg>
          <?php if ($unread): ?><span class="notif-badge"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
        </a>
        <span class="header-user"><?= avatar_html($user['name'], 'avatar avatar--sm') ?><?= e($user['name']) ?></span>
        <a class="btn btn--ghost btn--sm" href="/logout">Выйти</a>
      <?php else: ?>
        <a class="btn btn--ghost btn--sm" href="/login">Войти</a>
        <a class="btn btn--primary btn--sm" href="/register?role=master">Стать мастером</a>
      <?php endif; ?>
    </div>
    <button class="nav-toggle" id="nav-toggle" aria-label="Меню" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>

<?php \App\Core\View::partial('flash'); ?>

<main class="site-main">
<?= $content ?>
</main>

<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="logo logo--footer" href="/">
        <?= icon('logo', 'icon logo-mark') ?>
        <span class="logo-text">Услуги&nbsp;<em>Балашихи</em></span>
      </a>
      <p class="footer-note">Местный сервис бытовых услуг. Мастера из Балашихи — для жителей Балашихи.</p>
    </div>
    <div>
      <h4>Клиентам</h4>
      <a href="/order">Оформить заказ</a>
      <a href="/masters">Все специалисты</a>
      <a href="/register">Регистрация</a>
    </div>
    <div>
      <h4>Мастерам</h4>
      <a href="/register?role=master">Стать мастером</a>
      <a href="/login">Вход в кабинет</a>
    </div>
    <div>
      <h4>Город</h4>
      <p class="footer-note"><?= icon('pin', 'icon icon--inline') ?> Балашиха, Московская область</p>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> Услуги Балашихи</span>
  </div>
</footer>

<script src="/assets/js/app.js" defer></script>
</body>
</html>
