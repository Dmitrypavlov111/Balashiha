<?php
/** Лента уведомлений. Ожидает: $items */
use App\Core\Auth;
$user = Auth::user();
?>
<section class="container page-narrow">
  <h1 class="page-title">Уведомления</h1>
  <?php if (!$items): ?>
    <p class="muted">Пока тихо. Здесь появятся сообщения о новых заказах, откликах и отзывах.</p>
  <?php else: ?>
    <ul class="notif-list">
      <?php foreach ($items as $n): ?>
        <li class="notif-item notif-item--<?= e($n['type']) ?>">
          <div class="notif-item__text">
            <?php if (!empty($n['order_id'])): ?>
              <?php if (($user['role'] ?? '') === 'client'): ?>
                <a href="/account">#<?= (int)$n['order_id'] ?></a>
              <?php elseif (($user['role'] ?? '') === 'master'): ?>
                <a href="/cabinet">#<?= (int)$n['order_id'] ?></a>
              <?php else: ?>
                <a href="/admin">#<?= (int)$n['order_id'] ?></a>
              <?php endif; ?>
            <?php endif; ?>
            <?= e($n['text']) ?>
          </div>
          <time class="muted"><?= ru_date($n['created_at']) ?></time>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
